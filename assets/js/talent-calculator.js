(() => {
  'use strict';

  const root = document.getElementById('yaniel-talent-calculator');
  if (!root) return;

  const $ = (id) => document.getElementById(id);
  const base = '/assets/img/calculador-talentos/';
  const picker = $('talent-class-picker');
  const treesEl = $('talent-trees');
  const status = $('talent-status');
  const detail = $('talent-detail');
  const tooltip = $('talent-tooltip');
  const level = $('talent-level');

  let data = null;
  let currentClass = 'Warrior';
  let selectedTree = 0;
  let selectedTalentId = null;
  let tooltipTarget = null;
  const spent = {};

  const esc = (value) => String(value).replace(/[&<>"]/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'
  })[character]);

  const classData = () => data.classes[currentClass];
  const ranks = () => spent[currentClass] || (spent[currentClass] = {});
  const pointsMax = () => Math.max(0, Math.min(71, Number(level.value) - 9));
  const total = () => Object.values(ranks()).reduce((sum, rank) => sum + Number(rank || 0), 0);
  const treePoints = (treeIndex) => classData().talents
    .filter((talent) => talent.tree === treeIndex)
    .reduce((sum, talent) => sum + Number(ranks()[talent.id] || 0), 0);
  const byId = (id) => classData().talents.find((talent) => talent.id === Number(id));
  const i18n = window.YanielTalentI18n || { name: (value) => value, tree: (value) => value, description: (value) => value };
  const talentLabel = (talent) => talent && (talent.nameEs || i18n.name(talent.name));
  const treeLabel = (tree) => tree.nameEs || i18n.tree(tree.name);
  const localizedDescriptions = (talent) => (talent.descriptionsEs || talent.descriptions || []).map((description) => {
    const cleanDescription = String(description).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
    return talent.descriptionsEs ? cleanDescription : i18n.description(cleanDescription);
  });

  function setStatus(message) {
    status.textContent = message || '';
  }

  function iconPath(talent, inactive) {
    const tree = classData().trees[talent.tree];
    const suffix = inactive ? '-off' : '';
    return base + 'shared/global/talents/' + currentClass.toLowerCase()
      + '/images/' + tree.key + '/' + talent.icon + suffix + '.jpg';
  }

  function unlocked(talent) {
    const pointsNeeded = (Number(talent.row) - 1) * 5;
    const requiredTalent = talent.requires === null || talent.requires === undefined
      ? null
      : byId(talent.requires);
    const hasRequiredTalent = !requiredTalent
      || Number(ranks()[requiredTalent.id] || 0) >= Number(talent.requiresRank || 1);

    return treePoints(talent.tree) >= pointsNeeded && hasRequiredTalent;
  }

  function hasInvestedDependents(id) {
    return classData().talents.some((talent) =>
      Number(talent.requires) === Number(id) && Number(ranks()[talent.id] || 0) > 0
    );
  }

  function canRemove(talent) {
    const currentRank = Number(ranks()[talent.id] || 0);
    if (currentRank <= 0 || hasInvestedDependents(talent.id)) return false;

    const remainingTreePoints = treePoints(talent.tree) - 1;
    return classData().talents.every((other) => {
      const otherRank = Number(ranks()[other.id] || 0);
      if (other.tree !== talent.tree || other.id === talent.id || otherRank <= 0) return true;
      return remainingTreePoints >= (Number(other.row) - 1) * 5;
    });
  }

  function bindImageFallbacks(scope) {
    scope.querySelectorAll('img[data-fallback-image]').forEach((image) => {
      const parent = image.parentElement;
      const markLoaded = () => parent && parent.classList.add('has-image');
      const markMissing = () => {
        image.hidden = true;
        if (parent) parent.classList.add('no-image');
      };

      image.addEventListener('load', markLoaded, { once: true });
      image.addEventListener('error', markMissing, { once: true });
      if (image.complete) {
        if (image.naturalWidth > 0) markLoaded();
        else markMissing();
      }
    });
  }

  function renderPicker() {
    picker.innerHTML = Object.entries(data.classes).map(([key, classInfo]) => {
      const initial = esc(classInfo.label.slice(0, 1).toUpperCase());
      return '<button type="button" class="talent-class' + (key === currentClass ? ' active' : '')
        + '" data-class="' + esc(key) + '" aria-pressed="' + (key === currentClass ? 'true' : 'false') + '">'
        + '<span class="talent-class-placeholder" aria-hidden="true">' + initial + '</span>'
        + '<img data-fallback-image loading="lazy" src="' + base + 'class-images/' + esc(classInfo.key)
        + '.png" alt="">'
        + '<span class="talent-class-name">' + esc(classInfo.label) + '</span></button>';
    }).join('');
    bindImageFallbacks(picker);
  }

  function renderDetail(talent) {
    if (!talent) {
      detail.innerHTML = '<div class="talent-detail-icon"><span class="talent-detail-placeholder">✦</span></div>'
        + '<div><strong>Detalles del talento</strong><p>Selecciona un talento para consultar sus rangos y requisitos.</p></div>';
      return;
    }

    const rank = Number(ranks()[talent.id] || 0);
    const requirement = talent.requires === null || talent.requires === undefined ? null : byId(talent.requires);
    const descriptions = localizedDescriptions(talent).map((description, index) =>
      '<span><b>Rango ' + (index + 1) + ':</b> ' + esc(description) + '</span>'
    ).join('');
    const requiredPoints = (Number(talent.row) - 1) * 5;

    detail.innerHTML = '<div class="talent-detail-icon">'
      + '<span class="talent-detail-placeholder" aria-hidden="true">✦</span>'
      + '<img data-fallback-image width="44" height="44" src="' + iconPath(talent, rank === 0) + '" alt="">'
      + '</div><div class="talent-detail-copy">'
      + '<strong>' + esc(talentLabel(talent)) + ' · ' + rank + '/' + Number(talent.max) + '</strong>'
      + '<p>' + (requirement ? 'Requiere ' + esc(talentLabel(requirement)) + ' rango ' + Number(talent.requiresRank || 1) + '. ' : '')
      + 'Requiere ' + requiredPoints + ' puntos en ' + esc(treeLabel(classData().trees[talent.tree])) + '.</p>'
      + '<div class="detail-ranks">' + descriptions + '</div>'
      + '<div class="talent-detail-actions"><button type="button" class="talent-rank-action" data-rank-change="-1"'
      + (rank <= 0 || !canRemove(talent) ? ' disabled' : '') + ' aria-label="Quitar un punto">−</button>'
      + '<span>Rango ' + rank + ' / ' + Number(talent.max) + '</span>'
      + '<button type="button" class="talent-rank-action" data-rank-change="1"'
      + (rank >= Number(talent.max) || !unlocked(talent) || total() >= pointsMax() ? ' disabled' : '')
      + ' aria-label="Añadir un punto">+</button></div></div>';

    bindImageFallbacks(detail);
  }

  function positionTooltip(target) {
    if (!tooltip || tooltip.hidden || !target || !target.isConnected) return;

    const anchor = target.getBoundingClientRect();
    const box = tooltip.getBoundingClientRect();
    const viewportWidth = document.documentElement.clientWidth || window.innerWidth;
    const viewportHeight = document.documentElement.clientHeight || window.innerHeight;
    const margin = 12;
    const gap = 13;

    let left = anchor.right + gap;
    if (left + box.width > viewportWidth - margin) left = anchor.left - box.width - gap;
    left = Math.max(margin, Math.min(left, viewportWidth - box.width - margin));

    let top = anchor.top + (anchor.height - box.height) / 2;
    top = Math.max(margin, Math.min(top, viewportHeight - box.height - margin));

    tooltip.style.left = Math.round(left) + 'px';
    tooltip.style.top = Math.round(top) + 'px';
  }

  function hideTooltip() {
    if (!tooltip) return;
    if (tooltipTarget) tooltipTarget.removeAttribute('aria-describedby');
    tooltipTarget = null;
    tooltip.hidden = true;
    root.classList.remove('has-active-tooltip');
  }

  function showTooltip(talent, target) {
    if (!tooltip || !talent || !target) return;

    if (window.matchMedia && !window.matchMedia('(hover: hover)').matches) {
      selectedTalentId = talent.id;
      renderDetail(talent);
      return;
    }

    const rank = Number(ranks()[talent.id] || 0);
    const maxRank = Number(talent.max);
    const requiredTalent = talent.requires === null || talent.requires === undefined
      ? null
      : byId(talent.requires);
    const requiredPoints = (Number(talent.row) - 1) * 5;
    const requirementLines = [];

    if (requiredTalent) {
      requirementLines.push('Requiere ' + talentLabel(requiredTalent) + ' rango ' + Number(talent.requiresRank || 1) + '.');
    }
    if (requiredPoints > 0) {
      requirementLines.push('Requiere ' + requiredPoints + ' puntos en ' + treeLabel(classData().trees[talent.tree]) + '.');
    }

    const descriptions = localizedDescriptions(talent).map((description, index) =>
      '<div class="talent-tooltip-rank' + (index + 1 === Math.max(1, rank) ? ' current' : '') + '">'
      + '<b>Rango ' + (index + 1) + ':</b> ' + esc(description) + '</div>'
    ).join('');

    const hint = rank >= maxRank
      ? 'Talento completado.'
      : unlocked(talent)
        ? 'Haz clic para aprender o mejorar este talento. Clic derecho para quitar un punto.'
        : 'Talento bloqueado: cumple los requisitos para aprenderlo.';

    tooltip.innerHTML = '<strong class="talent-tooltip-title">' + esc(talentLabel(talent)) + '</strong>'
      + '<div class="talent-tooltip-rankline">Rango ' + rank + '/' + maxRank + '</div>'
      + '<div class="talent-tooltip-descriptions">' + (descriptions || '<span>Sin descripción disponible.</span>') + '</div>'
      + (requirementLines.length ? '<div class="talent-tooltip-requirements">' + requirementLines.map(esc).join('<br>') + '</div>' : '')
      + '<div class="talent-tooltip-hint">' + esc(hint) + '</div>';

    if (tooltipTarget && tooltipTarget !== target) tooltipTarget.removeAttribute('aria-describedby');
    tooltipTarget = target;
    target.setAttribute('aria-describedby', 'talent-tooltip');
    tooltip.hidden = false;
    root.classList.add('has-active-tooltip');
    window.requestAnimationFrame(() => positionTooltip(target));
  }

  function updateSummary() {
    $('talent-spent').textContent = String(total());
    $('talent-available').textContent = String(pointsMax());
  }

  function render() {
    const current = classData();
    const currentRanks = ranks();
    updateSummary();

    treesEl.innerHTML = current.trees.map((tree, treeIndex) => {
      const slots = [];
      for (let row = 1; row <= 11; row += 1) {
        for (let col = 1; col <= 4; col += 1) {
          const talent = current.talents.find((entry) =>
            entry.tree === treeIndex && entry.col === col && entry.row === row
          );

          if (!talent) {
            slots.push('<div class="talent-cell talent-cell-empty" style="grid-column:' + col + ';grid-row:' + row
              + '" data-empty-slot="' + row + '-' + col + '" aria-hidden="true"><span></span></div>');
            continue;
          }

          const rank = Number(currentRanks[talent.id] || 0);
          const state = rank > 0 ? 'chosen' : (unlocked(talent) ? 'available' : 'locked');
          const selected = Number(selectedTalentId) === Number(talent.id);

          slots.push('<div class="talent-cell" style="grid-column:' + col + ';grid-row:' + row + '">'
            + '<button type="button" class="talent-icon ' + state + (selected ? ' selected' : '')
            + '" data-id="' + talent.id + '" aria-label="' + esc(talentLabel(talent)) + ', rango ' + rank + ' de '
            + Number(talent.max) + '" aria-pressed="' + (rank > 0 ? 'true' : 'false') + '">'
            + '<span class="talent-icon-placeholder" aria-hidden="true">✦</span>'
            + '<img data-fallback-image class="talent-icon-image" loading="lazy" src="' + iconPath(talent, rank === 0)
            + '" alt="">'
            + '<span class="talent-rank">' + rank + '/' + Number(talent.max) + '</span>'
            + '</button></div>');
        }
      }

      return '<section class="talent-tree" data-tree-index="' + treeIndex + '">'
        + '<header class="talent-tree-head"><h2>' + esc(treeLabel(tree)) + '</h2><span>'
        + treePoints(treeIndex) + ' puntos</span></header>'
        + '<div class="talent-grid" data-talent-grid data-tree-index="' + treeIndex
        + '" aria-label="Árbol de talentos ' + esc(treeLabel(tree)) + '">' + slots.join('') + '</div></section>';
    }).join('');

    bindImageFallbacks(treesEl);
    window.requestAnimationFrame(drawPrerequisiteArrows);

    if (selectedTalentId !== null) {
      const selected = byId(selectedTalentId);
      if (selected) renderDetail(selected);
      else renderDetail(null);
    }
  }

  function drawPrerequisiteArrows() {
    if (!data || !treesEl.isConnected) return;

    treesEl.querySelectorAll('[data-talent-grid]').forEach((grid) => {
      const treeIndex = Number(grid.dataset.treeIndex);
      const treeTalents = classData().talents.filter((talent) => talent.tree === treeIndex && talent.requires !== null && talent.requires !== undefined);
      if (!treeTalents.length) return;

      const rect = grid.getBoundingClientRect();
      if (!rect.width || !rect.height) return;

      const ns = 'http://www.w3.org/2000/svg';
      const svg = document.createElementNS(ns, 'svg');
      const markerId = 'talent-arrow-' + currentClass.toLowerCase() + '-' + treeIndex;
      svg.setAttribute('class', 'talent-connectors');
      svg.setAttribute('viewBox', '0 0 ' + rect.width + ' ' + rect.height);
      svg.setAttribute('preserveAspectRatio', 'none');
      svg.setAttribute('aria-hidden', 'true');

      const defs = document.createElementNS(ns, 'defs');
      const marker = document.createElementNS(ns, 'marker');
      marker.setAttribute('id', markerId);
      marker.setAttribute('markerWidth', '7');
      marker.setAttribute('markerHeight', '7');
      marker.setAttribute('refX', '5');
      marker.setAttribute('refY', '3.5');
      marker.setAttribute('orient', 'auto');
      const arrowHead = document.createElementNS(ns, 'path');
      arrowHead.setAttribute('d', 'M0,0 L7,3.5 L0,7 Z');
      arrowHead.setAttribute('fill', '#8293a8');
      marker.appendChild(arrowHead);
      defs.appendChild(marker);
      svg.appendChild(defs);

      treeTalents.forEach((talent) => {
        const parent = byId(talent.requires);
        if (!parent) return;
        const parentButton = grid.querySelector('[data-id="' + parent.id + '"]');
        const childButton = grid.querySelector('[data-id="' + talent.id + '"]');
        if (!parentButton || !childButton) return;

        const parentRect = parentButton.getBoundingClientRect();
        const childRect = childButton.getBoundingClientRect();
        const x1 = parentRect.left + parentRect.width / 2 - rect.left;
        const y1 = parentRect.top + parentRect.height / 2 - rect.top;
        const x2 = childRect.left + childRect.width / 2 - rect.left;
        const y2 = childRect.top + childRect.height / 2 - rect.top;
        const dx = x2 - x1;
        const dy = y2 - y1;
        const distance = Math.sqrt(dx * dx + dy * dy) || 1;
        const inset = Math.min(22, distance / 3);
        const ux = dx / distance;
        const uy = dy / distance;
        const line = document.createElementNS(ns, 'line');
        line.setAttribute('x1', String(x1 + ux * inset));
        line.setAttribute('y1', String(y1 + uy * inset));
        line.setAttribute('x2', String(x2 - ux * inset));
        line.setAttribute('y2', String(y2 - uy * inset));

        const requiredRank = Number(talent.requiresRank || 1);
        const hasRequirement = Number(ranks()[parent.id] || 0) >= requiredRank;
        const childRank = Number(ranks()[talent.id] || 0);
        line.setAttribute('stroke', childRank > 0 ? '#e5bd68' : (hasRequirement ? '#78bd91' : '#728197'));
        line.setAttribute('stroke-width', '2');
        line.setAttribute('stroke-linecap', 'round');
        line.setAttribute('marker-end', 'url(#' + markerId + ')');
        line.setAttribute('opacity', childRank > 0 || hasRequirement ? '0.9' : '0.55');
        svg.appendChild(line);
      });

      grid.prepend(svg);
    });
  }

  function change(id, delta) {
    const talent = byId(id);
    if (!talent) return;

    const refreshTooltip = tooltipTarget && Number(tooltipTarget.dataset.id) === Number(id);
    hideTooltip();
    selectedTalentId = talent.id;
    selectedTree = talent.tree;
    const currentRank = Number(ranks()[talent.id] || 0);

    if (delta > 0) {
      if (currentRank >= Number(talent.max)) {
        setStatus('Este talento ya tiene todos sus rangos.');
        renderDetail(talent);
        return;
      }
      if (!unlocked(talent)) {
        setStatus('Necesitas más puntos en este árbol o cumplir el requisito previo.');
        renderDetail(talent);
        return;
      }
      if (total() >= pointsMax()) {
        setStatus('No tienes puntos disponibles para este nivel.');
        renderDetail(talent);
        return;
      }
      ranks()[talent.id] = currentRank + 1;
    } else {
      if (currentRank <= 0) {
        renderDetail(talent);
        return;
      }
      if (!canRemove(talent)) {
        setStatus('Primero debes quitar los talentos que dependen de este o liberar puntos de niveles inferiores.');
        renderDetail(talent);
        return;
      }
      ranks()[talent.id] = currentRank - 1;
      if (ranks()[talent.id] <= 0) delete ranks()[talent.id];
    }

    setStatus('');
    render();
    renderDetail(talent);

    if (refreshTooltip) {
      const refreshedButton = treesEl.querySelector('[data-id="' + talent.id + '"]');
      if (refreshedButton) showTooltip(talent, refreshedButton);
    }
  }

  function resetTree(treeIndex) {
    classData().talents.filter((talent) => talent.tree === treeIndex)
      .forEach((talent) => delete ranks()[talent.id]);
    selectedTree = treeIndex;
    selectedTalentId = null;
    setStatus('Árbol reiniciado.');
    render();
    renderDetail(null);
  }

  function resetAll() {
    spent[currentClass] = {};
    selectedTree = 0;
    selectedTalentId = null;
    setStatus('Todos los árboles de ' + classData().label + ' se han reiniciado.');
    render();
    renderDetail(null);
  }

  function encodeBuild() {
    const payload = { c: currentClass, l: Number(level.value), r: ranks() };
    return btoa(unescape(encodeURIComponent(JSON.stringify(payload))))
      .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
  }

  function decodeBuild(encoded) {
    const base64 = encoded.replace(/-/g, '+').replace(/_/g, '/');
    const padded = base64 + '='.repeat((4 - base64.length % 4) % 4);
    return JSON.parse(decodeURIComponent(escape(atob(padded))));
  }

  function copyFallback(text) {
    const input = document.createElement('textarea');
    input.value = text;
    input.setAttribute('readonly', '');
    input.style.position = 'fixed';
    input.style.opacity = '0';
    document.body.appendChild(input);
    input.select();
    let copied = false;
    try {
      copied = document.execCommand('copy');
    } catch (error) {
      copied = false;
    }
    input.remove();
    return copied;
  }

  async function share() {
    const url = window.location.origin + window.location.pathname + '?build=' + encodeBuild();
    try {
      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        await navigator.clipboard.writeText(url);
      } else if (!copyFallback(url)) {
        throw new Error('El navegador no permite copiar automáticamente.');
      }
      setStatus('Enlace de la build copiado.');
    } catch (error) {
      setStatus(url + ' · ' + (error && error.message ? error.message : 'Copia este enlace manualmente.'));
    }
  }

  function loadBuild() {
    const encoded = new URLSearchParams(window.location.search).get('build');
    if (!encoded) return;

    try {
      const build = decodeBuild(encoded);
      if (!build || !data.classes[build.c]) throw new Error('Clase no válida.');
      currentClass = build.c;

      if (Number.isFinite(Number(build.l))) {
        level.value = String(Math.max(10, Math.min(80, Math.trunc(Number(build.l)))));
      }

      const validRanks = {};
      const savedRanks = build.r && typeof build.r === 'object' ? build.r : {};
      classData().talents.forEach((talent) => {
        const saved = Math.trunc(Number(savedRanks[talent.id] || 0));
        if (saved > 0) validRanks[talent.id] = Math.min(Number(talent.max), saved);
      });
      spent[currentClass] = validRanks;
      setStatus(total() > pointsMax()
        ? 'Build cargada; supera los puntos permitidos para el nivel seleccionado.'
        : 'Build compartida cargada.');
    } catch (error) {
      setStatus('No se pudo leer la build compartida.');
    }
  }

  picker.addEventListener('click', (event) => {
    const button = event.target.closest('[data-class]');
    if (!button) return;
    if (!data) {
      setStatus('La base de talentos todavía no está disponible.');
      return;
    }
    if (!data.classes[button.dataset.class]) return;
    currentClass = button.dataset.class;
    selectedTree = 0;
    selectedTalentId = null;
    renderPicker();
    render();
    renderDetail(null);
    setStatus('Clase seleccionada: ' + classData().label + '. Elige los talentos de sus tres árboles.');
  });

  treesEl.addEventListener('click', (event) => {
    const button = event.target.closest('[data-id]');
    if (!button) return;
    change(button.dataset.id, 1);
  });

  treesEl.addEventListener('contextmenu', (event) => {
    const button = event.target.closest('[data-id]');
    if (!button) return;
    event.preventDefault();
    change(button.dataset.id, -1);
  });

  treesEl.addEventListener('mouseover', (event) => {
    const button = event.target.closest('[data-id]');
    if (!button || !treesEl.contains(button)) return;
    if (event.relatedTarget && button.contains(event.relatedTarget)) return;

    const talent = byId(button.dataset.id);
    if (!talent) return;
    selectedTree = talent.tree;
    treesEl.querySelectorAll('.talent-icon.hovered').forEach((node) => node.classList.remove('hovered'));
    button.classList.add('hovered');
    showTooltip(talent, button);
  });

  treesEl.addEventListener('mouseout', (event) => {
    const button = event.target.closest('[data-id]');
    if (!button || (event.relatedTarget && button.contains(event.relatedTarget))) return;
    button.classList.remove('hovered');
    if (tooltipTarget === button) hideTooltip();
  });

  treesEl.addEventListener('mouseleave', hideTooltip);

  treesEl.addEventListener('focusin', (event) => {
    const button = event.target.closest('[data-id]');
    if (!button || !treesEl.contains(button)) return;
    const talent = byId(button.dataset.id);
    if (!talent) return;
    selectedTree = talent.tree;
    selectedTalentId = talent.id;
    showTooltip(talent, button);
  });

  treesEl.addEventListener('focusout', (event) => {
    const button = event.target.closest('[data-id]');
    if (!button || (event.relatedTarget && button.contains(event.relatedTarget))) return;
    if (tooltipTarget === button) hideTooltip();
  });

  detail.addEventListener('click', (event) => {
    const button = event.target.closest('[data-rank-change]');
    if (!button || selectedTalentId === null) return;
    change(selectedTalentId, Number(button.dataset.rankChange));
  });

  $('talent-reset-tree').addEventListener('click', () => resetTree(selectedTree));
  $('talent-reset-all').addEventListener('click', resetAll);
  $('talent-share').addEventListener('click', share);

  level.addEventListener('change', () => {
    const value = Math.trunc(Number(level.value));
    level.value = String(Math.max(10, Math.min(80, Number.isFinite(value) && value > 0 ? value : 80)));
    setStatus(total() > pointsMax()
      ? 'Has reducido el nivel por debajo de los puntos gastados. La build se conserva.'
      : 'Nivel actualizado.');
    render();
  });

  window.addEventListener('resize', () => {
    hideTooltip();
    window.requestAnimationFrame(drawPrerequisiteArrows);
  });
  window.addEventListener('scroll', hideTooltip, true);

  fetch(root.dataset.dataUrl, { cache: 'no-cache' })
    .then((response) => {
      if (!response.ok) throw new Error('No se pudo cargar la base de talentos (HTTP ' + response.status + ').');
      return response.json();
    })
    .then((json) => {
      if (!json || !json.classes || Object.keys(json.classes).length !== 10) {
        throw new Error('La base de talentos no contiene las diez clases de WotLK.');
      }
      Object.entries(json.classes).forEach(([classKey, classInfo]) => {
        if (!Array.isArray(classInfo.trees) || classInfo.trees.length !== 3 || !Array.isArray(classInfo.talents)) {
          throw new Error('Los datos del árbol de ' + classKey + ' están incompletos.');
        }
      });
      data = json;
      loadBuild();
      renderPicker();
      render();
      if (selectedTalentId === null && !new URLSearchParams(window.location.search).has('build')) {
        setStatus('Guerrero seleccionado. Elige talentos en cualquiera de sus tres árboles.');
      }
      renderDetail(selectedTalentId === null ? null : byId(selectedTalentId));
    })
    .catch((error) => {
      setStatus(error && error.message ? error.message : 'No se pudo iniciar el calculador de talentos.');
      treesEl.innerHTML = '<div class="talent-load-error">No se pudieron cargar los árboles de talentos. Comprueba que wotlk-talent-data.json esté disponible en esta instalación.</div>';
    });
})();
