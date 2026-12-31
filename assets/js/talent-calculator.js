(() => {
  'use strict';

  const root = document.getElementById('yaniel-talent-calculator');
  if (!root) return;

  const $ = (id) => document.getElementById(id);
  const base = '/assets/img/calculador-talentos/';
  const picker = $('talent-class-picker');
  const treesEl = $('talent-trees');
  const status = $('talent-status');
  const tooltip = $('talent-tooltip');
  const level = $('talent-level');

  let data = null;
  let glyphCatalog = null;
  let glyphClassIcons = null;
  let characterData = null;
  let currentRace = '';
  const racesByClass = {};

  const defaultGlyphIcon = '/assets/img/calculador-talentos/shared/global/glyphs/glyph-placeholder.svg';
  const glyphRuneIconDir = '/assets/img/calculador-talentos/shared/global/glyphs/client-runes';
  const glyphClassIconDir = '/assets/img/calculador-talentos/shared/global/glyphs';
  const expectedGlyphCounts = {
    Warrior: { major: 27, minor: 7 }, Paladin: { major: 28, minor: 6 }, Hunter: { major: 27, minor: 6 },
    Rogue: { major: 28, minor: 6 }, Priest: { major: 27, minor: 6 }, Deathknight: { major: 27, minor: 6 },
    Shaman: { major: 28, minor: 7 }, Mage: { major: 29, minor: 6 }, Warlock: { major: 29, minor: 6 },
    Druid: { major: 31, minor: 7 }
  };
  let activeGlyphSlot = null;
  const glyphSpecs = {};
  let currentClass = 'Warrior';
  let selectedTree = 0;
  let selectedTalentId = null;
  let tooltipTarget = null;
  const spent = {};
  const specs = {};
  const lockedSpecs = {};
  let activeSpec = 0;

  function ensureSpecs(classKey) {
    if (!specs[classKey]) specs[classKey] = [spent[classKey] || {}, {}];
    if (!lockedSpecs[classKey]) lockedSpecs[classKey] = [false, false];
    spent[classKey] = specs[classKey][activeSpec];
  }


  function ensureGlyphSpecs(classKey) {
    const saved = Array.isArray(glyphSpecs[classKey]) ? glyphSpecs[classKey] : [];
    glyphSpecs[classKey] = [0, 1].map((specIndex) => {
      const spec = saved[specIndex] && typeof saved[specIndex] === 'object' ? saved[specIndex] : {};
      return {
        major: Array.isArray(spec.major) ? [0, 1, 2].map((i) => spec.major[i] || null) : [null, null, null],
        minor: Array.isArray(spec.minor) ? [0, 1, 2].map((i) => spec.minor[i] || null) : [null, null, null]
      };
    });
  }

  function currentGlyphs() {
    ensureGlyphSpecs(currentClass);
    return glyphSpecs[currentClass][activeSpec];
  }

  function glyphIconSource(glyph) {
    if (glyph && glyph.icon && glyph.icon !== defaultGlyphIcon) return glyph.icon;
    const classIcons = glyphClassIcons && glyphClassIcons[currentClass];
    const classIconFile = glyph && glyph.type === 'major'
      ? classIcons && classIcons.majorIcon
      : classIcons && classIcons.minorIcon;
    if (typeof classIconFile === 'string' && /^glifo-(?:mayor|menor)-[a-z]{1,2}\.webp$/.test(classIconFile)) {
      return glyphClassIconDir + '/' + classIconFile;
    }
    return glyph && glyph.iconId ? glyphRuneIconDir + '/' + Number(glyph.iconId) + '.webp' : defaultGlyphIcon;
  }

  function glyphIconHtml(glyph) {
    return '<img data-glyph-icon="1" src="' + esc(glyphIconSource(glyph)) + '" alt="">';
  }

  function glyphById(id) {
    const groups = glyphCatalog && glyphCatalog.classes && glyphCatalog.classes[currentClass];
    if (!groups) return null;
    return [...groups.major, ...groups.minor].find((glyph) => String(glyph.id) === String(id)) || null;
  }

  function sanitizeGlyphSpecs(classKey = currentClass) {
    if (!glyphCatalog || !glyphCatalog.classes[classKey]) return;
    ensureGlyphSpecs(classKey);
    const groups = glyphCatalog.classes[classKey];
    [0, 1].forEach((specIndex) => {
      const spec = glyphSpecs[classKey][specIndex];
      ['major', 'minor'].forEach((type) => {
        const valid = new Set(groups[type].map((glyph) => String(glyph.id)));
        spec[type] = spec[type].map((id) => id && valid.has(String(id)) ? id : null);
      });
      const seen = new Set();
      ['major', 'minor'].forEach((type) => {
        spec[type] = spec[type].map((id) => {
          if (!id || seen.has(String(id))) return null;
          seen.add(String(id));
          return id;
        });
      });
    });
  }

  function renderGlyphs() {
    if (!$('talent-glyphs') || !data) return;
    $('talent-glyphs-class').textContent = classData().label;
    const insignia = $('talent-glyph-class-icons');
    const classIcons = glyphClassIcons && glyphClassIcons[currentClass];
    if (insignia) {
      insignia.innerHTML = classIcons
        ? [classIcons.majorIcon, classIcons.minorIcon].map((file) => '<img src="/assets/img/calculador-talentos/shared/global/glyphs/' + esc(file) + '" alt="">').join('')
        : '';
      insignia.hidden = !classIcons;
    }
    const state = currentGlyphs();
    const levels = { major: [15, 30, 80], minor: [15, 50, 70] };
    let count = 0;
    ['major', 'minor'].forEach((type) => {
      const container = $(type === 'major' ? 'talent-glyph-major' : 'talent-glyph-minor');
      container.innerHTML = [0, 1, 2].map((index) => {
        const glyph = state[type][index] ? glyphById(state[type][index]) : null;
        const requiredLevel = levels[type][index];
        const locked = Number(level.value) < requiredLevel;
        if (glyph) count += 1;
        const icon = glyph ? glyphIconHtml(glyph) : '<span class="talent-glyph-placeholder">✦</span>';
        const label = glyph ? esc(glyph.nameEs) : (locked ? 'Ranura bloqueada' : 'Elegir glifo');
        const detail = glyph ? esc(glyph.effectEs) + (locked ? ' · Se desbloquea al nivel ' + requiredLevel : '') : (locked ? 'Disponible al nivel ' + requiredLevel : 'Disponible · Nivel ' + requiredLevel);
        return '<article class="talent-glyph-slot' + (locked ? ' is-locked' : '') + (glyph ? ' has-glyph' : '') + '">'
          + '<button type="button" class="talent-glyph-slot-button" data-glyph-slot="' + type + '" data-glyph-index="' + index + '"'
          + (locked || !glyphCatalog || isBuildLocked() ? ' disabled' : '') + '>' + icon
          + '<span class="talent-glyph-slot-copy"><strong>' + label + '</strong><small>' + detail + '</small></span></button>'
          + (glyph && !isBuildLocked() ? '<button type="button" class="talent-glyph-remove" data-glyph-remove="' + type + '" data-glyph-index="' + index + '" aria-label="Quitar glifo">×</button>' : '')
          + '</article>';
      }).join('');
    });
    $('talent-glyphs-count').textContent = count + ' / 6';
    $('talent-glyph-note').textContent = !glyphCatalog
      ? 'No se pudo cargar el catálogo local de glifos 3.3.5a.'
      : isBuildLocked() ? 'Build bloqueada: desbloquéala para modificar sus glifos.'
      : 'Los glifos se guardan por especialización y se incluyen al compartir la build. Cada clase muestra sus emblemas locales para glifos sublimes y menores.';
  }

  function renderGlyphOptions() {
    if (!activeGlyphSlot || !glyphCatalog) return;
    const groups = glyphCatalog.classes[currentClass];
    const options = groups[activeGlyphSlot.type] || [];
    const normalizeSearch = (value) => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
    const query = normalizeSearch($('talent-glyph-search').value).trim();
    const state = currentGlyphs();
    const used = [...state.major, ...state.minor].filter(Boolean).map(String);
    const filtered = options.filter((glyph) => {
      const text = normalizeSearch(glyph.nameEs + ' ' + glyph.effectEs);
      return (!query || text.includes(query))
        && (!used.includes(String(glyph.id)) || String(state[activeGlyphSlot.type][activeGlyphSlot.index]) === String(glyph.id));
    });
    filtered.sort((a, b) => a.nameEs.localeCompare(b.nameEs, 'es'));
    $('talent-glyph-options').innerHTML = filtered.length ? filtered.map((glyph) =>
      '<button type="button" class="talent-glyph-option" data-glyph-choice="' + esc(glyph.id) + '">'
      + glyphIconHtml(glyph)
      + '<span><strong>' + esc(glyph.nameEs) + '</strong><small>' + esc(glyph.effectEs) + '</small></span></button>'
    ).join('') : '<p class="talent-glyph-empty">No hay glifos que coincidan con la búsqueda.</p>';
  }

  function openGlyphPicker(type, index) {
    if (!glyphCatalog || isBuildLocked()) return;
    const required = type === 'major' ? [15, 30, 80][index] : [15, 50, 70][index];
    if (Number(level.value) < required) return;
    activeGlyphSlot = { type, index };
    $('talent-glyph-picker-title').textContent = (type === 'major' ? 'Glifos sublimes · ' : 'Glifos menores · ') + classData().label;
    $('talent-glyph-search').value = '';
    renderGlyphOptions();
    $('talent-glyph-picker').hidden = false;
    document.body.classList.add('talent-glyph-picker-open');
    $('talent-glyph-search').focus();
  }

  function closeGlyphPicker(restoreFocus = true) {
    const slot = activeGlyphSlot;
    $('talent-glyph-picker').hidden = true;
    document.body.classList.remove('talent-glyph-picker-open');
    activeGlyphSlot = null;
    if (restoreFocus && slot) {
      const container = $(slot.type === 'major' ? 'talent-glyph-major' : 'talent-glyph-minor');
      const trigger = container.querySelector('[data-glyph-slot="' + slot.type + '"][data-glyph-index="' + slot.index + '"]');
      if (trigger && !trigger.disabled) trigger.focus();
    }
  }

  function chooseGlyph(id) {
    if (!activeGlyphSlot || isBuildLocked()) return;
    const glyph = glyphById(id);
    if (!glyph || glyph.type !== activeGlyphSlot.type) return;
    const state = currentGlyphs();
    const slot = { ...activeGlyphSlot };
    const currentId = state[slot.type][slot.index];
    if (String(currentId) === String(glyph.id)) { closeGlyphPicker(); return; }
    if ([...state.major, ...state.minor].some((chosen) => String(chosen) === String(glyph.id))) return;
    state[slot.type][slot.index] = glyph.id;
    closeGlyphPicker(false);
    persistSpecs();
    renderGlyphs();
    const container = $(slot.type === 'major' ? 'talent-glyph-major' : 'talent-glyph-minor');
    const trigger = container.querySelector('[data-glyph-slot="' + slot.type + '"][data-glyph-index="' + slot.index + '"]');
    if (trigger && !trigger.disabled) trigger.focus();
  }

  function loadGlyphCatalog() {
    return fetch(root.dataset.glyphDataUrl, { cache: 'no-cache' }).then((response) => {
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return response.json();
    }).then((catalog) => {
      if (!catalog || catalog.version !== '3.3.5a' || !catalog.classes || Object.keys(catalog.classes).length !== 10) {
        throw new Error('Catálogo incompleto o incompatible: se requiere WotLK 3.3.5a.');
      }
      Object.keys(data.classes).forEach((classKey) => {
        const groups = catalog.classes[classKey];
        const expected = expectedGlyphCounts[classKey];
        if (!groups || !Array.isArray(groups.major) || !Array.isArray(groups.minor) || !expected) throw new Error('Faltan glifos de ' + classKey + '.');
        if (groups.major.length !== expected.major || groups.minor.length !== expected.minor) {
          throw new Error('Catálogo incompleto para ' + classKey + ': se esperaban ' + expected.major + ' sublimes y ' + expected.minor + ' menores.');
        }
        const seen = new Set();
        ['major', 'minor'].forEach((type) => {
          groups[type].forEach((glyph) => {
            if (!glyph || glyph.id === undefined || glyph.id === null || !glyph.nameEs || !glyph.effectEs
              || !glyph.itemId || !glyph.spellId || String(glyph.propertyId) !== String(glyph.id)
              || !Number.isInteger(Number(glyph.iconId)) || glyph.type !== type
              || (glyph.icon && (typeof glyph.icon !== 'string' || !glyph.icon.startsWith('/assets/')))) {
              throw new Error('Registro de glifo incompleto o de tipo incorrecto en ' + classKey + '.');
            }
            const id = String(glyph.id);
            if (seen.has(id)) throw new Error('ID de glifo duplicado en ' + classKey + ': ' + id);
            seen.add(id);
          });
        });
        if (!groups.major.length || !groups.minor.length) throw new Error('Catálogo sin glifos sublimes o menores para ' + classKey + '.');
      });
      glyphCatalog = catalog;
      Object.keys(data.classes).forEach((classKey) => sanitizeGlyphSpecs(classKey));
      return fetch(root.dataset.glyphClassIconsUrl, { cache: 'no-cache' })
        .then((response) => {
          if (!response.ok) throw new Error('No se pudo cargar el manifiesto de iconos de clase.');
          return response.json();
        })
        .then((manifest) => {
          if (!manifest || manifest.version !== 'wotlk-3.3.5a' || !manifest.classes) return;
          const validManifest = {};
          Object.keys(data.classes).forEach((classKey) => {
            const entry = manifest.classes[classKey];
            if (!entry || !/^glifo-mayor-[a-z]{1,2}\.webp$/.test(entry.majorIcon || '') || !/^glifo-menor-[a-z]{1,2}\.webp$/.test(entry.minorIcon || '')) return;
            validManifest[classKey] = entry;
          });
          glyphClassIcons = validManifest;
        })
        .catch(() => { glyphClassIcons = null; })
        .then(() => renderGlyphs());
    });
  }

  function isBuildLocked() {
    ensureSpecs(currentClass);
    return lockedSpecs[currentClass][activeSpec] === true;
  }

  function updateSpecControls() {
    const primary = $('talent-spec-primary');
    const secondary = $('talent-spec-secondary');
    const lock = $('talent-build-lock');
    if (primary) {
      primary.classList.toggle('active', activeSpec === 0);
      primary.setAttribute('aria-pressed', activeSpec === 0 ? 'true' : 'false');
    }
    if (secondary) {
      secondary.classList.toggle('active', activeSpec === 1);
      secondary.setAttribute('aria-pressed', activeSpec === 1 ? 'true' : 'false');
    }
    if (lock) {
      const locked = isBuildLocked();
      lock.textContent = locked ? 'Desbloquear build' : 'Bloquear build';
      lock.classList.toggle('is-locked', locked);
      lock.setAttribute('aria-pressed', locked ? 'true' : 'false');
    }
  }

  const storageKey = 'yanielTalentCalculatorV1';

  function restoreSpecs() {
    try {
      const raw = window.localStorage.getItem(storageKey);
      if (!raw) return;
      const saved = JSON.parse(raw);
      if (!saved || typeof saved !== 'object' || !saved.specs) return;
      if (saved.racesByClass && typeof saved.racesByClass === 'object') {
        Object.assign(racesByClass, saved.racesByClass);
      }
      if (saved.glyphSpecs && typeof saved.glyphSpecs === 'object') Object.assign(glyphSpecs, saved.glyphSpecs);
      Object.entries(data.classes).forEach(([classKey, classInfo]) => {
        const pair = saved.specs[classKey];
        if (!Array.isArray(pair)) return;
        specs[classKey] = [0, 1].map((specIndex) => {
          const source = pair[specIndex] && typeof pair[specIndex] === 'object' ? pair[specIndex] : {};
          const cleanRanks = {};
          classInfo.talents.forEach((talent) => {
            const rank = Math.trunc(Number(source[talent.id] || 0));
            if (rank > 0) cleanRanks[talent.id] = Math.min(Number(talent.max), rank);
          });
          return cleanRanks;
        });
        const locks = saved.lockedSpecs && saved.lockedSpecs[classKey];
        lockedSpecs[classKey] = [Boolean(locks && locks[0]), Boolean(locks && locks[1])];
      });
      activeSpec = Number(saved.activeSpec) === 1 ? 1 : 0;
    } catch (error) {
      // El calculador sigue funcionando aunque el almacenamiento local esté bloqueado o dañado.
    }
  }

  function persistSpecs() {
    if (!data) return;
    try {
      window.localStorage.setItem(storageKey, JSON.stringify({
        specs,
        lockedSpecs,
        glyphSpecs,
        racesByClass,
        activeSpec
      }));
    } catch (error) {
      // El uso del calculador no depende de que el navegador permita guardar datos locales.
    }
  }

  function switchSpec(nextSpec) {
    const target = Number(nextSpec);
    if (target !== 0 && target !== 1 || target === activeSpec) return;
    ensureSpecs(currentClass);
    specs[currentClass][activeSpec] = ranks();
    activeSpec = target;
    spent[currentClass] = specs[currentClass][activeSpec];
    hideTooltip();
    selectedTree = 0;
    selectedTalentId = null;
    updateSpecControls();
    render();
    setStatus('Has cambiado a la especialización ' + (activeSpec === 0 ? 'principal' : 'secundaria') + '.');
  }

  const esc = (value) => String(value).replace(/[&<>"]/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'
  })[character]);

  const classData = () => data.classes[currentClass];
  const ranks = () => {
    ensureSpecs(currentClass);
    return specs[currentClass][activeSpec];
  };
  const pointsMax = () => Math.max(0, Math.min(71, Number(level.value) - 9));
  const total = () => Object.values(ranks()).reduce((sum, rank) => sum + Number(rank || 0), 0);
  const treePoints = (treeIndex) => classData().talents
    .filter((talent) => talent.tree === treeIndex)
    .reduce((sum, talent) => sum + Number(ranks()[talent.id] || 0), 0);
  const byId = (id) => classData().talents.find((talent) => talent.id === Number(id));
  const i18n = window.YanielTalentI18n || { name: (value) => value, tree: (value) => value, description: (value) => value };
  const talentLabel = (talent) => talent && (talent.nameEs || i18n.name(talent.name));
  const treeLabel = (tree) => tree.nameEs || i18n.tree(tree.name);

  // Fondos originales disponibles en el repositorio (no se generan ni se sustituyen).
  const treeBackgrounds = {
    Deathknight: ['blood', 'frost', 'unholy'],
    Druid: ['balance', 'feralcombat', 'restoration'],
    Hunter: ['beastmastery', 'marksmanship', 'survival'],
    Mage: ['arcane', 'fire', 'frost'],
    Paladin: ['holy', 'protection', 'retribution'],
    Priest: ['discipline', 'holy', 'shadow'],
    Rogue: ['assassination', 'combat', 'subtlety'],
    Shaman: ['elemental', 'enhancement', 'restoration'],
    Warlock: ['affliction', 'demonology', 'destruction'],
    Warrior: ['arms', 'fury', 'protection']
  };

  function treeBackgroundPath(tree) {
    const treeKey = String(tree.name || '').toLowerCase().replace(/[^a-z]/g, '');
    const available = treeBackgrounds[currentClass] || [];
    if (!available.includes(treeKey)) return '';
    return base + 'shared/global/talents/' + currentClass.toLowerCase()
      + '/images/' + treeKey + '/background.jpg';
  }
  const localizedDescriptions = (talent) => (talent.descriptionsEs || talent.descriptions || []).map((description) => {
    const cleanDescription = String(description).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
    return talent.descriptionsEs ? cleanDescription : i18n.description(cleanDescription);
  });

  const attributeDefinitions = [
    { key: 'strength', label: 'Fuerza', short: 'FUE' },
    { key: 'agility', label: 'Agilidad', short: 'AGI' },
    { key: 'stamina', label: 'Aguante', short: 'AGU' },
    { key: 'intellect', label: 'Intelecto', short: 'INT' },
    { key: 'spirit', label: 'Espíritu', short: 'ESP' }
  ];

  function allowedRaces() {
    if (!characterData || !characterData.races) return [];
    return Object.entries(characterData.races).filter(([, race]) =>
      Array.isArray(race.classes) && race.classes.includes(currentClass)
    );
  }

  function ensureCurrentRace() {
    const allowed = allowedRaces();
    if (!allowed.length) {
      currentRace = '';
      return;
    }
    const savedRace = racesByClass[currentClass];
    if (savedRace && allowed.some(([key]) => key === savedRace)) {
      currentRace = savedRace;
    } else if (!allowed.some(([key]) => key === currentRace)) {
      currentRace = allowed[0][0];
    }
    racesByClass[currentClass] = currentRace;
  }

  function formatSigned(value) {
    const number = Number(value || 0);
    return number > 0 ? '+' + number : String(number);
  }

  function renderCharacterPanel() {
    if (!characterData || !characterData.races || !characterData.classStats) return;
    const raceSelect = $('talent-race');
    const racialsList = $('talent-racials-list');
    const attributesGrid = $('talent-attributes-grid');
    if (!raceSelect || !racialsList || !attributesGrid) return;

    ensureCurrentRace();
    const allowed = allowedRaces();
    raceSelect.innerHTML = allowed.map(([key, race]) =>
      '<option value="' + esc(key) + '">' + esc(race.label) + '</option>'
    ).join('');
    raceSelect.value = currentRace;

    const race = characterData.races[currentRace];
    if (!race) return;
    $('talent-race-faction').textContent = race.faction || '';
    $('talent-race-faction').classList.toggle('is-horde', race.faction === 'Horda');

    racialsList.innerHTML = (race.racials || []).map((racial) =>
      '<article class="talent-racial-item">'
        + '<span class="talent-racial-type ' + (racial[1] === 'Activa' ? 'is-active' : 'is-passive') + '">' + esc(racial[1]) + '</span>'
        + '<div><strong>' + esc(racial[0]) + '</strong><p>' + esc(racial[2]) + '</p></div>'
      + '</article>'
    ).join('');

    const classRows = characterData.classStats[currentClass] || [];
    const requestedLevel = Math.max(10, Math.min(80, Math.trunc(Number(level.value) || 80)));
    const statRow = classRows.find((entry) => Number(entry.level) === requestedLevel)
      || classRows.find((entry) => Number(entry.level) > requestedLevel)
      || classRows[classRows.length - 1];
    if (!statRow) {
      attributesGrid.innerHTML = '<p class="talent-attributes-empty">No hay estadísticas base disponibles para esta clase.</p>';
      return;
    }

    attributesGrid.innerHTML = attributeDefinitions.map((attribute) => {
      const baseValue = Number(statRow[attribute.key] || 0);
      const flatBonus = Number((race.stats && race.stats[attribute.key]) || 0);
      const percentBonus = Number((race.percent && race.percent[attribute.key]) || 0);
      const beforePercent = baseValue + flatBonus;
      const percentValue = percentBonus ? Math.floor(beforePercent * percentBonus / 100) : 0;
      const finalValue = beforePercent + percentValue;
      let detail = 'Base de clase: ' + baseValue;
      if (flatBonus) detail += ' · Raza: ' + formatSigned(flatBonus);
      if (percentBonus) detail += ' · Racial: +' + percentBonus + '%';
      if (!flatBonus && !percentBonus) detail += ' · Sin modificador racial';
      return '<article class="talent-attribute-card">'
        + '<span class="talent-attribute-short">' + attribute.short + '</span>'
        + '<strong class="talent-attribute-value">' + finalValue + '</strong>'
        + '<span class="talent-attribute-name">' + attribute.label + '</span>'
        + '<small>' + esc(detail) + '</small>'
      + '</article>';
    }).join('');

    const shownLevel = Number(statRow.level);
    const dkNote = currentClass === 'Deathknight' && requestedLevel < 55
      ? ' · Caballero de la Muerte: estadísticas desde el nivel inicial 55'
      : '';
    $('talent-attributes-level').textContent = 'Nivel ' + shownLevel + ' · ' + classData().label + ' · ' + race.label;
    $('talent-attributes-note').textContent = 'Valores base sin equipo. Se suman los modificadores raciales fijos y se aplican las raciales porcentuales de intelecto o espíritu. Las bonificaciones de talentos elegidos se detallan en «Qué gana tu personaje».' + dkNote;
  }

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
        + '<span class="talent-class-media"><span class="talent-class-placeholder" aria-hidden="true">' + initial + '</span>'
        + '<img data-fallback-image loading="lazy" src="' + base + 'class-images/' + esc(classInfo.key)
        + '.png" alt=""></span>'
        + '<span class="talent-class-name">' + esc(classInfo.label) + '</span></button>';
    }).join('');
    bindImageFallbacks(picker);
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

    const rank = Number(ranks()[talent.id] || 0);
    const maxRank = Number(talent.max);
    const nextRank = rank < maxRank ? rank + 1 : null;
    const descriptions = localizedDescriptions(talent);
    const progress = maxRank > 0 ? Math.round((rank / maxRank) * 100) : 0;
    const requiredTalent = talent.requires === null || talent.requires === undefined ? null : byId(talent.requires);
    const requiredPoints = (Number(talent.row) - 1) * 5;
    const requirementLines = [];

    if (requiredTalent) requirementLines.push('Requiere ' + talentLabel(requiredTalent) + ' rango ' + Number(talent.requiresRank || 1) + '.');
    if (requiredPoints > 0) requirementLines.push('Requiere ' + requiredPoints + ' puntos en ' + treeLabel(classData().trees[talent.tree]) + '.');

    const currentEffect = rank > 0
      ? '<div class="talent-tooltip-effect talent-tooltip-current"><span>Efecto actual · Rango ' + rank + '</span><p>'
        + esc(descriptions[rank - 1] || 'Sin descripción disponible.') + '</p></div>'
      : '<div class="talent-tooltip-effect talent-tooltip-unspent"><span>Sin puntos asignados todavía.</span><p>El primer punto activa el rango 1 de este talento.</p></div>';

    const nextEffect = nextRank !== null
      ? '<div class="talent-tooltip-effect talent-tooltip-next"><span>Con el siguiente punto · Rango ' + nextRank + '</span><p>'
        + esc(descriptions[nextRank - 1] || 'Sin descripción disponible.') + '</p></div>'
      : '<div class="talent-tooltip-effect talent-tooltip-complete"><span>Has alcanzado el rango máximo.</span></div>';

    const rankRows = descriptions.map((description, index) => {
      const stage = index + 1;
      const state = stage === rank ? ' current' : (stage === nextRank ? ' next' : '');
      const label = stage === rank ? ' · Actual' : (stage === nextRank ? ' · Siguiente' : '');
      return '<div class="talent-tooltip-rank' + state + '"><b>Rango ' + stage + label + ':</b> ' + esc(description) + '</div>';
    }).join('');

    const hint = rank >= maxRank ? 'Talento completado.'
      : unlocked(talent) ? 'Haz clic para invertir un punto. Clic derecho para retirar un punto.'
      : 'Talento bloqueado: cumple los requisitos para aprenderlo.';

    tooltip.innerHTML = '<strong class="talent-tooltip-title">' + esc(talentLabel(talent)) + '</strong>'
      + '<div class="talent-tooltip-rankline">Progreso del talento: ' + rank + '/' + maxRank + ' rangos (' + progress + '%)</div>'
      + '<div class="talent-tooltip-progress"><span style="width:' + progress + '%"></span></div>'
      + currentEffect + nextEffect
      + '<div class="talent-tooltip-stages"><b>Progresión por rango</b>' + rankRows + '</div>'
      + (requirementLines.length ? '<div class="talent-tooltip-requirements">' + requirementLines.map(esc).join('<br>') + '</div>' : '')
      + '<div class="talent-tooltip-hint">' + esc(hint) + '</div>';

    if (tooltipTarget && tooltipTarget !== target) tooltipTarget.removeAttribute('aria-describedby');
    tooltipTarget = target;
    target.setAttribute('aria-describedby', 'talent-tooltip');
    tooltip.hidden = false;
    root.classList.add('has-active-tooltip');
    window.requestAnimationFrame(() => positionTooltip(target));
  }

  function classifyTalent(talent) {
    const rawDescriptions = Array.isArray(talent.descriptions) ? talent.descriptions : [];
    const clean = (value) => String(value || '')
      .replace(/<[^>]*>/g, ' ')
      .replace(/&nbsp;/gi, ' ')
      .replace(/\s+/g, ' ')
      .trim();

    // Los metadatos del encabezado del tooltip identifican facultades nuevas:
    // coste, alcance, tipo de lanzamiento, tiempo de reutilización o arma requerida.
    const header = clean(rawDescriptions[0] || '').slice(0, 200);
    const hasCost = /\b\d+(?:\.\d+)?\s*(?:%?\s*of base mana|mana|rage|energy|runic power)\b|\b[1-2]?\s*(?:blood|frost|unholy)\b/i.test(header);
    const hasRange = /\b(?:\d+(?:\s*-\s*\d+)?\s*yds?\s*range|melee range|ranged range|enemy:\s*\d+\s*yd range|friendly:\s*\d+\s*yd range)\b/i.test(header);
    const hasCast = /\b(?:instant(?: cast)?|channeled|[\d.]+\s*sec(?:ond)? cast)\b/i.test(header);
    const hasCooldown = /\b\d+(?:\.\d+)?\s*(?:sec|second|min|minute)s?\s*cooldown\b/i.test(header);
    const hasWeapon = /\brequires (?:melee|ranged|one-handed|two-handed|daggers?|shields?)\b/i.test(header);

    if ((hasCast && (hasCost || hasRange || hasCooldown || hasWeapon))
      || (hasRange && (hasCost || hasCooldown))
      || (hasCost && hasCooldown)) {
      return 'learn';
    }

    const description = clean(rawDescriptions.join(' '));
    const name = String(talent.nameEs || talent.name || '');

    // Se consideran mejoras las que potencian talentos ya conocidos o modifican
    // directamente el daño, coste, alcance, duración o reutilización de facultades.
    const isNamedAbility = /\byour\s+[A-Z][A-Za-z'’()-]*(?:\s+[A-Z][A-Za-z'’()-]*){0,3}\s+(?:spell|ability|attacks?|shots?|strikes?|totems?|aura|disease|form|presence)\b/i.test(description);
    const isAbilityAction = /\byour\s+[A-Z][A-Za-z'’()-]*(?:\s+[A-Z][A-Za-z'’()-]*){0,3}\s+(?:does|deals|generates|restores|also|has|gains|reduces|increases|causes|grants|consumes|heals|affects)\b/i.test(description);
    const isAbilityList = /\byour\s+[A-Z][A-Za-z'’()-]*(?:\s+[A-Z][A-Za-z'’()-]*){0,2}(?:\s*,\s*[A-Z][A-Za-z'’()-]*)*(?:\s+and\s+[A-Z][A-Za-z'’()-]*){0,3}\s+(?:spells?|abilities|attacks?|shots?|strikes?|totems?)\b/i.test(description);
    const modifiesNamedEffect = /(?:[Dd]amage|healing|critical strike chance|critical strike damage|mana cost|energy cost|rage cost|cooldown|cast time|duration|range|effectiveness|attack speed|pushback|cost|health)\b[^.!?]{0,70}\b(?:done\s+by|from|of|for|to|on|by)\s+(?:your\s+)?[A-Z][A-Za-z'’()-]*(?:\s+[A-Z][A-Za-z'’()-]*){0,4}\b/.test(description);

    if (/\b(mejorad[oa]s?|improved)\b/i.test(name)
      || isNamedAbility || isAbilityAction || isAbilityList || modifiesNamedEffect) {
      return 'improve';
    }

    // Lo demás se agrupa como bonificación: estadísticas, defensas, procs y auras.
    return 'bonus';
  }

  function renderBenefits() {
    const content = $('talent-benefits-content');
    const count = $('talent-benefits-count');
    if (!content || !count || !data) return;

    const selectedTalents = classData().talents.filter((talent) => Number(ranks()[talent.id] || 0) > 0);
    const selectedPoints = selectedTalents.reduce((sum, talent) => sum + Number(ranks()[talent.id] || 0), 0);
    count.textContent = selectedTalents.length + (selectedTalents.length === 1 ? ' talento' : ' talentos')
      + ' · ' + selectedPoints + (selectedPoints === 1 ? ' punto' : ' puntos');

    if (selectedTalents.length === 0) {
      content.innerHTML = '<p class="talent-benefits-empty">Todavía no has asignado puntos. Al elegir talentos, aquí aparecerá qué habilidades aprende tu personaje, cuáles mejora y qué bonificaciones recibe.</p>';
      return;
    }

    const categories = [
      {
        key: 'learn',
        title: 'Habilidades que aprende',
        description: 'Nuevos hechizos y facultades que desbloqueas.',
        empty: 'Todavía no has desbloqueado habilidades nuevas.'
      },
      {
        key: 'improve',
        title: 'Habilidades que mejora',
        description: 'Efectos que potencian facultades que ya conoce.',
        empty: 'Todavía no has seleccionado mejoras de habilidades.'
      },
      {
        key: 'bonus',
        title: 'Bonificaciones que recibe',
        description: 'Estadísticas, efectos pasivos, defensas y beneficios de grupo.',
        empty: 'Todavía no has seleccionado bonificaciones.'
      }
    ];

    const categoryMarkup = categories.map((category) => {
      const talents = selectedTalents.filter((talent) => classifyTalent(talent) === category.key);
      const points = talents.reduce((sum, talent) => sum + Number(ranks()[talent.id] || 0), 0);
      const treeMarkup = classData().trees.map((tree, treeIndex) => {
        const inTree = talents.filter((talent) => talent.tree === treeIndex);
        if (inTree.length === 0) return '';

        const items = inTree.map((talent) => {
          const rank = Number(ranks()[talent.id] || 0);
          const descriptions = localizedDescriptions(talent);
          const effect = descriptions[rank - 1] || 'No hay una descripción disponible para este rango.';
          return '<li class="talent-benefit-item">'
            + '<div class="talent-benefit-item-head"><strong>' + esc(talentLabel(talent)) + '</strong>'
            + '<span>Rango ' + rank + '/' + Number(talent.max) + '</span></div>'
            + '<p>' + esc(effect) + '</p></li>';
        }).join('');

        return '<section class="talent-benefit-tree">'
          + '<header><h4>' + esc(treeLabel(tree)) + '</h4></header>'
          + '<ul>' + items + '</ul></section>';
      }).join('');

      return '<section class="talent-benefit-category talent-benefit-category-' + category.key + '">'
        + '<header class="talent-benefit-category-head"><div><h3>' + category.title + '</h3>'
        + '<p>' + category.description + '</p></div><strong>' + talents.length + ' talentos · ' + points + ' ptos.</strong></header>'
        + (talents.length ? '<div class="talent-benefit-category-body">' + treeMarkup + '</div>'
          : '<p class="talent-benefit-category-empty">' + category.empty + '</p>')
        + '</section>';
    }).join('');

    content.innerHTML = '<div class="talent-benefits-categories">' + categoryMarkup + '</div>';
  }

  function updateSummary() {
    const spentPoints = total();
    const availablePoints = pointsMax();
    const progressValue = Math.min(spentPoints, availablePoints);
    const progressPercent = availablePoints > 0 ? Math.min(100, Math.round((progressValue / availablePoints) * 100)) : 0;

    $('talent-spent').textContent = String(spentPoints);
    $('talent-available').textContent = String(availablePoints);

    const progress = $('talent-points-progress');
    const progressFill = $('talent-points-progress-fill');
    const progressText = $('talent-points-progress-text');
    progress.setAttribute('aria-valuemax', String(availablePoints));
    progress.setAttribute('aria-valuenow', String(progressValue));
    progressFill.style.width = progressPercent + '%';
    progressText.textContent = spentPoints + ' de ' + availablePoints + ' puntos asignados · '
      + Math.max(0, availablePoints - spentPoints) + ' disponibles';

    renderBenefits();
  }

  function render() {
    updateSpecControls();
    const current = classData();
    const currentRanks = ranks();
    updateSummary();
    renderGlyphs();
    renderCharacterPanel();
    persistSpecs();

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
        + '<div class="talent-grid' + (treeBackgroundPath(tree) ? ' has-tree-background' : '') + '" data-talent-grid data-tree-index="' + treeIndex
        + (treeBackgroundPath(tree) ? '" style="--talent-tree-background:url(&quot;' + esc(treeBackgroundPath(tree)) + '&quot;)' : '')
        + '" aria-label="Árbol de talentos ' + esc(treeLabel(tree)) + '">' + slots.join('') + '</div></section>';
    }).join('');

    bindImageFallbacks(treesEl);
    window.requestAnimationFrame(drawPrerequisiteArrows);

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
    if (isBuildLocked()) {
      setStatus('Esta build está bloqueada. Desbloquéala para modificar sus talentos.');
      updateSpecControls();
      return;
    }
    const talent = byId(id);
    if (!talent) return;

    const refreshTooltip = tooltipTarget && Number(tooltipTarget.dataset.id) === Number(id);
    hideTooltip();
    selectedTalentId = talent.id;
    selectedTree = talent.tree;
    const currentRank = Number(ranks()[talent.id] || 0);
    const touchMode = window.matchMedia && !window.matchMedia('(hover: hover)').matches;

    if (delta > 0) {
      if (currentRank >= Number(talent.max)) {
        setStatus('Este talento ya tiene todos sus rangos.');
        const button = treesEl.querySelector('[data-id="' + talent.id + '"]');
        if (button) showTooltip(talent, button);
        return;
      }
      if (!unlocked(talent)) {
        setStatus('Necesitas más puntos en este árbol o cumplir el requisito previo.');
        const button = treesEl.querySelector('[data-id="' + talent.id + '"]');
        if (button) showTooltip(talent, button);
        return;
      }
      if (total() >= pointsMax()) {
        setStatus('No tienes puntos disponibles para este nivel.');
        const button = treesEl.querySelector('[data-id="' + talent.id + '"]');
        if (button) showTooltip(talent, button);
        return;
      }
      ranks()[talent.id] = currentRank + 1;
    } else {
      if (currentRank <= 0) {
        const button = treesEl.querySelector('[data-id="' + talent.id + '"]');
        if (button) showTooltip(talent, button);
        return;
      }
      if (!canRemove(talent)) {
        setStatus('Primero debes quitar los talentos que dependen de este o liberar puntos de niveles inferiores.');
        const button = treesEl.querySelector('[data-id="' + talent.id + '"]');
        if (button) showTooltip(talent, button);
        return;
      }
      ranks()[talent.id] = currentRank - 1;
      if (ranks()[talent.id] <= 0) delete ranks()[talent.id];
    }

    setStatus('');
    render();

    const refreshedButton = treesEl.querySelector('[data-id="' + talent.id + '"]');
    if (refreshedButton && (refreshTooltip || touchMode)) showTooltip(talent, refreshedButton);
  }

    function resetTree(treeIndex) {
    if (isBuildLocked()) {
      setStatus('Esta build está bloqueada. Desbloquéala para reiniciarla.');
      return;
    }
    hideTooltip();
    classData().talents.filter((talent) => talent.tree === treeIndex)
      .forEach((talent) => delete ranks()[talent.id]);
    selectedTree = treeIndex;
    selectedTalentId = null;
    setStatus('Árbol reiniciado.');
    render();
  }

  function resetAll() {
    if (isBuildLocked()) {
      setStatus('Esta build está bloqueada. Desbloquéala para reiniciarla.');
      return;
    }
    hideTooltip();
    specs[currentClass][activeSpec] = {};
    ensureGlyphSpecs(currentClass);
    glyphSpecs[currentClass][activeSpec] = { major: [null, null, null], minor: [null, null, null] };
    spent[currentClass] = specs[currentClass][activeSpec];
    selectedTree = 0;
    selectedTalentId = null;
    setStatus('Todos los árboles de ' + classData().label + ' se han reiniciado.');
    render();
  }

  function encodeBuild() {
    const payload = {
      c: currentClass, l: Number(level.value), s: activeSpec, race: currentRace,
      r: ranks(),
      p: specs[currentClass] ? specs[currentClass][0] : ranks(),
      q: specs[currentClass] ? specs[currentClass][1] : {},
      g: glyphSpecs[currentClass] || []
    };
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
      const sharedRace = String(build.race || '');
      if (characterData && characterData.races[sharedRace]
        && characterData.races[sharedRace].classes.includes(currentClass)) {
        currentRace = sharedRace;
        racesByClass[currentClass] = sharedRace;
      } else {
        ensureCurrentRace();
      }

      if (Number.isFinite(Number(build.l))) {
        level.value = String(Math.max(10, Math.min(80, Math.trunc(Number(build.l)))));
      }

      const validRanks = {};
      const savedRanks = build.r && typeof build.r === 'object' ? build.r : {};
      classData().talents.forEach((talent) => {
        const saved = Math.trunc(Number(savedRanks[talent.id] || 0));
        if (saved > 0) validRanks[talent.id] = Math.min(Number(talent.max), saved);
      });
      specs[currentClass] = [
        build.p && typeof build.p === 'object' ? build.p : validRanks,
        build.q && typeof build.q === 'object' ? build.q : {}
      ];
      activeSpec = Number(build.s) === 1 ? 1 : 0;
      glyphSpecs[currentClass] = Array.isArray(build.g) ? build.g : [
        { major: [null, null, null], minor: [null, null, null] },
        { major: [null, null, null], minor: [null, null, null] }
      ];
      [0, 1].forEach((specIndex) => {
        const source = specs[currentClass][specIndex];
        const cleanRanks = {};
        classData().talents.forEach((talent) => {
          const saved = Math.trunc(Number(source[talent.id] || 0));
          if (saved > 0) cleanRanks[talent.id] = Math.min(Number(talent.max), saved);
        });
        specs[currentClass][specIndex] = cleanRanks;
      });
      spent[currentClass] = specs[currentClass][activeSpec];
      updateSpecControls();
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
    hideTooltip();
    currentClass = button.dataset.class;
    ensureSpecs(currentClass);
    ensureCurrentRace();
    selectedTree = 0;
    selectedTalentId = null;
    renderPicker();
    render();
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

  $('talent-spec-primary').addEventListener('click', () => switchSpec(0));
  $('talent-spec-secondary').addEventListener('click', () => switchSpec(1));
  $('talent-build-lock').addEventListener('click', () => {
    ensureSpecs(currentClass);
    lockedSpecs[currentClass][activeSpec] = !lockedSpecs[currentClass][activeSpec];
    updateSpecControls();
    persistSpecs();
    renderGlyphs();
    setStatus(isBuildLocked() ? 'Build bloqueada: no se pueden cambiar ni reiniciar talentos ni glifos.' : 'Build desbloqueada: ya puedes editar talentos y glifos.');
  });


  root.addEventListener('error', (event) => {
    const image = event.target;
    if (!image || image.tagName !== 'IMG' || image.dataset.glyphIcon !== '1') return;
    const source = image.getAttribute('src') || '';
    if (source === defaultGlyphIcon || image.dataset.glyphFallback === 'svg') return;
    if (source.toLowerCase().endsWith('.webp') && image.dataset.glyphFallback !== 'png') {
      image.dataset.glyphFallback = 'png';
      image.src = source.replace(/\.webp$/i, '.png');
      return;
    }
    image.dataset.glyphFallback = 'svg';
    image.src = defaultGlyphIcon;
  }, true);

  ['talent-glyph-major', 'talent-glyph-minor'].forEach((containerId) => {
    $(containerId).addEventListener('click', (event) => {
      const remove = event.target.closest('[data-glyph-remove]');
      if (remove) {
        if (isBuildLocked()) return;
        const type = remove.dataset.glyphRemove;
        const index = Number(remove.dataset.glyphIndex);
        currentGlyphs()[type][index] = null;
        persistSpecs();
        renderGlyphs();
        const slotButton = $(containerId).querySelector('[data-glyph-slot="' + type + '"][data-glyph-index="' + index + '"]');
        if (slotButton && !slotButton.disabled) slotButton.focus();
        return;
      }
      const slot = event.target.closest('[data-glyph-slot]');
      if (slot) openGlyphPicker(slot.dataset.glyphSlot, Number(slot.dataset.glyphIndex));
    });
  });
  document.addEventListener('keydown', (event) => {
    const picker = $('talent-glyph-picker');
    if (picker.hidden) return;
    if (event.key === 'Escape') { closeGlyphPicker(); return; }
    if (event.key === 'Tab') {
      const focusable = [...picker.querySelectorAll('button:not([disabled]), input:not([disabled]), [href], [tabindex]:not([tabindex="-1"])')]
        .filter((element) => !element.hidden);
      if (!focusable.length) { event.preventDefault(); return; }
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });
  $('talent-glyph-picker').addEventListener('click', (event) => {
    if (event.target.closest('[data-glyph-close]')) { closeGlyphPicker(); return; }
    const choice = event.target.closest('[data-glyph-choice]');
    if (choice) chooseGlyph(choice.dataset.glyphChoice);
  });
  $('talent-glyph-search').addEventListener('input', renderGlyphOptions);

  $('talent-reset-tree').addEventListener('click', () => resetTree(selectedTree));
  $('talent-reset-all').addEventListener('click', resetAll);
  $('talent-share').addEventListener('click', share);

  $('talent-race').addEventListener('change', () => {
    const nextRace = $('talent-race').value;
    if (!characterData || !characterData.races[nextRace]
      || !characterData.races[nextRace].classes.includes(currentClass)) return;
    currentRace = nextRace;
    racesByClass[currentClass] = nextRace;
    persistSpecs();
    renderCharacterPanel();
    setStatus('Raza seleccionada: ' + characterData.races[nextRace].label + '. Se han actualizado sus facultades y atributos raciales.');
  });

  level.addEventListener('change', () => {
    hideTooltip();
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
      return fetch(root.dataset.characterDataUrl, { cache: 'no-cache' }).then((response) => {
        if (!response.ok) throw new Error('No se pudo cargar la base local de razas y atributos (HTTP ' + response.status + ').');
        return response.json();
      });
    })
    .then((characterJson) => {
      if (!characterJson || characterJson.version !== 'wotlk-3.3.5a'
        || !characterJson.races || Object.keys(characterJson.races).length !== 10
        || !characterJson.classStats || Object.keys(characterJson.classStats).length !== 10) {
        throw new Error('La base de razas y atributos no corresponde a WotLK 3.3.5a o está incompleta.');
      }
      characterData = characterJson;
      restoreSpecs();
      ensureSpecs(currentClass);
      ensureCurrentRace();
      loadBuild();
      updateSpecControls();
      renderPicker();
      render();
      loadGlyphCatalog().catch((error) => { const message = 'No se pudo cargar el catálogo local de glifos 3.3.5a: ' + (error && error.message ? error.message : 'archivo no disponible') + '.'; $('talent-glyph-note').textContent = message; $('talent-glyphs').hidden = true; setStatus(message); });
      if (selectedTalentId === null && !new URLSearchParams(window.location.search).has('build')) {
        setStatus('Guerrero seleccionado. Elige raza y distribuye los talentos de sus tres árboles.');
      }
    })
    .catch((error) => {
      setStatus(error && error.message ? error.message : 'No se pudo iniciar el calculador de talentos.');
      treesEl.innerHTML = '<div class="talent-load-error">No se pudieron cargar los árboles de talentos. Comprueba que wotlk-talent-data.json esté disponible en esta instalación.</div>';
    });
})();
