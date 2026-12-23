/* node build.mjs        builds menuswift/assets
   node build.mjs --zip  also makes dist/menuswift.zip */
import { build } from 'esbuild';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';

const out = 'menuswift/assets/';
const base = { bundle: true, minify: true, target: 'es2022', legalComments: 'none', logLevel: 'error' };
await Promise.all([
  build({ ...base, entryPoints: ['src/front.js'], outfile: out + 'front.js', format: 'iife' }),
  build({ ...base, entryPoints: ['src/admin.js'], outfile: out + 'admin.js', format: 'iife' }),
  build({ ...base, entryPoints: ['src/customize.js'], outfile: out + 'customize.js', format: 'iife' }),
  build({ ...base, entryPoints: ['src/editor.jsx'], outfile: out + 'editor.js', format: 'iife', jsxFactory: 'el', jsxFragment: 'Fragment' }),
  build({ ...base, entryPoints: ['src/tailwind.js'], outfile: out + 'tailwind.js', format: 'iife', loader: { '.css': 'text' } }),
  build({ ...base, entryPoints: ['src/theme.css'], outfile: out + 'theme.css', target: ['chrome111', 'safari16.4', 'firefox121'] }),
  build({ ...base, entryPoints: ['src/admin.css'], outfile: out + 'admin.css' }),
]);
for (const [file, max] of [['theme.css', 45], ['front.js', 10]]) {
  const kb = fs.statSync(out + file).size / 1024;
  console.log(`${file} ${kb.toFixed(1)} KB (limit ${max})`);
  if (kb > max) { console.error('Too big. See "Fast" in AGENTS.md.'); process.exit(1); }
}
if (process.argv.includes('--zip')) {
  fs.mkdirSync('dist', { recursive: true });
  fs.rmSync('dist/menuswift.zip', { force: true });
  // tar.exe is part of Windows 10 and later and writes correct zip paths.
  execFileSync(process.platform === 'win32' ? 'C:\\Windows\\System32\\tar.exe' : 'bsdtar', ['-a', '-c', '-f', 'dist/menuswift.zip', 'menuswift']);
  console.log(`dist/menuswift.zip ${(fs.statSync('dist/menuswift.zip').size / 1024).toFixed(0)} KB`);
}