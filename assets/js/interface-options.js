// Opciones de interfaz de YanielCMS.
(() => {
  const options = document.querySelector('[data-interface-options]');
  const cursorToggle = document.querySelector('[data-wow-cursor-setting]');
  const soundToggle = options?.querySelector('[data-page-sound-setting]');
  if (!options || !cursorToggle) return;

  const trigger = options.querySelector('.interface-options-trigger');
  const closeButton = options.querySelector('[data-interface-options-close]');
  const status = options.querySelector('[data-wow-cursor-status]');
  const storageKey = 'yaniel_wow_cursor_enabled_v1';
  const soundStorageKey = 'yaniel_page_sounds_enabled_v1';
  let cursorEnabled = cursorToggle.checked;
  let soundsEnabled = soundToggle ? soundToggle.checked : true;

  try {
    const saved = window.localStorage.getItem(storageKey);
    if (saved === '0') cursorEnabled = false;
    else if (saved === '1') cursorEnabled = true;
    const savedSounds = window.localStorage.getItem(soundStorageKey);
    if (savedSounds === '0') soundsEnabled = false;
    else if (savedSounds === '1') soundsEnabled = true;
  } catch (_) {}

  const renderStatus = () => {
    if (!status) return;
    const cursorText = cursorEnabled ? 'Cursor de WoW activado' : 'Cursor de WoW desactivado';
    const soundText = soundsEnabled ? 'sonidos activados' : 'sonidos desactivados';
    status.textContent = cursorText + ' · ' + soundText;
  };

  const renderCursor = () => {
    document.documentElement.dataset.wowCursor = cursorEnabled ? 'on' : 'off';
    cursorToggle.checked = cursorEnabled;
    renderStatus();
  };

  const renderSounds = () => {
    if (soundToggle) soundToggle.checked = soundsEnabled;
    document.documentElement.dataset.pageSounds = soundsEnabled ? 'on' : 'off';
    document.dispatchEvent(new CustomEvent('yaniel:ui-sounds-setting', {
      detail: { enabled: soundsEnabled }
    }));
    renderStatus();
  };

  const closeOptions = (returnFocus = false) => {
    if (!options.open) return;
    options.open = false;
    trigger?.setAttribute('aria-expanded', 'false');
    if (returnFocus) trigger?.focus();
  };

  renderCursor();
  renderSounds();

  soundToggle?.addEventListener('change', () => {
    soundsEnabled = soundToggle.checked;
    try {
      window.localStorage.setItem(soundStorageKey, soundsEnabled ? '1' : '0');
    } catch (_) {}
    renderSounds();
  });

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