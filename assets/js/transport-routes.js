(() => {
  'use strict';
  const root = document.querySelector('[data-transport-tool]');
  if (!root) return;

  const search = root.querySelector('[data-transport-search]');
  const type = root.querySelector('[data-transport-type]');
  const faction = root.querySelector('[data-transport-faction]');
  const rows = Array.from(root.querySelectorAll('[data-transport-row]'));
  const count = root.querySelector('[data-transport-count]');
  const empty = root.querySelector('[data-transport-empty]');

  const normalize = value => value.toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g, '');

  function applyFilters() {
    const term = normalize(search.value.trim());
    const selectedType = type.value;
    const selectedFaction = faction.value;
    let visible = 0;

    rows.forEach(row => {
      const matchesSearch = normalize(row.dataset.transportSearchText).includes(term);
      const matchesType = selectedType === 'all' || row.dataset.transportTypeValue === selectedType;
      const matchesFaction = selectedFaction === 'all' || row.dataset.transportFactionValue === selectedFaction;
      const show = matchesSearch && matchesType && matchesFaction;
      row.hidden = !show;
      if (show) visible += 1;
    });

    count.textContent = visible + (visible === 1 ? ' ruta disponible' : ' rutas disponibles');
    empty.hidden = visible !== 0;
  }

  [search, type, faction].forEach(control => control.addEventListener('input', applyFilters));
  type.addEventListener('change', applyFilters);
  faction.addEventListener('change', applyFilters);
  root.querySelector('[data-transport-reset]').addEventListener('click', () => {
    search.value = '';
    type.value = 'all';
    faction.value = 'all';
    applyFilters();
    search.focus();
  });
  applyFilters();
})();
