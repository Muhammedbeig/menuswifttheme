/* Admin screens: repeating rows, photo picker, price list and import. */
const $ = (s, el = document) => el.querySelector(s);
const post = async (action, data) => {
  const body = new FormData();
  body.append('action', action);
  body.append('nonce', window.mswAdmin.nonce);
  for (const k in data) body.append(k, data[k]);
  const r = await fetch(window.ajaxurl, { method: 'POST', body, credentials: 'same-origin' });
  const j = await r.json().catch(() => null);
  if (!j || !j.success) throw new Error(j?.data || 'The website did not answer. Please try again.');
  return j.data;
};

document.addEventListener('click', (e) => {
  const t = e.target;
  if (t.matches('.msw-add')) {
    const tpl = $('template', t.parentNode);
    const row = tpl.content.cloneNode(true);
    const id = 'n' + Date.now();
    row.querySelectorAll('input').forEach((i) => { i.name = i.name.replace('__i__', id); });
    t.parentNode.insertBefore(row, tpl);
    tpl.previousElementSibling.querySelector('input').focus();
  }
  if (t.matches('.msw-del')) t.closest('.msw-row').remove();
  if (t.matches('[data-copy]')) {
    const box = $(t.dataset.copy);
    box.select();
    (navigator.clipboard ? navigator.clipboard.writeText(box.value) : Promise.reject()).catch(() => document.execCommand('copy')).then(() => { t.textContent = 'Copied'; setTimeout(() => { t.textContent = 'Copy'; }, 2000); });
  }
  const pick = t.closest('.msw-pick');
  if (pick && t.matches('.button')) {
    const frame = window.wp.media({ title: 'Choose photo', multiple: false, library: { type: 'image' } });
    frame.on('select', () => {
      const a = frame.state().get('selection').first().toJSON();
      $('input', pick).value = a.id;
      const img = new Image();
      img.src = (a.sizes?.thumbnail || a).url;
      $('.msw-pick-img', pick).replaceChildren(img);
    });
    frame.open();
  }
  if (pick && t.matches('.msw-pick-x')) { $('input', pick).value = 0; $('.msw-pick-img', pick).replaceChildren(); }
});

/* Price list: only changed rows are sent. */
const table = $('.msw-prices');
if (table) {
  const changed = new Set();
  const button = $('#msw-save');
  const status = $('#msw-status');
  table.addEventListener('input', (e) => {
    const tr = e.target.closest('tr');
    tr.classList.add('changed');
    changed.add(tr);
    button.disabled = false;
    status.textContent = `${changed.size} changed, not saved yet`;
  });
  $('#msw-find').addEventListener('input', (e) => {
    const q = e.target.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach((tr) => { tr.hidden = !tr.dataset.name.includes(q); });
  });
  button.addEventListener('click', async () => {
    button.disabled = true;
    status.textContent = 'Saving…';
    const rows = [...changed];
    try {
      for (let i = 0; i < rows.length; i += 50) {
        const part = rows.slice(i, i + 50);
        await post('msw_prices', { rows: JSON.stringify(part.map((tr) => ({ id: +tr.dataset.id, price: $('[data-k=price]', tr).value, cal: $('[data-k=cal]', tr).value, badge: $('[data-k=badge]', tr).value, sizes: [...tr.querySelectorAll('[data-z]')].map((x) => x.value) }))) });
        part.forEach((tr) => { tr.classList.remove('changed'); changed.delete(tr); });
      }
      status.textContent = 'Saved. Your website shows the new prices.';
    } catch (err) { button.disabled = false; status.textContent = 'Not saved: ' + err.message; }
  });
  window.addEventListener('beforeunload', (e) => { if (changed.size) e.preventDefault(); });
}

/* Import a spreadsheet saved as CSV. */
function readCsv(text) {
  text = text.replace(/^\uFEFF/, '');
  const first = text.split(/\r?\n/, 1)[0];
  const sep = [',', ';', '\t'].sort((a, b) => first.split(b).length - first.split(a).length)[0];
  const rows = [[]];
  let cell = '', quoted = false;
  for (let i = 0; i < text.length; i++) {
    const c = text[i];
    if (quoted) { if (c === '"' && text[i + 1] === '"') { cell += '"'; i++; } else if (c === '"') quoted = false; else cell += c; }
    else if (c === '"') quoted = true;
    else if (c === sep) { rows.at(-1).push(cell); cell = ''; }
    else if (c === '\n') { rows.at(-1).push(cell); cell = ''; rows.push([]); }
    else if (c !== '\r') cell += c;
  }
  rows.at(-1).push(cell);
  const head = rows.shift().map((h) => h.trim().toLowerCase());
  return rows.filter((r) => r.some((x) => x.trim())).map((r) => Object.fromEntries(head.map((h, i) => [h, (r[i] || '').trim()])));
}
$('#msw-import')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const log = $('#msw-log');
  const button = $('button', e.target);
  const file = $('input[type=file]', e.target).files[0];
  if (!file) return;
  const rows = readCsv(await file.text());
  if (!rows.length || !('name' in rows[0])) { log.textContent = 'This file has no column called "name". Download the example file to see how it should look.'; return; }
  button.disabled = true;
  let done = 0, errors = '';
  try {
    // The server works for a few seconds per request and says how far it came.
    for (let i = 0; i < rows.length;) {
      const r = await post('msw_import', { rows: JSON.stringify(rows.slice(i, i + 40)), start: i });
      i += r.read;
      done += r.done;
      if (r.notes.length) errors += r.notes.join('\n') + '\n';
      log.textContent = `${done} of ${rows.length} items imported\n${errors}`;
    }
    log.textContent = `Finished: ${done} of ${rows.length} items imported.\n${errors}`;
  } catch (err) { log.textContent = `Stopped after ${done} items: ${err.message}\nImport the same file again to continue. Items that exist are updated, not doubled.`; }
  button.disabled = false;
});