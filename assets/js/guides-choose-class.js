(() => {
  'use strict';
  const root = document.querySelector('[data-class-guide]');
  if (!root) return;
  const cards = Array.from(root.querySelectorAll('[data-class-card]'));
  const search = root.querySelector('[data-class-search]');
  const count = root.querySelector('[data-class-count]');
  const empty = root.querySelector('[data-class-empty]');
  const selected = { role: 'all', armor: 'all', trait: 'all' };

  function update() {
    const term = (search?.value || '').trim().toLocaleLowerCase();
    let visible = 0;
    cards.forEach(card => {
      const matchesSearch = !term || (card.dataset.name || '').includes(term);
      const matchesRole = selected.role === 'all' || (card.dataset.roles || '').split(/\\s+/).includes(selected.role);
      const matchesArmor = selected.armor === 'all' || card.dataset.armor === selected.armor;
      const matchesTrait = selected.trait === 'all' || (card.dataset.traits || '').split(/\\s+/).includes(selected.trait);
      const show = matchesSearch && matchesRole && matchesArmor && matchesTrait;
      card.hidden = !show;
      if (show) visible++;
    });
    if (count) count.textContent = visible + ' de ' + cards.length + ' clases';
    if (empty) empty.hidden = visible !== 0;
  }

  root.querySelectorAll('[data-filter-group]').forEach(group => {
    const key = group.dataset.filterGroup;
    group.querySelectorAll('[data-filter-value]').forEach(button => {
      button.addEventListener('click', () => {
        selected[key] = button.dataset.filterValue || 'all';
        group.querySelectorAll('[data-filter-value]').forEach(item => {
          const active = item === button;
          item.classList.toggle('is-active', active);
          item.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        update();
      });
    });
  });
  search?.addEventListener('input', update);
  root.querySelector('[data-class-reset]')?.addEventListener('click', () => {
    Object.keys(selected).forEach(key => { selected[key] = 'all'; });
    root.querySelectorAll('[data-filter-group]').forEach(group => {
      group.querySelectorAll('[data-filter-value]').forEach(button => {
        const active = button.dataset.filterValue === 'all';
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    });
    if (search) search.value = '';
    update();
  });
  update();
})();
