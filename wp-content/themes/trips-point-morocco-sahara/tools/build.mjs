#!/usr/bin/env node
/**
 * Build theme styles and frontend JS. Run `npm ci` then `node tools/build.mjs`
 * (or `npm run build`) from the theme folder.
 *
 *   assets/src/css/0*.css  ->  assets/dist/main.min.css   (every page)
 *   assets/src/css/tour.css -> assets/dist/tour.min.css   (single tours)
 *   assets/src/css/admin.css -> assets/dist/admin.min.css (wp-admin)
 *   tokens + editor styles ->  assets/dist/editor.min.css (block editor)
 *
 * `--watch` rebuilds when a source file changes.
 */
import { minify_sync } from 'terser';
import { readFileSync, writeFileSync, readdirSync, mkdirSync, watch } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const src = join(root, 'assets/src/css');
const out = join(root, 'assets/dist');

const read = (f) => readFileSync(join(src, f), 'utf8');

/**
 * Conservative CSS minifier: strips comments and redundant whitespace but
 * never touches the inside of strings or url() values.
 */
function minify(css) {
  const keep = [];
  // One left-to-right pass, so a quote inside a comment ("the page's") cannot start a
  // string, and "/*" inside a string cannot start a comment.
  css = css.replace(/\/\*[\s\S]*?\*\/|("(?:[^"\\]|\\.)*"|'(?:[^'\\]|\\.)*'|url\([^)]*\))/g, (m, kept) => {
    if (!kept) return ' ';
    keep.push(kept);
    return `\u0000${keep.length - 1}\u0000`;
  });
  css = css
    .replace(/\s+/g, ' ')
    // Never remove the space *before* ":" — it is a descendant combinator in
    // selectors such as ".a :is(h2)".
    .replace(/\s*([{};,>~])\s*/g, '$1')
    .replace(/:\s+/g, ':')
    .replace(/;}/g, '}')
    .replace(/\s*!important/g, '!important')
    .trim();
  // Restore spaces that are significant: "and (" in media queries, and
  // descendant combinators after ":is(...)" etc. are already preserved.
  css = css.replace(/\)and\(/g, ') and (');
  return css.replace(/\u0000(\d+)\u0000/g, (_, i) => keep[Number(i)]);
}

const banner = '/*! Trips Point theme | built by tools/build.mjs from assets/src/css; edit the sources, not this file. */\n';

function build() {
  mkdirSync(out, { recursive: true });
  const app = readFileSync(join(root, 'assets/js/app.js'), 'utf8');
  writeFileSync(join(out, 'app.min.js'), minify_sync(app, { compress: false }).code + '\n');
  const parts = readdirSync(src).filter((f) => /^\d\d-.*\.css$/.test(f)).sort();
  const bundles = {
    'main.min.css': parts,
    // Preserve the cascade of main followed by catalog on the homepage.
    'home.min.css': [...parts.filter((f) => f !== '12-travel-guide.css'), 'catalog.css'],
    'tour.min.css': ['tour.css'],
    'catalog.min.css': ['catalog.css'],
    'admin.min.css': ['admin.css'],
    'editor.min.css': ['01-tokens.css', 'editor.css', '11-article-blocks.css', '13-home-blocks.css', '14-page-header-block.css'],
  };
  for (const [name, files] of Object.entries(bundles)) {
    const css = minify(files.map(read).join('\n'));
    writeFileSync(join(out, name), banner + css + '\n');
    console.log(`${name.padEnd(16)} ${(Buffer.byteLength(css) / 1024).toFixed(1)} KB  (${files.join(', ')})`);
  }
}

build();

if (process.argv.includes('--watch')) {
  console.log('Watching assets/src/css and assets/js/app.js …');
  let t;
  const rebuild = () => {
    clearTimeout(t);
    t = setTimeout(() => {
      try {
        build();
      } catch (e) {
        console.error(e.message);
      }
    }, 80);
  };
  watch(src, rebuild);
  watch(join(root, 'assets/js/app.js'), rebuild);
}
