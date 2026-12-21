(() => {
  'use strict';

  const root = document.querySelector('[data-macro-library]');
  if (!root) return;

  const search = root.querySelector('[data-macro-search]');
  const cards = Array.from(root.querySelectorAll('[data-macro-card]'));
  const filters = Array.from(root.querySelectorAll('[data-macro-filter]'));
  const classFilters = Array.from(root.querySelectorAll('[data-macro-class-filter]'));
  const count = root.querySelector('[data-macro-count]');
  const empty = root.querySelector('[data-macro-empty]');
  let activeFilter = 'all';
  let activeClass = 'all';

  const applyFilters = () => {
    const term = (search?.value || '').trim().toLocaleLowerCase('es');
    let visible = 0;

    cards.forEach((card) => {
      const matchesText = !term || (card.dataset.search || '').includes(term);
      const matchesFilter = activeFilter === 'all' || card.dataset.category === activeFilter;
      const matchesClass = activeClass === 'all' || card.dataset.class === activeClass;
      const show = matchesText && matchesFilter && matchesClass;
      card.hidden = !show;
      if (show) visible += 1;
    });

    if (count) count.textContent = visible + (visible === 1 ? ' macro disponible' : ' macros disponibles');
    if (empty) empty.hidden = visible !== 0;
  };

  search?.addEventListener('input', applyFilters);
  filters.forEach((button) => {
    button.addEventListener('click', () => {
      activeFilter = button.dataset.macroFilter || 'all';
      filters.forEach((item) => item.setAttribute('aria-pressed', item === button ? 'true' : 'false'));
      applyFilters();
    });
  });

  classFilters.forEach((button) => {
    button.addEventListener('click', () => {
      activeClass = button.dataset.macroClassFilter || 'all';
      classFilters.forEach((item) => item.setAttribute('aria-pressed', item === button ? 'true' : 'false'));
      applyFilters();
    });
  });

  root.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy-macro]');
    if (!button || !root.contains(button)) return;

    const code = button.dataset.copyMacro || '';
    const original = button.textContent;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(code);
      } else {
        const temporary = document.createElement('textarea');
        temporary.value = code;
        temporary.setAttribute('readonly', '');
        temporary.style.position = 'fixed';
        temporary.style.opacity = '0';
        document.body.appendChild(temporary);
        temporary.select();
        const copied = document.execCommand('copy');
        temporary.remove();
        if (!copied) throw new Error('copy-failed');
      }
      button.textContent = '¡Copiado!';
      const status = button.closest('.macro-card')?.querySelector('.macro-copy-status');
      if (status) status.textContent = 'Macro copiada. Ya puedes pegarla en el juego.';
    } catch (_) {
      button.textContent = 'No se pudo copiar';
      const status = button.closest('.macro-card')?.querySelector('.macro-copy-status');
      if (status) status.textContent = 'Selecciona el texto del bloque y cópialo manualmente.';
    }
    window.setTimeout(() => { button.textContent = original; }, 1800);
  });

  applyFilters();
})();
