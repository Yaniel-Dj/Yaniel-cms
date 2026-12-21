(() => {
  'use strict';
  const grid = document.getElementById('mount-collection-grid');
  if (!grid) return;
  const cards = Array.from(grid.querySelectorAll('[data-mount-card]'));
  const fields = ['search','status','type','source','faction','speed','reputation'];
  const controls = Object.fromEntries(fields.map(name => [name, document.getElementById('mount-' + name)]));
  const count = document.getElementById('mount-visible-count');
  const empty = document.getElementById('mount-no-filter-results');
  const dialog = document.getElementById('mount-detail-dialog');
  const body = document.getElementById('mount-detail-body');
  function applyFilters() {
    const q = (controls.search?.value || '').trim().toLocaleLowerCase();
    let visible = 0;
    cards.forEach(card => {
      const d = card.dataset;
      const match = (!q || (d.mountName || '').includes(q))
        && (!controls.status || controls.status.value === 'all' || d.mountStatus === controls.status.value)
        && (!controls.type || controls.type.value === 'all' || d.mountType === controls.type.value)
        && (!controls.source || controls.source.value === 'all' || (controls.source.value === 'unknown' ? !d.mountSource : d.mountSource === controls.source.value))
        && (!controls.faction || controls.faction.value === 'all' || (controls.faction.value === 'unknown' ? !d.mountFaction : d.mountFaction === controls.faction.value))
        && (!controls.speed || controls.speed.value === 'all' || (controls.speed.value === 'unknown' ? !d.mountSpeed : d.mountSpeed === controls.speed.value))
        && (!controls.reputation || controls.reputation.value === 'all' || (controls.reputation.value === 'required' ? d.mountReputation === 'required' : controls.reputation.value === 'none' ? d.mountReputation === 'none' : d.mountReputation === 'unknown'));
      card.hidden = !match;
      if (match) visible++;
    });
    if (count) count.textContent = visible + ' mostradas';
    if (empty) empty.hidden = visible !== 0;
  }
  Object.values(controls).forEach(control => control?.addEventListener(control.tagName === 'INPUT' ? 'input' : 'change', applyFilters));
  grid.addEventListener('click', event => {
    const trigger = event.target.closest('[data-mount-detail]');
    if (!trigger || !dialog || !body) return;
    const template = trigger.closest('[data-mount-card]')?.querySelector('[data-mount-detail-content]');
    if (!template) return;
    body.replaceChildren(template.content.cloneNode(true));
    const title = body.querySelector('h3');
    if (title) title.id = 'mount-detail-title';
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', '');
  });
  document.querySelector('[data-mount-close]')?.addEventListener('click', () => dialog?.close());
  dialog?.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
  applyFilters();
})();
