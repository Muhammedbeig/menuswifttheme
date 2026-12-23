/* Runs only in the WordPress editor: turns the Tailwind classes of one page into finished CSS. */
import { compile } from 'tailwindcss';
import themeCss from 'tailwindcss/theme.css';
import utilitiesCss from 'tailwindcss/utilities.css';

/* Theme colours as Tailwind names, plus the names used by Google Stitch designs. */
const names = {
  primary: 'primary', 'on-primary': 'on-primary', 'primary-container': 'primary', 'on-primary-container': 'on-primary',
  secondary: 'accent', 'on-secondary': 'on-accent', 'secondary-container': 'soft', 'on-secondary-container': 'text',
  accent: 'accent', tertiary: 'accent', 'on-tertiary': 'on-accent', 'tertiary-container': 'soft', 'on-tertiary-container': 'text',
  background: 'bg', 'on-background': 'text', page: 'bg', surface: 'bg', 'surface-bright': 'bg', 'surface-dim': 'soft', card: 'card', soft: 'soft', dark: 'dark', 'on-dark': 'on-dark',
  'surface-container-lowest': 'card', 'surface-container-low': 'soft', 'surface-container': 'soft', 'surface-container-high': 'soft', 'surface-container-highest': 'soft',
  'on-surface': 'text', ink: 'text', 'on-surface-variant': 'muted', 'surface-variant': 'soft', muted: 'muted', outline: 'muted', 'outline-variant': 'border', line: 'border',
  'inverse-surface': 'dark', 'inverse-on-surface': 'on-dark',
};
let vars = '--font-sans:var(--msw-font);--font-body:var(--msw-font);--font-display:var(--msw-head);--font-headline:var(--msw-head);--font-title:var(--msw-head);--font-label:var(--msw-font);--font-mono:var(--msw-num);';
for (const n in names) vars += `--color-${n}:var(--msw-${names[n]});--color-light-${n}:var(--msw-${names[n]});`;

const source = `@import "theme"; @theme inline{${vars}} @import "utilities" important;`;

export async function buildCss(html) {
  // Only real class fields: class="…" in HTML and "className":"…" in block settings. Never words from the text.
  const found = new Set();
  const read = (list) => list.split(/\s+/).forEach((c) => c && found.add(c));
  for (const m of html.matchAll(/\bclass\s*=\s*(?:"([^"]*)"|'([^']*)')/g)) read((m[1] ?? m[2]).replace(/&gt;/g, '>').replace(/&lt;/g, '<').replace(/&quot;/g, '"').replace(/&amp;/g, '&'));
  for (const m of html.matchAll(/"className":("(?:[^"\\]|\\.)*")/g)) read(JSON.parse(m[1]));
  const compiler = await compile(source, {
    loadStylesheet: async (id, base) => ({ path: id, base, content: id === 'theme' ? themeCss : utilitiesCss }),
  });
  const css = compiler.build([...found].filter((c) => /^[-!@\[a-z*]/i.test(c) && c.length < 120));
  return /\{[^{}]*:[^{}]*\}/.test(css.replace(/@layer theme[\s\S]*?\n\}/, '')) ? css : '';
}
window.mswTailwind = buildCss;