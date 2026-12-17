'use strict';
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


// Wintergrasp countdown: starts from the timer persisted by AzerothCore.
(() => {
  const clock = document.querySelector('[data-wintergrasp-countdown]');
  if (!clock) return;

  const initialSeconds = Number.parseInt(clock.dataset.remainingSeconds || '0', 10);
  if (!Number.isFinite(initialSeconds) || initialSeconds < 0) return;

  const hoursNode = clock.querySelector('[data-wg-hours]');
  const minutesNode = clock.querySelector('[data-wg-minutes]');
  const secondsNode = clock.querySelector('[data-wg-seconds]');
  const phaseNode = document.querySelector('[data-wintergrasp-phase]');
  const captionNode = document.querySelector('[data-wintergrasp-caption]');
  const english = document.documentElement.lang === 'en';
  const startedAt = Date.now();
  let refreshScheduled = false;

  const pad = (value) => String(value).padStart(2, '0');
  const update = () => {
    const elapsed = Math.floor((Date.now() - startedAt) / 1000);
    const remaining = Math.max(0, initialSeconds - elapsed);
    const hours = Math.floor(remaining / 3600);
    const minutes = Math.floor((remaining % 3600) / 60);
    const seconds = remaining % 60;

    if (hoursNode) hoursNode.textContent = pad(hours);
    if (minutesNode) minutesNode.textContent = pad(minutes);
    if (secondsNode) secondsNode.textContent = pad(seconds);

    if (remaining === 0 && !refreshScheduled) {
      refreshScheduled = true;
      if (phaseNode) phaseNode.textContent = english ? 'Updating battlefield status' : 'Actualizando estado del campo de batalla';
      if (captionNode) captionNode.textContent = english ? 'Refreshing realm data' : 'Actualizando datos del reino';
      window.setTimeout(() => window.location.reload(), 65000);
    }
  };

  update();
  window.setInterval(update, 1000);
})();
