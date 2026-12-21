(() => {
  const root = document.querySelector('[data-world-map]');
  if (!root) return;
  const search = root.querySelector('[data-map-search]');
  const continent = root.querySelector('[data-map-continent]');
  const faction = root.querySelector('[data-map-faction]');
  const classFilter = root.querySelector('[data-map-class]');
  const cards = [...root.querySelectorAll('[data-zone-card]')];
  const apply = () => {
    const term = (search?.value || '').trim().toLocaleLowerCase();
    cards.forEach(card => {
      let visible = false;
      card.querySelectorAll('[data-player]').forEach(player => {
        const match = (!term || player.dataset.name.includes(term) || card.dataset.zone.includes(term))
          && (!faction?.value || player.dataset.faction === faction.value)
          && (!classFilter?.value || player.dataset.class === classFilter.value);
        player.classList.toggle('is-filtered', !match);
        if (match) visible = true;
      });
      const zoneMatch = !term || card.dataset.zone.includes(term) || visible;
      const continentMatch = !continent?.value || card.dataset.continent === continent.value;
      card.classList.toggle('is-hidden', !(zoneMatch && continentMatch && visible));
    });
  };
  [search, continent, faction, classFilter].forEach(control => control?.addEventListener('input', apply));
  root.querySelectorAll('.world-zone-toggle').forEach(button => button.addEventListener('click', () => {
    const card = button.closest('[data-zone-card]');
    const collapsed = card.classList.toggle('is-collapsed');
    button.setAttribute('aria-expanded', String(!collapsed));
  }));
  apply();
})();