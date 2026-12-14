#!/usr/bin/env node
/** Run `php -l` on every theme PHP file. Exits non-zero on the first error. */
import { readdirSync, statSync } from 'node:fs';
import { join, dirname, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { execFileSync } from 'node:child_process';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const skip = new Set(['node_modules', '.git', 'vendor']);
const files = [];
(function walk(dir) {
  for (const name of readdirSync(dir)) {
    if (skip.has(name)) continue;
    const p = join(dir, name);
    if (statSync(p).isDirectory()) walk(p);
    else if (p.endsWith('.php')) files.push(p);
  }
})(root);

let failed = 0;
for (const f of files) {
  try {
    execFileSync('php', ['-l', f], { stdio: 'pipe' });
  } catch (e) {
    failed++;
    console.error(String(e.stdout || e.message).trim());
  }
}
console.log(`${files.length - failed}/${files.length} PHP files OK`);
process.exit(failed ? 1 : 0);
