(() => {
  'use strict';

  const root = document.querySelector('[data-xp-calculator]');
  if (!root) return;

  // XP necesaria para avanzar del nivel indicado al siguiente en WotLK 3.3.5a.
  const xpPerLevel = [
    400,900,1400,2100,2800,3600,4500,5400,6500,7600,
    8700,9800,11000,12300,13600,15000,16400,17800,19300,20800,
    22400,24000,25500,27200,28900,30500,32200,33900,36300,38800,
    41600,44600,48000,51400,55000,58700,62400,66200,70200,74300,
    78500,82800,87100,91600,96300,101000,105800,110700,115700,120900,
    126100,131500,137000,142500,148200,154000,159900,165800,172000,290000,
    317000,349000,386000,428000,475000,527000,585000,648000,717000,1523800,
    1539600,1555700,1571800,1587900,1604200,1620700,1637400,1653900,1670800
  ];

  const cumulative = [0];
  xpPerLevel.forEach(value => cumulative.push(cumulative[cumulative.length - 1] + value));
  const totalXpTo80 = cumulative[79];
  const fmt = value => new Intl.NumberFormat('es-ES').format(Math.max(0, Math.floor(value)));

  const levelInput = root.querySelector('[data-xp-level]');
  const currentInput = root.querySelector('[data-xp-current]');
  const targetInput = root.querySelector('[data-xp-target]');
  const to80Output = root.querySelector('[data-xp-to-80]');
  const targetOutput = root.querySelector('[data-xp-to-target]');
  const levelsOutput = root.querySelector('[data-xp-levels]');
  const levelsRangeOutput = root.querySelector('[data-xp-levels-range]');
  const progressLabel = root.querySelector('[data-xp-progress-label]');
  const progressBar = root.querySelector('[data-xp-progress-bar]');
  const totalProgressLabel = root.querySelector('[data-xp-total-progress-label]');
  const totalProgressBar = root.querySelector('[data-xp-total-progress-bar]');
  const earnedOutput = root.querySelector('[data-xp-earned]');
  const remainingOutput = root.querySelector('[data-xp-remaining]');
  const errorOutput = root.querySelector('[data-xp-error]');
  const rows = root.querySelector('[data-xp-rows]');

  for (let level = 2; level <= 80; level += 1) {
    const option = document.createElement('option');
    option.value = String(level);
    option.textContent = 'Nivel ' + level;
    if (level === 80) option.selected = true;
    targetInput.append(option);
  }

  const tableRows = xpPerLevel.map((needed, index) => {
    const level = index + 1;
    const row = document.createElement('tr');
    row.dataset.level = String(level);
    row.innerHTML = '<td>' + level + ' → ' + (level + 1) + '</td><td>' + fmt(needed) + '</td><td>' + fmt(cumulative[index + 1]) + '</td>';
    rows.append(row);
    return row;
  });

  function update() {
    const requestedLevel = Math.min(80, Math.max(1, Number.parseInt(levelInput.value, 10) || 1));
    let level = requestedLevel;
    const enteredXp = Number.parseInt(currentInput.value, 10);
    const requestedXp = Number.isFinite(enteredXp) ? enteredXp : 0;
    let currentXp = Math.max(0, requestedXp);

    // If the entered XP reaches a level threshold, carry the overflow forward.
    while (level < 80 && currentXp >= xpPerLevel[level - 1]) {
      currentXp -= xpPerLevel[level - 1];
      level += 1;
    }
    if (level === 80) currentXp = 0;

    const target = Math.min(80, Math.max(level, Number.parseInt(targetInput.value, 10) || 80));
    const neededThisLevel = xpPerLevel[level - 1] || 0;
    const totalCurrent = Math.min(totalXpTo80, cumulative[level - 1] + currentXp);
    const xpTo80 = Math.max(0, totalXpTo80 - totalCurrent);
    const xpToTarget = Math.max(0, cumulative[target - 1] - totalCurrent);
    const levelsToTarget = Math.max(0, target - level);
    const totalPercent = totalXpTo80 > 0 ? (totalCurrent / totalXpTo80) * 100 : 100;
    const currentPercent = neededThisLevel > 0 ? (currentXp / neededThisLevel) * 100 : 100;
    const normalized = level !== requestedLevel || requestedXp < 0 || (level === 80 && requestedXp > 0);

    levelInput.value = String(level);
    targetInput.value = String(target);
    currentInput.removeAttribute('max');
    currentInput.value = String(currentXp);

    to80Output.textContent = fmt(xpTo80);
    targetOutput.textContent = fmt(xpToTarget);
    levelsOutput.textContent = String(levelsToTarget);
    levelsRangeOutput.textContent = levelsToTarget > 0
      ? level + ' → ' + target
      : 'Objetivo alcanzado';
    progressLabel.textContent = level === 80
      ? 'Nivel máximo alcanzado'
      : fmt(currentXp) + ' / ' + fmt(neededThisLevel) + ' XP';
    progressBar.style.width = currentPercent + '%';
    totalProgressLabel.textContent = totalPercent.toFixed(2).replace('.', ',') + '%';
    totalProgressBar.style.width = totalPercent + '%';
    earnedOutput.textContent = fmt(totalCurrent) + ' XP conseguidos';
    remainingOutput.textContent = fmt(xpTo80) + ' XP restantes';
    errorOutput.textContent = normalized
      ? 'La XP introducida se ha ajustado automáticamente al nivel correspondiente.'
      : '';

    tableRows.forEach(row => {
      const rowLevel = Number(row.dataset.level);
      row.classList.toggle('is-current', rowLevel === level);
      row.classList.toggle('is-target', rowLevel + 1 === target);
      row.classList.toggle('is-complete', rowLevel < level);
    });
  }

  [levelInput, currentInput, targetInput].forEach(input => input.addEventListener('input', update));
  root.querySelector('[data-xp-reset]').addEventListener('click', () => {
    levelInput.value = '1';
    currentInput.value = '0';
    targetInput.value = '80';
    update();
  });
  update();
})();
