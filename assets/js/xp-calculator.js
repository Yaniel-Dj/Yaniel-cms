(() => {
  'use strict';

  const root = document.querySelector('[data-xp-calculator]');
  if (!root) return;

  // XP required to advance from each level to the next in WotLK, levels 1–79.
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
  const fmt = value => new Intl.NumberFormat('es-ES').format(Math.max(0, Math.floor(value)));

  const levelInput = root.querySelector('[data-xp-level]');
  const currentInput = root.querySelector('[data-xp-current]');
  const targetInput = root.querySelector('[data-xp-target]');
  const to80Output = root.querySelector('[data-xp-to-80]');
  const targetOutput = root.querySelector('[data-xp-to-target]');
  const progressLabel = root.querySelector('[data-xp-progress-label]');
  const progressBar = root.querySelector('[data-xp-progress-bar]');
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
    const level = Math.min(80, Math.max(1, Number.parseInt(levelInput.value, 10) || 1));
    const target = Math.min(80, Math.max(level, Number.parseInt(targetInput.value, 10) || 80));
    const currentRaw = Math.max(0, Number.parseInt(currentInput.value, 10) || 0);
    const neededThisLevel = xpPerLevel[level - 1] || 0;
    const currentXp = level === 80 ? 0 : Math.min(currentRaw, neededThisLevel);
    const totalCurrent = cumulative[level - 1] + currentXp;
    const xpTo80 = Math.max(0, cumulative[79] - totalCurrent);
    const xpToTarget = Math.max(0, cumulative[target - 1] - totalCurrent);

    levelInput.value = String(level);
    targetInput.value = String(target);
    currentInput.max = String(neededThisLevel);
    if (level === 80) currentInput.value = '0';
    else if (currentRaw !== currentXp) currentInput.value = String(currentXp);

    to80Output.textContent = fmt(xpTo80);
    targetOutput.textContent = fmt(xpToTarget);
    progressLabel.textContent = level === 80 ? 'Nivel máximo alcanzado' : fmt(currentXp) + ' / ' + fmt(neededThisLevel) + ' XP';
    progressBar.style.width = (level === 80 ? 100 : (currentXp / neededThisLevel) * 100) + '%';
    errorOutput.textContent = currentRaw > neededThisLevel && level < 80
      ? 'La XP acumulada no puede superar la necesaria para subir de nivel; se ha ajustado al máximo.'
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
