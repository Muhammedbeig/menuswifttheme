/* Everything interactive on the public site. No libraries. */
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const plain = (t) => t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f®™©]/g, '');

/* Phone menu */
const burger = $('.msw-burger');
burger?.addEventListener('click', () => {
  const open = burger.getAttribute('aria-expanded') !== 'true';
  burger.setAttribute('aria-expanded', open);
  $('.msw-nav').classList.toggle('open', open);
});
$('.msw-nav')?.addEventListener('click', (e) => {
  if (e.target.closest('a') && burger.getAttribute('aria-expanded') === 'true') burger.click();
});

/* Back to top: shown when the first screen is out of view */
const up = $('.msw-top');
if (up) new IntersectionObserver(([e]) => up.classList.toggle('on', !e.isIntersecting)).observe($('.msw-top-at'));

/* Menus: filter, search and sort */
const menus = $$('.msw-menu').map((el) => {
  const rows = $$('.msw-card,tr[data-p]', el).map((row, i) => ({ row, i, s: row.dataset.s, p: +row.dataset.p, name: $('.msw-name', row).textContent, text: null }));
  const state = { f: '', q: '' };
  const count = $('.msw-count', el);
  const show = () => {
    const words = plain(state.q).split(/\s+/).filter(Boolean);
    let n = 0;
    for (const r of rows) {
      if (words.length && r.text === null) r.text = plain(r.row.textContent);
      const on = (!state.f || r.s === state.f) && words.every((w) => r.text.includes(w));
      r.row.hidden = !on;
      if (on) n++;
    }
    $$('.msw-chip[data-f]', el).forEach((b) => b.setAttribute('aria-pressed', b.dataset.f === state.f));
    $$('.msw-group,tbody', el).forEach((g) => { g.hidden = !$('.msw-card:not([hidden]),tr[data-p]:not([hidden])', g); });
    $('.msw-none', el).hidden = n > 0;
    if (count) count.textContent = count.dataset.t.replace('{x}', n).replace('{y}', rows.length);
    return n;
  };
  el.addEventListener('click', (e) => {
    const b = e.target.closest('.msw-chip[data-f]');
    if (b) { state.f = b.dataset.f; state.q = ''; show(); }
  });
  $('.msw-sort select', el)?.addEventListener('change', (e) => {
    const by = { low: (a, b) => a.p - b.p, high: (a, b) => b.p - a.p, name: (a, b) => a.name.localeCompare(b.name) }[e.target.value] || ((a, b) => a.i - b.i);
    const parent = rows[0].row.parentNode;
    parent.append(...[...rows].sort(by).map((r) => r.row));
  });
  return { el, rows, state, show, main: rows.length };
});
/* Search acts on the biggest menu of the page. */
const main = menus.filter((m) => m.el.checkVisibility?.() ?? true).sort((a, b) => b.main - a.main)[0];
const go = (f, q) => {
  if (!main || (f && !main.rows.some((r) => r.s === f))) return false;
  main.state.f = f; main.state.q = q; main.show();
  main.el.scrollIntoView();
  return true;
};
$$('.msw-search').forEach((form) => {
  form.addEventListener('submit', (e) => { if (go('', form.elements.find.value)) { e.preventDefault(); form.elements.find.blur(); } });
  form.elements.find.addEventListener('input', () => { if (main) { main.state.f = ''; main.state.q = form.elements.find.value; main.show(); } });
});
document.addEventListener('click', (e) => {
  const a = e.target.closest('a[data-find],a[data-section]');
  const own = a?.dataset.section && a.pathname === location.pathname && a.hash && document.getElementById(a.hash.slice(1)); // the category has its own section: a normal jump
  if (a && !own && go(a.dataset.section || '', a.dataset.find || '')) e.preventDefault();
  const b = e.target.closest('[data-more]');
  if (b) details(b);
});
const wanted = new URLSearchParams(location.search).get('find');
if (wanted) { $$('.msw-search input').forEach((i) => { i.value = wanted; }); go('', wanted); }
else if (location.hash.startsWith('#menu-') && !document.getElementById(location.hash.slice(1))) go(decodeURIComponent(location.hash.slice(6)), '');

/* Details popup */
let data;
const pop = $('#msw-pop');
const add = (parent, tag, text, cls) => { const x = document.createElement(tag); if (text) x.textContent = text; if (cls) x.className = cls; parent.append(x); return x; };
function details(button) {
  if (!pop) return;
  data ??= JSON.parse($('#msw-more').textContent);
  const card = button.closest('.msw-card');
  const [rows, ingredients, allergens] = data[button.dataset.more] || [[]];
  const [wN, wI, wA] = JSON.parse(pop.dataset.w);
  const box = $('div', pop);
  box.replaceChildren();
  const img = $('.msw-pic img', card);
  if (img) { const c = img.cloneNode(); c.loading = 'eager'; c.sizes = '480px'; box.append(c); }
  for (const s of ['.msw-name', '.msw-price', '.msw-meta', '.msw-desc', '.msw-sizes']) { const x = $(s, card); if (x) box.append(x.cloneNode(true)); }
  if (rows.length) {
    add(box, 'h3', wN);
    const dl = add(box, 'dl');
    rows.forEach(([k, v]) => { const d = add(dl, 'div'); add(d, 'dt', k); add(d, 'dd', v); });
  }
  if (ingredients) { add(box, 'h3', wI); add(box, 'p', ingredients); }
  if (allergens) { add(box, 'h3', wA); add(box, 'p', allergens); }
  pop.showModal();
  pop.scrollTop = 0;
}
pop?.addEventListener('click', (e) => { if (e.target === pop || e.target.closest('.msw-x')) pop.close(); });
/* Calculators: a meal, or an order for a group */
$$('.msw-calc').forEach((el) => {
  const [sign, after, dot] = JSON.parse(el.dataset.m);
  const num = (n, d = 0) => { const [a, b] = n.toFixed(d).split('.'); return a.replace(/\B(?=(\d{3})+$)/g, dot === ',' ? '.' : ',') + (b ? dot + b : ''); };
  const money = (n) => (after ? num(n, 2) + '\u00A0' + sign : sign + num(n, 2));
  const out = $$('dd', el);
  if (el.dataset.g) {
    const [kinds, extra] = JSON.parse(el.dataset.g);
    const form = $('form', el), f = form.elements;
    const run = () => {
      const guests = Math.min(+f.guests.max, Math.max(+f.guests.min, parseInt(f.guests.value, 10) || 0));
      const packs = [...kinds[f.kind.value]].sort((a, b) => a[1] - b[1]), big = packs.at(-1), use = new Map();
      // The biggest package as often as it is full, then the smallest one that covers the rest.
      const full = Math.floor(guests / big[1]), rest = guests - full * big[1];
      if (full) use.set(big, full);
      if (rest) { const p = packs.find((x) => x[1] >= rest); use.set(p, (use.get(p) || 0) + 1); }
      const all = [...use], food = all.reduce((s, [p, n]) => s + p[2] * n, 0);
      const more = f.add?.checked ? Math.ceil(guests / extra[1]) : 0, total = food + more * (extra[0] || 0);
      const text = [all.map(([p, n]) => (n > 1 ? n + ' × ' : '') + p[0]).join(' + '), money(food)];
      if (extra.length) text.push(more + ' (' + money(more * extra[0]) + ')');
      text.push(money(total), money(total / guests));
      const at = text.length;
      out.forEach((d, i) => {
        const x = i < at ? null : all.map(([p, n]) => [p[i - at + 3] ?? '', n]);
        d.textContent = !x ? text[i] : x.every(([v]) => v !== '' && !isNaN(v)) ? num(x.reduce((s, [v, n]) => s + v * n, 0)) : x[0][0] || '–';
      });
    };
    form.addEventListener('input', run);
    form.addEventListener('submit', (e) => e.preventDefault());
    run();
    return;
  }
  const tray = [], list = $('.msw-calc-sum ul', el), clear = $('[data-clear]', el);
  const run = () => {
    const sum = out.map((_, i) => tray.reduce((s, x) => s + (x.v[i] || 0), 0));
    out.forEach((d, i) => { d.textContent = i ? num(sum[i], sum[i] % 1 ? 1 : 0) + (d.dataset.u ? ' ' + d.dataset.u : '') + (tray.some((x) => x.v[i] === null) ? '+' : '') : money(sum[0]); });
    $$('[data-low],[data-high]', el).forEach((b) => { const n = sum[b.dataset.at]; b.hidden = !tray.length || tray.some((x) => x.v[b.dataset.at] === null) && !b.dataset.high || !(b.dataset.low ? n < +b.dataset.low : n > +b.dataset.high); });
    list.replaceChildren();
    tray.forEach((x, i) => { const li = add(list, 'li', x.name), b = add(li, 'button', '×'); b.type = 'button'; b.dataset.i = i; b.setAttribute('aria-label', list.dataset.x + ': ' + x.name); });
    clear.hidden = !tray.length;
  };
  el.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    if (b.dataset.i) tray.splice(b.dataset.i, 1);
    else if (b === clear) tray.length = 0;
    else if ('c' in b.dataset) {
      $$('.msw-chip[data-c]', el).forEach((x) => x.setAttribute('aria-pressed', x === b));
      $$('.msw-calc-items li', el).forEach((x) => { x.hidden = !!b.dataset.c && x.dataset.c !== b.dataset.c; });
    } else { const li = b.closest('li'); tray.push({ name: $('strong', li).textContent, v: JSON.parse(li.dataset.v) }); }
    run();
  });
  run();
});
