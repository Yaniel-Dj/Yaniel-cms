// Efectos breves de interfaz para YanielCMS. Se generan localmente con Web Audio.
(() => {
  'use strict';

  const storageKey = 'yaniel_page_sounds_enabled_v1';
  const soundPatterns = {
    'map-open': [
      { frequency: 523.25, delay: 0, duration: 0.14, volume: 0.035, wave: 'sine' },
      { frequency: 659.25, delay: 0.075, duration: 0.18, volume: 0.026, wave: 'triangle' }
    ],
    'map-select': [
      { frequency: 659.25, delay: 0, duration: 0.11, volume: 0.032, wave: 'triangle' },
      { frequency: 880, delay: 0.055, duration: 0.16, volume: 0.024, wave: 'sine' }
    ],
    'map-back': [
      { frequency: 659.25, delay: 0, duration: 0.12, volume: 0.026, wave: 'sine' },
      { frequency: 493.88, delay: 0.07, duration: 0.16, volume: 0.022, wave: 'triangle' }
    ],
    'map-tab': [
      { frequency: 587.33, delay: 0, duration: 0.09, volume: 0.024, wave: 'triangle' },
      { frequency: 783.99, delay: 0.045, duration: 0.12, volume: 0.018, wave: 'sine' }
    ],
    'map-marker': [
      { frequency: 739.99, delay: 0, duration: 0.085, volume: 0.022, wave: 'sine' },
      { frequency: 987.77, delay: 0.035, duration: 0.12, volume: 0.016, wave: 'triangle' }
    ],
    'map-zoom': [
      { frequency: 783.99, delay: 0, duration: 0.055, volume: 0.012, wave: 'triangle' }
    ]
  };

  let enabled = true;
  let audioContext = null;
  let lastZoomSoundAt = 0;

  try {
    const saved = window.localStorage.getItem(storageKey);
    if (saved === '0') enabled = false;
    else if (saved === '1') enabled = true;
  } catch (_) {}

  const playNote = (context, note, startAt) => {
    const oscillator = context.createOscillator();
    const gain = context.createGain();
    const start = startAt + note.delay;
    const end = start + note.duration;

    oscillator.type = note.wave || 'sine';
    oscillator.frequency.setValueAtTime(note.frequency, start);
    gain.gain.setValueAtTime(0.0001, start);
    gain.gain.exponentialRampToValueAtTime(note.volume, start + 0.012);
    gain.gain.exponentialRampToValueAtTime(0.0001, end);

    oscillator.connect(gain);
    gain.connect(context.destination);
    oscillator.start(start);
    oscillator.stop(end + 0.02);
  };

  const play = name => {
    if (!enabled || !Object.prototype.hasOwnProperty.call(soundPatterns, name)) return;
    if (name === 'map-zoom') {
      const now = Date.now();
      if (now - lastZoomSoundAt < 190) return;
      lastZoomSoundAt = now;
    }

    try {
      const AudioContextClass = window.AudioContext || window.webkitAudioContext;
      if (!AudioContextClass) return;
      if (!audioContext) audioContext = new AudioContextClass();
      if (audioContext.state === 'suspended') {
        const resume = audioContext.resume();
        if (resume && typeof resume.catch === 'function') resume.catch(() => {});
      }
      const startAt = audioContext.currentTime + 0.012;
      soundPatterns[name].forEach(note => playNote(audioContext, note, startAt));
    } catch (_) {
      // Los sonidos son opcionales: nunca deben interrumpir el mapa si el navegador no los admite.
    }
  };

  document.addEventListener('yaniel:ui-sound', event => {
    const name = event.detail && event.detail.name;
    if (typeof name === 'string') play(name);
  });

  document.addEventListener('yaniel:ui-sounds-setting', event => {
    if (!event.detail || typeof event.detail.enabled !== 'boolean') return;
    enabled = event.detail.enabled;
    try {
      window.localStorage.setItem(storageKey, enabled ? '1' : '0');
    } catch (_) {}
  });

  window.YanielSounds = Object.freeze({ play });
})();
