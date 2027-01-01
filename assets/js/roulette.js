(() => {
  'use strict';

  const page = document.querySelector('[data-roulette-page]');
  if (!page) return;

  const wheel = page.querySelector('[data-roulette-wheel]');
  const slices = page.querySelector('[data-wheel-slices]');
  const form = page.querySelector('[data-roulette-form]');
  const character = page.querySelector('[data-roulette-character]');
  const submit = page.querySelector('[data-roulette-submit]');
  const status = page.querySelector('[data-roulette-status]');
  const resultPanel = page.querySelector('[data-roulette-result]');
  const resultName = page.querySelector('[data-roulette-result-name]');
  const resultMessage = page.querySelector('[data-roulette-result-message]');
  const odds = page.querySelector('[data-roulette-odds]');
  const dataNode = page.querySelector('#roulette-prizes-data');

  if (!wheel || !slices || !dataNode) return;

  let configuredPrizes = [];
  try {
    configuredPrizes = JSON.parse(dataNode.textContent || '[]');
  } catch (error) {
    configuredPrizes = [];
  }

  const colors = ['#a82e35', '#176a72', '#b47a23', '#344f8d', '#753d82', '#34734f', '#a34e27', '#46606c'];
  const center = 250;
  const radius = 225;
  let currentRotation = 0;
  let activeSegments = [];
  let busy = false;

  const polar = (angle, distance) => {
    const radians = angle * Math.PI / 180;
    return { x: center + Math.cos(radians) * distance, y: center + Math.sin(radians) * distance };
  };

  const svgElement = (name, attributes = {}) => {
    const element = document.createElementNS('http://www.w3.org/2000/svg', name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, String(value)));
    return element;
  };

  const selectedLevel = () => {
    const option = character && character.options[character.selectedIndex];
    return option ? Number(option.dataset.level || 0) : 0;
  };

  const eligiblePrizes = () => configuredPrizes.filter((prize) => {
    const weight = Number(prize.weight || 0);
    const level = prize.level === null ? null : Number(prize.level);
    return weight > 0 && (level === null || selectedLevel() < level);
  });

  const renderOdds = (segments) => {
    if (!odds) return;
    odds.replaceChildren();
    const total = segments.reduce((sum, prize) => sum + Number(prize.weight), 0);
    segments.forEach((prize, index) => {
      const item = document.createElement('li');
      const dot = document.createElement('span');
      dot.className = 'roulette-prize-dot';
      dot.style.setProperty('--prize-index', String(index));
      dot.style.background = colors[index % colors.length];
      const name = document.createElement('span');
      name.textContent = prize.name;
      const chance = document.createElement('strong');
      chance.textContent = total > 0 ? (Number(prize.weight) * 100 / total).toFixed(1) + '%' : '0%';
      item.append(dot, name, chance);
      odds.append(item);
    });
  };

  const drawWheel = (segments) => {
    activeSegments = segments.filter((prize) => Number(prize.weight) > 0);
    slices.replaceChildren();

    const total = activeSegments.reduce((sum, prize) => sum + Number(prize.weight), 0);
    if (!activeSegments.length || total <= 0) {
      const empty = svgElement('circle', { cx: center, cy: center, r: radius, fill: '#273343' });
      slices.append(empty);
      renderOdds([]);
      return;
    }

    let angle = -90;
    activeSegments.forEach((prize, index) => {
      const sweep = Number(prize.weight) / total * 360;
      const end = angle + sweep;
      const first = polar(angle, radius);
      const last = polar(end, radius);
      const largeArc = sweep > 180 ? 1 : 0;
      const path = svgElement('path', {
        d: `M ${center} ${center} L ${first.x.toFixed(3)} ${first.y.toFixed(3)} A ${radius} ${radius} 0 ${largeArc} 1 ${last.x.toFixed(3)} ${last.y.toFixed(3)} Z`,
        fill: colors[index % colors.length],
        class: 'roulette-wheel-sector'
      });
      slices.append(path);

      if (sweep >= 10) {
        const label = svgElement('text', {
          x: center,
          y: center - 145,
          'text-anchor': 'middle',
          'dominant-baseline': 'middle',
          class: 'roulette-wheel-label',
          transform: `rotate(${(angle + end) / 2} ${center} ${center})`
        });
        const text = String(prize.name);
        label.textContent = text.length > 18 ? text.slice(0, 16) + '…' : text;
        slices.append(label);
      }
      angle = end;
    });

    renderOdds(activeSegments);
  };

  const cssRotation = () => {
    const transform = getComputedStyle(wheel).transform;
    if (!transform || transform === 'none') return currentRotation;
    const matrix = transform.match(/^matrix\(([^)]+)\)$/);
    if (!matrix) return currentRotation;
    const values = matrix[1].split(',').map(Number);
    if (values.length < 2 || !Number.isFinite(values[0]) || !Number.isFinite(values[1])) return currentRotation;
    const degrees = Math.atan2(values[1], values[0]) * 180 / Math.PI;
    return (degrees % 360 + 360) % 360;
  };

  const freezeWheel = () => {
    const rotation = cssRotation();
    wheel.classList.remove('is-waiting');
    wheel.style.animation = 'none';
    wheel.style.transition = 'none';
    wheel.style.transform = `rotate(${rotation}deg)`;
    void wheel.getBoundingClientRect();
    currentRotation = rotation;
    return rotation;
  };

  const showResult = (message, prizeName) => {
    resultName.textContent = prizeName || 'Giro completado';
    resultMessage.textContent = message;
    resultPanel.hidden = false;
    status.textContent = 'La ruleta ha terminado. ¡Gracias por jugar!';
  };

  const newOperationKey = () => {
    const field = form && form.querySelector('input[name="_operation"]');
    if (!field || !window.crypto || !window.crypto.getRandomValues) return;
    const bytes = new Uint8Array(24);
    window.crypto.getRandomValues(bytes);
    field.value = Array.from(bytes, (value) => value.toString(16).padStart(2, '0')).join('');
  };

  const stopOnPrize = (segments, winningIndex, message, prizeName) => {
    const current = freezeWheel();
    drawWheel(segments);

    const total = segments.reduce((sum, prize) => sum + Number(prize.weight), 0);
    let passed = 0;
    let winningMiddle = null;
    segments.forEach((prize, index) => {
      const sweep = Number(prize.weight) / total * 360;
      if (index === winningIndex) winningMiddle = -90 + passed + sweep / 2;
      passed += sweep;
    });

    if (winningMiddle === null) {
      throw new Error('El servidor devolvió una casilla de premio no válida.');
    }

    const target = (270 - winningMiddle + 360) % 360;
    const extraTurns = 5 + Math.floor(Math.random() * 3);
    const delta = (target - current + 360) % 360 + extraTurns * 360;
    const finalRotation = current + delta;
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    wheel.style.transition = `transform ${reducedMotion ? 1200 : 5200}ms cubic-bezier(0.12, 0.76, 0.12, 1)`;
    wheel.style.transform = `rotate(${finalRotation}deg)`;

    const finish = (event) => {
      if (event && (event.target !== wheel || event.propertyName !== 'transform')) return;
      wheel.removeEventListener('transitionend', finish);
      wheel.style.transition = 'none';
      currentRotation = finalRotation % 360;
      submit.disabled = !page.dataset.rouletteActive || page.dataset.rouletteActive === 'false';
      submit.innerHTML = '<span aria-hidden="true">✦</span> Girar otra vez';
      newOperationKey();
      showResult(message, prizeName);
      busy = false;
    };
    wheel.addEventListener('transitionend', finish);
    window.setTimeout(() => {
      if (busy) finish();
    }, reducedMotion ? 1500 : 5600);
  };

  drawWheel(eligiblePrizes());
  if (page.dataset.rouletteActive === 'false' && submit) submit.disabled = true;

  if (character) {
    character.addEventListener('change', () => {
      if (!busy) {
        resultPanel.hidden = true;
        drawWheel(eligiblePrizes());
      }
    });
  }

  if (form && submit) {
    form.addEventListener('submit', async (event) => {
      if (busy) {
        event.preventDefault();
        return;
      }

      event.preventDefault();
      const selected = character && character.options[character.selectedIndex];
      if (!selected || selected.disabled) {
        status.textContent = 'Selecciona un personaje que esté desconectado.';
        return;
      }

      const segments = eligiblePrizes();
      if (!segments.length) {
        status.textContent = 'No hay premios disponibles para este personaje.';
        return;
      }

      busy = true;
      resultPanel.hidden = true;
      submit.disabled = true;
      submit.textContent = 'La rueda está girando…';
      status.textContent = 'La ruleta está girando. Espera a que se detenga…';
      wheel.style.setProperty('--roulette-start', `${currentRotation}deg`);
      wheel.style.animation = '';
      wheel.classList.add('is-waiting');

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          credentials: 'same-origin',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        });

        const contentType = response.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
          throw new Error('El servidor no devolvió una confirmación JSON.');
        }

        const data = await response.json();
        if (!data.ok) {
          freezeWheel();
          status.textContent = data.message || 'No se pudo realizar el giro.';
          newOperationKey();
          if (data.retryable) {
            submit.disabled = false;
            submit.innerHTML = '<span aria-hidden="true">✦</span> Intentar de nuevo';
          } else {
            submit.disabled = true;
            status.textContent += ' No repitas el giro; actualiza la página o contacta con un GM para comprobar el estado.';
          }
          busy = false;
          return;
        }

        if (!Array.isArray(data.segments) || !Number.isInteger(data.winningIndex)
          || data.winningIndex < 0 || data.winningIndex >= data.segments.length) {
          throw new Error('La respuesta del servidor no contiene el premio final.');
        }

        stopOnPrize(data.segments, data.winningIndex, data.message, data.prizeName);
      } catch (error) {
        freezeWheel();
        submit.disabled = true;
        status.textContent = 'No se pudo confirmar el resultado. No vuelvas a girar todavía; actualiza la página y comprueba tu oro o contacta con un GM.';
        busy = false;
      }
    });
  }
})();
