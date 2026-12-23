(() => {
  'use strict';
  const root = document.querySelector('[data-zones-tool]');
  if (!root) return;

  const search = root.querySelector('[data-zone-search]');
  const level = root.querySelector('[data-zone-level]');
  const faction = root.querySelector('[data-zone-faction]');
  const rows = Array.from(root.querySelectorAll('[data-zone-row]'));
  const count = root.querySelector('[data-zone-count]');
  const empty = root.querySelector('[data-zone-empty]');

  const parseRange = value => {
    if (!value || value === '—') return null;
    const values = value.match(/\d+/g);
    if (!values || values.length === 0) return null;
    return { min: Number(values[0]), max: Number(values[1] || values[0]) };
  };

  function applyFilters() {
    const term = search.value.trim().toLocaleLowerCase('es');
    const requestedLevel = Number.parseInt(level.value, 10);
    const hasLevel = level.value.trim() !== '' && Number.isFinite(requestedLevel);
    const selectedFaction = faction.value;
    let visible = 0;

    rows.forEach(row => {
      const matchesName = row.dataset.zoneName.includes(term);
      const alliance = parseRange(row.dataset.alliance);
      const horde = parseRange(row.dataset.horde);
      const ranges = selectedFaction === 'alliance' ? [alliance]
        : selectedFaction === 'horde' ? [horde] : [alliance, horde];
      const matchesFaction = selectedFaction === 'all'
        ? Boolean(alliance || horde)
        : Boolean(ranges[0]);
      const matchesLevel = !hasLevel || ranges.some(range => range && requestedLevel >= range.min && requestedLevel <= range.max);
      const show = matchesName && matchesFaction && matchesLevel;
      row.hidden = !show;
      if (show) visible += 1;
    });

    root.querySelectorAll('[data-faction-column], [data-faction-cell]').forEach(cell => {
      const key = cell.dataset.factionColumn || cell.dataset.factionCell;
      cell.hidden = selectedFaction !== 'all' && key !== selectedFaction;
    });
    count.textContent = visible + (visible === 1 ? ' zona disponible' : ' zonas disponibles');
    empty.hidden = visible !== 0;
  }

  [search, level, faction].forEach(control => control.addEventListener('input', applyFilters));
  faction.addEventListener('change', applyFilters);
  root.querySelector('[data-zone-reset]').addEventListener('click', () => {
    search.value = '';
    level.value = '';
    faction.value = 'all';
    applyFilters();
    search.focus();
  });
  applyFilters();
})();
