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
  const MAP_WIDTH = 966;
  const MAP_HEIGHT = 732;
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
  const routesLayer = root.querySelector('[data-map-routes]');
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
  // Same three background maps and 966x732 geometry as the original Playermap.
  // Continent/zone navigation zooms this image; it does not load replacement thumbnails.
  const mapConfig = {
    azeroth: { src: 'azeroth.jpg', label: 'Azeroth · Kalimdor y Reinos del Este', ids: [0, 1, 530, 609] },
    outland: { src: 'outland.jpg', label: 'Terrallende', ids: [530] },
    northrend: { src: 'northrend.jpg', label: 'Rasganorte', ids: [571] }
  };
  const layerPresets = {
    leveling: ['players','flight-alliance','flight-horde','flight-neutral','flight-routes'],
    travel: ['flight-alliance','flight-horde','flight-neutral','flight-routes','zepp','portal','tram'],
    services: ['class-trainer','profession-trainer','trainer','weapon-master','battlemaster','innkeeper'],
    instances: ['dungeon','raid'],
    everything: ['players','flight-alliance','flight-horde','flight-neutral','flight-routes','class-trainer','profession-trainer','trainer','weapon-master','battlemaster','innkeeper','zepp','portal','tram','worldboss','dungeon','raid','zones','cities','places']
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
        ['bloodmyst-isle','Isla Bruma de Sangre',30,20],['darkshore','Costa Oscura',43,36],
        ['desolace','Desolace',39,64],['durotar','Durotar',62,52],['dustwallow-marsh','Marjal Revolcafango',61,64],
        ['felwood','Frondavil',47,31],['feralas','Feralas',40,75],['moonglade','Claro de la Luna',62,27],
        ['mulgore','Mulgore',46,65],['silithus','Silithus',42,82],['stonetalon-mountains','Sierra Espolón',41,50],
        ['tanaris','Tanaris',58,82],['teldrassil','Teldrassil',34,23],['the-barrens','Los Baldíos',53,53],
        ['thousand-needles','Las Mil Agujas',57,74],['ungoro-crater','Cráter de Un’Goro',50,86],
        ['winterspring','Cuna del Invierno',58,22]
      ].map(([slug,label,x,y])=>({slug,label,x,y})),
      cities:[
        {slug:'darnassus',label:'Darnassus',x:34,y:24,city:true},
        {slug:'exodar',label:'El Exodar',x:35,y:29,city:true},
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

  // Original DustinHendrickson/DustinsAzerothMap coordinate transform.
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
    {map:'azeroth',areaId:4,icon:'portal.png',type:'portal',title:'Portal de las Tierras Devastadas',detail:'Acceso al Portal Oscuro'},
    {map:'azeroth',areaId:3487,icon:'portal.png',type:'portal',title:'Orbe de traslado de Lunargenta',detail:'Conexión con las Ruinas de Lordaeron · Horda'},

    {map:'kalimdor',areaId:1637,icon:'zepp.png',type:'zepp',title:'Orgrimmar',detail:'Torre de zepelines · Horda'},
    {map:'kalimdor',areaId:16,icon:'worldboss.png',type:'worldboss',title:'Azuregos',detail:'Jefe del mundo · Azshara'},
    {map:'kalimdor',areaId:331,icon:'worldboss.png',type:'worldboss',title:'Dragón de la Pesadilla',detail:'Vallefresno'},
    {map:'kalimdor',areaId:357,icon:'worldboss.png',type:'worldboss',title:'Dragón de la Pesadilla',detail:'Feralas'},

    {map:'eastern-kingdoms',areaId:33,icon:'zepp.png',type:'zepp',title:'Campamento Grom’gol',detail:'Torre de zepelines · Vega de Tuercespina · Horda'},
    {map:'eastern-kingdoms',areaId:1497,icon:'zepp.png',type:'zepp',title:'Entrañas',detail:'Torre de zepelines · Horda'},
    {map:'eastern-kingdoms',areaId:47,icon:'worldboss.png',type:'worldboss',title:'Dragón de la Pesadilla',detail:'Seradane · Tierras del Interior'},
    {map:'eastern-kingdoms',areaId:1537,icon:'tram.png',type:'tram',title:'Forjaz',detail:'Tranvía Subterráneo hacia Ventormenta · Alianza'},
    {map:'eastern-kingdoms',areaId:1519,icon:'tram.png',type:'tram',title:'Ventormenta',detail:'Tranvía Subterráneo hacia Forjaz · Alianza'},
    {map:'eastern-kingdoms',areaId:4,icon:'portal.png',type:'portal',title:'Portal de las Tierras Devastadas',detail:'Acceso al Portal Oscuro'},
    {map:'eastern-kingdoms',areaId:3487,icon:'portal.png',type:'portal',title:'Orbe de traslado de Lunargenta',detail:'Conexión con las Ruinas de Lordaeron · Horda'},

    {map:'outland',areaId:3703,icon:'portal.png',type:'portal',title:'Shattrath',detail:'Portales a las capitales de Azeroth · Alianza y Horda'},
    {map:'outland',areaId:3483,icon:'portal.png',type:'portal',title:'Portal de la Península del Fuego Infernal',detail:'Conexión con las Tierras Devastadas'},
    {map:'outland',areaId:3483,icon:'worldboss.png',type:'worldboss',title:'Señor de la Muerte Kazzak',detail:'Jefe del mundo · Península del Fuego Infernal'},
    {map:'outland',areaId:3520,icon:'worldboss.png',type:'worldboss',title:'Caminante del Destino',detail:'Jefe del mundo · Valle Sombraluna'},

    {map:'northrend',areaId:3537,icon:'zepp.png',type:'zepp',title:'Campo Venganza',detail:'Zepelín hacia Entrañas · Horda'},
    {map:'northrend',areaId:4395,icon:'portal.png',type:'portal',title:'Dalaran',detail:'Portal de regreso a la Ciudadela Violeta'}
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
    if (exact) return exact;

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
        containing.sort((a,b) => {
          const sizeA = Math.abs((Number(a.loc_right)-Number(a.loc_left))
            * (Number(a.loc_bottom)-Number(a.loc_top)));
          const sizeB = Math.abs((Number(b.loc_right)-Number(b.loc_left))
            * (Number(b.loc_bottom)-Number(b.loc_top)));
          return sizeA-sizeB;
        });
        return containing[0];
      }
      // Taxi nodes occasionally sit just outside rounded zone bounds; use the nearest
      // authoritative zone rectangle instead of placing the marker in open water.
      let nearest = null, nearestDistance = Infinity;
      candidates.forEach(area => {
        const centerX = (Number(area.loc_top)+Number(area.loc_bottom))/2;
        const centerY = (Number(area.loc_left)+Number(area.loc_right))/2;
        const distance = Math.hypot(worldX-centerX,worldY-centerY);
        if (distance < nearestDistance) {nearest=area;nearestDistance=distance;}
      });
      if (nearest && nearestDistance < 6500) return nearest;
    }
    return null;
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

  function isDraeneiStartingArea(area) {
    return [3524,3525,3557].includes(Number(area?.area_id))
      && Number(area?.map_id) === 530
      && Number(area?.display_map_id) === 1;
  }

  function getRegionWorldBounds(region) {
    const entries = mapAreas.filter(area => areaRegion(area) === region
      && Number(area.area_id) > 0
      && [area.loc_left,area.loc_right,area.loc_top,area.loc_bottom].every(value => Number.isFinite(Number(value)))
      && Number(area.loc_left) !== Number(area.loc_right)
      && Number(area.loc_top) !== Number(area.loc_bottom));
    if (!entries.length) return null;
    const worldYs = entries.flatMap(area => [Number(area.loc_left),Number(area.loc_right)]);
    const worldXs = entries.flatMap(area => [Number(area.loc_top),Number(area.loc_bottom)]);
    return {
      minWorldY:Math.min(...worldYs),maxWorldY:Math.max(...worldYs),
      minWorldX:Math.min(...worldXs),maxWorldX:Math.max(...worldXs)
    };
  }

  function getKalimdorLegacyProjectionTransform() {
    const rows = mapAreas
      .filter(area => Number(area.map_id) === 1 && Number(area.area_id) > 0)
      .map(area => {
        const anchor = areaAnchor(area,'kalimdor');
        if (!anchor) return null;
        const worldX = (Number(area.loc_top)+Number(area.loc_bottom))/2;
        const worldY = (Number(area.loc_left)+Number(area.loc_right))/2;
        const legacy = project(worldX,worldY,1,Number(area.area_id));
        return {
          sourceX:legacy.x,sourceY:legacy.y,
          targetX:Number(anchor.x)/100*MAP_WIDTH,
          targetY:Number(anchor.y)/100*MAP_HEIGHT
        };
      })
      .filter(Boolean);

    if (rows.length < 3) return null;
    const fitAxis = (sourceKey,targetKey) => {
      const sourceMean = rows.reduce((sum,row)=>sum+row[sourceKey],0)/rows.length;
      const targetMean = rows.reduce((sum,row)=>sum+row[targetKey],0)/rows.length;
      const covariance = rows.reduce((sum,row)=>
        sum+(row[sourceKey]-sourceMean)*(row[targetKey]-targetMean),0);
      const variance = rows.reduce((sum,row)=>sum+(row[sourceKey]-sourceMean)**2,0);
      if (!variance) return null;
      const scale = covariance/variance;
      return {scale,offset:targetMean-scale*sourceMean};
    };
    const x = fitAxis('sourceX','targetX');
    const y = fitAxis('sourceY','targetY');
    return x && y ? {x,y,samples:rows.length} : null;
  }

  function mapPointForArea(area, region, anchor, record) {
    if (!area || !anchor) return null;

    if (isDraeneiStartingArea(area) && record) {
      const worldX = Number(record.position_x ?? record.x);
      const worldY = Number(record.position_y ?? record.y);
      if (Number.isFinite(worldX) && Number.isFinite(worldY)) {
        // Keep the original WotLK Playermap projection for the combined Azeroth
        // overview. Its map-530 Draenei offset is calibrated to the detached islands.
        const legacy = project(worldX,worldY,Number(area.map_id),Number(area.area_id));
        if (currentView.level === 'world' && activeMap === 'azeroth') {
          return {
            x:legacy.x*(MAP_WIDTH/966),
            y:legacy.y*(MAP_HEIGHT/732)
          };
        }

        // The standalone Kalimdor artwork has a different crop. Derive its affine
        // transform from the native Kalimdor WorldMapArea centres and their atlas
        // anchors instead of reusing the overview coordinates or guessing a zone centre.
        if (currentView.level === 'continent' && currentView.continent === 'kalimdor') {
          const transform = getKalimdorLegacyProjectionTransform();
          if (transform) {
            return {
              x:legacy.x*transform.x.scale+transform.x.offset,
              y:legacy.y*transform.y.scale+transform.y.offset
            };
          }
        }
      }
    }

    const point = mapPointForRegion(region,anchor);
    if (!point || !record) return point;

    // For normal continent maps, move the icon within the exact WorldMapArea rectangle.
    const worldX = Number(record.position_x ?? record.x);
    const worldY = Number(record.position_y ?? record.y);
    const left = Number(area.loc_left), right = Number(area.loc_right);
    const top = Number(area.loc_top), bottom = Number(area.loc_bottom);
    if (![worldX,worldY,left,right,top,bottom].every(Number.isFinite)
        || left === right || top === bottom
        || !areaContainsWorldPoint(area,worldX,worldY)) return point;

    const bounds = getRegionWorldBounds(region);
    if (!bounds) return point;
    const spanY = bounds.maxWorldY-bounds.minWorldY;
    const spanX = bounds.maxWorldX-bounds.minWorldX;
    if (spanY <= 0 || spanX <= 0) return point;

    const localX = (worldY-left)/(right-left);
    const localY = (worldX-top)/(bottom-top);
    const areaWidth = Math.abs(right-left)/spanY*MAP_WIDTH;
    const areaHeight = Math.abs(bottom-top)/spanX*MAP_HEIGHT;
    let scaleX = 1, scaleY = 1;
    if (currentView.level === 'world' && activeMap === 'azeroth') {
      const worldBounds = regionTargetBounds(region);
      if (worldBounds) {
        scaleX = worldBounds.width;
        scaleY = worldBounds.height;
      }
    }
    point.x += (localX-.5)*areaWidth*scaleX;
    point.y += (localY-.5)*areaHeight*scaleY;
    return point;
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
    if (activeMap === 'azeroth') return ['kalimdor','eastern-kingdoms'];
    if (activeMap === 'outland' || activeMap === 'northrend') return [activeMap];
    return [];
  }

  function getSelectedZoneArea() {
    if (currentView.level !== 'zone' || !currentView.zone) return null;
    const slug = currentView.zone.slug || '';
    const idEntry = Object.entries(areaSlugById).find(([, value]) => value === slug);
    if (!idEntry) return null;
    const areaId = Number(idEntry[0]);
    return mapAreas.find(area => Number(area.area_id) === areaId
      && areaRegion(area) === currentView.continent) || null;
  }

  function recordMatchesCurrentMap(record) {
    const area = getAreaForRecord(record);
    const region = area ? areaRegion(area)
      : mapRegionFor(record.map_id,record.position_x ?? record.x,record.position_y ?? record.y,record.zone_id || record.area_id);
    if (!getActiveRegionKeys().includes(region)) return false;
    if (currentView.level !== 'zone') return true;

    const selectedArea = getSelectedZoneArea();
    if (!selectedArea || Number(record.map_id) !== Number(selectedArea.map_id)) return false;
    const areaId = Number(record.zone_id || record.area_id || 0);
    if (areaId && areaId === Number(selectedArea.area_id)) return true;
    const worldX = Number(record.position_x ?? record.x);
    const worldY = Number(record.position_y ?? record.y);
    return areaContainsWorldPoint(selectedArea,worldX,worldY);
  }

  function mapEntityMatchesCurrentView(record) {
    return recordMatchesCurrentMap(record);
  }

  function playerMatchesCurrentView(player) {
    if (currentView.level === 'world') return getMapKey(player) === activeMap && recordMatchesCurrentMap(player);
    return recordMatchesCurrentMap(player);
  }

  function regionTargetBounds(region) {
    const bounds = {
      kalimdor:{left:0.085,top:0.24,width:0.31,height:0.68},
      'eastern-kingdoms':{left:0.68,top:0.13,width:0.29,height:0.80}
    };
    return bounds[region] || null;
  }

  function pointNearAreaCenter(area, record) {
    const anchor = areaAnchor(area);
    const region = areaRegion(area);
    const point = mapPointForRegion(region,anchor);
    if (!point) return null;
    const worldX = Number(record.position_x ?? record.x);
    const worldY = Number(record.position_y ?? record.y);
    const left = Number(area.loc_left), right = Number(area.loc_right);
    const top = Number(area.loc_top), bottom = Number(area.loc_bottom);
    if ([worldX,worldY,left,right,top,bottom].every(Number.isFinite)
        && left !== right && top !== bottom) {
      const localX = (worldY-top)/(bottom-top);
      const localY = (worldX-left)/(right-left);
      if (Number.isFinite(localX) && Number.isFinite(localY)) {
        point.x += Math.max(-9,Math.min(9,(localX-.5)*18));
        point.y += Math.max(-9,Math.min(9,(localY-.5)*18));
      }
    }
    return point;
  }

  function nearestAreaForLegacyPoint(layerIndex, oldX, oldY) {
    const region = layerIndex === 1 ? 'outland' : layerIndex === 2 ? 'northrend' : '';
    const candidates = mapAreas.filter(area => {
      const candidateRegion = areaRegion(area);
      return Number(area.area_id) > 0 && (region ? candidateRegion === region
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

  function getAreaBySlug(slug, region='') {
    const idEntry = Object.entries(areaSlugById).find(([,value]) => value === slug);
    if (!idEntry) return null;
    const id = Number(idEntry[0]);
    return mapAreas.find(area => Number(area.area_id) === id
      && (!region || areaRegion(area) === region)) || null;
  }

  function projectAreaCenter(area) {
    if (!area) return null;
    const worldX = (Number(area.loc_top)+Number(area.loc_bottom))/2;
    const worldY = (Number(area.loc_left)+Number(area.loc_right))/2;
    return project(worldX,worldY,Number(area.map_id),Number(area.area_id));
  }

  function getProjectedAreaBounds(area) {
    if (!area) return null;
    const left = Number(area.loc_left), right = Number(area.loc_right);
    const top = Number(area.loc_top), bottom = Number(area.loc_bottom);
    if (![left,right,top,bottom].every(Number.isFinite) || left === right || top === bottom) return null;
    const points = [
      project(top,left,Number(area.map_id),Number(area.area_id)),
      project(top,right,Number(area.map_id),Number(area.area_id)),
      project(bottom,left,Number(area.map_id),Number(area.area_id)),
      project(bottom,right,Number(area.map_id),Number(area.area_id))
    ];
    const xs = points.map(point => point.x), ys = points.map(point => point.y);
    return {minX:Math.min(...xs),maxX:Math.max(...xs),minY:Math.min(...ys),maxY:Math.max(...ys)};
  }

  function getProjectedRegionBounds(region) {
    const points = [];
    mapAreas.filter(area => Number(area.area_id) > 0 && areaRegion(area) === region)
      .forEach(area => {
        const bounds = getProjectedAreaBounds(area);
        if (!bounds) return;
        points.push({x:bounds.minX,y:bounds.minY},{x:bounds.maxX,y:bounds.maxY});
      });
    if (!points.length) return null;
    const xs = points.map(point => point.x), ys = points.map(point => point.y);
    return {minX:Math.min(...xs),maxX:Math.max(...xs),minY:Math.min(...ys),maxY:Math.max(...ys)};
  }

  function getProjectedBoundsForCurrentView() {
    if (currentView.level === 'zone') return getProjectedAreaBounds(getSelectedZoneArea());
    if (currentView.level === 'continent') return getProjectedRegionBounds(currentView.continent);
    return null;
  }

  function projectForCurrentView(x, y, mapId, record={}) {
    const normalized = {...record,map_id:Number(mapId),x:Number(x),y:Number(y)};
    const area = findMapArea(normalized,Number(mapId));
    const areaId = Number(normalized.zone_id || normalized.area_id || area?.area_id || 0);
    return project(Number(x),Number(y),Number(mapId),areaId);
  }

    function renderFlightRoutes() {
    if (!routesLayer) return;
    routesLayer.replaceChildren();
    routesLayer.hidden = !activeLayers.has('flight-routes');
    if (routesLayer.hidden) return;

    const svgNamespace = 'http://www.w3.org/2000/svg';
    flightRoutes.forEach(route => {
      const factionFilterValue = factionFilter?.value || '';
      const sharedRoute = Boolean(route.alliance) && Boolean(route.horde);
      const showAlliance = Boolean(route.alliance) && activeLayers.has('flight-alliance')
        && (!factionFilterValue || factionFilterValue === 'alliance');
      const showHorde = Boolean(route.horde) && activeLayers.has('flight-horde')
        && (!factionFilterValue || factionFilterValue === 'horde');
      const showNeutral = sharedRoute && activeLayers.has('flight-neutral') && !factionFilterValue;
      if (!showAlliance && !showHorde && !showNeutral) return;
      const faction = showNeutral || (showAlliance && showHorde) ? 'neutral' : (showHorde ? 'horde' : 'alliance');
      if (placeSearch?.value) {
        const term = placeSearch.value.trim().toLocaleLowerCase();
        const endpointIds = new Set([Number(route.from), Number(route.to)]);
        const names = flightNodes.filter(node => endpointIds.has(Number(node.id))).map(node => node.name).join(' ').toLocaleLowerCase();
        if (term && !names.includes(term)) return;
      }
      let segment = [];
      const drawSegment = () => {
        if (segment.length < 2) { segment = []; return; }
        const path = document.createElementNS(svgNamespace, 'path');
        path.setAttribute('d', segment.map((point, index) => (index ? 'L ' : 'M ') + point.x.toFixed(1) + ' ' + point.y.toFixed(1)).join(' '));
        path.setAttribute('class', 'world-map-flight-route is-' + faction);
        path.setAttribute('aria-label', 'Ruta de vuelo ' + faction);
        routesLayer.appendChild(path);
        segment = [];
      };
      route.points.forEach(point => {
        if (!recordMatchesCurrentMap(point)) {
          drawSegment();
          return;
        }
        const projected = projectForCurrentView(point.x, point.y, Number(point.map_id), point);
        if (!Number.isFinite(projected.x) || !Number.isFinite(projected.y)) {
          drawSegment();
          return;
        }
        segment.push(projected);
      });
      drawSegment();
    });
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

  function serviceMatchesLayer(service) {
    const type = service.type || 'trainer';
    return activeLayers.has(type) && mapEntityMatchesCurrentView(service);
  }

  function flightFaction(node) {
    return Boolean(node.alliance) === Boolean(node.horde)
      ? 'neutral'
      : (node.horde ? 'horde' : 'alliance');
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
        details.textContent = 'Nivel ' + player.level + ' · ' + (classNames[player.class] || 'Clase desconocida') + ' · ' + (player.faction === 'horde' ? 'Horda' : 'Alianza');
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

  function refreshLayerCounts() {
    const continentKey = getHotspotContinentKey();
    const visibleNodes = flightNodes.filter(recordMatchesCurrentMap);
    const visibleRoutes = flightRoutes.filter(route => route.points.some(recordMatchesCurrentMap));
    const visibleServices = mapServices.filter(recordMatchesCurrentMap);
    const visiblePlaces = mapPlaces.filter(recordMatchesCurrentMap);
    const currentPlayers = filteredPlayers.filter(playerMatchesCurrentView);
    const layerIndex = continentKey === 'outland' ? 1 : continentKey === 'northrend' ? 2 : 0;
    const counts = {
      players: currentPlayers.length,
      'flight-alliance': visibleNodes.filter(node => flightFaction(node) === 'alliance').length,
      'flight-horde': visibleNodes.filter(node => flightFaction(node) === 'horde').length,
      'flight-neutral': visibleNodes.filter(node => flightFaction(node) === 'neutral').length,
      'flight-routes': visibleRoutes.length,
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
      worldboss: worldMapMarkers.filter(marker => marker.type === 'worldboss' && marker.map === (continentKey || activeMap)).length,
      dungeon: currentPlayers.filter(player => instanceLayer(Number(player.map_id)) === layerIndex && !raidMapIds.has(Number(player.map_id))).length,
      raid: currentPlayers.filter(player => instanceLayer(Number(player.map_id)) === layerIndex && raidMapIds.has(Number(player.map_id))).length,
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
    renderFlightRoutes();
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
    const worldX = Number(player.position_x);
    const worldY = Number(player.position_y);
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
          group.players.length + ' jugadores: ' + names,
          () => showSelection(group.players.length + ' jugadores en ' + currentView.zone.label,
            'Personajes agrupados en esta zona.',group.players),'is-group is-minimap-player');
      } else {
        const player = group.players[0];
        makeMarker(group,group.x,group.y,factionIcon(player.faction),
          player.name + ' · Nivel ' + player.level,
          () => showSelection(player.name,
            currentView.zone.label + ' · Nivel ' + player.level + ' · ' + (classNames[player.class] || 'Clase desconocida'),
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

  function renderMarkers() {
    if (!markersLayer) return;
    markersLayer.replaceChildren();
    const mapLevel = currentView.level === 'world' || currentView.level === 'continent' || currentView.level === 'zone';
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
      if (!Number.isFinite(point.x) || !Number.isFinite(point.y) || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) {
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
          makeMarker(group, group.x, group.y, factionIcon(player.faction), player.name + ' · Nivel ' + player.level,
            () => showSelection(player.name, player.zone + ' · Nivel ' + player.level + ' · ' + (classNames[player.class] || 'Clase desconocida'), [player]),
            player.faction === 'horde' ? 'is-horde' : 'is-alliance');
        }
      });
    }

    let visibleInstanceMarkers = 0;
    const currentMapKey = (currentView.level === 'continent' || currentView.level === 'zone')
      ? currentView.continent
      : activeMap;
    const layerIndex = currentMapKey === 'outland' ? 1 : currentMapKey === 'northrend' ? 2 : 0;
    const instanceGroups = new Map();
    noPosition.forEach(player => {
      const id = Number(player.map_id);
      if (instanceLayer(id) !== layerIndex) return;
      if (!instanceGroups.has(id)) instanceGroups.set(id, []);
      instanceGroups.get(id).push(player);
    });
    instanceGroups.forEach((entries, id) => {
      const oldX = instanceX[layerIndex]?.[id];
      const oldY = instanceY[layerIndex]?.[id];
      if (typeof oldX !== 'number' || typeof oldY !== 'number' || (oldX === 0 && oldY === 0)) return;
      const area = nearestAreaForLegacyPoint(layerIndex,oldX,oldY);
      const region = areaRegion(area);
      if (!area || !getActiveRegionKeys().includes(region)) return;
      const point = projectAreaCenter(area);
      if (!point) return;
      const isRaid = raidMapIds.has(Number(id));
      if (!activeLayers.has(isRaid ? 'raid' : 'dungeon')) return;
      const markerIcon = isRaid ? 'raid.png' : 'dungeon.png';
      const markerKind = isRaid ? 'Banda' : 'Mazmorra';
      const label = entries[0].zone + ' · ' + entries.length + ' jugador(es)';
      makeMarker(entries, point.x, point.y, markerIcon, label,
        () => showSelection(entries[0].zone, markerKind + ' · Jugadores dentro de esta instancia.', entries),
        isRaid ? 'is-instance is-raid' : 'is-instance is-dungeon');
      visibleInstanceMarkers++;
    });

        let visibleFlightMarkers = 0;
    flightNodes.forEach(node => {
      if (!mapEntityMatchesCurrentView(node)) return;
      const faction = flightFaction(node);
      if (!activeLayers.has('flight-' + faction)) return;
      const factionFilterValue = factionFilter?.value || '';
      if (factionFilterValue && faction !== 'neutral' && faction !== factionFilterValue) return;
      const searchValue = (placeSearch?.value || '').trim().toLocaleLowerCase();
      if (searchValue && !String(node.name || '').toLocaleLowerCase().includes(searchValue)) return;
      const point = projectForCurrentView(node.x, node.y, Number(node.map_id), node);
      if (!Number.isFinite(point.x) || !Number.isFinite(point.y) || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) return;
      const factionLabel = faction === 'neutral' ? 'Neutral' : (faction === 'horde' ? 'Horda' : 'Alianza');
      const label = node.name + ' · Maestro de vuelo ' + factionLabel;
      makeMarker([], point.x, point.y, 'taxinode_' + faction + '.png', label,
        () => showSelection(node.name, 'Maestro de vuelo · ' + factionLabel + ' · Punto de vuelo #' + node.id, []),
        'is-flight-node is-' + faction);
      visibleFlightMarkers++;
    });

    let visibleServiceMarkers = 0;
    mapServices.forEach(service => {
      if (!serviceMatchesLayer(service)) return;
      const searchValue = (placeSearch?.value || '').trim().toLocaleLowerCase();
      if (searchValue && ![service.name, service.detail, service.type].join(' ').toLocaleLowerCase().includes(searchValue)) return;
      const point = projectForCurrentView(service.x, service.y, Number(service.map_id), service);
      if (!Number.isFinite(point.x) || !Number.isFinite(point.y) || point.x < 0 || point.x > MAP_WIDTH || point.y < 0 || point.y > MAP_HEIGHT) return;
      const detail = service.detail ? ' · ' + service.detail : '';
      const label = service.name + detail;
      makeMarker([], point.x, point.y, (service.type || 'trainer') + '.svg', label,
        () => showSelection(service.name, (service.detail || 'Servicio del reino') + ' · NPC #' + service.entry, []),
        'is-service is-' + service.type);
      visibleServiceMarkers++;
    });

    let visiblePlaceMarkers = 0;
    if (activeLayers.has('places')) {
      const placeSearchTerm = (placeSearch?.value || '').trim().toLocaleLowerCase();
      mapPlaces.forEach(place => {
        if (!recordMatchesCurrentMap(place)) return;
        if (placeSearchTerm && !String(place.name || '').toLocaleLowerCase().includes(placeSearchTerm)) return;
        const point = projectForCurrentView(place.x, place.y, Number(place.map_id), place);
        if (!Number.isFinite(point.x) || !Number.isFinite(point.y)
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
    const visibleWorldMarkers = worldMapMarkers.filter(marker => marker.map === mapMarkerKey
      && activeLayers.has(marker.type) && markerMatchesMapFilters(marker));
    visibleWorldMarkers.forEach(marker => {
      const area = mapAreas.find(item => Number(item.area_id) === Number(marker.areaId));
      const region = areaRegion(area);
      const point = projectAreaCenter(area);
      if (!point) return;
      makeMarker([], point.x, point.y, marker.icon, marker.title,
        () => showSelection(marker.title, marker.detail, []),
        'is-world-marker is-' + marker.type);
    });

    const visiblePlayerMarkers = activeLayers.has('players') ? groups.size : 0;
    const visibleTotal = visiblePlayerMarkers + visibleInstanceMarkers + visibleWorldMarkers.length
      + visibleFlightMarkers + visibleServiceMarkers + visiblePlaceMarkers;
    if (visibleCount) visibleCount.textContent = visibleTotal + ' elementos visibles';
    if (!visibleTotal) {
      showSelection('No hay elementos visibles', 'Activa alguna capa o cambia los filtros para mostrar puntos en el mapa.', []);
    }
    refreshLayerCounts();
  }

    function applyFilters() {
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
    renderMarkers();
    renderFlightRoutes();
    renderHotspots();
  }

  function calculateFitZoom() {
    const availableWidth = Math.max(240, viewport?.clientWidth || MAP_WIDTH);
    const availableHeight = Math.max(240, viewport?.clientHeight || Math.min(560, MAP_HEIGHT));
    const calculated = Math.min(1, availableWidth / baseWidth, availableHeight / baseHeight);
    return Math.max(0.1, calculated);
  }

  function setZoom(next) {
    zoom = Math.min(6, Math.max(fitZoom, next));
    stage.style.width = (baseWidth * zoom) + 'px';
    stage.style.height = (baseHeight * zoom) + 'px';
    stage.style.transform = 'none';
    image.style.width = '100%';
    image.style.height = '100%';
    markersLayer.style.width = '100%';
    markersLayer.style.height = '100%';
    if (hotspotsLayer) {
      hotspotsLayer.style.width = '100%';
      hotspotsLayer.style.height = '100%';
    }
    if (routesLayer) {
      routesLayer.style.width = '100%';
      routesLayer.style.height = '100%';
      routesLayer.setAttribute('viewBox', '0 0 ' + MAP_WIDTH + ' ' + MAP_HEIGHT);
    }
    if (zoomLabel) zoomLabel.textContent = Math.round(zoom * 100) + '%';
  }

  function zoomToCurrentView() {
    fitZoom = calculateFitZoom();
    setZoom(fitZoom);
    viewport?.scrollTo({left:0,top:0,behavior:'auto'});
    const bounds = getProjectedBoundsForCurrentView();
    if (!bounds || !viewport) return;
    const width = Math.max(24,bounds.maxX-bounds.minX);
    const height = Math.max(24,bounds.maxY-bounds.minY);
    const padding = currentView.level === 'zone' ? 52 : 34;
    const targetX = Math.max(0,(viewport.clientWidth-padding*2)/width);
    const targetY = Math.max(0,(viewport.clientHeight-padding*2)/height);
    const maxZoom = currentView.level === 'zone' ? 5.5 : 3.4;
    const nextZoom = Math.max(fitZoom,Math.min(maxZoom,targetX,targetY));
    setZoom(nextZoom);
    const centerX = (bounds.minX+bounds.maxX)/2;
    const centerY = (bounds.minY+bounds.maxY)/2;
    viewport.scrollTo({
      left:Math.max(0,centerX*zoom-viewport.clientWidth/2),
      top:Math.max(0,centerY*zoom-viewport.clientHeight/2),
      behavior:'auto'
    });
  }

  function fitMapToViewport() {
    zoomToCurrentView();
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
      zoomToCurrentView();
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
    const xPercent = Number.isFinite(config.px) ? config.px / MAP_WIDTH * 100 : config.x;
    const yPercent = Number.isFinite(config.py) ? config.py / MAP_HEIGHT * 100 : config.y;
    button.style.left = xPercent + '%';
    button.style.top = yPercent + '%';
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
    if (currentView.level === 'zone') return;

    if (currentView.level === 'world' && activeMap === 'azeroth') {
      ['kalimdor','eastern-kingdoms'].forEach(region => {
        const bounds = getProjectedRegionBounds(region);
        if (!bounds) return;
        addHotspot({
          label:'Abrir ' + continentData[region].label,
          shortLabel:continentData[region].label.toUpperCase(),
          px:(bounds.minX+bounds.maxX)/2,
          py:(bounds.minY+bounds.maxY)/2,
          width:14,height:7
        }, () => openContinent(region), 'continent');
      });
      return;
    }

    const continentKey = getHotspotContinentKey();
    const continent = continentData[continentKey];
    if (!continent) return;

    if (activeLayers.has('zones')) {
      continent.zones.forEach(zone => {
        const area = getAreaBySlug(zone.slug,continentKey);
        const point = projectAreaCenter(area);
        if (!point) return;
        addHotspot({label:zone.label,px:point.x,py:point.y}, () => openZone(continentKey,zone), 'zone');
      });
    }
    if (activeLayers.has('cities')) {
      continent.cities.forEach(city => {
        const area = getAreaBySlug(city.slug,continentKey);
        const point = projectAreaCenter(area);
        if (!point) return;
        addHotspot({label:city.label,px:point.x,py:point.y}, () => openZone(continentKey,city), 'city');
      });
    }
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
    const continentKey = getHotspotContinentKey();
    const continent = continentData[continentKey];
    const zones = continent ? continent.zones.concat(continent.cities) : [];
    zonePicker.hidden = zones.length === 0;
    zoneSelect.replaceChildren();
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Selecciona una zona o ciudad…';
    zoneSelect.appendChild(placeholder);
    zones.forEach(zone => {
      const option = document.createElement('option');
      option.value = (zone.city ? 'city:' : 'zone:') + zone.slug;
      option.textContent = zone.label;
      zoneSelect.appendChild(option);
    });
    zoneSelect.value = '';
  }

    function renderCurrentView() {
    // Keep the original map image for every level. A continent/zone view is a
    // camera zoom over the same map, never a replacement minimap image.
    const src = mapConfig[activeMap].src;
    let label = mapConfig[activeMap].label;
    if (currentView.level === 'continent') {
      label = continentData[currentView.continent].label + ' · Vista ampliada';
    } else if (currentView.level === 'zone') {
      label = currentView.zone.label + ' · Vista ampliada';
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
    renderFlightRoutes();
    refreshLayerCounts();
    // setMapImage/zoomToCurrentView owns the scroll position. Do not reset it here:
    // the original JPG is reused and the same-image zoom must remain centred.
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
    const isCity = value.startsWith('city:');
    const slug = value.slice(value.indexOf(':') + 1);
    const continentKey = getHotspotContinentKey();
    const continent = continentData[continentKey];
    const zone = continent?.zones.concat(continent.cities).find(item => item.slug === slug && Boolean(item.city) === isCity);
    if (zone) openZone(continentKey, zone);
  });

  root.querySelectorAll('[data-map-tab]').forEach(button => button.addEventListener('click', () => switchMap(button.dataset.mapTab)));
  root.querySelectorAll('[data-map-open-continent]').forEach(button => button.addEventListener('click', () => openContinent(button.dataset.mapOpenContinent)));
  [search, factionFilter, classFilter].forEach(control => control?.addEventListener('input', applyFilters));
  placeSearch?.addEventListener('input', () => {
    renderMarkers();
    renderFlightRoutes();
  });
  layerInputs.forEach(input => input.addEventListener('change', () => {
    if (input.checked) activeLayers.add(input.dataset.mapLayer);
    else activeLayers.delete(input.dataset.mapLayer);
    renderMarkers();
    renderHotspots();
    renderFlightRoutes();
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
  root.querySelector('[data-map-fullscreen]')?.addEventListener('click', async () => {
    const target = root.querySelector('.world-map-explorer');
    try {
      if (document.fullscreenElement) await document.exitFullscreen();
      else await target?.requestFullscreen?.();
    } catch (_) { /* El navegador puede bloquear pantalla completa. */ }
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

  window.addEventListener('resize', () => fitMapToViewport(), {passive:true});
  viewport?.addEventListener('wheel', event => {
    event.preventDefault();
    setZoom(zoom + (event.deltaY < 0 ? 0.12 : -0.12));
  }, {passive:false});
  viewport?.addEventListener('dblclick', event => {
    if (event.target.closest('.world-map-marker,.world-map-hotspot')) return;
    event.preventDefault();
    setZoom(zoom + 0.28);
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
  viewport?.addEventListener('pointermove', event => {
    if (activePointers.has(event.pointerId)) activePointers.set(event.pointerId,{x:event.clientX,y:event.clientY});
    if (activePointers.size === 2 && pinchDistance > 0) {
      const points=[...activePointers.values()];
      const distance=Math.hypot(points[0].x-points[1].x,points[0].y-points[1].y);
      setZoom(pinchZoom*distance/pinchDistance);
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
  const refreshSeconds = Math.max(0, Number(root.dataset.refreshSeconds) || 5);
  let refreshInProgress = false;
  const refreshMapData = async () => {
    if (refreshInProgress || document.hidden) return;
    refreshInProgress = true;
    try {
      const response = await fetch(window.location.href, {
        credentials: 'same-origin',
        headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html'}
      });
      if (!response.ok) return;
      const html = await response.text();
      const parsed = new DOMParser().parseFromString(html, 'text/html');
      const freshRoot = parsed.querySelector('[data-world-map]');
      if (!freshRoot) return;

      // If the auth/characters database fails, immediately remove all previously
      // displayed character data. This preserves the public map's fail-closed GM rule.
      const freshError = freshRoot.querySelector('.alert.error');
      if (freshError) {
        players = [];
        root.dataset.players = '[]';
        root.querySelector('.world-map-stats')?.remove();
        root.querySelector('.world-map-explorer')?.remove();
        root.querySelector('.world-map-directory')?.remove();
        if (!root.querySelector('.world-map-refresh-error')) {
          const errorNotice = freshError.cloneNode(true);
          errorNotice.classList.add('world-map-refresh-error');
          root.querySelector('.world-map-heading')?.insertAdjacentElement('afterend', errorNotice);
        }
        return;
      }
      // Rebuild the map only after a previously failed data source recovers.
      if (root.querySelector('.world-map-refresh-error')
          || (!root.querySelector('.world-map-explorer') && root.querySelector('.alert.error'))) {
        window.location.reload();
        return;
      }

      const freshPlayers = JSON.parse(freshRoot.dataset.players || '[]');
      players = Array.isArray(freshPlayers) ? freshPlayers : [];
      root.dataset.players = freshRoot.dataset.players || '[]';
      try { flightNodes = JSON.parse(freshRoot.dataset.flightNodes || '[]'); } catch (_) { flightNodes = []; }
      try { flightRoutes = JSON.parse(freshRoot.dataset.flightRoutes || '[]'); } catch (_) { flightRoutes = []; }
      try { mapServices = JSON.parse(freshRoot.dataset.mapServices || '[]'); } catch (_) { mapServices = []; }
      try { mapPlaces = JSON.parse(freshRoot.dataset.mapPlaces || '[]'); } catch (_) { mapPlaces = []; }
      try { mapAreas = JSON.parse(freshRoot.dataset.mapAreas || '[]'); } catch (_) { mapAreas = []; }
      root.dataset.flightNodes = freshRoot.dataset.flightNodes || '[]';
      root.dataset.flightRoutes = freshRoot.dataset.flightRoutes || '[]';
      root.dataset.mapServices = freshRoot.dataset.mapServices || '[]';
      root.dataset.mapPlaces = freshRoot.dataset.mapPlaces || '[]';
      root.dataset.mapAreas = freshRoot.dataset.mapAreas || '[]';
      // Refresh every server-rendered statistic and the directory, not only markers.
      // Replacing these data regions keeps the active map, zoom and filter controls intact.
      const freshStats = freshRoot.querySelector('.world-map-stats');
      const currentStats = root.querySelector('.world-map-stats');
      if (freshStats && currentStats) currentStats.innerHTML = freshStats.innerHTML;

      const freshFactionSummary = freshRoot.querySelector('.world-map-faction-summary');
      const currentFactionSummary = root.querySelector('.world-map-faction-summary');
      if (freshFactionSummary && currentFactionSummary) {
        currentFactionSummary.innerHTML = freshFactionSummary.innerHTML;
      }

      const freshDirectory = freshRoot.querySelector('.world-map-directory');
      const currentDirectory = root.querySelector('.world-map-directory');
      if (freshDirectory && currentDirectory) currentDirectory.innerHTML = freshDirectory.innerHTML;

      const freshExplorer = freshRoot.querySelector('.world-map-explorer');
      const currentExplorer = root.querySelector('.world-map-explorer');
      const freshEmpty = freshExplorer?.querySelector('.world-map-empty');
      const currentEmpty = currentExplorer?.querySelector('.world-map-empty');
      if (freshEmpty && !currentEmpty && currentExplorer) {
        currentExplorer.appendChild(freshEmpty.cloneNode(true));
      } else if (!freshEmpty && currentEmpty) {
        currentEmpty.remove();
      }

      const freshUpdated = freshRoot.querySelector('.world-map-updated');
      const currentUpdated = root.querySelector('.world-map-updated');
      if (freshUpdated && currentUpdated) currentUpdated.textContent = freshUpdated.textContent;

      applyFilters();
    } catch (_) {
      // A temporary network hiccup must not interrupt map interaction.
    } finally {
      refreshInProgress = false;
      if (refreshButton) refreshButton.disabled = false;
    }
  };
  refreshButton?.addEventListener('click', () => {
    if (refreshButton.disabled) return;
    refreshButton.disabled = true;
    refreshMapData();
  });
  if (refreshSeconds) window.setInterval(refreshMapData, refreshSeconds * 1000);
})();
