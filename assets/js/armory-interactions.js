(() => {
  'use strict';

  const armory = document.querySelector('.mvc-armory');
  if (!armory) return;

  // Specialization switching is enabled only when both saved specs are present.
  const controls = armory.querySelector('[data-armory-spec-controls]');
  const specButtons = Array.from(armory.querySelectorAll('[data-armory-spec-switch]'));
  const specPanels = Array.from(armory.querySelectorAll('[data-armory-spec-panel]'));

  if (controls && specButtons.length > 1 && specPanels.length > 1) {
    const activateSpec = (index) => {
      const selected = String(index);
      const valid = specButtons.some((button) => button.dataset.armorySpecSwitch === selected);
      if (!valid) return;

      specButtons.forEach((button) => {
        const active = button.dataset.armorySpecSwitch === selected;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
      });

      specPanels.forEach((panel) => {
        panel.hidden = panel.dataset.armorySpecPanel !== selected;
      });
    };

    const initialButton = specButtons.find((button) => button.getAttribute('aria-pressed') === 'true')
      || specButtons[0];
    controls.hidden = false;
    activateSpec(initialButton.dataset.armorySpecSwitch);

    specButtons.forEach((button) => {
      button.addEventListener('click', () => activateSpec(button.dataset.armorySpecSwitch));
    });
  }

  // Use a local, text-only tooltip so the armory never depends on Warmane globals.
  const tooltipTargets = Array.from(armory.querySelectorAll('[data-armory-tooltip]'));
  if (!tooltipTargets.length) return;

  const tooltip = document.createElement('div');
  tooltip.className = 'armory-follow-tooltip';
  tooltip.id = 'armory-follow-tooltip';
  tooltip.setAttribute('role', 'tooltip');
  tooltip.hidden = true;
  document.body.appendChild(tooltip);

  let currentTarget = null;
  let previousDescription = null;
  let pointerTarget = null;
  let focusTarget = null;

  const restoreDescription = () => {
    if (!currentTarget) return;
    if (previousDescription === null) currentTarget.removeAttribute('aria-describedby');
    else currentTarget.setAttribute('aria-describedby', previousDescription);
    currentTarget = null;
    previousDescription = null;
  };

  const placeTooltip = (x, y) => {
    const gap = 14;
    const bounds = tooltip.getBoundingClientRect();
    let left = x + gap;
    let top = y + gap;

    if (left + bounds.width > window.innerWidth - 8) left = x - bounds.width - gap;
    if (top + bounds.height > window.innerHeight - 8) top = y - bounds.height - gap;

    left = Math.max(8, Math.min(left, window.innerWidth - bounds.width - 8));
    top = Math.max(8, Math.min(top, window.innerHeight - bounds.height - 8));
    tooltip.style.left = left + 'px';
    tooltip.style.top = top + 'px';
  };

  const showTooltip = (target, x, y) => {
    const message = (target.dataset.armoryTooltip || '').trim();
    if (!message) return;

    if (currentTarget !== target) {
      restoreDescription();
      currentTarget = target;
      previousDescription = target.getAttribute('aria-describedby');
      target.setAttribute('aria-describedby', tooltip.id);
    }

    tooltip.textContent = message;
    tooltip.hidden = false;
    placeTooltip(x, y);
  };

  const hideTooltip = () => {
    tooltip.hidden = true;
    restoreDescription();
  };

  tooltipTargets.forEach((target) => {
    // Keep the native title as a no-JavaScript fallback; JS replaces it visually.
    target.removeAttribute('title');
    target.addEventListener('pointerenter', (event) => {
      if (event.pointerType === 'touch') return;
      pointerTarget = target;
      showTooltip(target, event.clientX, event.clientY);
    });
    target.addEventListener('pointermove', (event) => {
      if (pointerTarget === target) placeTooltip(event.clientX, event.clientY);
    });
    target.addEventListener('pointerleave', () => {
      if (pointerTarget === target) pointerTarget = null;
      if (focusTarget === target) {
        const rect = target.getBoundingClientRect();
        showTooltip(target, rect.left + rect.width / 2, rect.top + rect.height / 2);
      } else {
        hideTooltip();
      }
    });
    target.addEventListener('focus', () => {
      focusTarget = target;
      const rect = target.getBoundingClientRect();
      showTooltip(target, rect.left + rect.width / 2, rect.top + rect.height / 2);
    });
    target.addEventListener('blur', () => {
      if (focusTarget === target) focusTarget = null;
      if (pointerTarget === target) return;
      hideTooltip();
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || tooltip.hidden) return;
    pointerTarget = null;
    focusTarget = null;
    hideTooltip();
  });
})();