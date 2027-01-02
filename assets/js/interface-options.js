// Opciones persistentes de interfaz para YanielCMS.
(() => {
  'use strict';

  const options = document.querySelector('[data-interface-options]');
  if (!options) return;

  const trigger = options.querySelector('.interface-options-trigger');
  const closeButton = options.querySelector('[data-interface-options-close]');
  const cursorToggle = options.querySelector('[data-wow-cursor-setting]');
  const soundToggle = options.querySelector('[data-page-sound-setting]');
  const backgroundAutoToggle = options.querySelector('[data-page-background-auto-setting]');
  const nextBackgroundButton = options.querySelector('[data-page-background-next]');
  const status = options.querySelector('[data-wow-cursor-status]');
  const backgroundStatus = options.querySelector('[data-page-background-status]');

  const cursorStorageKey = 'yaniel_wow_cursor_enabled_v1';
  const soundStorageKey = 'yaniel_page_sounds_enabled_v1';
  const backgroundIndexStorageKey = 'yaniel_page_background_index_v1';
  const backgroundAutoStorageKey = 'yaniel_page_background_auto_v1';

  // Todas las imágenes se sirven desde el propio YanielCMS: no dependen de terceros.
  const backgrounds = [
    { label: 'Rey Exánime', url: '/Img/fondo.jpeg' },
    { label: 'Alianza y Horda', url: '/assets/img/guias/pvp/IMG_3924.jpeg' },
    { label: 'Conquista del Invierno', url: '/assets/images/wintergrasp.webp' },
    { label: 'Campos de batalla', url: '/assets/img/calculador-talentos/shared/global/talents/warrior/images/arms/background.jpg' },
    { label: 'Bosque esmeralda', url: '/assets/img/calculador-talentos/shared/global/talents/druid/images/balance/background.jpg' },
    { label: 'Lluvia infernal', url: '/assets/img/calculador-talentos/shared/global/talents/warlock/images/destruction/background.jpg' }
  ];

  const readPreference = key => {
    try { return window.localStorage.getItem(key); } catch (_) { return null; }
  };
  const savePreference = (key, value) => {
    try { window.localStorage.setItem(key, value); } catch (_) {}
  };

  let cursorEnabled = readPreference(cursorStorageKey) !== '0';
  let soundsEnabled = readPreference(soundStorageKey) !== '0';
  let backgroundAutoEnabled = readPreference(backgroundAutoStorageKey) === '1';
  let backgroundIndex = Number.parseInt(readPreference(backgroundIndexStorageKey) || '0', 10);
  if (!Number.isInteger(backgroundIndex) || backgroundIndex < 0 || backgroundIndex >= backgrounds.length) {
    backgroundIndex = 0;
  }
  let backgroundTimer = null;

  const renderStatus = () => {
    if (!status) return;
    const parts = [];
    if (cursorToggle) parts.push('Cursor ' + (cursorEnabled ? 'activado' : 'desactivado'));
    if (soundToggle) parts.push('sonidos ' + (soundsEnabled ? 'activados' : 'desactivados'));
    status.textContent = parts.join(' · ');
  };

  const renderCursor = () => {
    document.documentElement.dataset.wowCursor = cursorEnabled ? 'on' : 'off';
    if (cursorToggle) {
      cursorToggle.checked = cursorEnabled;
      cursorToggle.setAttribute('aria-checked', String(cursorEnabled));
    }
    renderStatus();
  };

  const renderSounds = () => {
    document.documentElement.dataset.pageSounds = soundsEnabled ? 'on' : 'off';
    if (soundToggle) {
      soundToggle.checked = soundsEnabled;
      soundToggle.setAttribute('aria-checked', String(soundsEnabled));
    }
    document.dispatchEvent(new CustomEvent('yaniel:ui-sounds-setting', {
      detail: { enabled: soundsEnabled }
    }));
    renderStatus();
  };

  const renderBackground = () => {
    const selected = backgrounds[backgroundIndex];
    document.documentElement.style.setProperty(
      '--yaniel-page-background-image',
      'url("' + selected.url + '")'
    );
    document.documentElement.dataset.pageBackground = String(backgroundIndex + 1);
    if (backgroundStatus) {
      backgroundStatus.textContent = selected.label + ' · fondo ' + (backgroundIndex + 1) + ' de ' + backgrounds.length;
    }
    if (backgroundAutoToggle) {
      backgroundAutoToggle.checked = backgroundAutoEnabled;
      backgroundAutoToggle.setAttribute('aria-checked', String(backgroundAutoEnabled));
    }

    if (backgroundTimer !== null) {
      window.clearInterval(backgroundTimer);
      backgroundTimer = null;
    }
    if (backgroundAutoEnabled) {
      backgroundTimer = window.setInterval(() => {
        if (!document.hidden) nextBackground();
      }, 60000);
    }
  };

  const nextBackground = () => {
    backgroundIndex = (backgroundIndex + 1) % backgrounds.length;
    savePreference(backgroundIndexStorageKey, String(backgroundIndex));
    renderBackground();
  };

  const closeOptions = (returnFocus = false) => {
    if (!options.open) return;
    options.open = false;
    trigger?.setAttribute('aria-expanded', 'false');
    if (returnFocus) trigger?.focus();
  };

  // Cada preferencia se inicializa de forma independiente para que un control
  // ausente o deshabilitado nunca rompa los otros.
  renderCursor();
  renderSounds();
  renderBackground();

  cursorToggle?.addEventListener('change', () => {
    cursorEnabled = cursorToggle.checked;
    savePreference(cursorStorageKey, cursorEnabled ? '1' : '0');
    renderCursor();
  });

  soundToggle?.addEventListener('change', () => {
    soundsEnabled = soundToggle.checked;
    savePreference(soundStorageKey, soundsEnabled ? '1' : '0');
    renderSounds();
  });

  backgroundAutoToggle?.addEventListener('change', () => {
    backgroundAutoEnabled = backgroundAutoToggle.checked;
    savePreference(backgroundAutoStorageKey, backgroundAutoEnabled ? '1' : '0');
    renderBackground();
  });

  nextBackgroundButton?.addEventListener('click', nextBackground);

  options.addEventListener('toggle', () => {
    trigger?.setAttribute('aria-expanded', String(options.open));
  });

  closeButton?.addEventListener('click', () => closeOptions(true));

  document.addEventListener('click', event => {
    if (options.open && !options.contains(event.target)) closeOptions(false);
  });

  options.addEventListener('keydown', event => {
    if (event.key === 'Escape' && options.open) {
      event.preventDefault();
      closeOptions(true);
    }
  });
})();
