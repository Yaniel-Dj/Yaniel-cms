(() => {
  'use strict';
  const grid = document.getElementById('mount-collection-grid');
  if (!grid) return;
  const cards = Array.from(grid.querySelectorAll('[data-mount-card]'));
  const search = document.getElementById('mount-search');
  const status = document.getElementById('mount-status');
  const type = document.getElementById('mount-type');
  const count = document.getElementById('mount-visible-count');
  const empty = document.getElementById('mount-no-filter-results');
  const shownText = document.documentElement.lang === 'en' ? 'shown' : 'mostradas';

  function filterMounts() {
    const query = (search?.value || '').trim().toLocaleLowerCase();
    const selectedStatus = status?.value || 'all';
    const selectedType = type?.value || 'all';
    let visible = 0;

    cards.forEach((card) => {
      const matchesName = (card.dataset.mountName || '').includes(query);
      const matchesStatus = selectedStatus === 'all' || card.dataset.mountStatus === selectedStatus;
      const matchesType = selectedType === 'all' || card.dataset.mountType === selectedType;
      const show = matchesName && matchesStatus && matchesType;
      card.hidden = !show;
      if (show) visible++;
    });

    if (count) count.textContent = String(visible) + ' ' + shownText;
    if (empty) empty.hidden = visible !== 0;
  }

  search?.addEventListener('input', filterMounts);
  status?.addEventListener('change', filterMounts);
  type?.addEventListener('change', filterMounts);
  filterMounts();
})();
