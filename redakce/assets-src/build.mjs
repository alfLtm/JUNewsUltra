import { build } from 'esbuild';
import { copyFileSync } from 'node:fs';

await build({ entryPoints: ['admin.js'], bundle: true, minify: true, format: 'iife', legalComments: 'eof', outfile: '../public/assets/vendor/admin.js' });
copyFileSync('node_modules/@tabler/core/dist/css/tabler.min.css', '../public/assets/vendor/tabler.min.css');
