import { spawnSync } from 'node:child_process';
import { mkdirSync } from 'node:fs';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const cli = resolve(root, 'node_modules/@remotion/cli/remotion-cli.js');
const browser = process.env.MUNIALERT_BROWSER_EXECUTABLE;
const walkthrough = process.argv.includes('--walkthrough');
const portrait = walkthrough ? 'WalkthroughPortrait' : 'MuniAlertPortrait';
const landscape = walkthrough ? 'WalkthroughLandscape' : 'MuniAlertLandscape';
const basename = walkthrough ? 'MuniAlert-walkthrough' : 'MuniAlert';
const browserArgs = browser ? [`--browser-executable=${browser}`] : [];
mkdirSync(resolve(root, 'out'), { recursive: true });
function run(args) {
  const result = spawnSync(process.execPath, [cli, ...args, ...browserArgs], { cwd: root, windowsHide: true, stdio: 'inherit' });
  if (result.status !== 0) process.exit(result.status || 1);
}
if (process.argv.includes('--review')) {
  for (const frame of (walkthrough ? [100, 300, 575, 782, 1140, 1370, 1640, 1920, 2130] : [100, 330, 480, 580, 850, 1150, 1430, 1690])) {
    run(['still', portrait, `out/${walkthrough ? 'walkthrough-' : ''}review-portrait/element-${String(frame).padStart(4, '0')}.png`, `--frame=${frame}`, '--scale=0.5']);
    run(['still', landscape, `out/${walkthrough ? 'walkthrough-' : ''}review-landscape/element-${String(frame).padStart(4, '0')}.png`, `--frame=${frame}`, '--scale=0.5']);
  }
} else if (process.argv.includes('--poster')) {
  run(['still', 'MuniAlertPortrait', 'out/MuniAlert-poster.png', '--frame=100']);
} else {
  if (!process.argv.includes('--landscape')) run(['render', portrait, `out/${basename}-portrait.mp4`, '--codec=h264', '--crf=20', '--concurrency=2']);
  if (!process.argv.includes('--portrait')) run(['render', landscape, `out/${basename}-landscape.mp4`, '--codec=h264', '--crf=20', '--concurrency=2']);
}
