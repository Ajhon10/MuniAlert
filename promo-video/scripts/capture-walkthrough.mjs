import { copyFileSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const output = resolve(root, 'public/walkthrough');
const captureNames = ['report', 'location', 'field', 'verify', 'assign', 'response', 'tracking'];
const verify = process.argv.includes('--check');
const manifestFile = resolve(output, 'manifest.json');
const digest = file => createHash('sha256').update(readFileSync(file)).digest('hex');

if (verify) {
  const manifest = JSON.parse(readFileSync(manifestFile, 'utf8'));
  if (manifest.files.length !== captureNames.length) throw Error('Walkthrough capture set is incomplete.');
  for (const capture of captureNames) {
    const name = capture + '.png';
    if (manifest.files.find(item => item.name === name)?.sha256 !== digest(resolve(output, name))) throw Error('Walkthrough capture differs: ' + name);
  }
  console.log('Verified all seven synthetic walkthrough captures.');
} else {
  mkdirSync(output, { recursive: true });
  const files = captureNames.map(capture => {
    const name = capture + '.png';
    const source = resolve(root, '../test-results', 'walkthrough-' + name);
    const destination = resolve(output, name);
    copyFileSync(source, destination);
    return { name, sha256: digest(destination) };
  });
  writeFileSync(manifestFile, JSON.stringify({
    provenance: 'Actual Vue interface captured during isolated Chromium tests with fictitious incident and account data. Interface panels exclude sign-in forms and private production records.',
    files,
  }, null, 2) + '\n');
}
