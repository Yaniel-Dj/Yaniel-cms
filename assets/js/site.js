'use strict';

// Load the armory's secondary 3D controller only after an explicit user request.
document.addEventListener('click', function (event) {
  const target = event.target;
  if (!(target instanceof Element)) return;
  const button = target.closest('[data-armory-viewer-src]');
  if (!button || button.dataset.armoryViewerState === 'loading' || button.dataset.armoryViewerState === 'ready') return;
  const source = button.getAttribute('data-armory-viewer-src');
  if (!source) return;
  button.dataset.armoryViewerState = 'loading';
  button.disabled = true;
  const status = document.querySelector('#loader-3d span');
  if (status) status.textContent = 'Preparando el visor 3D…';
  const script = document.createElement('script');
  script.src = source;
  script.async = true;
  script.onload = function () {
    button.dataset.armoryViewerState = 'ready';
    button.disabled = false;
    button.click();
  };
  script.onerror = function () {
    delete button.dataset.armoryViewerState;
    button.disabled = false;
    if (status) status.textContent = 'No se pudo cargar el visor 3D. Pulsa para reintentar.';
  };
  document.head.appendChild(script);
}, true);

document.addEventListener('click', function (event) {
  const button = event.target.closest('[data-confirm]');
  if (button && !window.confirm(button.getAttribute('data-confirm') || '¿Continuar?')) {
    event.preventDefault();
    event.stopPropagation();
  }
});
document.querySelectorAll('form').forEach((form) => {
  form.addEventListener('submit', (event) => {
    // Prevent repeated submits without disabling a named submitter: its name/value
    // carries the selected GM action (ban, unban, toggle, delete, finish, etc.).
    if (form.dataset.submitting === '1') {
      event.preventDefault();
      return;
    }
    form.dataset.submitting = '1';
    const submit = event.submitter instanceof HTMLButtonElement
      ? event.submitter
      : form.querySelector('button[type="submit"],button:not([type])');
    if (submit && !submit.dataset.keepEnabled) {
      submit.dataset.originalText = submit.textContent || '';
      submit.textContent = 'Procesando…';
      if (!submit.name) submit.disabled = true;
    }
  });
});


// Immediate preview for new and replacement shop item photos.
document.addEventListener('change', function (event) {
  const input = event.target;
  if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.files || !input.files[0]) return;
  const file = input.files[0];
  if (!/^image\/(jpeg|png|gif|webp)$/.test(file.type)) {
    window.alert('Selecciona una imagen JPG, PNG, GIF o WEBP.');
    input.value = '';
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    window.alert('La imagen no puede superar 5 MB.');
    input.value = '';
    return;
  }
  const previewId = input.dataset.preview || (input.id === 'new_item_image' ? 'new_item_preview' : '');
  if (!previewId) return;
  const image = document.getElementById(previewId);
  if (!(image instanceof HTMLImageElement)) return;
  const reader = new FileReader();
  reader.onload = function () {
    image.src = String(reader.result || '');
    image.hidden = false;
    const previewBox = image.closest('.admin-image-preview');
    const placeholder = previewBox ? previewBox.querySelector('span') : null;
    if (placeholder) placeholder.hidden = true;
  };
  reader.readAsDataURL(file);
});


// Server uptime: counts up from the exact seconds supplied by PHP.
(() => {
  const statusNodes = document.querySelectorAll('[data-server-uptime]');
  if (!statusNodes.length) return;

  statusNodes.forEach((status) => {
    const baseSeconds = Number.parseInt(status.dataset.serverUptime || '0', 10);
    if (!Number.isSafeInteger(baseSeconds) || baseSeconds < 0) return;

    const startedAt = Date.now();
    const daysNode = status.querySelector('[data-uptime-days]');
    const hoursNode = status.querySelector('[data-uptime-hours]');
    const minutesNode = status.querySelector('[data-uptime-minutes]');
    const secondsNode = status.querySelector('[data-uptime-seconds]');
    const small = status.querySelector('small');

    const render = () => {
      const total = baseSeconds + Math.floor((Date.now() - startedAt) / 1000);
      const days = Math.floor(total / 86400);
      const hours = Math.floor((total % 86400) / 3600);
      const minutes = Math.floor((total % 3600) / 60);
      const seconds = total % 60;

      if (daysNode && hoursNode && minutesNode && secondsNode) {
        daysNode.textContent = String(days);
        hoursNode.textContent = String(hours).padStart(2, '0');
        minutesNode.textContent = String(minutes).padStart(2, '0');
        secondsNode.textContent = String(seconds).padStart(2, '0');
        return;
      }

      if (small) {
        small.textContent = ` · Tiempo activo: ${days} días, ${hours} horas, ${minutes} minutos, ${seconds} segundos`;
      }
    };

    render();
    window.setInterval(render, 1000);
    window.addEventListener('pageshow', render);
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) render();
    });
  });
})();

// Wintergrasp countdown: live client-side clock based on AzerothCore's saved timer.
(() => {
  'use strict';

  const clock = document.querySelector('[data-wintergrasp-countdown]');
  if (!clock || clock.dataset.timerInitialized === '1') return;
  clock.dataset.timerInitialized = '1';

  const initialSeconds = Number.parseInt(clock.getAttribute('data-remaining-seconds') || '0', 10);
  if (!Number.isSafeInteger(initialSeconds) || initialSeconds < 0) return;

  const hoursNode = clock.querySelector('[data-wg-hours]');
  const minutesNode = clock.querySelector('[data-wg-minutes]');
  const secondsNode = clock.querySelector('[data-wg-seconds]');
  const phaseNode = document.querySelector('[data-wintergrasp-phase]');
  const captionNode = document.querySelector('[data-wintergrasp-caption]');
  const deadline = Date.now() + (initialSeconds * 1000);
  let refreshScheduled = false;

  const pad = (value) => String(value).padStart(2, '0');
  const update = () => {
    // Use an absolute deadline so delayed/background browser ticks do not freeze or drift.
    const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
    const hours = Math.floor(remaining / 3600);
    const minutes = Math.floor((remaining % 3600) / 60);
    const seconds = remaining % 60;

    if (hoursNode) hoursNode.textContent = pad(hours);
    if (minutesNode) minutesNode.textContent = pad(minutes);
    if (secondsNode) secondsNode.textContent = pad(seconds);

    if (remaining === 0 && !refreshScheduled) {
      refreshScheduled = true;
      if (phaseNode) phaseNode.textContent = 'Actualizando estado del campo de batalla';
      if (captionNode) captionNode.textContent = 'Actualizando datos del reino';
      window.setTimeout(() => window.location.reload(), 65000);
    }
  };

  update();
  window.setInterval(update, 250);
  window.addEventListener('pageshow', update);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) update();
  });
})();

// Online players page: refresh only the public roster data without reloading the page.
(() => {
  const nav = document.querySelector('.main-nav, .nav-menu-list');
  if (nav && !nav.querySelector('[data-online-players-nav]')) {
    const link = document.createElement('a');
    link.href = '/jugadores.php';
    link.dataset.onlinePlayersNav = '1';
    link.textContent = 'Jugadores';
    const before = nav.querySelector('a[href="/facciones"]');
    if (before) nav.insertBefore(link, before);
    else nav.appendChild(link);
  }

  const page = document.querySelector('[data-online-players]');
  if (!page) return;

  const seconds = Math.max(5, Number.parseInt(page.dataset.refreshSeconds || '10', 10) || 10);
  const endpoint = page.dataset.refreshUrl || '/jugadores.php?format=json';
  const updatedNode = page.querySelector('[data-online-updated]');
  const totalNode = page.querySelector('[data-online-total]');
  const allianceNode = page.querySelector('[data-online-alliance]');
  const hordeNode = page.querySelector('[data-online-horde]');
  const countNode = page.querySelector('[data-online-count]');
  const rowsNode = page.querySelector('[data-online-rows]');
  const tableNode = page.querySelector('[data-online-table-wrap]');
  const emptyNode = page.querySelector('[data-online-empty]');
  const limitNode = page.querySelector('[data-online-limit-note]');
  const errorNode = page.querySelector('[data-online-error]');
  const formatNumber = new Intl.NumberFormat();
  let refreshing = false;

  if (!updatedNode || !rowsNode || !tableNode || !emptyNode) return;

  const refresh = async () => {
    if (refreshing || document.hidden) return;
    refreshing = true;
    try {
      const response = await fetch(endpoint, {
        method: 'GET',
        cache: 'no-store',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      });
      if (!response.ok) throw new Error('No se pudo consultar el estado del reino.');
      const payload = await response.json();
      if (!payload || payload.ok !== true) throw new Error(payload?.error || 'Respuesta no válida.');

      const stats = payload.stats || {};
      const total = Math.max(0, Number(stats.total) || 0);
      const alliance = Math.max(0, Number(stats.alliance) || 0);
      const horde = Math.max(0, Number(stats.horde) || 0);
      const characterCount = Math.max(0, Number(payload.totalCharacters) || 0);

      rowsNode.innerHTML = typeof payload.rowsHtml === 'string' ? payload.rowsHtml : '';
      if (errorNode) errorNode.hidden = true;
      if (totalNode) totalNode.textContent = formatNumber.format(total);
      if (allianceNode) allianceNode.textContent = formatNumber.format(alliance);
      if (hordeNode) hordeNode.textContent = formatNumber.format(horde);
      if (countNode) countNode.textContent = formatNumber.format(Math.min(total, 200)) + (total > 200 ? '+' : '') + ' / ' + formatNumber.format(total);

      tableNode.hidden = characterCount === 0;
      emptyNode.hidden = characterCount !== 0;
      if (limitNode) limitNode.hidden = total <= characterCount;
      updatedNode.textContent = 'Última actualización: ' + String(payload.updatedAt || '') + ' · Se actualiza cada ' + seconds + ' segundos';
    } catch (error) {
      if (errorNode) errorNode.hidden = false;
      updatedNode.textContent = 'No se pudo actualizar la lista. Se reintentará en ' + seconds + ' segundos.';
    } finally {
      refreshing = false;
    }
  };

  window.setInterval(() => {
    if (!document.hidden) refresh();
  }, seconds * 1000);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) refresh();
  });
})();



// User and navigation menus: close them outside or with Escape.
(() => {
  const closeOpenMenus = (except = null) => {
    document.querySelectorAll('details.user-menu[open], details.nav-menu[open]').forEach((menu) => {
      if (menu !== except) menu.removeAttribute('open');
    });
  };

  document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;
    const insideMenu = target.closest('details.user-menu, details.nav-menu');
    closeOpenMenus(insideMenu);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const openMenu = document.querySelector('details.user-menu[open], details.nav-menu[open]');
    if (!openMenu) return;
    openMenu.removeAttribute('open');
    const trigger = openMenu.querySelector('summary');
    if (trigger instanceof HTMLElement) trigger.focus();
  });
})();


// Account access: open login/register from the global profile menu.
(() => {
  const dialog = document.getElementById('account-auth-dialog');
  if (!(dialog instanceof HTMLDialogElement)) return;

  const panels = [...dialog.querySelectorAll('[data-auth-panel]')];
  const tabs = [...dialog.querySelectorAll('[data-switch-auth][role="tab"]')];

  const setMode = (mode) => {
    const selected = mode === 'register' ? 'register' : 'login';
    panels.forEach((panel) => {
      panel.hidden = panel.dataset.authPanel !== selected;
    });
    tabs.forEach((tab) => {
      const active = tab.dataset.switchAuth === selected;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', String(active));
    });
    const form = dialog.querySelector('[data-auth-panel="' + selected + '"] form');
    const firstInput = form?.querySelector('input:not([type="hidden"])');
    if (firstInput instanceof HTMLElement) {
      window.requestAnimationFrame(() => firstInput.focus({preventScroll:true}));
    }
  };

  const openDialog = (mode) => {
    setMode(mode);
    if (!dialog.open) dialog.showModal();
  };

  document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;

    const openButton = target.closest('[data-open-auth]');
    if (openButton) {
      openButton.closest('details.user-menu')?.removeAttribute('open');
      openDialog(openButton.dataset.openAuth);
      return;
    }

    const switchButton = target.closest('[data-switch-auth]');
    if (switchButton && dialog.contains(switchButton)) {
      event.preventDefault();
      setMode(switchButton.dataset.switchAuth);
      return;
    }

    if (target.closest('[data-close-auth]')) {
      dialog.close();
    }
  });

  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });

  dialog.addEventListener('close', () => {
    if (window.location.hash === '#login' || window.location.hash === '#register') {
      window.history.replaceState(null, '', window.location.pathname + window.location.search);
    }
  });

  if (window.location.hash === '#login' || window.location.hash === '#register') {
    openDialog(window.location.hash.slice(1));
  }
})();


// Cookie consent: necessary storage only by default; optional categories require consent.
(() => {
  const banner = document.getElementById('cookie-consent');
  if (!banner) return;
  const reopen = document.querySelector('[data-cookie-reopen]');
  const settings = banner.querySelector('[data-cookie-settings-panel]');
  const preferences = banner.querySelector('[data-cookie-preferences]');
  const analytics = banner.querySelector('[data-cookie-analytics]');
  const storageKey = 'yaniel_cookie_consent_v1';
  const readChoice = () => {
    try {
      const raw = window.localStorage.getItem(storageKey);
      if (!raw) return null;
      const choice = JSON.parse(raw);
      return choice && choice.version === 1 && typeof choice.preferences === 'boolean' && typeof choice.analytics === 'boolean' ? choice : null;
    } catch (_) { return null; }
  };
  const show = (openSettings = false) => {
    banner.hidden = false;
    settings.hidden = !openSettings;
    if (openSettings) {
      const saved = readChoice();
      preferences.checked = saved ? saved.preferences : false;
      analytics.checked = saved ? saved.analytics : false;
    }
  };
  const save = (allowPreferences, allowAnalytics) => {
    const choice = {version:1, necessary:true, preferences:Boolean(allowPreferences), analytics:Boolean(allowAnalytics), savedAt:new Date().toISOString()};
    try { window.localStorage.setItem(storageKey, JSON.stringify(choice)); } catch (_) {}
    banner.hidden = true;
    if (reopen) reopen.hidden = false;
    document.dispatchEvent(new CustomEvent('yaniel:cookie-consent-updated', {detail:choice}));
  };
  if (!readChoice()) show();
  else if (reopen) reopen.hidden = false;

  banner.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;
    if (target.closest('[data-cookie-accept-all]')) { save(true, true); return; }
    if (target.closest('[data-cookie-reject]')) { save(false, false); return; }
    if (target.closest('[data-cookie-settings]')) { show(true); return; }
    if (target.closest('[data-cookie-save]')) { save(preferences.checked, analytics.checked); }
  });
  reopen?.addEventListener('click', () => show(true));
})();


// Interface options: persistent WoW cursor preference and a future sound setting slot.
(() => {
  const cursorToggle = document.querySelector('[data-wow-cursor-toggle]');
  const options = document.querySelector('[data-interface-options]');
  if (!cursorToggle) return;

  const optionsTrigger = options?.querySelector('.interface-options-trigger');
  const closeButton = options?.querySelector('[data-interface-options-close]');
  const status = options?.querySelector('[data-wow-cursor-status]');
  const storageKey = 'yaniel_wow_cursor_enabled_v1';
  let enabled = true;

  try {
    const saved = window.localStorage.getItem(storageKey);
    if (saved === '0') enabled = false;
    else if (saved === '1') enabled = true;
  } catch (_) {}

  const render = () => {
    document.documentElement.dataset.wowCursor = enabled ? 'on' : 'off';
    cursorToggle.checked = enabled;
    if (status) status.textContent = enabled ? 'Cursor de WoW activado' : 'Cursor de WoW desactivado';
  };

  const closeOptions = () => {
    if (!options || !options.open) return;
    options.open = false;
    optionsTrigger?.focus();
  };

  render();

  cursorToggle.addEventListener('change', () => {
    enabled = cursorToggle.checked;
    try {
      window.localStorage.setItem(storageKey, enabled ? '1' : '0');
    } catch (_) {}
    render();
  });

  closeButton?.addEventListener('click', closeOptions);

  options?.addEventListener('toggle', () => {
    optionsTrigger?.setAttribute('aria-expanded', String(options.open));
  });

  document.addEventListener('click', event => {
    if (options?.open && !options.contains(event.target)) {
      options.open = false;
    }
  });

  options?.addEventListener('keydown', event => {
    if (event.key === 'Escape' && options.open) {
      event.preventDefault();
      closeOptions();
    }
  });
})();
