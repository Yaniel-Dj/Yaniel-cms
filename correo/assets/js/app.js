(() => {
  'use strict';
  const root = document.documentElement;
  const button = document.querySelector('[data-theme-toggle]');
  const icon = document.querySelector('[data-theme-icon]');
  const key = 'yaniel-mail-theme';

  let theme = 'dark';
  try {
    const stored = window.localStorage.getItem(key);
    theme = stored === 'light' || stored === 'dark' ? stored : 'dark';
  } catch (_) {
    theme = 'dark';
  }

  const applyTheme = (nextTheme) => {
    theme = nextTheme === 'light' ? 'light' : 'dark';
    root.dataset.theme = theme;
    if (icon) icon.textContent = theme === 'dark' ? '☾' : '☀';
    if (button) {
      const label = theme === 'dark' ? 'Tema oscuro activo. Cambiar a tema claro' : 'Tema claro activo. Cambiar a tema oscuro';
      button.setAttribute('aria-label', label);
      button.setAttribute('title', label);
    }
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'dark' ? '#111827' : '#f5f7fb');
  };

  applyTheme(theme);
  if (button) {
    button.addEventListener('click', () => {
      const nextTheme = theme === 'dark' ? 'light' : 'dark';
      applyTheme(nextTheme);
      try { window.localStorage.setItem(key, nextTheme); } catch (_) {}
    });
  }
})();
