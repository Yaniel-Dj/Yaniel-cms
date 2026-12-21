(() => {
  'use strict';
  const root = document.querySelector('[data-battleground-library]');
  if (!root) return;
  const cards = Array.from(root.querySelectorAll('[data-battleground-select]'));
  const panels = Array.from(root.querySelectorAll('[data-battleground-panel]'));
  if (!cards.length || !panels.length) return;

  const select = (slug, updateHash = true) => {
    const panel = panels.find((item) => item.dataset.battlegroundPanel === slug);
    if (!panel) return;
    panels.forEach((item) => { item.hidden = item !== panel; });
    cards.forEach((card) => {
      const active = card.dataset.battlegroundSelect === slug;
      card.classList.toggle('is-selected', active);
      card.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    if (updateHash && window.location.hash !== '#' + panel.id) {
      window.history.replaceState(null, '', '#' + panel.id);
    }
  };

  cards.forEach((card) => card.addEventListener('click', (event) => {
    const slug = card.dataset.battlegroundSelect || '';
    if (!slug) return;
    event.preventDefault();
    select(slug);
    root.querySelector('[data-battleground-panel="' + CSS.escape(slug) + '"]')?.scrollIntoView({behavior:'smooth',block:'start'});
  }));

  root.querySelectorAll('[data-battleground-back]').forEach((link) => link.addEventListener('click', () => {
    window.setTimeout(() => root.scrollIntoView({behavior:'smooth',block:'start'}), 0);
  }));

  const requested = window.location.hash.replace('#campo-', '');
  select(panels.some((panel) => panel.dataset.battlegroundPanel === requested) ? requested : panels[0].dataset.battlegroundPanel, false);
})();
