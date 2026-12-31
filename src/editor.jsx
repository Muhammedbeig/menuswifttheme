/* The menu blocks in the page editor. */
const { registerBlockType } = wp.blocks;
const { InspectorControls, useBlockProps, useInnerBlocksProps, MediaUpload, MediaUploadCheck, store: editorStore } = wp.blockEditor;
const { PanelBody, SelectControl, ToggleControl, RangeControl, TextControl, TextareaControl, Button, FormTokenField, Disabled, ExternalLink } = wp.components;
const { useSelect } = wp.data;
const { addFilter } = wp.hooks;
const ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;
const el = wp.element.createElement;
const Fragment = wp.element.Fragment;
const { items, sections, look, itemsUrl, adsUrl, tailwind } = window.mswEditor;

const TONES = [['page', 'Same as page'], ['soft', 'Soft'], ['card', 'White'], ['brand', 'Main colour'], ['accent', 'Second colour'], ['dark', 'Dark']];
const opts = (list) => list.map(([value, label]) => ({ value, label }));
const Pick = ({ a, set, k, label, list, help }) => <SelectControl __next40pxDefaultSize __nextHasNoMarginBottom label={label} help={help} value={String(a[k])} options={opts(list)} onChange={(v) => set({ [k]: typeof a[k] === 'number' ? Number(v) : v })} />;
const Yes = ({ a, set, k, label }) => <ToggleControl __nextHasNoMarginBottom label={label} checked={!!a[k]} onChange={(v) => set({ [k]: v })} />;
const Num = ({ a, set, k, label, min, max }) => <RangeControl __next40pxDefaultSize __nextHasNoMarginBottom label={label} value={a[k]} min={min} max={max} onChange={(v) => set({ [k]: v })} />;
const Text = ({ a, set, k, label, help }) => <TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={label} help={help} value={a[k]} onChange={(v) => set({ [k]: v })} />;

/* Choose by typing names; numbers are stored. */
const Names = ({ a, set, k, label, list }) => {
  const seen = {};
  const named = list.map((x) => { const n = seen[x.name] ? `${x.name} (${x.id})` : x.name; seen[x.name] = 1; return { ...x, n }; });
  return <FormTokenField __next40pxDefaultSize __nextHasNoMarginBottom label={label} value={a[k].map((id) => named.find((x) => x.id === id)?.n).filter(Boolean)} suggestions={named.map((x) => x.n)} __experimentalExpandOnFocus __experimentalValidateInput={(v) => named.some((x) => x.n === v)} onChange={(v) => set({ [k]: v.map((n) => named.find((x) => x.n === n)?.id).filter(Boolean) })} />;
};
const Settings = ({ title = 'Settings', children }) => <InspectorControls><PanelBody title={title}><div style={{ display: 'grid', gap: 16 }}>{children}</div></PanelBody></InspectorControls>;
const Preview = ({ name, a }) => <div {...useBlockProps({ className: look })}><Disabled><ServerSideRender block={name} attributes={a} skipBlockSupportAttributes /></Disabled></div>;
const Saved = () => <wp.blockEditor.InnerBlocks.Content />;

registerBlockType('msw/section', {
  edit({ attributes: a, setAttributes: set }) {
    const props = useBlockProps({ className: `msw-section msw-s-${a.space} msw-t-${a.tone} ${look}` });
    const inner = useInnerBlocksProps({ className: 'msw-in' + (a.narrow ? ' msw-narrow' : '') }, { template: [['core/heading', { level: 2, placeholder: 'Heading' }], ['core/paragraph', { placeholder: 'Text' }]] });
    return <Fragment><Settings>
      <Pick a={a} set={set} k="tone" label="Background" list={TONES} />
      <Pick a={a} set={set} k="space" label="Space above and below" list={[['normal', 'Normal'], ['small', 'Small']]} />
      <Yes a={a} set={set} k="narrow" label="Narrow (easier to read long text)" />
    </Settings><section {...props}><div {...inner} /></section></Fragment>;
  },
  save: Saved,
});

registerBlockType('msw/hero', {
  edit({ attributes: a, setAttributes: set }) {
    const item = items.find((x) => x.id === a.item);
    const media = useSelect((s) => (a.imageId ? s('core').getEntityRecord('postType', 'attachment', a.imageId, { context: 'view' }) : null), [a.imageId]);
    const url = media?.source_url || a.imageUrl;
    const side = a.layout === 'split';
    const props = useBlockProps({ className: `msw-hero msw-h-${a.layout} msw-t-${a.tone} ${look}` });
    const inner = useInnerBlocksProps({ className: 'msw-hero-main' }, { template: [['msw/updated'], ['core/heading', { level: 1, placeholder: 'Main heading, for example: Burger menu with prices' }], ['core/paragraph', { placeholder: 'One or two sentences about this page' }], ['msw/search']] });
    const open = ({ open: o }) => <Button variant="secondary" onClick={o}>{url ? 'Change photo' : 'Choose photo'}</Button>;
    return <Fragment><Settings>
      <Pick a={a} set={set} k="layout" label="Layout" list={[['split', 'Text left, photo right'], ['center', 'Centered text'], ['card', 'Text in a box'], ['plain', 'Only text, full width']]} />
      <Pick a={a} set={set} k="tone" label="Background" list={TONES} />
      {side && <Fragment>
        <MediaUploadCheck><MediaUpload allowedTypes={['image']} value={a.imageId} onSelect={(m) => set({ imageId: m.id, imageUrl: '' })} render={open} /></MediaUploadCheck>
        {url && <Button isDestructive variant="link" onClick={() => set({ imageId: 0, imageUrl: '' })}>Remove photo</Button>}
        <Pick a={a} set={set} k="item" label="Menu item under the photo" help="Its price stays up to date by itself." list={[['0', 'None'], ...items.map((x) => [String(x.id), x.name])]} />
        <Text a={a} set={set} k="badge" label="Badge on the photo" />
      </Fragment>}
    </Settings>
    <section {...props}><div className="msw-in"><div {...inner} />{side && <div className="msw-hero-side">
      {url ? <div className="msw-hero-pic"><img src={url} alt="" />{a.badge && <span className="msw-badge">{a.badge}</span>}</div>
        : <div className="msw-ad msw-ad-empty">{item ? 'The photo of this menu item is shown here.' : 'Choose a photo on the right.'}</div>}
      {item && <div className="msw-hero-cap"><p><strong>{item.name}</strong><small>{item.meta}</small></p><b className="msw-price">{item.price}</b></div>}
    </div>}</div></section></Fragment>;
  },
  save: Saved,
});

registerBlockType('msw/faq', {
  edit({ attributes: a, setAttributes: set }) {
    const props = useBlockProps({ className: `msw-faq msw-cols-${a.columns}` });
    const inner = useInnerBlocksProps(props, { allowedBlocks: ['core/details'], template: [1, 2].map(() => ['core/details', { showContent: true }, [['core/paragraph', { placeholder: 'Answer' }]]]) });
    return <Fragment><Settings><Pick a={a} set={set} k="columns" label="Columns on computers" list={[['1', '1'], ['2', '2']]} /></Settings><div {...inner} /></Fragment>;
  },
  save: Saved,
});

const simple = (name, Controls) => registerBlockType(name, { edit: ({ attributes, setAttributes }) => <Fragment><Controls a={attributes} set={setAttributes} /><Preview name={name} a={attributes} /></Fragment>, save: () => null });

simple('msw/menu', ({ a, set }) => <Fragment>
  <Settings title="What to show">
    <Pick a={a} set={set} k="source" label="Items" list={[['all', 'All items'], ['sections', 'Chosen categories'], ['items', 'Chosen items']]} />
    {a.source === 'sections' && <Names a={a} set={set} k="sections" label="Categories" list={sections} />}
    {a.source === 'items' && <Names a={a} set={set} k="ids" label="Items" list={items} />}
    <TextControl __next40pxDefaultSize __nextHasNoMarginBottom type="number" min="0" label="Highest number of items (0 = all)" value={a.limit} onChange={(v) => set({ limit: Math.max(0, parseInt(v, 10) || 0) })} />
    <ExternalLink href={itemsUrl}>Change prices, photos and names</ExternalLink>
  </Settings>
  <Settings title="Look">
    <Pick a={a} set={set} k="view" label="Show as" list={[['cards', 'Cards'], ['list', 'Compact list'], ['table', 'Price table']]} />
    {a.view !== 'table' && <Num a={a} set={set} k="columns" label="Columns on computers" min={1} max={5} />}
    <Yes a={a} set={set} k="group" label="Heading for each category" />
    {a.view === 'table' && !a.group && <Yes a={a} set={set} k="titles" label="Title row for each category" />}
    <Yes a={a} set={set} k="filters" label="Category buttons" />
    {!a.group && !(a.titles && a.view === 'table') && <Yes a={a} set={set} k="sort" label="Sort menu" />}
    <Yes a={a} set={set} k="count" label="Number of items" />
    {a.view !== 'table' && <Yes a={a} set={set} k="photos" label="Photos" />}
    <Yes a={a} set={set} k="desc" label="Descriptions" />
    <Yes a={a} set={set} k="sizes" label="Sizes and combos" />
    {a.view !== 'table' && <Yes a={a} set={set} k="ads" label="Ads between cards" />}
  </Settings>
</Fragment>);

simple('msw/categories', ({ a, set }) => <Settings>
  <Pick a={a} set={set} k="look" label="Look" list={[['icon', 'Icon'], ['photo', 'Photo'], ['tabs', 'Simple tabs, only names']]} />
  <Num a={a} set={set} k="columns" label="Columns on computers" min={2} max={6} />
  <Names a={a} set={set} k="sections" label="Only these categories (empty = all)" list={sections} />
  <Yes a={a} set={set} k="price" label="Lowest price" />
  <Yes a={a} set={set} k="text" label="Category description" />
</Settings>);

simple('msw/search', ({ a, set }) => <Settings>
  <Text a={a} set={set} k="placeholder" label="Grey text in the box" />
  <Text a={a} set={set} k="button" label="Button text" />
  <Text a={a} set={set} k="label" label="Text before the quick links" />
  <Text a={a} set={set} k="quick" label="Quick links" help="Dish names, separated by commas" />
</Settings>);

simple('msw/form', ({ a, set }) => <Settings>
  <Text a={a} set={set} k="topics" label="Topics to choose from" help="Separated by commas. Empty = no list." />
  <Text a={a} set={set} k="button" label="Button text" />
  <Text a={a} set={set} k="done" label="Text after sending" />
</Settings>);

const Count = ({ a, set, k, label }) => <TextControl __next40pxDefaultSize __nextHasNoMarginBottom type="number" min="0" label={label} value={a[k]} onChange={(v) => set({ [k]: Math.max(0, parseInt(v, 10) || 0) })} />;

simple('msw/calc', ({ a, set }) => <Fragment>
  <Settings title="What to show">
    <Pick a={a} set={set} k="source" label="Items" list={[['all', 'All items'], ['sections', 'Chosen categories'], ['items', 'Chosen items']]} />
    {a.source === 'sections' && <Names a={a} set={set} k="sections" label="Categories" list={sections} />}
    {a.source === 'items' && <Names a={a} set={set} k="ids" label="Items" list={items} />}
    <Yes a={a} set={set} k="filters" label="Category buttons" />
    <ExternalLink href={itemsUrl}>Change prices, calories and nutrition</ExternalLink>
  </Settings>
  <Settings title="Notes for visitors">
    <Text a={a} set={set} k="lowFact" label="Note for a low total of" help="Write it as in the menu item, for example Carbs. Empty = no note." />
    <Count a={a} set={set} k="lowLimit" label="Show it below" />
    <Text a={a} set={set} k="lowText" label="Text" />
    <Text a={a} set={set} k="highFact" label="Note for a high total of" help="For example Sodium. Empty = no note." />
    <Count a={a} set={set} k="highLimit" label="Show it above" />
    <Text a={a} set={set} k="highText" label="Text" />
  </Settings>
</Fragment>);

simple('msw/group', ({ a, set }) => <Fragment>
  <Settings title="Packages">
    <TextareaControl __nextHasNoMarginBottom rows={12} label="One package per line" help="Type | Package | Guests | Price | extra | extra. For example: Tenders | 50 pieces | 10 | 149.99 | 1 | 12" value={a.packages.join('\n')} onChange={(v) => set({ packages: v.split('\n') })} />
    <Text a={a} set={set} k="extras" label="Names of the extras" help="Separated by commas, for example: Side pans, Biscuits" />
  </Settings>
  <Settings title="Guests">
    <Count a={a} set={set} k="min" label="Fewest guests" />
    <Count a={a} set={set} k="max" label="Most guests" />
    <Count a={a} set={set} k="start" label="Guests at the start" />
  </Settings>
  <Settings title="Something to add">
    <Text a={a} set={set} k="addName" label="Name" help="For example: Gallon drinks. Empty = nothing to add." />
    <Text a={a} set={set} k="addPrice" label="Price" />
    <Count a={a} set={set} k="addGuests" label="One for this many guests" />
  </Settings>
</Fragment>);

simple('msw/updated', ({ a, set }) => <Settings>
  <Text a={a} set={set} k="text" label="Text before the date" />
  <Text a={a} set={set} k="after" label="Text after the date" />
</Settings>);

simple('msw/ad', ({ a, set }) => <Settings>
  <Pick a={a} set={set} k="slot" label="Ad code" list={[['1', 'Ad code 1'], ['2', 'Ad code 2'], ['3', 'Ad code 3']]} />
  <ExternalLink href={adsUrl}>Paste or change the ad code</ExternalLink>
</Settings>);

/* On every save, finish the Tailwind classes of this page. The compiler loads only when it is needed. */
let loading;
const loadTailwind = () => (loading ??= new Promise((ok, fail) => {
  const s = document.createElement('script');
  s.src = tailwind; s.onload = () => ok(window.mswTailwind); s.onerror = () => { loading = null; fail(new Error('Tailwind did not load')); };
  document.head.append(s);
}));
addFilter('editor.preSavePost', 'msw/tailwind', async (edits, options) => {
  const editor = wp.data.select('core/editor');
  if (options?.isAutosave || !['page', 'post'].includes(editor.getCurrentPostType())) return edits;
  const html = typeof edits.content === 'string' ? edits.content : editor.getEditedPostContent();
  const meta = editor.getEditedPostAttribute('meta') || {};
  let css = '';
  if (/class(Name)?["']?\s*[=:]/.test(html)) {
    try { css = await (await loadTailwind())(html); } catch (e) { console.error(e); return edits; }
  }
  return css === (meta.msw_css || '') ? edits : { ...edits, meta: { ...meta, ...edits.meta, msw_css: css } };
});