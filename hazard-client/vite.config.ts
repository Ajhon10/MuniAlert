import { defineConfig, loadEnv } from 'vite';
// @ts-expect-error The policy builder is shared with Node verification scripts.
import { securityPolicy } from './security-policy.mjs';
import vue from '@vitejs/plugin-vue';
import vueDevTools from 'vite-plugin-vue-devtools';
import { createHash } from 'node:crypto';
import { fileURLToPath } from 'node:url';
const workspace = createHash('sha256').update(fileURLToPath(new URL('../', import.meta.url)).replace(/[\\/]+$/, '').replaceAll('\\', '/').toLowerCase()).digest('hex').slice(0, 16);
const apiPort = Number(process.env.HAZARD_API_PORT || 8000);
const webPort = Number(process.env.HAZARD_WEB_PORT || 5173);
export default defineConfig(({ mode, command, isPreview }) => {
  const inspectComponents = command === 'serve' && !isPreview && process.env.MUNIALERT_VUE_INSPECTOR === '1';
  const devTools = inspectComponents ? [vueDevTools({ launchEditor: process.env.LAUNCH_EDITOR || 'code' })] : [];
  const policy = securityPolicy(command === 'build' ? { ...loadEnv(mode, process.cwd(), 'VITE_'), ...process.env } : {});
  return { base: process.env.MUNIALERT_WEB_BASE || '/', define: { 'import.meta.env.VITE_COMPONENT_INSPECTOR': JSON.stringify(inspectComponents) }, plugins: [vue(), ...devTools, {
    name: 'munialert-production-csp', apply: 'build',
    transformIndexHtml(html) { return html.replace(/(<meta charset="[^"]+">)/, `$1<meta http-equiv="Content-Security-Policy" content="${policy.meta.replaceAll('&', '&amp;').replaceAll('"', '&quot;')}">`); },
    generateBundle() {
      this.emitFile({ type: 'asset', fileName: 'security-policy.json', source: JSON.stringify({ policy: policy.header }) });
      this.emitFile({ type: 'asset', fileName: '.htaccess', source: `<IfModule mod_headers.c>\nHeader always set Content-Security-Policy "${policy.header}"\nHeader always set X-Content-Type-Options "nosniff"\nHeader always set X-Frame-Options "DENY"\nHeader always set Referrer-Policy "no-referrer"\n</IfModule>\n` });
    },
  }, {
    name: 'munialert-dev-identity', apply: 'serve',
    configureServer(server) {
      server.middlewares.use((_request, response, next) => {
        response.setHeader('X-MuniAlert-Dev', workspace);
        response.setHeader('X-MuniAlert-Api-Port', String(apiPort));
        if (inspectComponents) response.setHeader('X-MuniAlert-Vue-Inspector', '1');
        next();
      });
    },
  }],
    server: { host: inspectComponents ? '127.0.0.1' : undefined, port: webPort, strictPort: true, proxy: Object.fromEntries(['/api', '/auth', '/sanctum', '/storage', '/news'].map(path => [path, { target: `http://127.0.0.1:${apiPort}`, changeOrigin: false }])) },
    build: { outDir: process.env.MUNIALERT_WEB_BASE ? 'dist-web' : 'dist', chunkSizeWarningLimit: 1200 },
  };
});
