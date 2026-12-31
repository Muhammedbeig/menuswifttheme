/* Tests the AI connection on a LOCAL test WordPress that logs you in by itself (WordPress Playground, see AGENTS.md).
   node tests/ai.mjs http://127.0.0.1:9410 [--keep]    --keep prints the key and leaves the sample site waiting */
import fs from 'node:fs';
const site = (process.argv[2] || 'http://127.0.0.1:9410').replace(/\/$/, '');
if (!/^http:\/\/(127\.0\.0\.1|localhost)/.test(site)) throw new Error('Only for a local test site.');
const jar = {};
const web = async (path, opt = {}) => {
  let url = path.startsWith('http') ? path : site + path;
  for (let i = 0; i < 8; i++) {
    const r = await fetch(url, { ...opt, redirect: 'manual', headers: { ...opt.headers, cookie: Object.entries(jar).map(([k, v]) => `${k}=${v}`).join('; ') } });
    for (const c of r.headers.getSetCookie()) { const [k, ...v] = c.split(';')[0].split('='); jar[k] = v.join('='); }
    if (r.status < 300 || r.status > 399) return { status: r.status, text: await r.text() };
    url = new URL(r.headers.get('location'), url).href;
    opt = {};
  }
  throw new Error('Too many redirects');
};
// Playground logs in every visitor by itself. This cookie makes us a normal visitor.
const visit = (url, opt = {}) => fetch(url, { ...opt, headers: { cookie: 'playground_auto_login_already_happened=1', ...opt.headers } });
let failed = 0;
const ok = (name, good, info = '') => { console.log((good ? 'ok   ' : 'FAIL ') + name + (good ? '' : ' → ' + String(info).slice(0, 600))); failed += good ? 0 : 1; };
const press = async (action, id = 0) => {
  const page = (await web('/wp-admin/admin.php?page=msw-ai')).text;
  const nonce = page.match(/name="_wpnonce" value="(\w+)"/)[1];
  return web('/wp-admin/admin-post.php', { method: 'POST', body: new URLSearchParams({ action: 'msw_ai', do: action, id, _wpnonce: nonce }) });
};
const mcpUrl = site + '/wp-json/menuswift/v1/mcp';
let key = 'msw_wrong', n = 0;
const raw = (body, headers = { 'X-MenuSwift-Key': key }) => visit(mcpUrl, { method: 'POST', headers: { 'content-type': 'application/json', accept: 'application/json, text/event-stream', ...headers }, body: typeof body === 'string' ? body : JSON.stringify(body) });
const read = (j) => {
  const text = j.result?.content?.[0]?.text ?? JSON.stringify(j);
  let data = text; try { data = JSON.parse(text); } catch {}
  return { bad: !!j.result?.isError || !!j.error, text, data };
};
const call = ([name, args = {}]) => ({ jsonrpc: '2.0', id: ++n, method: 'tools/call', params: { name, arguments: args } });
const tool = async (name, args) => read(await (await raw(call([name, args]))).json());
const many = async (list) => (await (await raw(list.map(call))).json()).map(read); // Many calls in one request: much faster.

await web('/wp-admin/');
await press('off');
ok('refused while off', (await raw({ jsonrpc: '2.0', id: 1, method: 'ping' })).status === 401);
const screen = (await press('on')).text;
key = screen.match(/msw_[A-Za-z0-9]{40}/)?.[0];
ok('key shown after Turn on', key, screen.slice(0, 300));
ok('refused without key', (await raw({ jsonrpc: '2.0', id: 1, method: 'ping' }, {})).status === 401);
ok('refused with wrong key', (await raw({ jsonrpc: '2.0', id: 1, method: 'ping' }, { 'X-MenuSwift-Key': 'msw_' + 'a'.repeat(40) })).status === 401);
ok('Bearer works too', (await raw({ jsonrpc: '2.0', id: 1, method: 'ping' }, { Authorization: 'Bearer ' + key })).status === 200);
ok('key opens nothing else', [401, 403].includes((await visit(site + '/wp-json/wp/v2/settings', { headers: { 'X-MenuSwift-Key': key } })).status));
const init = await (await raw({ jsonrpc: '2.0', id: 1, method: 'initialize', params: { protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 'test', version: '1' } } })).json();
ok('initialize', init.result?.protocolVersion === '2025-06-18' && init.result.instructions, JSON.stringify(init));
ok('notice gets 202', (await raw({ jsonrpc: '2.0', method: 'notifications/initialized' })).status === 202);
ok('GET gives 405', (await visit(mcpUrl, { headers: { 'X-MenuSwift-Key': key } })).status === 405);
ok('broken JSON gives 400', (await raw('{oops')).status === 400);
const tools = (await (await raw({ jsonrpc: '2.0', id: 1, method: 'tools/list' })).json()).result.tools;
ok('tools listed: ' + tools.length, tools.length > 15 && tools.every((t) => t.inputSchema.type === 'object' && !Array.isArray(t.inputSchema.properties)));
ok('resources', (await (await raw({ jsonrpc: '2.0', id: 1, method: 'resources/read', params: { uri: 'menuswift://guide.md' } })).json()).result?.contents[0].text.includes('Rules'));
const start = await tool('start_here');
ok('start_here', start.text.includes('Way of working') && start.text.includes('"hero"'), start.text);

// Every layout must survive reading and writing.
const names = Object.keys((await tool('list_layouts')).data).filter((x) => x !== 'sample-site');
(await many(names.map((name) => ['list_layouts', { name }]))).forEach((l, i) => ok('layout ' + names[i], !l.bad && l.data.blocks.length && !l.text.includes('"other"'), l.text));

const sample = JSON.parse(fs.readFileSync(new URL('../menuswift/ai/sample-site.json', import.meta.url)));
const pages = {};
for (const c of sample.calls) {
  const r = await tool(c.tool, c.with);
  ok('sample ' + c.tool + (c.with.title ? ' ' + c.with.title : ''), !r.bad && !(r.data.notes || []).some((x) => /not saved|not used/i.test(x)), r.text);
  if (c.tool === 'save_page') {
    pages[c.with.title] = r.data;
    const g = await tool('get_page', { page: r.data.page });
    ok('  reads back without loss', !g.text.includes('"other"'), g.text);
  }
}
const home = pages.Home, menu = pages['Full menu'];
const look = await visit(home.preview);
const html = await look.text();
ok('preview without login', look.status === 200 && html.includes('Harbour Kitchen menu and prices'), html.slice(0, 200));
ok('live prices in text', html.includes('costs £11.50, a large one £14.00') && html.includes('lemonade costs £2.60'), html.match(/regular portion[^<]*/i));
ok('preview is not indexed', (look.headers.get('x-robots-tag') || '').includes('noindex'));
ok('draft hidden without preview key', (await visit(site + '/?page_id=' + home.page)).status === 404);
ok('preview key fits one page only', (await visit(home.preview.replace('page_id=' + home.page, 'page_id=' + menu.page))).status === 404);

// Refusals.
const wrong = [];
const no = (name, args, word) => wrong.push([name, { title: 'Bad ' + wrong.length, ...args }, word]);
const inSection = (...blocks) => ({ blocks: [{ type: 'section', blocks }] });
no('html block', inSection({ type: 'html', html: '<div>x</div>' }), 'Custom code');
no('raw block', inSection({ type: 'other', keep: 'abcdef123456' }), 'already on this page');
no('html in text', inSection({ type: 'text', text: '<div class="x">hi</div>' }), 'may only contain');
no('script in text', inSection({ type: 'text', text: 'a<script>alert(1)</script>' }), 'may only contain');
no('hidden block in text', inSection({ type: 'text', text: 'a<!-- wp:html --><b>x</b><!-- /wp:html -->' }), 'may only contain');
no('typed dish price', inSection({ type: 'text', text: 'Cod and Chips costs £11.50.' }), '{price: Cod and Chips}');
no('price table by hand', inSection({ type: 'table', rows: [['A', '£1.00'], ['B', '£2.00']] }), 'view table');
no('unknown dish', inSection({ type: 'menu', source: 'items', dishes: ['Unicorn'] }), 'no dish called');
no('unknown live price', inSection({ type: 'text', text: 'Costs {price: Unicorn}.' }), 'No dish and price');
no('unknown field', inSection({ type: 'heading', text: 'x', style: 'color:red' }), 'no field');
no('two main headings', inSection({ type: 'heading', level: 1, text: 'a' }, { type: 'heading', level: 1, text: 'b' }), 'main headings');
no('double address', { title: 'Full menu', ...inSection({ type: 'text', text: 'x' }) }, 'already has the address');
no('script link', inSection({ type: 'buttons', buttons: [{ text: 'x', link: 'javascript:alert(1)' }] }), 'cannot be used');
(await many(wrong.map((x) => ['save_page', x[1]]))).forEach((r, i) => ok('refuses ' + wrong[i][0], r.bad && r.text.includes(wrong[i][2]), r.text));
const nice = await tool('save_page', { title: 'Boxes', blocks: [{ type: 'section', anchor: 'deals', blocks: [{ type: 'text', text: 'Red text', color: 'primary' }, { type: 'text', text: 'Is the 4 for £4 deal back? Ask for Cod and Chips.' }, { type: 'columns', columns: [{ box: 'white', blocks: [{ type: 'text', text: 'A' }] }, { box: 'strong', blocks: [{ type: 'text', text: 'B' }] }] }] }] });
const boxes = await (await visit(nice.data.preview)).text();
ok('boxes, anchor and deal name', !nice.bad && boxes.includes('id="deals"') && boxes.includes('is-style-msw-strong') && !(await tool('get_page', { page: nice.data.page })).text.includes('"other"'), nice.text);
const calc = await tool('save_page', { title: 'Calculators', blocks: [{ type: 'section', blocks: [{ type: 'calc', highFact: 'Protein', highLimit: 20, highText: 'Much protein' }, { type: 'group', packages: ['Fish | Small box | 10 | 99.50 | 1', 'Fish | Big box | 25 | 220 | 2'], extras: 'Trays', addName: 'Drinks', addPrice: '8.99' }] }] });
const calcs = await (await visit(calc.data.preview)).text();
ok('calculators', !calc.bad && calcs.includes('msw-calc-items') && calcs.includes('msw-groupcalc') && !(await tool('get_page', { page: calc.data.page })).text.includes('"other"'), calc.text);
ok('refuses a broken package', (await tool('save_page', { title: 'Bad package', ...inSection({ type: 'group', packages: ['Fish | Box'] }) })).text.includes('must look like'));
ok('refuses ad code', (await tool('set_site', { settings: { ad_head: '<script>1</script>' } })).text.includes('only be pasted by the owner'));
const fee = await tool('save_page', { title: 'Fee', only_check: true, ...inSection({ type: 'text', text: 'Delivery costs £2.50.' }) });
ok('delivery fee is only a tip', !fee.bad && fee.data.tips.length === 1, fee.text);

// Photo upload.
const up = (await tool('get_upload_address')).data.address;
const send = async (file, name, address = up) => { const f = new FormData(); f.append('photo[]', new Blob([file]), name); f.append('about[]', 'Test photo'); const r = await visit(address, { method: 'POST', body: f }); return { status: r.status, j: await r.json() }; };
const pic = await send(fs.readFileSync(new URL('../menuswift/assets/demo/burger.webp', import.meta.url)), 'test-photo.webp');
ok('photo upload', pic.j.photos?.[0].photo > 0, JSON.stringify(pic));
ok('no program files', (await send('<?php echo 1;', 'x.php')).j.photos?.[0].problem);
ok('no fake photos', (await send('<?php echo 1;', 'x.jpg')).j.photos?.[0].problem);
ok('upload needs a ticket', (await send('x', 'x.jpg', up.replace(/ticket=\w+/, 'ticket=nope'))).status === 401);
const d = await tool('save_dishes', { dishes: [{ name: 'Grilled Salmon', category: 'Fish', price: '£14.20', photo: pic.j.photos?.[0].photo }, { name: 'X', colour: 'red' }] });
const salmon = (await tool('list_dishes', { search: 'salmon' })).data;
ok('price change keeps the rest', salmon.total === 1 && salmon.dishes[0].price === '14.20' && salmon.dishes[0].calories === '540' && salmon.dishes[0].photo, JSON.stringify(salmon));
ok('unknown dish field is reported', d.text.includes('unknown field colour'), d.text);

if (process.argv.includes('--keep')) { fs.writeFileSync(process.argv.at(-1), key); console.log('Key saved.'); process.exitCode = failed ? 1 : 0; } else {

// The owner says yes, then the AI changes a live page.
await press('live_all');
const front = async () => (await (await visit(site + '/')).text());
let f = await front();
ok('homepage is live', f.includes('Harbour Kitchen menu and prices') && f.includes('£14.20'));
ok('links are live', /msw-links[\s\S]*Full menu/.test(f));
const g = (await tool('get_page', { page: 'Home' })).data;
g.blocks[0].blocks[1].text = 'A better heading';
const v = await tool('save_page', { page: g.page, blocks: g.blocks });
ok('change is saved as a waiting version', !v.bad && v.data.page === g.page && !(await front()).includes('A better heading'), v.text);
ok('waiting version can be previewed', (await (await visit(v.data.preview)).text()).includes('A better heading'));
ok('AI reads the waiting version', (await tool('get_page', { page: 'Home' })).text.includes('A better heading'));
const wait = (await tool('get_site')).data.pages.find((p) => p.new_version_of === g.page);
await press('live', wait.id);
f = await front();
ok('change is live after Put live', f.includes('A better heading'));
ok('no copy is left', !(await tool('get_site')).data.pages.some((p) => p.new_version_of));
ok('check_pages is clean', !(await tool('check_pages')).data.pages.some((p) => ['Home', 'Full menu'].includes(p.title) && p.editable === 'no'));
await press('look');
ok('look can be undone', (await tool('get_site')).data.design.design === 'drive-in');
await press('off');
ok('key is dead after Turn off', (await raw({ jsonrpc: '2.0', id: 1, method: 'ping' })).status === 401);
console.log(failed ? `${failed} failed` : 'All passed');
process.exitCode = failed ? 1 : 0;
}
