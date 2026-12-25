(() => {
  'use strict';
  const root = document.querySelector('[data-world-map]');
  if (!root) return;

  const imageBase = root.dataset.imageBase || '/assets/images/world-map/';
  const markerImageBase = root.dataset.markerBase || '/assets/img/world-map/markers/';
  const assetVersion = root.dataset.assetVersion || '';
  const localAssetUrl = (base, file) => {
    const baseUrl = new URL(base, document.baseURI);
    if (!baseUrl.pathname.endsWith('/')) baseUrl.pathname += '/';
    const url = new URL(String(file).replace(/^[/]+/, ''), baseUrl);
    if (assetVersion) url.searchParams.set('v', assetVersion);
    return url.href;
  };
  const MAP_WIDTH = 1002;
  const MAP_HEIGHT = 668;
  let players = [];
  let flightNodes = [];
  let flightRoutes = [];
  let mapServices = [];
  let mapPlaces = [];
  let mapAreas = [];
  try { players = JSON.parse(root.dataset.players || '[]'); } catch (_) { players = []; }
  try { flightNodes = JSON.parse(root.dataset.flightNodes || '[]'); } catch (_) { flightNodes = []; }
  try { flightRoutes = JSON.parse(root.dataset.flightRoutes || '[]'); } catch (_) { flightRoutes = []; }
  try { mapServices = JSON.parse(root.dataset.mapServices || '[]'); } catch (_) { mapServices = []; }
  try { mapPlaces = JSON.parse(root.dataset.mapPlaces || '[]'); } catch (_) { mapPlaces = []; }
  try { mapAreas = JSON.parse(root.dataset.mapAreas || '[]'); } catch (_) { mapAreas = []; }

  const viewport = root.querySelector('[data-map-viewport]');
  const stage = root.querySelector('[data-map-stage]');
  const image = root.querySelector('[data-map-image]');
  const markersLayer = root.querySelector('[data-map-markers]');
  const hotspotsLayer = root.querySelector('[data-map-hotspots]');
  const breadcrumbs = root.querySelector('[data-map-breadcrumbs]');
  const zonePicker = root.querySelector('[data-map-zone-picker]');
  const zoneSelect = root.querySelector('[data-map-zone-select]');
  const selection = root.querySelector('[data-map-selection]');
  const search = root.querySelector('[data-map-search]');
  const factionFilter = root.querySelector('[data-map-faction]');
  const classFilter = root.querySelector('[data-map-class]');
  const placeSearch = root.querySelector('[data-map-place-search]');
  const layerInputs = [...root.querySelectorAll('[data-map-layer]')];
  const activeLayers = new Set(layerInputs.filter(input => input.checked).map(input => input.dataset.mapLayer));
  const visibleCount = root.querySelector('[data-map-visible-count]');
  const zoomLabel = root.querySelector('[data-map-zoom-reset]');
  const mapConfig = {
    azeroth: { src: 'continents/azeroth.webp', label: 'Azeroth · Reinos del Este, Kalimdor y Rasganorte', ids: [0, 1, 530, 609] },
    outland: { src: 'continents/outland.webp', label: 'Terrallende', ids: [530] },
    northrend: { src: 'continents/northrend.webp', label: 'Rasganorte', ids: [571] }
  };
  const layerPresets = {
    leveling: ['players','flight-alliance','flight-horde','flight-neutral'],
    travel: ['flight-alliance','flight-horde','flight-neutral','boat','zepp','portal','tram'],
    services: ['class-trainer','profession-trainer','trainer','weapon-master','battlemaster','innkeeper'],
    instances: ['dungeon','raid'],
    everything: ['players','flight-alliance','flight-horde','flight-neutral','boat','class-trainer','profession-trainer','trainer','weapon-master','battlemaster','innkeeper','zepp','portal','tram','worldboss','dungeon','raid','zones','cities','places']
  };
  const instanceX = {
    0: {2:0,13:0,17:0,30:762,33:712,34:732,35:732,36:712,37:0,43:245,44:0,47:238,48:172,70:833,90:738,109:849,129:254,150:0,169:0,189:773,209:269,229:782,230:778,249:290,269:315,289:816,309:782,329:834,349:123,369:745,389:308,409:783,429:164,449:741,450:305,451:0,469:778,489:244,509:160,529:820,531:144,532:798,534:317,560:320,568:897,572:750,580:868,585:883,595:322,618:313},
    1: {540:593,542:586,543:593,544:588,545:393,546:399,547:388,548:399,550:683,552:680,553:672,554:669,555:495,556:506,557:495,558:483,559:408,562:443,564:740,565:485},
    2: {533:568,574:749,575:751,576:161,578:159,599:553,600:605,601:395,602:575,603:559,604:740,608:470,615:491,616:155,617:457,619:400,624:363,631:400,632:415,649:475,650:465,658:393,668:410,724:491}
  };
  const instanceY = {
    0: {2:0,13:0,17:0,30:278,33:295,34:511,35:503,36:567,37:0,43:419,44:0,47:508,48:291,70:443,90:419,109:551,129:516,150:0,169:0,189:216,209:568,229:481,230:484,249:514,269:601,289:258,309:589,329:203,349:432,369:497,389:352,409:484,429:496,449:508,450:352,451:0,469:480,489:364,509:607,529:321,531:603,532:569,534:596,560:606,568:172,572:245,580:26,585:16,595:601,618:348},
    1: {540:399,542:398,543:405,544:402,545:355,546:350,547:353,548:357,550:226,552:215,553:210,554:239,555:569,556:557,557:545,558:557,559:489,562:239,564:567,565:204},
    2: {533:456,574:577,575:583,576:443,578:451,599:195,600:406,601:462,602:180,603:169,604:292,608:360,615:465,616:447,617:352,619:462,624:369,631:350,632:350,649:207,650:207,658:362,668:365,724:455}
  };
  const mapIds = new Set([0, 1, 530, 571, 609]);
  const outlandInstances = new Set([540,542,543,544,545,546,547,548,550,552,553,554,555,556,557,558,559,562,564,565]);
  const northrendInstances = new Set([533,574,575,576,578,599,600,601,602,603,604,608,615,616,617,619,624,631,632,649,650,658,668,724]);
  const instanceLayer = id => id === 530 || outlandInstances.has(id) ? 1 : id === 571 || northrendInstances.has(id) ? 2 : 0;
  // WotLK raid map IDs; all other supported instance IDs use the dungeon marker.
  const raidMapIds = new Set([249,309,409,469,509,531,532,534,568,580,544,548,550,564,565,533,603,615,616,624,631,649,724]);
  const initialMapCounts = {azeroth:0, outland:0, northrend:0};
  players.forEach(player => {
    if (Object.prototype.hasOwnProperty.call(initialMapCounts, player.layer)) {
      initialMapCounts[player.layer]++;
    }
  });
  let activeMap = initialMapCounts.azeroth > 0
    ? 'azeroth'
    : (initialMapCounts.outland > 0 || initialMapCounts.northrend > 0)
      ? ['outland', 'northrend'].reduce(
        (selected, map) => initialMapCounts[map] > initialMapCounts[selected] ? map : selected,
        'outland'
      )
      : 'azeroth';
  let zoom = 1;
  let fitZoom = 1;
  let baseWidth = MAP_WIDTH;
  let baseHeight = MAP_HEIGHT;
  let currentView = {level:'world', continent:'', zone:null};
  const viewHistory = [];
  let dragging = false;
  let dragStart = null;
  const activePointers = new Map();
  let pinchDistance = 0;
  let pinchZoom = 1;
  let filteredPlayers = players.slice();
  // Route geometry is static during live player refreshes. Cache projected paths per map view
  // so the expensive WotLK coordinate conversion runs only when the user changes the map.
  let lastStaticVisibleMarkerCount = 0;

  // Las rutas apuntan solo a imágenes que ya están guardadas en el CMS.
  const continentData = {
    'eastern-kingdoms': {
      label:'Reinos del Este',
      zones:[
        ['alterac-mountains','Montañas de Alterac',40,47],['arathi-highlands','Tierras Altas de Arathi',57,49],
        ['badlands','Tierras Inhóspitas',55,66],['blasted-lands','Tierras Devastadas',50,89],
        ['burning-steppes','Estepas Ardientes',52,71],['deadwind-pass-detail','Paso de la Muerte',55,78],
        ['dun-morogh','Dun Morogh',42,63],['duskwood','Bosque del Ocaso',45,81],
        ['eastern-plaguelands','Tierras de la Peste del Este',59,37],['elwynn-forest','Bosque de Elwynn',48,76],
        ['eversong-woods','Bosque Canción Eterna',54,20],['ghostlands','Tierras Fantasma',50,29],
        ['hillsbrad-foothills','Laderas de Trabalomas',43,52],['isle-of-quel-danas','Isla de Quel’Danas',56,8],
        ['loch-modan','Loch Modan',58,60],['redridge-mountains','Montañas Crestagrana',59,73],
        ['searing-gorge','Garganta de Fuego',48,66],['silverpine-forest','Bosque de Argénteos',37,40],
        ['stranglethorn-vale','Vega de Tuercespina',41,88],['swamp-of-sorrows','Pantano de las Penas',58,83],
        ['the-hinterlands','Tierras del Interior',61,45],['tirisfal-glades','Claros de Tirisfal',42,36],
        ['western-plaguelands','Tierras de la Peste del Oeste',47,39],['westfall','Páramos de Poniente',39,76],
        ['wetlands','Los Humedales',51,55]
      ].map(([slug,label,x,y])=>({slug,label,x,y})),
      cities:[
        {slug:'ironforge',label:'Forjaz',x:43,y:63,city:true},
        {slug:'silvermoon-city',label:'Ciudad de Lunargenta',x:54,y:20,city:true},
        {slug:'stormwind-city',label:'Ventormenta',x:48,y:76,city:true},
        {slug:'undercity',label:'Entrañas',x:42,y:36,city:true}
      ]
    },
    kalimdor: {
      label:'Kalimdor',
      zones:[
        ['ashenvale','Vallefresno',49,43],['azshara','Azshara',61,35],['azuremyst-isle','Isla Bruma Azur',34,27],
        ['bloodmyst-isle','Isla Bruma de Sangre',31,17],['darkshore','Costa Oscura',43,36],
        ['desolace','Desolace',39,64],['durotar','Durotar',62,52],['dustwallow-marsh','Marjal Revolcafango',61,64],
        ['felwood','Frondavil',47,31],['feralas','Feralas',40,75],['moonglade','Claro de la Luna',62,27],
        ['mulgore','Mulgore',46,65],['silithus','Silithus',42,82],['stonetalon-mountains','Sierra Espolón',41,50],
        ['tanaris','Tanaris',58,82],['teldrassil','Teldrassil',43,11],['the-barrens','Los Baldíos',53,53],
        ['thousand-needles','Las Mil Agujas',57,74],['ungoro-crater','Cráter de Un’Goro',50,86],
        ['winterspring','Cuna del Invierno',58,22]
      ].map(([slug,label,x,y])=>({slug,label,x,y})),
      cities:[
        {slug:'darnassus',label:'Darnassus',x:43,y:14,city:true},
        {slug:'exodar',label:'El Exodar',x:34,y:27,city:true},
        {slug:'orgrimmar',label:'Orgrimmar',x:62,y:51,city:true},
        {slug:'thunder-bluff',label:'Cima del Trueno',x:46,y:65,city:true}
      ]
    },
    outland: {
      label:'Terrallende',
      zones:[
        ['blades-edge-mountains','Montañas Filospada',43,22],
        ['hellfire-peninsula','Península del Fuego Infernal',65,46],
        ['nagrand','Nagrand',37,71],
        ['netherstorm','Tormenta Abisal',62,18],
        ['shadowmoon-valley','Valle Sombraluna',63,80],
        ['terokkar-forest','Bosque de Terokkar',52,64],
        ['zangarmarsh','Marisma de Zangar',35,45]
      ].map(([slug,label,x,y])=>({slug,label,x,y})),
      cities:[
        {slug:'shattrath-city',label:'Ciudad de Shattrath',x:51,y:63,city:true}
      ]
    },
    northrend: {
      label:'Rasganorte',
      zones:[
        ['borean-tundra','Tundra Boreal',26,63],
        ['crystalsong-forest','Bosque Canto de Cristal',49,46],
        ['dragonblight','Cementerio de Dragones',47,62],
        ['grizzly-hills','Colinas Pardas',62,60],
        ['howling-fjord','Fiordo Aquilonal',74,78],
        ['hrothgars-landing','Desembarco de Hrothgar',11,52],
        ['icecrown','Corona de Hielo',40,26],
        ['sholazar-basin','Cuenca de Sholazar',22,35],
        ['the-storm-peaks','Las Cumbres Tormentosas',61,25],
        ['wintergrasp','Conquista del Invierno',40,49],
        ['zuldrak','Zul’Drak',63,42]
      ].map(([slug,label,x,y])=>({slug,label,x,y})),
      cities:[
        {slug:'dalaran',imagePath:'areas/northrend/crystalsong-forest.webp',label:'Dalaran',x:49,y:46,city:true}
      ]
    }
  };

  // WotLK 3.3.5a world-coordinate projection for the local Wowcalc map artwork.
  function project(x, y, mapId, areaId=0) {
    let px = Number(x) || 0;
    let py = Number(y) || 0;
    let outlandRegion = 0;
    px = Math.round(px);
    py = Math.round(py);
    if (mapId === 530) {
      const id = Number(areaId);
      if ([3430,3433,3487,4080].includes(id)) {
        px -= 10349; py += 6357; outlandRegion = 1; // Blood Elf areas on Eastern Kingdoms
      } else if ([3524,3525,3557].includes(id)) {
        px += 3961; py += 13931; outlandRegion = 2; // Draenei areas on Kalimdor
      } else {
        px -= 3070; py -= 1265; outlandRegion = 3; // Outland
      }
    } else if (mapId === 609) {
      px -= 2355; py += 5662;
    }
    let mapX, mapY;
    if (outlandRegion === 3) {
      mapX = Math.round(px * 0.051446);
      mapY = Math.round(py * 0.051446);
    } else if (mapId === 571) {
      mapX = Math.round(px * 0.050085);
      mapY = Math.round(py * 0.050085);
    } else {
      mapX = Math.round(px * 0.025140);
      mapY = Math.round(py * 0.025140);
    }
    if (mapId === 530) {
      if (outlandRegion === 1) return { x: 858 - mapY, y: 84 - mapX };
      if (outlandRegion === 2) return { x: 103 - mapY, y: 261 - mapX };
      return { x: 684 - mapY, y: 229 - mapX };
    }
    if (mapId === 571) return { x: 505 - mapY, y: 642 - mapX };
    if (mapId === 609) return { x: 896 - mapY, y: 232 - mapX };
    if (mapId === 1) return { x: 194 - mapY, y: 398 - mapX };
    if (mapId === 0) return { x: 752 - mapY, y: 291 - mapX };
    return { x: 194 - mapY, y: 398 - mapX };
  }

  const classNames = {1:'Guerrero',2:'Paladín',3:'Cazador',4:'Pícaro',5:'Sacerdote',6:'Caballero de la Muerte',7:'Chamán',8:'Mago',9:'Brujo',11:'Druida'};
  const raceNames = {1:'Humano',2:'Orco',3:'Enano',4:'Elfo de la Noche',5:'No-muerto',6:'Tauren',7:'Gnomo',8:'Trol',10:'Elfo de Sangre',11:'Draenei'};

  const flightNodeNameById = new Map(flightNodes.map(node => [
    Number(node.id),
    String(node.name || ('Punto de vuelo #' + node.id))
  ]));
  const flightRoutesByNode = new Map();
  flightRoutes.forEach(route => {
    [Number(route.from), Number(route.to)].forEach(nodeId => {
      if (!Number.isFinite(nodeId)) return;
      if (!flightRoutesByNode.has(nodeId)) flightRoutesByNode.set(nodeId, []);
      flightRoutesByNode.get(nodeId).push(route);
    });
  });

  function flightNodeTooltip(node, faction) {
    const factionLabel = faction === 'neutral' ? 'Neutral' : (faction === 'horde' ? 'Horda' : 'Alianza');
    const connections = flightRoutesByNode.get(Number(node.id)) || [];
    const directions = [...new Set(connections
      .filter(route => faction === 'neutral'
        || (faction === 'alliance' && Boolean(route.alliance))
        || (faction === 'horde' && Boolean(route.horde)))
      .map(route => {
        const from = flightNodeNameById.get(Number(route.from)) || ('Punto de vuelo #' + route.from);
        const to = flightNodeNameById.get(Number(route.to)) || ('Punto de vuelo #' + route.to);
        return from + ' → ' + to;
      }))];
    return [
      node.name + ' · Maestro de vuelo ' + factionLabel,
      directions.length ? 'Rutas disponibles:' : 'Sin conexiones registradas en TaxiPath.dbc.',
      ...directions
    ].join('\n');
  }

  function playerTooltip(player) {
    return [
      player.name,
      'Nivel ' + player.level,
      raceNames[Number(player.race)] || 'Raza desconocida',
      classNames[Number(player.class)] || 'Clase desconocida',
      player.faction === 'horde' ? 'Horda' : 'Alianza',
      player.zone || player.map_name || ''
    ].filter(Boolean).join(' · ');
  }


  const factionIcon = faction => faction === 'horde' ? 'horde.gif' : 'allia.gif';

  // Coordenadas manuales sobre las imágenes locales del mapa (966x732).
  // Posiciones manuales en porcentaje del lienzo real 1002x668, no del mapa antiguo.
  // Travel and world-boss markers are attached to their real WotLK zone IDs.
  // Their position is resolved through WorldMapArea.dbc like players and taxi nodes.
  const worldMapMarkers = [
    {map:'azeroth',areaId:1637,icon:'zepp.png',type:'zepp',title:'Orgrimmar',detail:'Torre de zepelines · Horda'},
    {map:'azeroth',areaId:16,icon:'worldboss.png',type:'worldboss',title:'Azuregos',detail:'Jefe del mundo · Azshara'},
    {map:'azeroth',areaId:331,icon:'worldboss.png',type:'worldboss',title:'Dragón de la Pesadilla',detail:'Vallefresno'},
    {map:'azeroth',areaId:357,icon:'worldboss.png',type:'worldboss',title:'Dragón de la Pesadilla',detail:'Feralas'},
    {map:'azeroth',areaId:33,icon:'zepp.png',type:'zepp',title:'Campamento Grom’gol',detail:'Torre de zepelines · Vega de Tuercespina · Horda'},
    {map:'azeroth',areaId:1497,icon:'zepp.png',type:'zepp',title:'Entrañas',detail:'Torre de zepelines · Horda'},
    {map:'azeroth',areaId:47,icon:'worldboss.png',type:'worldboss',title:'Dragón de la Pesadilla',detail:'Seradane · Tierras del Interior'},
    {map:'azeroth',areaId:1537,icon:'tram.png',type:'tram',title:'Forjaz',detail:'Tranvía Subterráneo hacia Ventormenta · Alianza'},
    {map:'azeroth',areaId:1519,icon:'tram.png',type:'tram',title:'Ventormenta',detail:'Tranvía Subterráneo hacia Forjaz · Alianza'},
    {map:'azeroth',areaId:4,region:'eastern-kingdoms',zoneCoords:[58.6,58.7],icon:'portal.png',type:'portal',title:'Portal de las Tierras Devastadas',detail:'Acceso al Portal Oscuro'},
    {map:'azeroth',areaId:3487,region:'eastern-kingdoms',zoneCoords:[49.5,14.8],icon:'portal.png',type:'portal',title:'Orbe de traslado de Lunargenta',detail:'Conexión con las Ruinas de Lordaeron · Horda'},

    {map:'kalimdor',areaId:1637,icon:'zepp.png',type:'zepp',title:'Orgrimmar',detail:'Torre de zepelines · Horda'},
    {map:'kalimdor',areaId:16,icon:'worldboss.png',type:'worldboss',title:'Azuregos',detail:'Jefe del mundo · Azshara'},
    {map:'kalimdor',areaId:331,icon:'worldboss.png',type:'worldboss',title:'Dragón de la Pesadilla',detail:'Vallefresno'},
    {map:'kalimdor',areaId:357,icon:'worldboss.png',type:'worldboss',title:'Dragón de la Pesadilla',detail:'Feralas'},

    {map:'eastern-kingdoms',areaId:33,icon:'zepp.png',type:'zepp',title:'Campamento Grom’gol',detail:'Torre de zepelines · Vega de Tuercespina · Horda'},
    {map:'eastern-kingdoms',areaId:1497,icon:'zepp.png',type:'zepp',title:'Entrañas',detail:'Torre de zepelines · Horda'},
    {map:'eastern-kingdoms',areaId:47,icon:'worldboss.png',type:'worldboss',title:'Dragón de la Pesadilla',detail:'Seradane · Tierras del Interior'},
    {map:'eastern-kingdoms',areaId:1537,icon:'tram.png',type:'tram',title:'Forjaz',detail:'Tranvía Subterráneo hacia Ventormenta · Alianza'},
    {map:'eastern-kingdoms',areaId:1519,icon:'tram.png',type:'tram',title:'Ventormenta',detail:'Tranvía Subterráneo hacia Forjaz · Alianza'},
    {map:'eastern-kingdoms',areaId:4,region:'eastern-kingdoms',zoneCoords:[58.6,58.7],icon:'portal.png',type:'portal',title:'Portal de las Tierras Devastadas',detail:'Acceso al Portal Oscuro'},
    {map:'eastern-kingdoms',areaId:3487,region:'eastern-kingdoms',zoneCoords:[49.5,14.8],icon:'portal.png',type:'portal',title:'Orbe de traslado de Lunargenta',detail:'Conexión con las Ruinas de Lordaeron · Horda'},

    {map:'outland',areaId:3703,region:'outland',zoneCoords:[54.6,45.1],icon:'portal.png',type:'portal',title:'Shattrath',detail:'Portales a las capitales de Azeroth · Alianza y Horda'},
    {map:'outland',areaId:3483,region:'outland',zoneCoords:[89.4,50.2],icon:'portal.png',type:'portal',title:'Portal de la Península del Fuego Infernal',detail:'Conexión con las Tierras Devastadas'},
    {map:'outland',areaId:3483,icon:'worldboss.png',type:'worldboss',title:'Señor de la Muerte Kazzak',detail:'Jefe del mundo · Península del Fuego Infernal'},
    {map:'outland',areaId:3520,icon:'worldboss.png',type:'worldboss',title:'Caminante del Destino',detail:'Jefe del mundo · Valle Sombraluna'},

    {map:'northrend',areaId:3537,icon:'zepp.png',type:'zepp',title:'Campo Venganza',detail:'Zepelín hacia Entrañas · Horda'},
    {map:'northrend',areaId:4395,icon:'portal.png',type:'portal',title:'Dalaran',detail:'Portal de regreso a la Ciudadela Violeta'},

    {map:'kalimdor',areaId:141,region:'kalimdor',zoneCoords:[54.9,97.1],icon:'boat.png',type:'boat',title:'Aldea Rut’theran',detail:'Barco · Aldea Rut’theran → Auberdine · Alianza',showInWorldOverview:true},
    {map:'kalimdor',areaId:148,region:'kalimdor',zoneCoords:[33.2,39.8],icon:'boat.png',type:'boat',title:'Auberdine',detail:'Barco · Auberdine → Aldea Rut’theran · Alianza',showInWorldOverview:true},
    {map:'kalimdor',areaId:148,region:'kalimdor',zoneCoords:[30.6,40.8],icon:'boat.png',type:'boat',title:'Auberdine',detail:'Barco · Auberdine → Amarre de Valaar · Alianza',showInWorldOverview:true},
    {map:'kalimdor',areaId:3524,region:'kalimdor',zoneCoords:[20.1,54.2],icon:'boat.png',type:'boat',title:'Amarre de Valaar',detail:'Barco · Amarre de Valaar → Auberdine · Alianza',showInWorldOverview:true},
    {map:'kalimdor',areaId:148,region:'kalimdor',zoneCoords:[32.3,44.1],icon:'boat.png',type:'boat',title:'Auberdine',detail:'Barco · Auberdine → Puerto de Ventormenta · Alianza',showInWorldOverview:true},
    {map:'kalimdor',areaId:357,region:'kalimdor',zoneCoords:[31.1,39.6],icon:'boat.png',type:'boat',title:'Fortaleza Plumaluna',detail:'Barco · Fortaleza Plumaluna → Costa Olvidada · Alianza',showInWorldOverview:true},
    {map:'kalimdor',areaId:357,region:'kalimdor',zoneCoords:[43.2,42.9],icon:'boat.png',type:'boat',title:'Costa Olvidada',detail:'Barco · Costa Olvidada → Fortaleza Plumaluna · Alianza',showInWorldOverview:true},
    {map:'kalimdor',areaId:15,region:'kalimdor',zoneCoords:[71,56],icon:'boat.png',type:'boat',title:'Isla Theramore',detail:'Barco · Isla Theramore → Puerto de Menethil · Alianza',showInWorldOverview:true},
    {map:'kalimdor',areaId:17,region:'kalimdor',zoneCoords:[63.8,38.8],icon:'boat.png',type:'boat',title:'Trinquete',detail:'Barco · Trinquete → Bahía del Botín · Neutral',showInWorldOverview:true},
    {map:'eastern-kingdoms',areaId:1519,region:'eastern-kingdoms',zoneCoords:[21.7,56.5],icon:'boat.png',type:'boat',title:'Puerto de Ventormenta',detail:'Barco · Puerto de Ventormenta → Auberdine · Alianza',showInWorldOverview:true},
    {map:'eastern-kingdoms',areaId:1519,region:'eastern-kingdoms',zoneCoords:[17.2,25.3],icon:'boat.png',type:'boat',title:'Puerto de Ventormenta',detail:'Barco · Puerto de Ventormenta → Fortaleza Denuedo · Alianza',showInWorldOverview:true},
    {map:'eastern-kingdoms',areaId:11,region:'eastern-kingdoms',zoneCoords:[4.7,63.8],icon:'boat.png',type:'boat',title:'Puerto de Menethil',detail:'Barco · Puerto de Menethil → Isla Theramore · Alianza',showInWorldOverview:true},
    {map:'eastern-kingdoms',areaId:11,region:'eastern-kingdoms',zoneCoords:[4.4,56.8],icon:'boat.png',type:'boat',title:'Puerto de Menethil',detail:'Barco · Puerto de Menethil → Valgarde · Alianza',showInWorldOverview:true},
    {map:'eastern-kingdoms',areaId:33,region:'eastern-kingdoms',zoneCoords:[25.7,73.1],icon:'boat.png',type:'boat',title:'Bahía del Botín',detail:'Barco · Bahía del Botín → Trinquete · Neutral',showInWorldOverview:true},
    {map:'northrend',areaId:3537,region:'northrend',zoneCoords:[59.9,69.7],icon:'boat.png',type:'boat',title:'Fortaleza Denuedo',detail:'Barco · Fortaleza Denuedo → Puerto de Ventormenta · Alianza',showInWorldOverview:true},
    {map:'northrend',areaId:495,region:'northrend',zoneCoords:[61.5,62.8],icon:'boat.png',type:'boat',title:'Valgarde',detail:'Barco · Valgarde → Puerto de Menethil · Alianza',showInWorldOverview:true},
    {map:'northrend',areaId:495,region:'northrend',zoneCoords:[23.1,57.7],icon:'boat.png',type:'boat',title:'Komawa',detail:'Barco · Komawa → Puerto Moa’ki · Neutral',showInWorldOverview:true},
    {map:'northrend',areaId:65,region:'northrend',zoneCoords:[50,78.6],icon:'boat.png',type:'boat',title:'Puerto Moa’ki',detail:'Barco · Puerto Moa’ki → Komawa · Neutral',showInWorldOverview:true},
    {map:'northrend',areaId:65,region:'northrend',zoneCoords:[47.6,79.1],icon:'boat.png',type:'boat',title:'Puerto Moa’ki',detail:'Barco · Puerto Moa’ki → Unu’pe · Neutral',showInWorldOverview:true},
    {map:'northrend',areaId:3537,region:'northrend',zoneCoords:[79,54.1],icon:'boat.png',type:'boat',title:'Unu’pe',detail:'Barco · Unu’pe → Puerto Moa’ki · Neutral',showInWorldOverview:true},
  ]; // WorldMapArea.dbc is the authoritative bridge between zone IDs, world positions
  // and the map image on which a zone is displayed. It is shipped locally with the CMS.
  const areaSlugById = {
    1:'dun-morogh',3:'badlands',4:'blasted-lands',8:'swamp-of-sorrows',10:'duskwood',
    11:'wetlands',12:'elwynn-forest',28:'western-plaguelands',33:'stranglethorn-vale',
    36:'alterac-mountains',38:'loch-modan',40:'westfall',41:'deadwind-pass-detail',
    44:'redridge-mountains',45:'arathi-highlands',46:'burning-steppes',47:'the-hinterlands',
    51:'searing-gorge',85:'tirisfal-glades',130:'silverpine-forest',139:'eastern-plaguelands',
    267:'hillsbrad-foothills',1497:'undercity',1519:'stormwind-city',1537:'ironforge',
    14:'durotar',15:'dustwallow-marsh',16:'azshara',17:'the-barrens',141:'teldrassil',
    148:'darkshore',215:'mulgore',331:'ashenvale',357:'feralas',361:'felwood',
    400:'thousand-needles',405:'desolace',406:'stonetalon-mountains',440:'tanaris',
    490:'ungoro-crater',493:'moonglade',618:'winterspring',1377:'silithus',
    1637:'orgrimmar',1638:'thunder-bluff',1657:'darnassus',
    3430:'eversong-woods',3433:'ghostlands',3483:'hellfire-peninsula',3487:'silvermoon-city',
    3518:'nagrand',3519:'terokkar-forest',3520:'shadowmoon-valley',3521:'zangarmarsh',
    3522:'blades-edge-mountains',3523:'netherstorm',3524:'azuremyst-isle',
    3525:'bloodmyst-isle',3557:'exodar',3703:'shattrath-city',4080:'isle-of-quel-danas',
    65:'dragonblight',66:'zuldrak',67:'the-storm-peaks',210:'icecrown',
    394:'grizzly-hills',495:'howling-fjord',2817:'crystalsong-forest',
    3537:'borean-tundra',3711:'sholazar-basin',4197:'wintergrasp',4742:'hrothgars-landing',
    4298:'eastern-plaguelands',4395:'crystalsong-forest'
  };

  function areaRegion(area) {
    if (!area) return '';
    const displayMap = Number(area.display_map_id);
    if (displayMap === 0) return 'eastern-kingdoms';
    if (displayMap === 1) return 'kalimdor';
    const mapId = Number(area.map_id);
    if (mapId === 0 || mapId === 609) return 'eastern-kingdoms';
    if (mapId === 1) return 'kalimdor';
    if (mapId === 530) return 'outland';
    if (mapId === 571) return 'northrend';
    return '';
  }

  function areaById(mapId, areaId) {
    if (!areaId) return null;
    return mapAreas.find(area => Number(area.area_id) === Number(areaId)
      && (Number(area.map_id) === Number(mapId)
        || (Number(mapId) === 609 && Number(area.map_id) === 609))) || null;
  }

  function areaContainsWorldPoint(area, worldX, worldY) {
    const left = Number(area.loc_left), right = Number(area.loc_right);
    const top = Number(area.loc_top), bottom = Number(area.loc_bottom);
    if (![left,right,top,bottom,worldX,worldY].every(Number.isFinite)
        || left === right || top === bottom) return false;
    // WotLK map coordinates are swapped relative to character world X/Y:
    // world Y is bounded by LocLeft/LocRight; world X by LocTop/LocBottom.
    return worldY >= Math.min(left,right) && worldY <= Math.max(left,right)
      && worldX >= Math.min(top,bottom) && worldX <= Math.max(top,bottom);
  }

  function findMapArea(record, mapIdOverride) {
    const mapId = Number(mapIdOverride ?? record.map_id);
    const zoneId = Number(record.zone_id || record.area_id || 0);
    const exact = areaById(mapId, zoneId);
    const worldX = Number(record.position_x ?? record.x);
    const worldY = Number(record.position_y ?? record.y);
    if (Number.isFinite(worldX) && Number.isFinite(worldY)) {
      const candidates = mapAreas.filter(area => Number(area.map_id) === mapId
        && Number(area.area_id) > 0
        && [area.loc_left,area.loc_right,area.loc_top,area.loc_bottom].every(value => Number.isFinite(Number(value)))
        && Number(area.loc_left) !== Number(area.loc_right)
        && Number(area.loc_top) !== Number(area.loc_bottom));
      const containing = candidates.filter(area => areaContainsWorldPoint(area,worldX,worldY));
      if (containing.length) {
        // Prefer the smallest DBC rectangle that actually contains the live position.
        // A parent zone_id can otherwise override a nested city such as Stormwind.
        containing.sort((a,b) => {
          const sizeA = Math.abs((Number(a.loc_right)-Number(a.loc_left))
            * (Number(a.loc_bottom)-Number(a.loc_top)));
          const sizeB = Math.abs((Number(b.loc_right)-Number(b.loc_left))
            * (Number(b.loc_bottom)-Number(b.loc_top)));
          return sizeA-sizeB;
        });
        return containing[0];
      }
      if (exact) return exact;
      let nearest = null, nearestDistance = Infinity;
      candidates.forEach(area => {
        const centerX = (Number(area.loc_top)+Number(area.loc_bottom))/2;
        const centerY = (Number(area.loc_left)+Number(area.loc_right))/2;
        const distance = Math.hypot(worldX-centerX,worldY-centerY);
        if (distance < nearestDistance) {nearest=area;nearestDistance=distance;}
      });
      if (nearest && nearestDistance < 6500) return nearest;
    }
    return exact || null;
  }

  function areaAnchor(area, regionOverride='') {
    if (!area) return null;
    const region = regionOverride || areaRegion(area);
    const slug = areaSlugById[Number(area.area_id)];
    const continent = continentData[region];
    if (!slug || !continent) return null;
    return continent.zones.concat(continent.cities).find(item => item.slug === slug) || null;
  }

  function mapPointForRegion(region, anchor) {
    if (!anchor) return null;
    let x = Number(anchor.x) / 100 * MAP_WIDTH;
    let y = Number(anchor.y) / 100 * MAP_HEIGHT;
    if (currentView.level === 'world' && activeMap === 'azeroth') {
      const bounds = regionTargetBounds(region);
      if (bounds) {
        x = (bounds.left + Number(anchor.x) / 100 * bounds.width) * MAP_WIDTH;
        y = (bounds.top + Number(anchor.y) / 100 * bounds.height) * MAP_HEIGHT;
      }
    }
    return {x,y};
  }

  function getAreaForRecord(record) {
    return findMapArea(record);
  }

  function mapRegionFor(mapId, x, y, zoneId=0) {
    const record = {map_id:Number(mapId),position_x:Number(x),position_y:Number(y),zone_id:Number(zoneId)};
    const area = getAreaForRecord(record);
    if (area) return areaRegion(area);
    const id = Number(mapId);
    if (id === 0 || id === 609) return 'eastern-kingdoms';
    if (id === 1) return 'kalimdor';
    if (id === 530) {
      if ([3430,3433,3487,4080].includes(Number(zoneId))) return 'eastern-kingdoms';
      if ([3524,3525,3557].includes(Number(zoneId))) return 'kalimdor';
      return 'outland';
    }
    if (id === 571) return 'northrend';
    if (outlandInstances.has(id)) return 'outland';
    if (northrendInstances.has(id)) return 'northrend';
    if (Object.prototype.hasOwnProperty.call(instanceX[0] || {}, id)) {
      const legacyX = Number(instanceX[0][id]);
      if (legacyX > 0) return legacyX < 500 ? 'kalimdor' : 'eastern-kingdoms';
    }
    return '';
  }

  function getActiveRegionKeys() {
    if (currentView.level === 'continent' || currentView.level === 'zone') return [currentView.continent];
    if (activeMap === 'azeroth') return ['kalimdor','eastern-kingdoms','northrend'];
    if (activeMap === 'outland' || activeMap === 'northrend') return [activeMap];
    return [];
  }

  function getSelectedZoneArea() {
    return currentView.level === 'zone'
      ? getZoneMinimapArea()
      : null;
  }

  function recordMatchesCurrentMap(record) {
    const area = getAreaForRecord(record);
    const region = area ? areaRegion(area)
      : mapRegionFor(record.map_id,record.position_x ?? record.x,record.position_y ?? record.y,record.zone_id || record.area_id);
    if (!getActiveRegionKeys().includes(region)) return false;
    if (currentView.level !== 'zone') return true;

    const selectedArea = getSelectedZoneArea();
    if (!selectedArea || Number(record.map_id) !== Number(selectedArea.map_id)) return false;
    const recordZone = Number(record.zone_id || record.area_id || 0);
    if (recordZone && recordZone === Number(selectedArea.area_id)) return true;
    const worldX = Number(record.position_x ?? record.x);
    const worldY = Number(record.position_y ?? record.y);
    return areaContainsWorldPoint(selectedArea,worldX,worldY);
  }

  function mapEntityMatchesCurrentView(record) {
    return recordMatchesCurrentMap(record);
  }

  function playerMatchesCurrentView(player) {
    if (currentView.level === 'world') {
      const playerLayer = getMapKey(player);
      const belongsToOverview = playerLayer === activeMap
        || (activeMap === 'azeroth' && playerLayer === 'northrend');
      return belongsToOverview && recordMatchesCurrentMap(player);
    }
    return recordMatchesCurrentMap(player);
  }

  function regionTargetBounds(region) {
    const bounds = {
      kalimdor:{left:0.085,top:0.24,width:0.31,height:0.68},
      'eastern-kingdoms':{left:0.68,top:0.13,width:0.29,height:0.80},
      northrend:{left:0.355,top:0.025,width:0.32,height:0.36}
    };
    return bounds[region] || null;
  }

  function getPrimaryMapIdForRegion(region) {
    return ({
      'kalimdor':1,
      'eastern-kingdoms':0,
      'outland':530,
      'northrend':571
    })[region] ?? -1;
  }

  function getRegionCoordinateBounds(region) {
    const mapId = getPrimaryMapIdForRegion(region);
    if (mapId < 0) return null;
    const entries = mapAreas.filter(area =>
      Number(area.map_id) === mapId
      && Number(area.area_id) > 0
      && [area.loc_left,area.loc_right,area.loc_top,area.loc_bottom].every(value => Number.isFinite(Number(value)))
      && Number(area.loc_left) !== Number(area.loc_right)
      && Number(area.loc_top) !== Number(area.loc_bottom)
    );
    if (!entries.length) return null;
    const worldYs = entries.flatMap(area => [Number(area.loc_left),Number(area.loc_right)]);
    const worldXs = entries.flatMap(area => [Number(area.loc_top),Number(area.loc_bottom)]);
    return {
      minWorldY:Math.min(...worldYs),maxWorldY:Math.max(...worldYs),
      minWorldX:Math.min(...worldXs),maxWorldX:Math.max(...worldXs)
    };
  }

  function areaPositionInContinent(area, record, region) {
    const anchor = areaAnchor(area,region);
    const point = mapPointForRegion(region,anchor);
    if (!point || !record) return point;

    const worldX = Number(record.position_x ?? record.x);
    const worldY = Number(record.position_y ?? record.y);
    const left = Number(area.loc_left), right = Number(area.loc_right);
    const top = Number(area.loc_top), bottom = Number(area.loc_bottom);
    if (![worldX,worldY,left,right,top,bottom].every(Number.isFinite)
        || left === right || top === bottom
        || !areaContainsWorldPoint(area,worldX,worldY)) return point;

    const bounds = getRegionCoordinateBounds(region);
    if (!bounds) return point;
    const spanY = bounds.maxWorldY-bounds.minWorldY;
    const spanX = bounds.maxWorldX-bounds.minWorldX;
    if (spanY <= 0 || spanX <= 0) return point;

    // Convert the real WotLK world position into the correct position inside
    // its WorldMapArea rectangle. The axes are swapped by Map2ZoneCoordinates.
    const localX = (worldY-left)/(right-left);
    const localY = (worldX-top)/(bottom-top);

    const isDraeneiStart = Number(area.map_id) === 530
      && [3524,3525,3557].includes(Number(area.area_id))
      && Number(area.display_map_id) === 1;
    const isBloodElfStart = Number(area.map_id) === 530
      && [3430,3433,3487,4080].includes(Number(area.area_id))
      && Number(area.display_map_id) === 0;
    let widthFactor = 1;
    let heightFactor = 1;
    if (isDraeneiStart) {
      widthFactor = 0.56;
      heightFactor = 1.05;
    } else if (isBloodElfStart) {
      widthFactor = 0.60;
      heightFactor = 1.0;
    } else {
      const imageContentScale = {
        'kalimdor':{x:0.52,y:0.88},
        // The Eastern Kingdoms artwork uses a narrow central landmass (~29% of
        // the 1002px canvas). A 0.49 width factor spreads in-zone positions too far
        // horizontally, even though world overview and zone minimap projections are correct.
        'eastern-kingdoms':{x:0.29,y:0.90},
        'outland':{x:0.82,y:0.86},
        'northrend':{x:0.88,y:0.90}
      }[region] || {x:1,y:1};
      widthFactor = imageContentScale.x;
      heightFactor = imageContentScale.y;
    }

    const areaWidth = Math.abs(right-left)/spanY*MAP_WIDTH*widthFactor;
    const areaHeight = Math.abs(bottom-top)/spanX*MAP_HEIGHT*heightFactor;
    point.x += (localX-.5)*areaWidth;
    point.y += (localY-.5)*areaHeight;
    return point;
  }

  function nearestAreaForLegacyPoint(layerIndex, oldX, oldY) {
    const region = layerIndex === 1 ? 'outland' : layerIndex === 2 ? 'northrend' : '';
    const candidates = mapAreas.filter(area => {
      const candidateRegion = areaRegion(area);
      return Number(area.area_id) > 0
        && Boolean(areaSlugById[Number(area.area_id)])
        && (region ? candidateRegion === region
          : ['kalimdor','eastern-kingdoms'].includes(candidateRegion));
    });
    let best = null, bestDistance = Infinity;
    candidates.forEach(area => {
      const mapId = Number(area.map_id);
      const worldX = (Number(area.loc_top)+Number(area.loc_bottom))/2;
      const worldY = (Number(area.loc_left)+Number(area.loc_right))/2;
      const projected = project(worldX,worldY,mapId,Number(area.area_id));
      const distance = Math.hypot(projected.x-oldX,projected.y-oldY);
      if (distance < bestDistance) {best=area;bestDistance=distance;}
    });
    return best;
  }

  function projectForCurrentView(x, y, mapId, record={}) {
    const normalized = {
      ...record,
      map_id:Number(mapId),
      x:Number(x),
      y:Number(y),
      position_x:Number(record.position_x ?? x),
      position_y:Number(record.position_y ?? y)
    };
    const area = findMapArea(normalized,Number(mapId));
    const areaId = Number(normalized.zone_id || normalized.area_id || area?.area_id || 0);

    if (currentView.level === 'world') {
      // The Azeroth overview also contains Northrend. Its TaxiNodes.dbc coordinates
      // belong to the standalone Northrend map, so project them through the
      // Northrend zone anchors into the Northrend area of the combined artwork.
      if (activeMap === 'azeroth' && area && areaRegion(area) === 'northrend') {
        return areaPositionInContinent(area,normalized,'northrend');
      }
      const legacy = project(Number(x),Number(y),Number(mapId),areaId);
      if (!Number.isFinite(legacy.x) || !Number.isFinite(legacy.y)) return null;
      // The original coordinate formula is 966x732; the local Wowcalc art is 1002x668.
      return {
        x:legacy.x*(MAP_WIDTH/966),
        y:legacy.y*(MAP_HEIGHT/732)
      };
    }

    if (currentView.level === 'zone') {
      return projectPlayerToZoneMinimap(normalized,getSelectedZoneArea());
    }

    const region = area ? areaRegion(area)
      : mapRegionFor(mapId,x,y,areaId);
    if (!region || region !== currentView.continent) return null;
    if (area) return areaPositionInContinent(area,normalized,region);

    const legacy = project(Number(x),Number(y),Number(mapId),areaId);
    return {
      x:legacy.x*(MAP_WIDTH/966),
      y:legacy.y*(MAP_HEIGHT/732)
    };
  }

  const continentFeatureTransformCache = new Map();

  function solveThreeByThree(matrix, vector) {
    const rows = matrix.map((row,index) => [...row,vector[index]]);
    for (let column=0;column<3;column++) {
      let pivot = column;
      for (let row=column+1;row<3;row++) {
        if (Math.abs(rows[row][column]) > Math.abs(rows[pivot][column])) pivot=row;
      }
      if (Math.abs(rows[pivot][column]) < 1e-10) return null;
      [rows[column],rows[pivot]]=[rows[pivot],rows[column]];
      const divisor=rows[column][column];
      for (let k=column;k<4;k++) rows[column][k]/=divisor;
      for (let row=0;row<3;row++) {
        if (row===column) continue;
        const factor=rows[row][column];
        for (let k=column;k<4;k++) rows[row][k]-=factor*rows[column][k];
      }
    }
    return rows.map(row=>row[3]);
  }

  function getContinentFeatureTransform(region) {
    if (continentFeatureTransformCache.has(region)) return continentFeatureTransformCache.get(region);
    const continent=continentData[region];
    if (!continent) return null;
    const samples=[];
    continent.zones.concat(continent.cities).forEach(anchor=>{
      const area=getAreaForZoneSlug(anchor.slug,region);
      if (!area) return;
      const worldX=(Number(area.loc_top)+Number(area.loc_bottom))/2;
      const worldY=(Number(area.loc_left)+Number(area.loc_right))/2;
      const projected=project(worldX,worldY,Number(area.map_id),Number(area.area_id));
      if (![projected.x,projected.y,anchor.x,anchor.y].every(Number.isFinite)) return;
      samples.push({
        source:[projected.x,projected.y,1],
        targetX:anchor.x/100*MAP_WIDTH,
        targetY:anchor.y/100*MAP_HEIGHT
      });
    });
    if (samples.length<3) return null;
    const normal=[
      [0,0,0],
      [0,0,0],
      [0,0,0]
    ];
    const targetX=[0,0,0],targetY=[0,0,0];
    samples.forEach(sample=>{
      for(let row=0;row<3;row++){
        targetX[row]+=sample.source[row]*sample.targetX;
        targetY[row]+=sample.source[row]*sample.targetY;
        for(let column=0;column<3;column++){
          normal[row][column]+=sample.source[row]*sample.source[column];
        }
      }
    });
    const x=solveThreeByThree(normal,targetX);
    const y=solveThreeByThree(normal,targetY);
    const transform=x&&y?{x,y}:null;
    continentFeatureTransformCache.set(region,transform);
    return transform;
  }

  // Flight masters and static travel markers use DBC world coordinates mapped
  // through the smallest containing WorldMapArea rectangle for their zone.
  function projectMapFeature(x,y,mapId,record={}) {
    if (currentView.level==='zone') {
      return projectForCurrentView(x,y,mapId,record);
    }
    const worldX=Number(record.position_x??x);
    const worldY=Number(record.position_y??y);
    const numericMapId=Number(mapId);
    if (![worldX,worldY,numericMapId].every(Number.isFinite)) return null;

    // Use the smallest known WorldMapArea rectangle that actually contains
    // the taxi point. This same local-zone projection is used on the combined
    // Azeroth overview and each continent, preventing old-map formula drift.
    const containing=mapAreas.filter(area =>
      Number(area.map_id)===numericMapId
      && Number(area.area_id)>0
      && Boolean(areaSlugById[Number(area.area_id)])
      && areaContainsWorldPoint(area,worldX,worldY)
    ).sort((a,b) =>
      Math.abs((Number(a.loc_right)-Number(a.loc_left))*(Number(a.loc_bottom)-Number(a.loc_top)))
      - Math.abs((Number(b.loc_right)-Number(b.loc_left))*(Number(b.loc_bottom)-Number(b.loc_top)))
    );
    const area=containing[0];
    if (!area) return null;
    const region=areaRegion(area);
    if (!region) return null;
    if (currentView.level==='continent' && region!==currentView.continent) return null;
    if (currentView.level==='world') {
      const allowed=activeMap==='azeroth'
        ? ['kalimdor','eastern-kingdoms','northrend'].includes(region)
        : region===activeMap;
      if (!allowed) return null;
    }
    return areaPositionInContinent(area,{
      ...record,map_id:numericMapId,x:worldX,y:worldY,
      position_x:worldX,position_y:worldY
    },region);
  }

  function worldPointFromZonePercent(area, zoneX, zoneY) {
    if (!area) return null;
    const left=Number(area.loc_left),right=Number(area.loc_right);
    const top=Number(area.loc_top),bottom=Number(area.loc_bottom);
    if (![left,right,top,bottom,zoneX,zoneY].every(Number.isFinite)) return null;
    return {
      x:top+(bottom-top)*(Number(zoneY)/100),
      y:left+(right-left)*(Number(zoneX)/100)
    };
  }

  function playerMatches(player) {
    const term = (search?.value || '').trim().toLocaleLowerCase();
    const searchable = [player.name, player.zone, player.guild, player.continent].join(' ').toLocaleLowerCase();
    return (!term || searchable.includes(term))
      && (!factionFilter?.value || player.faction === factionFilter.value)
      && (!classFilter?.value || String(player.class) === classFilter.value);
  }

  function getMapKey(player) {
    // The controller assigns the matching continent layer to outdoor maps and supported instances.
    return player.layer || '';
  }

  function makeMarker(group, x, y, icon, label, onClick, extraClass='') {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'world-map-marker ' + extraClass;
    button.style.left = (x / MAP_WIDTH * 100) + '%';
    button.style.top = (y / MAP_HEIGHT * 100) + '%';
    button.setAttribute('aria-label', label);
    button.title = label;
    const img = document.createElement('img');
    img.src = /\.(?:png|svg)$/i.test(icon) ? localAssetUrl(markerImageBase, icon) : localAssetUrl(imageBase, icon);
    img.alt = '';
    img.draggable = false;
    button.appendChild(img);
    button.addEventListener('click', event => {
      event.stopPropagation();
      onClick();
    });
    markersLayer.appendChild(button);
  }


  function getAreaForZoneSlug(slug, region) {
    const alias = slug === 'dalaran' ? 'crystalsong-forest' : slug;
    const idEntry = Object.entries(areaSlugById).find(([,value]) => value === alias);
    if (!idEntry) return null;
    const areaId = Number(idEntry[0]);
    const candidates = mapAreas.filter(area =>
      Number(area.area_id) === areaId
      && areaRegion(area) === region
      && Number.isFinite(Number(area.loc_left))
      && Number.isFinite(Number(area.loc_right))
      && Number.isFinite(Number(area.loc_top))
      && Number.isFinite(Number(area.loc_bottom))
      && Number(area.loc_left) !== Number(area.loc_right)
      && Number(area.loc_top) !== Number(area.loc_bottom)
    );
    return candidates[0] || null;
  }

  function projectAreaCenter(area) {
    if (!area) return null;
    const x = (Number(area.loc_top)+Number(area.loc_bottom))/2;
    const y = (Number(area.loc_left)+Number(area.loc_right))/2;
    return projectForCurrentView(x,y,Number(area.map_id),{
      map_id:Number(area.map_id),zone_id:Number(area.area_id),
      position_x:x,position_y:y,x,y
    });
  }

  function renderZoneAndCityButtons() {
    // Wowcalc uses a zone selector and discrete map pins; do not place large,
    // hand-drawn clickable polygons over the zone names.
    if (currentView.level !== 'continent' && currentView.level !== 'zone') return;
    const region = currentView.continent;
    const continent = continentData[region];
    if (!continent) return;

    if (currentView.level === 'continent' && activeLayers.has('zones')) {
      continent.zones.forEach(zone => {
        const area = getAreaForZoneSlug(zone.slug,region);
        if (!area) return;
        const point = projectAreaCenter(area);
        if (!point || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) return;
        makeMarker([],point.x,point.y,'zone.svg',zone.label,
          () => openZone(region,zone),'is-zone-pin');
      });
    }

    if (currentView.level === 'continent' && activeLayers.has('cities')) {
      continent.cities.forEach(city => {
        const area = getAreaForZoneSlug(city.slug,region);
        // Prefer the DBC-derived position; use the curated local map position
        // if a city has no WorldMapArea row in the installed client data.
        const point = area
          ? projectAreaCenter(area)
          : {x:Number(city.x)/100*MAP_WIDTH,y:Number(city.y)/100*MAP_HEIGHT};
        if (!point || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) return;
        makeMarker([],point.x,point.y,'capital.svg',city.label,
          () => openZone(region,city),'is-city-pin');
      });
    }
  }
  function serviceMatchesLayer(service) {
    const type = service.type || 'trainer';
    return activeLayers.has(type) && mapEntityMatchesCurrentView(service);
  }

  function flightFaction(node) {
    return Boolean(node.alliance) === Boolean(node.horde)
      ? 'neutral'
      : (node.horde ? 'horde' : 'alliance');
  }

  // TaxiNodes.dbc already identifies the continent. Do not infer it from a
  // nearest-area guess: rounded DBC bounds can otherwise hide valid flight masters.
  function flightNodeRegion(node) {
    const mapId = Number(node.map_id);
    if (mapId === 0 || mapId === 609) return 'eastern-kingdoms';
    if (mapId === 1) return 'kalimdor';
    if (mapId === 530) return 'outland';
    if (mapId === 571) return 'northrend';
    return '';
  }

  function flightNodeMatchesCurrentView(node) {
    const region = flightNodeRegion(node);
    if (!region) return false;

    if (currentView.level === 'world') {
      return activeMap === 'azeroth'
        ? ['kalimdor','eastern-kingdoms','northrend'].includes(region)
        : region === activeMap;
    }

    if (currentView.level === 'continent') {
      return region === currentView.continent;
    }

    const selectedArea = getSelectedZoneArea();
    if (!selectedArea || Number(node.map_id) !== Number(selectedArea.map_id)) return false;
    const worldX = Number(node.position_x ?? node.x);
    const worldY = Number(node.position_y ?? node.y);
    return areaContainsWorldPoint(selectedArea,worldX,worldY);
  }

  function showSelection(title, subtitle, entries) {
    selection.replaceChildren();
    const icon = document.createElement('span');
    icon.className = 'world-map-selection-icon';
    icon.textContent = '⌖';
    const content = document.createElement('div');
    const heading = document.createElement('strong');
    heading.textContent = title;
    const description = document.createElement('p');
    description.textContent = subtitle;
    content.append(heading, description);
    if (entries.length) {
      const list = document.createElement('div');
      list.className = 'world-map-selection-players';
      entries.forEach(player => {
        const link = document.createElement('a');
        link.href = '/armeria?guid=' + encodeURIComponent(player.guid);
        link.className = 'world-map-selection-player';
        const name = document.createElement('strong');
        name.textContent = player.name;
        const details = document.createElement('small');
        details.textContent = playerTooltip(player).replace(player.name + ' · ', '');
        link.append(name, details);
        list.appendChild(link);
      });
      content.appendChild(list);
    }
    selection.append(icon, content);
  }

  function markerMatchesMapFilters(marker) {
    const term = (placeSearch?.value || '').trim().toLocaleLowerCase();
    const haystack = [marker.title, marker.detail, marker.type].join(' ').toLocaleLowerCase();
    if (term && !haystack.includes(term)) return false;
    const faction = factionFilter?.value || '';
    if (faction && /alianza/i.test(marker.detail || '') && faction !== 'alliance') return false;
    if (faction && /horda/i.test(marker.detail || '') && faction !== 'horde') return false;
    return true;
  }

  function countInstanceLocations(layerIndex, raid) {
    if (currentView.level === 'zone') return 0;
    return Object.entries(instanceX[layerIndex] || {}).filter(([id, x]) => {
      const y = instanceY[layerIndex]?.[id];
      if (typeof x !== 'number' || typeof y !== 'number' || (x === 0 && y === 0)) return false;
      if (raidMapIds.has(Number(id)) !== raid) return false;
      const area = nearestAreaForLegacyPoint(layerIndex,x,y);
      const region = areaRegion(area);
      return Boolean(area && region && getActiveRegionKeys().includes(region));
    }).length;
  }

  function refreshLayerCounts() {
    const continentKey = getHotspotContinentKey();
    const visibleNodes = flightNodes.filter(flightNodeMatchesCurrentView);

    const visibleServices = mapServices.filter(recordMatchesCurrentMap);
    const visiblePlaces = mapPlaces.filter(recordMatchesCurrentMap);
    const currentPlayers = filteredPlayers.filter(playerMatchesCurrentView);
    const layerIndex = continentKey === 'outland' ? 1 : continentKey === 'northrend' ? 2 : 0;
    const counts = {
      players: currentPlayers.length,
      'flight-alliance': visibleNodes.filter(node => flightFaction(node) === 'alliance').length,
      'flight-horde': visibleNodes.filter(node => flightFaction(node) === 'horde').length,
      'flight-neutral': visibleNodes.filter(node => flightFaction(node) === 'neutral').length,

      'class-trainer': visibleServices.filter(service => service.type === 'class-trainer').length,
      'profession-trainer': visibleServices.filter(service => service.type === 'profession-trainer').length,
      trainer: visibleServices.filter(service => service.type === 'trainer').length,
      'weapon-master': visibleServices.filter(service => service.type === 'weapon-master').length,
      battlemaster: visibleServices.filter(service => service.type === 'battlemaster').length,
      innkeeper: visibleServices.filter(service => service.type === 'innkeeper').length,
      places: visiblePlaces.length,
      zepp: worldMapMarkers.filter(marker => marker.type === 'zepp' && marker.map === (continentKey || activeMap)).length,
      portal: worldMapMarkers.filter(marker => marker.type === 'portal' && marker.map === (continentKey || activeMap)).length,
      tram: worldMapMarkers.filter(marker => marker.type === 'tram' && marker.map === (continentKey || activeMap)).length,
      boat: worldMapMarkers.filter(marker => marker.type === 'boat'
        && (marker.map === (continentKey || activeMap)
          || (!continentKey && activeMap === 'azeroth' && marker.showInWorldOverview === true))).length,
      worldboss: worldMapMarkers.filter(marker => marker.type === 'worldboss' && marker.map === (continentKey || activeMap)).length,
      dungeon: countInstanceLocations(layerIndex,false),
      raid: countInstanceLocations(layerIndex,true),
      zones: continentData[continentKey]?.zones.length || 0,
      cities: continentData[continentKey]?.cities.length || 0
    };
    root.querySelectorAll('[data-map-layer-count]').forEach(node => {
      node.textContent = String(counts[node.dataset.mapLayerCount] ?? 0);
    });
  }

  function setActiveLayers(layers) {
    activeLayers.clear();
    layers.forEach(layer => activeLayers.add(layer));
    layerInputs.forEach(input => { input.checked = activeLayers.has(input.dataset.mapLayer); });
    root.querySelectorAll('[data-map-preset]').forEach(button => {
      button.classList.toggle('is-active', (layerPresets[button.dataset.mapPreset] || []).every(layer => activeLayers.has(layer))
        && (layerPresets[button.dataset.mapPreset] || []).length === activeLayers.size);
    });
    renderMarkers();
    renderHotspots();

    refreshLayerCounts();
  }

  // Resolve the selected zone image to its exact WotLK WorldMapArea.dbc bounds.
  // The zone map uses its own local 0..100 coordinate system, not continent coordinates.
  function getZoneMinimapArea() {
    if (currentView.level !== 'zone' || !currentView.zone) return null;
    let slug = currentView.zone.slug || '';
    if (currentView.zone.imagePath) {
      const file = currentView.zone.imagePath.split('/').pop() || '';
      slug = file.toLowerCase().endsWith('.webp') ? file.slice(0, -5) : file;
    }
    // Dalaran is a city/floor without its own WorldMapArea bounds; use Crystalsong.
    if (slug === 'dalaran') slug = 'crystalsong-forest';
    const candidates = mapAreas.filter(area =>
      areaSlugById[Number(area.area_id)] === slug
      && areaRegion(area) === currentView.continent
      && Number.isFinite(Number(area.loc_left))
      && Number.isFinite(Number(area.loc_right))
      && Number.isFinite(Number(area.loc_top))
      && Number.isFinite(Number(area.loc_bottom))
      && Number(area.loc_left) !== Number(area.loc_right)
      && Number(area.loc_top) !== Number(area.loc_bottom)
    );
    return candidates[0] || null;
  }

  function projectPlayerToZoneMinimap(player, area) {
    if (!area || Number(player.map_id) !== Number(area.map_id)) return null;
    const worldX = Number(player.position_x ?? player.x);
    const worldY = Number(player.position_y ?? player.y);
    if (!Number.isFinite(worldX) || !Number.isFinite(worldY)
        || !areaContainsWorldPoint(area,worldX,worldY)) return null;

    const left = Number(area.loc_left);
    const right = Number(area.loc_right);
    const top = Number(area.loc_top);
    const bottom = Number(area.loc_bottom);
    // AzerothCore Map2ZoneCoordinates swaps the axes: horizontal map position
    // comes from world Y and vertical map position comes from world X.
    const mapX = (worldY-left)/(right-left)*100;
    const mapY = (worldX-top)/(bottom-top)*100;
    if (!Number.isFinite(mapX) || !Number.isFinite(mapY)
        || mapX < 0 || mapX > 100 || mapY < 0 || mapY > 100) return null;
    return {x:mapX/100*MAP_WIDTH,y:mapY/100*MAP_HEIGHT};
  }

  function renderZoneMinimapPlayers() {
    const area = getZoneMinimapArea();
    if (!area) {
      if (visibleCount) visibleCount.textContent = 'No hay límites de coordenadas para este minimapa';
      showSelection('Minimapa sin coordenadas', 'No se encontró el área correspondiente en WorldMapArea.dbc.', []);
      return;
    }
    if (!activeLayers.has('players')) {
      if (visibleCount) visibleCount.textContent = 'Capa de personajes desactivada';
      return;
    }

    const groups = new Map();
    filteredPlayers.forEach(player => {
      const point = projectPlayerToZoneMinimap(player,area);
      if (!point) return;
      let group = null;
      for (const candidate of groups.values()) {
        if (Math.hypot(candidate.x-point.x,candidate.y-point.y) < 7) {
          group = candidate;
          break;
        }
      }
      if (!group) {
        group = {mapId:Number(player.map_id),x:point.x,y:point.y,players:[]};
        groups.set(String(groups.size),group);
      }
      group.players.push(player);
    });

    let playerCount = 0;
    groups.forEach(group => {
      playerCount += group.players.length;
      const names = group.players.map(player => player.name).join(', ');
      if (group.players.length > 1) {
        makeMarker(group,group.x,group.y,'group-icon.gif',
          group.players.length + ' personajes\n' + group.players.map(playerTooltip).join('\n'),
          () => showSelection(group.players.length + ' jugadores en ' + currentView.zone.label,
            'Personajes agrupados en esta zona.',group.players),'is-group is-minimap-player');
      } else {
        const player = group.players[0];
        makeMarker(group,group.x,group.y,factionIcon(player.faction),
          playerTooltip(player),
          () => showSelection(player.name,
            currentView.zone.label + ' · ' + playerTooltip(player).replace(player.name + ' · ', ''),
            [player]),player.faction === 'horde' ? 'is-horde is-minimap-player' : 'is-alliance is-minimap-player');
      }
    });

    if (visibleCount) {
      visibleCount.textContent = playerCount + (playerCount === 1 ? ' personaje en ' : ' personajes en ') + currentView.zone.label;
    }
    if (playerCount === 0) {
      showSelection('No hay personajes en esta zona',
        'Cuando un personaje entre en ' + currentView.zone.label + ', aparecerá aquí automáticamente.',[]);
    }
  }

  function renderMarkers(liveOnly = false) {
    if (!markersLayer) return;
    if (liveOnly) {
      // Player positions change on every poll; flight masters, instance locations,
      // transports, services, and POIs do not. Keep those DOM nodes untouched.
      markersLayer.querySelectorAll(
        '.world-map-marker.is-group, .world-map-marker.is-instance, ' +
        '.world-map-marker.is-alliance:not(.is-flight-node), ' +
        '.world-map-marker.is-horde:not(.is-flight-node)'
      ).forEach(marker => marker.remove());
    } else {
      markersLayer.replaceChildren();
    }
    const mapLevel = currentView.level === 'world'
      || currentView.level === 'continent'
      || currentView.level === 'zone';
    const zoneLevel = currentView.level === 'zone';
    markersLayer.hidden = !mapLevel;
    if (selection) selection.hidden = !mapLevel;
    if (!mapLevel) {
      if (visibleCount) visibleCount.textContent = 'Explorando ' + (currentView.zone?.label || 'el mapa');
      return;
    }

    const current = filteredPlayers.filter(playerMatchesCurrentView)
      .filter(recordMatchesCurrentMap);
    const groups = new Map();
    const noPosition = [];
    current.forEach(player => {
      const mapId = Number(player.map_id);
      if (!mapIds.has(mapId)) { noPosition.push(player); return; }
      const point = projectForCurrentView(player.position_x, player.position_y, mapId, player);
      if (!point || !Number.isFinite(point.x) || !Number.isFinite(point.y) || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) {
        noPosition.push(player);
        return;
      }
      let group = null;
      for (const candidate of groups.values()) {
        if (candidate.mapId === mapId && Math.hypot(candidate.x - point.x, candidate.y - point.y) < 3) {
          group = candidate;
          break;
        }
      }
      if (!group) {
        const key = mapId + ':' + groups.size;
        group = {mapId, x:point.x, y:point.y, players:[]};
        groups.set(key, group);
      }
      group.players.push(player);
    });

    if (activeLayers.has('players')) {
      groups.forEach(group => {
        const names = group.players.map(player => player.name).join(', ');
        if (group.players.length > 1) {
          makeMarker(group, group.x, group.y, 'group-icon.gif', group.players.length + ' jugadores: ' + names,
            () => showSelection(group.players.length + ' jugadores en este punto', 'Personajes agrupados en la misma posición.', group.players), 'is-group');
        } else {
          const player = group.players[0];
          makeMarker(group, group.x, group.y, factionIcon(player.faction), playerTooltip(player),
            () => showSelection(player.name, playerTooltip(player).replace(player.name + ' · ', ''), [player]),
            player.faction === 'horde' ? 'is-horde' : 'is-alliance');
        }
      });
    }

    let visibleInstanceMarkers = 0;
    const currentMapKey = (currentView.level === 'continent' || currentView.level === 'zone')
      ? currentView.continent
      : activeMap;
    const defaultLayerIndex = currentMapKey === 'outland' ? 1 : currentMapKey === 'northrend' ? 2 : 0;
    // The combined Azeroth overview contains both the old-world instances and Northrend.
    const instanceLayerIndices = currentView.level === 'world' && activeMap === 'azeroth'
      ? [0,2]
      : [defaultLayerIndex];
    const instanceGroupsByLayer = new Map(instanceLayerIndices.map(index => [index,new Map()]));
    noPosition.forEach(player => {
      const id = Number(player.map_id);
      const index = instanceLayer(id);
      const groupsForLayer = instanceGroupsByLayer.get(index);
      if (!groupsForLayer) return;
      if (!groupsForLayer.has(id)) groupsForLayer.set(id, []);
      groupsForLayer.get(id).push(player);
    });
    // Draw every supported dungeon/raid location even when nobody is inside.
    // Do not place continent coordinates on a selected zone minimap.
    // If online characters are present in an instance, attach them to the same icon.
    instanceLayerIndices.forEach(layerIndex => {
      const instanceGroups = instanceGroupsByLayer.get(layerIndex);
      const instanceIds = new Set(currentView.level === 'zone' ? [] : [
        ...Object.keys(instanceX[layerIndex] || {}),
        ...instanceGroups.keys()
      ]);
      instanceIds.forEach(id => {
        const oldX = instanceX[layerIndex]?.[id];
        const oldY = instanceY[layerIndex]?.[id];
        if (typeof oldX !== 'number' || typeof oldY !== 'number' || (oldX === 0 && oldY === 0)) return;

        const area = nearestAreaForLegacyPoint(layerIndex,oldX,oldY);
        const region = areaRegion(area);
        if (!area || !region || !getActiveRegionKeys().includes(region)) return;

        // On the combined Azeroth artwork, Northrend must use its own region
        // bounds rather than standalone-continent pixel coordinates.
        const point = currentView.level === 'world' && activeMap === 'azeroth'
          ? mapPointForRegion(region,areaAnchor(area,region))
          : currentView.level === 'world'
            ? {x:oldX*(MAP_WIDTH/966),y:oldY*(MAP_HEIGHT/732)}
            : mapPointForRegion(region,areaAnchor(area,region));
        if (!point || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) return;

        const isRaid = raidMapIds.has(Number(id));
        if (!activeLayers.has(isRaid ? 'raid' : 'dungeon')) return;
        const entries = instanceGroups.get(Number(id)) || instanceGroups.get(String(id)) || [];
        const markerIcon = isRaid ? 'raid.png' : 'dungeon.png';
        const markerKind = isRaid ? 'Banda' : 'Mazmorra';
        const locationName = entries[0]?.zone || area.name || ('Instancia #' + id);
        const label = locationName + ' · ' + markerKind
          + (entries.length ? ' · ' + entries.length + ' jugador(es)' : '');
        makeMarker(entries, point.x, point.y, markerIcon, label,
          () => showSelection(locationName,
            entries.length
              ? markerKind + ' · ' + entries.length + ' jugador(es) dentro de esta instancia.'
              : markerKind + ' · Ubicación de la instancia. No hay jugadores conectados dentro.',
            entries),
          isRaid ? 'is-instance is-raid' : 'is-instance is-dungeon');
        visibleInstanceMarkers++;
      });
    });

    let visibleFlightMarkers = 0;
    let visibleServiceMarkers = 0;
    let visiblePlaceMarkers = 0;
    let visibleWorldMarkerCount = 0;

    if (!liveOnly) {
      flightNodes.forEach(node => {
      if (!flightNodeMatchesCurrentView(node)) return;
      const faction = flightFaction(node);
      if (!activeLayers.has('flight-' + faction)) return;
      const factionFilterValue = factionFilter?.value || '';
      if (factionFilterValue && faction !== 'neutral' && faction !== factionFilterValue) return;
      const searchValue = (placeSearch?.value || '').trim().toLocaleLowerCase();
      if (searchValue && !String(node.name || '').toLocaleLowerCase().includes(searchValue)) return;
      const point = projectMapFeature(node.x, node.y, Number(node.map_id), node);
      if (!point || !Number.isFinite(point.x) || !Number.isFinite(point.y) || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) return;
      const factionLabel = faction === 'neutral' ? 'Neutral' : (faction === 'horde' ? 'Horda' : 'Alianza');
      const label = flightNodeTooltip(node, faction);
      makeMarker([], point.x, point.y, 'taxinode_' + faction + '.png', label,
        () => showSelection(node.name, 'Maestro de vuelo · ' + factionLabel + ' · ' + (flightRoutesByNode.get(Number(node.id)) || []).length + ' conexiones registradas. Pasa el cursor sobre el icono para ver los destinos.', []),
        'is-flight-node is-' + faction);
      visibleFlightMarkers++;
    });

      mapServices.forEach(service => {
      if (!serviceMatchesLayer(service)) return;
      const searchValue = (placeSearch?.value || '').trim().toLocaleLowerCase();
      if (searchValue && ![service.name, service.detail, service.type].join(' ').toLocaleLowerCase().includes(searchValue)) return;
      const point = projectMapFeature(service.x, service.y, Number(service.map_id), service);
      if (!point || !Number.isFinite(point.x) || !Number.isFinite(point.y) || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) return;
      const detail = service.detail ? ' · ' + service.detail : '';
      const label = service.name + detail;
      makeMarker([], point.x, point.y, (service.type || 'trainer') + '.svg', label,
        () => showSelection(service.name, (service.detail || 'Servicio del reino') + ' · NPC #' + service.entry, []),
        'is-service is-' + service.type);
      visibleServiceMarkers++;
    });

      if (activeLayers.has('places')) {
      const placeSearchTerm = (placeSearch?.value || '').trim().toLocaleLowerCase();
      mapPlaces.forEach(place => {
        if (!recordMatchesCurrentMap(place)) return;
        if (placeSearchTerm && !String(place.name || '').toLocaleLowerCase().includes(placeSearchTerm)) return;
        const point = projectMapFeature(place.x, place.y, Number(place.map_id), place);
        if (!point || !Number.isFinite(point.x) || !Number.isFinite(point.y)
            || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) return;
        const label = place.name + (place.area_id ? ' · Área #' + place.area_id : '');
        makeMarker([], point.x, point.y, 'city.svg', label,
          () => showSelection(place.name, 'Ciudad o pueblo · Punto de interés #' + place.id, []),
          'is-place');
        visiblePlaceMarkers++;
      });
    }

      const mapMarkerKey = (currentView.level === 'continent' || currentView.level === 'zone')
      ? currentView.continent
      : activeMap;
    const visibleWorldMarkers = worldMapMarkers.filter(marker => (marker.map === mapMarkerKey
      || (currentView.level === 'world' && activeMap === 'azeroth'
        && (marker.map === 'northrend' || marker.showInWorldOverview === true)))
      && activeLayers.has(marker.type) && markerMatchesMapFilters(marker));
    visibleWorldMarkers.forEach(marker => {
      const area = mapAreas.find(item => Number(item.area_id) === Number(marker.areaId)
        && (!marker.region || areaRegion(item) === marker.region));
      const region = areaRegion(area);
      if (!area) return;
      const zonePoint = Array.isArray(marker.zoneCoords)
        ? worldPointFromZonePercent(area,Number(marker.zoneCoords[0]),Number(marker.zoneCoords[1]))
        : null;
      const centerX = zonePoint?.x ?? (Number(area.loc_top)+Number(area.loc_bottom))/2;
      const centerY = zonePoint?.y ?? (Number(area.loc_left)+Number(area.loc_right))/2;
      if (zoneLevel) {
        const selectedArea = getSelectedZoneArea();
        if (!selectedArea || Number(area.map_id) !== Number(selectedArea.map_id)
            || !areaContainsWorldPoint(selectedArea,centerX,centerY)) return;
      }
      const featureRecord={
        map_id:Number(area.map_id),zone_id:Number(area.area_id),
        position_x:centerX,position_y:centerY,x:centerX,y:centerY
      };
      const point = projectMapFeature(centerX,centerY,Number(area.map_id),featureRecord);
      if (!point) return;
      makeMarker([], point.x, point.y, marker.icon, marker.title + '\n' + marker.detail,
        () => showSelection(marker.title, marker.detail, []),
        'is-world-marker is-' + marker.type);
    });

      renderZoneAndCityButtons();
      visibleWorldMarkerCount = visibleWorldMarkers.length;
      lastStaticVisibleMarkerCount = visibleWorldMarkerCount
        + visibleFlightMarkers + visibleServiceMarkers + visiblePlaceMarkers;
    }

    const visiblePlayerMarkers = activeLayers.has('players') ? groups.size : 0;
    const visibleTotal = visiblePlayerMarkers + visibleInstanceMarkers + lastStaticVisibleMarkerCount;
    if (visibleCount) visibleCount.textContent = visibleTotal + ' elementos visibles';
    if (!visibleTotal) {
      showSelection('No hay elementos visibles', 'Activa alguna capa o cambia los filtros para mostrar puntos en el mapa.', []);
    }
    refreshLayerCounts();
  }

    function applyFilters(liveOnly = false) {
    filteredPlayers = players.filter(playerMatches);
    root.querySelectorAll('[data-player]').forEach(link => {
      const name = link.dataset.name || '';
      const guild = link.dataset.guild || '';
      const match = (!search?.value || (name + ' ' + guild + ' ' + (link.closest('[data-zone-card]')?.dataset.zone || '')).includes(search.value.trim().toLocaleLowerCase()))
        && (!factionFilter?.value || link.dataset.faction === factionFilter.value)
        && (!classFilter?.value || link.dataset.class === classFilter.value);
      link.hidden = !match;
    });
    root.querySelectorAll('[data-zone-card]').forEach(card => {
      const hasPlayers = [...card.querySelectorAll('[data-player]')].some(link => !link.hidden);
      card.classList.toggle('is-hidden', !hasPlayers);
    });
    renderMarkers(liveOnly);
    if (!liveOnly) renderHotspots();
  }

  function calculateFitZoom() {
    const availableWidth = Math.max(240, viewport?.clientWidth || MAP_WIDTH);
    const availableHeight = Math.max(240, viewport?.clientHeight || Math.min(560, MAP_HEIGHT));
    // Fit the complete native image into the viewport. Small zone maps may
    // scale above 100%; large continent maps scale down without being stretched.
    const calculated = Math.min(availableWidth / baseWidth, availableHeight / baseHeight);
    return Math.max(0.1, Math.min(2.8, calculated));
  }

  function setZoom(next, focalX=null, focalY=null) {
    const previousZoom = zoom;
    const viewportRect = viewport.getBoundingClientRect();
    const focusLocalX = (Number.isFinite(focalX) ? focalX : viewportRect.left + viewport.clientWidth / 2) - viewportRect.left;
    const focusLocalY = (Number.isFinite(focalY) ? focalY : viewportRect.top + viewport.clientHeight / 2) - viewportRect.top;
    const wasZoomed = previousZoom > fitZoom + 0.001;
    const oldOriginX = wasZoomed ? 0 : Math.max(0,(viewport.clientWidth-baseWidth*previousZoom)/2);
    const oldOriginY = wasZoomed ? 0 : Math.max(0,(viewport.clientHeight-baseHeight*previousZoom)/2);
    const imagePointX = previousZoom > 0 ? (focusLocalX + viewport.scrollLeft - oldOriginX) / previousZoom : baseWidth/2;
    const imagePointY = previousZoom > 0 ? (focusLocalY + viewport.scrollTop - oldOriginY) / previousZoom : baseHeight/2;

    zoom = Math.min(2.8, Math.max(fitZoom, next));
    const isZoomed = zoom > fitZoom + 0.001;
    viewport.classList.toggle('is-map-zoomed',isZoomed);

    // CSS zoom scales the existing map layers together. Keeping their native
    // dimensions avoids resizing every marker and image on every wheel tick.
    stage.style.width = baseWidth + 'px';
    stage.style.height = baseHeight + 'px';
    stage.style.transform = 'none';
    stage.style.zoom = String(zoom);

    if (isZoomed) {
      viewport.scrollLeft = Math.max(0,imagePointX*zoom-focusLocalX);
      viewport.scrollTop = Math.max(0,imagePointY*zoom-focusLocalY);
    } else {
      viewport.scrollLeft = 0;
      viewport.scrollTop = 0;
    }
    if (zoomLabel) zoomLabel.textContent = Math.round(zoom * 100) + '%';
  }

  function fitMapToViewport() {
    fitZoom = calculateFitZoom();
    setZoom(fitZoom);
    viewport?.scrollTo({left:0,top:0,behavior:'auto'});
  }

  function setMapImage(src, label) {
    const syncSize = () => {
      if (image.naturalWidth > 0 && image.naturalHeight > 0) {
        baseWidth = image.naturalWidth;
        baseHeight = image.naturalHeight;
      } else {
        baseWidth = MAP_WIDTH;
        baseHeight = MAP_HEIGHT;
      }
      fitMapToViewport();
    };
    image.addEventListener('load', syncSize, {once:true});
    image.src = localAssetUrl(imageBase, src);
    image.alt = 'Mapa de ' + label;
    if (image.complete && image.naturalWidth > 0) syncSize();
  }

  function addHotspot(config, onClick, kind) {
    if (!hotspotsLayer) return;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'world-map-hotspot is-' + kind;
    button.style.left = config.x + '%';
    button.style.top = config.y + '%';
    button.style.width = (config.width || (kind === 'city' ? 3.2 : 2.8)) + '%';
    button.style.height = (config.height || (kind === 'city' ? 4.3 : 4)) + '%';
    if (config.clipPath) button.style.clipPath = config.clipPath;
    button.dataset.label = config.label;
    button.setAttribute('aria-label', config.label);
    button.title = config.label;
    if (kind === 'continent') {
      const label = document.createElement('span');
      label.className = 'world-map-hotspot-label';
      label.textContent = config.shortLabel || config.label;
      label.setAttribute('aria-hidden', 'true');
      button.appendChild(label);
    } else {
      const icon = document.createElement('img');
      icon.src = localAssetUrl(markerImageBase, kind === 'city' ? 'capital.svg' : 'zone.svg');
      icon.alt = '';
      icon.draggable = false;
      button.appendChild(icon);
    }
    button.addEventListener('click', event => {
      event.preventDefault();
      event.stopPropagation();
      onClick();
    });
    hotspotsLayer.appendChild(button);
  }

  function getHotspotContinentKey() {
    if (currentView.level === 'continent' || currentView.level === 'zone') return currentView.continent;
    if (currentView.level === 'world' && (activeMap === 'outland' || activeMap === 'northrend')) return activeMap;
    return '';
  }

  function renderHotspots() {
    if (!hotspotsLayer) return;
    hotspotsLayer.replaceChildren();
    hotspotsLayer.hidden = true;

    // On the Azeroth world map, the continent silhouettes themselves are
    // clickable. Labels appear on hover/focus (and remain visible on touch).
    if (currentView.level !== 'world' || activeMap !== 'azeroth') return;

    hotspotsLayer.hidden = false;
    const continents = [
      {
        key:'kalimdor', label:'Kalimdor', shortLabel:'KALIMDOR',
        x:23.5, y:58.5, width:30, height:67,
        clipPath:'polygon(35% 0%, 68% 2%, 84% 10%, 91% 22%, 84% 35%, 91% 48%, 83% 63%, 88% 77%, 72% 90%, 56% 100%, 35% 95%, 17% 98%, 5% 86%, 0% 65%, 8% 43%, 6% 23%, 20% 7%)'
      },
      {
        key:'eastern-kingdoms', label:'Reinos del Este', shortLabel:'REINOS DEL ESTE',
        x:82.5, y:57, width:27, height:72,
        clipPath:'polygon(36% 0%, 65% 4%, 83% 17%, 96% 32%, 88% 49%, 96% 64%, 84% 80%, 76% 95%, 48% 100%, 24% 93%, 5% 76%, 0% 55%, 12% 34%, 18% 16%)'
      },
      {
        key:'northrend', label:'Rasganorte', shortLabel:'RASGANORTE',
        x:51.5, y:20.8, width:33, height:36,
        clipPath:'polygon(12% 22%, 28% 4%, 49% 0%, 69% 7%, 87% 20%, 100% 41%, 90% 67%, 76% 88%, 55% 100%, 36% 92%, 14% 78%, 0% 56%)'
      }
    ];

    continents.forEach(continent => {
      addHotspot(continent, () => openContinent(continent.key), 'continent');
    });
  }

    function renderBreadcrumbs() {
    if (!breadcrumbs) return;
    breadcrumbs.replaceChildren();
    if (currentView.level === 'world') {
      breadcrumbs.hidden = true;
      return;
    }
    breadcrumbs.hidden = false;
    const addCrumb = (label, action, current) => {
      if (breadcrumbs.childElementCount) {
        const separator = document.createElement('span');
        separator.textContent = '›';
        separator.setAttribute('aria-hidden','true');
        breadcrumbs.appendChild(separator);
      }
      if (current) {
        const strong = document.createElement('strong');
        strong.textContent = label;
        strong.setAttribute('aria-current','page');
        breadcrumbs.appendChild(strong);
      } else {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.addEventListener('click', action);
        breadcrumbs.appendChild(button);
      }
    };
    addCrumb(mapConfig[activeMap].label, () => {
      viewHistory.length = 0;
      currentView = {level:'world',continent:'',zone:null};
      renderCurrentView();
    }, false);
    if (currentView.level === 'continent') {
      addCrumb(continentData[currentView.continent].label, null, true);
    } else {
      addCrumb(continentData[currentView.continent].label, () => {
        currentView = {level:'continent',continent:currentView.continent,zone:null};
        renderCurrentView();
      }, false);
      addCrumb(currentView.zone.label, null, true);
    }
  }

  function renderZonePicker() {
    if (!zonePicker || !zoneSelect) return;
    let regionKeys = [];
    if (currentView.level === 'world') {
      regionKeys = activeMap === 'azeroth'
        ? ['eastern-kingdoms','kalimdor','northrend','outland']
        : [activeMap];
    } else {
      regionKeys = [currentView.continent];
    }

    zoneSelect.replaceChildren();
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Selecciona una zona o ciudad…';
    zoneSelect.appendChild(placeholder);

    regionKeys.forEach(regionKey => {
      const continent = continentData[regionKey];
      if (!continent) return;
      const group = document.createElement('optgroup');
      group.label = continent.label;
      continent.zones.concat(continent.cities).forEach(zone => {
        const option = document.createElement('option');
        option.value = regionKey + '|' + (zone.city ? 'city' : 'zone') + '|' + zone.slug;
        option.textContent = zone.label;
        group.appendChild(option);
      });
      zoneSelect.appendChild(group);
    });

    zonePicker.hidden = regionKeys.length === 0;
    zoneSelect.value = '';
  }

    function renderCurrentView() {
    let src = mapConfig[activeMap].src;
    let label = mapConfig[activeMap].label;
    if (currentView.level === 'continent') {
      src = 'continents/' + currentView.continent + '.webp';
      label = continentData[currentView.continent].label + ' · Zonas';
    } else if (currentView.level === 'zone') {
      const zone = currentView.zone;
      src = zone.imagePath || ('areas/' + currentView.continent + '/' + (zone.city ? 'cities/' : '') + zone.slug + '.webp');
      label = zone.label;
    }
    root.querySelector('[data-map-label]').textContent = label;
    root.querySelectorAll('[data-map-tab],[data-map-open-continent]').forEach(button => {
      const active = button.dataset.mapTab
        ? currentView.level === 'world' && button.dataset.mapTab === activeMap
        : currentView.level !== 'world' && button.dataset.mapOpenContinent === currentView.continent;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-pressed', String(active));
    });
    renderBreadcrumbs();
    renderZonePicker();
    setMapImage(src, label);
    renderMarkers();
    renderHotspots();

    refreshLayerCounts();
    viewport.scrollTo({left:0,top:0,behavior:'auto'});
  }

  function openContinent(continent) {
    if (!continentData[continent]) return;
    viewHistory.push({...currentView});
    currentView = {level:'continent',continent,zone:null};
    renderCurrentView();
  }

  function openZone(continent, zone) {
    if (!continentData[continent] || !zone) return;
    viewHistory.push({...currentView});
    currentView = {level:'zone',continent,zone};
    renderCurrentView();
  }

  function goBack() {
    if (!viewHistory.length) return;
    currentView = viewHistory.pop();
    renderCurrentView();
  }

  function switchMap(map) {
    if (!mapConfig[map]) return;
    activeMap = map;
    viewHistory.length = 0;
    currentView = {level:'world',continent:'',zone:null};
    renderCurrentView();
  }

  zoneSelect?.addEventListener('change', () => {
    const value = zoneSelect.value;
    if (!value) return;
    const [continentKey,kind,slug] = value.split('|');
    const continent = continentData[continentKey];
    const isCity = kind === 'city';
    const zone = continent?.zones.concat(continent.cities).find(item =>
      item.slug === slug && Boolean(item.city) === isCity
    );
    if (zone) openZone(continentKey,zone);
  });

  root.querySelectorAll('[data-map-tab]').forEach(button => button.addEventListener('click', () => switchMap(button.dataset.mapTab)));
  root.querySelectorAll('[data-map-open-continent]').forEach(button => button.addEventListener('click', () => openContinent(button.dataset.mapOpenContinent)));
  [search, classFilter].forEach(control => control?.addEventListener('input', () => applyFilters()));
  factionFilter?.addEventListener('input', () => {
    applyFilters();

  });
  placeSearch?.addEventListener('input', () => {
    renderMarkers();

  });
  layerInputs.forEach(input => input.addEventListener('change', () => {
    if (input.checked) activeLayers.add(input.dataset.mapLayer);
    else activeLayers.delete(input.dataset.mapLayer);
    renderMarkers();
    renderHotspots();

    refreshLayerCounts();
  }));
  root.querySelectorAll('[data-map-preset]').forEach(button => button.addEventListener('click', () => {
    const preset = layerPresets[button.dataset.mapPreset];
    if (preset) setActiveLayers(preset);
  }));
  root.querySelector('[data-map-layers-all]')?.addEventListener('click', () => setActiveLayers(layerPresets.everything));
  root.querySelector('[data-map-layers-none]')?.addEventListener('click', () => setActiveLayers([]));
  root.querySelectorAll('[data-map-faction-preset]').forEach(button => button.addEventListener('click', () => {
    if (factionFilter) factionFilter.value = button.dataset.mapFactionPreset === 'all' ? '' : button.dataset.mapFactionPreset;
    root.querySelectorAll('[data-map-faction-preset]').forEach(item => item.classList.toggle('is-active', item === button));
    applyFilters();
  }));
  const fullscreenButton = root.querySelector('[data-map-fullscreen]');
  const fullscreenTarget = root.querySelector('[data-map-fullscreen-target]');

  fullscreenButton?.addEventListener('click', async () => {
    try {
      if (document.fullscreenElement) {
        await document.exitFullscreen();
      } else {
        await fullscreenTarget?.requestFullscreen?.();
      }
    } catch (_) {
      // El navegador puede bloquear pantalla completa; el mapa normal sigue operativo.
    }
  });

  document.addEventListener('fullscreenchange', () => {
    const isMapFullscreen = document.fullscreenElement === fullscreenTarget;
    if (fullscreenButton) {
      fullscreenButton.textContent = isMapFullscreen ? 'Salir de pantalla completa' : '⛶ Pantalla completa';
      fullscreenButton.setAttribute(
        'aria-label',
        isMapFullscreen ? 'Salir de pantalla completa' : 'Abrir el mapa a pantalla completa'
      );
    }
    // Recalculate after the browser has applied the fullscreen dimensions.
    window.requestAnimationFrame(() => fitMapToViewport());
  });
  // Delegation keeps zone cards interactive after each live directory refresh.
  root.addEventListener('click', event => {
    const button = event.target.closest('.world-zone-toggle');
    if (!button || !root.contains(button)) return;
    const card = button.closest('[data-zone-card]');
    if (!card) return;
    const collapsed = card.classList.toggle('is-collapsed');
    button.setAttribute('aria-expanded', String(!collapsed));
  });
  const refreshButton = root.querySelector('[data-map-refresh]');
  root.querySelector('[data-map-zoom-in]')?.addEventListener('click', () => setZoom(zoom + 0.2));
  root.querySelector('[data-map-zoom-out]')?.addEventListener('click', () => setZoom(zoom - 0.2));
  root.querySelector('[data-map-zoom-reset]')?.addEventListener('click', () => fitMapToViewport());

  let pendingWheelZoom = 0;
  let pendingWheelFocus = null;
  let wheelZoomFrame = 0;
  window.addEventListener('resize', () => fitMapToViewport(), {passive:true});
  viewport?.addEventListener('wheel', event => {
    event.preventDefault();
    pendingWheelZoom += event.deltaY < 0 ? 0.12 : -0.12;
    pendingWheelFocus = {x:event.clientX,y:event.clientY};
    // Collapse a burst of wheel events into one layout/paint per animation frame.
    if (!wheelZoomFrame) {
      wheelZoomFrame = window.requestAnimationFrame(() => {
        const delta = pendingWheelZoom;
        const focus = pendingWheelFocus;
        pendingWheelZoom = 0;
        pendingWheelFocus = null;
        wheelZoomFrame = 0;
        if (focus && delta) setZoom(zoom + delta,focus.x,focus.y);
      });
    }
  }, {passive:false});
  viewport?.addEventListener('dblclick', event => {
    if (event.target.closest('.world-map-marker,.world-map-hotspot')) return;
    event.preventDefault();
    setZoom(zoom + 0.28,event.clientX,event.clientY);
  });
  viewport?.addEventListener('contextmenu', event => {
    if (currentView.level === 'world') return;
    event.preventDefault();
    goBack();
  });

  viewport?.addEventListener('pointerdown', event => {
    if (event.target.closest('.world-map-marker,.world-map-hotspot')) return;
    activePointers.set(event.pointerId,{x:event.clientX,y:event.clientY});
    if (activePointers.size === 2) {
      const points=[...activePointers.values()];
      pinchDistance=Math.hypot(points[0].x-points[1].x,points[0].y-points[1].y);
      pinchZoom=zoom;
      dragging=false;
      dragStart=null;
    } else if (activePointers.size === 1) {
      dragging=true;
      dragStart={x:event.clientX,y:event.clientY,left:viewport.scrollLeft,top:viewport.scrollTop};
    }
    viewport.setPointerCapture?.(event.pointerId);
  });
  let pinchZoomFrame = 0;
  let pendingPinchZoom = null;
  viewport?.addEventListener('pointermove', event => {
    if (activePointers.has(event.pointerId)) activePointers.set(event.pointerId,{x:event.clientX,y:event.clientY});
    if (activePointers.size === 2 && pinchDistance > 0) {
      const points=[...activePointers.values()];
      const distance=Math.hypot(points[0].x-points[1].x,points[0].y-points[1].y);
      pendingPinchZoom={
        value:pinchZoom*distance/pinchDistance,
        x:(points[0].x+points[1].x)/2,
        y:(points[0].y+points[1].y)/2
      };
      // Pinch gestures are also limited to one layout/paint update per frame.
      if (!pinchZoomFrame) {
        pinchZoomFrame=window.requestAnimationFrame(()=>{
          const pending=pendingPinchZoom;
          pendingPinchZoom=null;
          pinchZoomFrame=0;
          if (pending) setZoom(pending.value,pending.x,pending.y);
        });
      }
      return;
    }
    if (!dragging || !dragStart) return;
    viewport.scrollLeft=dragStart.left-(event.clientX-dragStart.x);
    viewport.scrollTop=dragStart.top-(event.clientY-dragStart.y);
  });
  ['pointerup','pointercancel','lostpointercapture'].forEach(type => viewport?.addEventListener(type, event => {
    activePointers.delete(event.pointerId);
    if (activePointers.size < 2) pinchDistance=0;
    if (activePointers.size === 0) { dragging=false; dragStart=null; }
  }));

  switchMap(activeMap);
  fitMapToViewport();
  setActiveLayers([...activeLayers]);
  refreshLayerCounts();
  applyFilters();
  // The original Playermap refreshes its live data every five seconds without
  // resetting the selected continent, zoom, search, or filters.
  const refreshUrl = root.dataset.refreshUrl || '/mapa/datos';
  const refreshSeconds = Math.max(1, Number(root.dataset.refreshSeconds) || 10);
  let refreshInProgress = false;

  const updateMapCounters = data => {
    const total = root.querySelector('[data-map-stat-total]');
    if (total) total.textContent = String(Number(data.total) || 0);

    root.querySelectorAll('[data-map-stat-continent]').forEach(node => {
      const name = node.dataset.mapStatContinent || '';
      node.textContent = String(Number(data.counts?.[name]) || 0);
    });

    root.querySelectorAll('[data-map-faction-count]').forEach(node => {
      const faction = node.dataset.mapFactionCount || '';
      node.textContent = String(Number(data.factions?.[faction]) || 0);
    });
  };

  const updateOnlineDirectory = html => {
    if (typeof html !== 'string' || html === '') return;
    const parsed = new DOMParser().parseFromString(html, 'text/html');
    const freshDirectory = parsed.querySelector('.world-map-directory');
    const currentDirectory = root.querySelector('.world-map-directory');
    if (freshDirectory && currentDirectory) {
      currentDirectory.replaceWith(document.importNode(freshDirectory, true));
    }
  };

  const refreshMapData = async (manual = false) => {
    if (refreshInProgress || document.hidden) return;
    refreshInProgress = true;
    if (manual && refreshButton) refreshButton.disabled = true;

    try {
      const response = await fetch(refreshUrl, {
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        },
        cache: 'no-store'
      });
      const data = await response.json();

      // Fail closed if either auth or characters DB cannot be checked.
      if (!response.ok || !data || data.ok !== true) {
        players = [];
        filteredPlayers = [];
        root.dataset.players = '[]';
        if (root.querySelector('.world-map-explorer')) {
          applyFilters();
          showSelection(
            'No se pudo actualizar la ubicación',
            data?.error || 'No se pudo consultar la base de datos del reino. Se han ocultado las posiciones anteriores.',
            []
          );
        }
        return;
      }

      // If the page initially loaded while its character DB was unavailable,
      // rebuild the full explorer when the lightweight endpoint recovers.
      if (!root.querySelector('.world-map-explorer')) {
        window.location.reload();
        return;
      }

      players = Array.isArray(data.players) ? data.players : [];
      root.dataset.players = JSON.stringify(players);
      updateMapCounters(data);
      updateOnlineDirectory(data.directoryHtml);

      const updated = root.querySelector('.world-map-updated');
      if (updated && data.updatedAt) {
        updated.textContent = 'Última consulta: ' + data.updatedAt + ' · posiciones consultadas cada ' + refreshSeconds + ' segundos';
      }

      // Only repaint live character/instance markers; retain the static world layers.
      applyFilters(true);
    } catch (_) {
      // A temporary network hiccup must not interrupt map interaction.
    } finally {
      refreshInProgress = false;
      if (manual && refreshButton) refreshButton.disabled = false;
    }
  };

  refreshButton?.addEventListener('click', () => refreshMapData(true));
  if (refreshSeconds) window.setInterval(() => refreshMapData(false), refreshSeconds * 1000);
})();
