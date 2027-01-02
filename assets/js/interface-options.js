// Opciones de interfaz de YanielCMS.
(() => {
  const options = document.querySelector('[data-interface-options]');
  const cursorToggle = document.querySelector('[data-wow-cursor-setting]');
  if (!options || !cursorToggle) return;

  const trigger = options.querySelector('.interface-options-trigger');
  const closeButton = options.querySelector('[data-interface-options-close]');
  const status = options.querySelector('[data-wow-cursor-status]');
  const storageKey = 'yaniel_wow_cursor_enabled_v1';
  let cursorEnabled = cursorToggle.checked;

  try {
    const saved = window.localStorage.getItem(storageKey);
    if (saved === '0') cursorEnabled = false;
    else if (saved === '1') cursorEnabled = true;
  } catch (_) {}

  const renderCursor = () => {
    document.documentElement.dataset.wowCursor = cursorEnabled ? 'on' : 'off';
    cursorToggle.checked = cursorEnabled;
    if (status) {
      status.textContent = cursorEnabled
        ? 'Cursor de WoW activado'
        : 'Cursor de WoW desactivado';
    }
  };

  const closeOptions = (returnFocus = false) => {
    if (!options.open) return;
    options.open = false;
    trigger?.setAttribute('aria-expanded', 'false');
    if (returnFocus) trigger?.focus();
  };

  renderCursor();

  cursorToggle.addEventListener('change', () => {
    cursorEnabled = cursorToggle.checked;
    try {
      window.localStorage.setItem(storageKey, cursorEnabled ? '1' : '0');
    } catch (_) {}
    renderCursor();
  });

  options.addEventListener('toggle', () => {
    trigger?.setAttribute('aria-expanded', String(options.open));
  });

  closeButton?.addEventListener('click', () => closeOptions(true));

  document.addEventListener('click', event => {
    if (options.open && !options.contains(event.target)) {
      closeOptions(false);
    }
  });

  options.addEventListener('keydown', event => {
    if (event.key === 'Escape' && options.open) {
      event.preventDefault();
      closeOptions(true);
    }
  });
})();