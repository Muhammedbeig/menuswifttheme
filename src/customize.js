/* Picking a ready-made design fills in all colours, fonts and shapes. */
wp.customize('msw[design]', (setting) => {
  setting.bind((id) => {
    const design = window.mswDesigns[id] || {};
    for (const key in design) wp.customize(`msw[${key}]`, (s) => s.set(design[key]));
  });
});