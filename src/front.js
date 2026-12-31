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