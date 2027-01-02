(() => {
  'use strict';
  const root = document.querySelector('[data-world-map]');
  if (!root) return;

  const imageBase = root.dataset.imageBase || '/assets/images/world-map/';
  const markerImageBase = root.dataset.markerBase || '/assets/img/world-map/markers/';
  const mapDataBase = root.dataset.mapDataBase || '/assets/data/world-map/';
  const assetVersion = root.dataset.assetVersion || '';
  const localAssetUrl = (base, file) => {
    const baseUrl = new URL(base, document.baseURI);
    if (!baseUrl.pathname.endsWith('/')) baseUrl.pathname += '/';
    const url = new URL(String(file).replace(/^[/]+/, ''), baseUrl);
    if (assetVersion) url.searchParams.set('v', assetVersion);
    return url.href;
  };
  const playMapSound = name => document.dispatchEvent(new CustomEvent('yaniel:ui-sound', {detail:{name}}));
  const MAP_WIDTH = 1002;
  const MAP_HEIGHT = 668;
  // WotLK world atlas: Outland occupies a separate rectangle east of Azeroth.
  const OUTLAND_WORLD_RECT = Object.freeze({left:1224,top:204,right:1615.54,bottom:465.03});
  const OUTLAND_WORLD_WIDTH = OUTLAND_WORLD_RECT.right - OUTLAND_WORLD_RECT.left;
  const OUTLAND_WORLD_HEIGHT = OUTLAND_WORLD_RECT.bottom - OUTLAND_WORLD_RECT.top;
  const WORLD_OVERVIEW_WIDTH = 1616;
  let players = [];
  let mapAreas = [];
  let zmpZoneGrids = null;
  let zmpZoneGridPromise = null;
  // The WotLK ZMP grid and DBC projection are static; reuse SVG paths across redraws.
  const zoneBoundaryPathCache = new Map();
  try { players = JSON.parse(root.dataset.players || '[]'); } catch (_) { players = []; }
  try { mapAreas = JSON.parse(root.dataset.mapAreas || '[]'); } catch (_) { mapAreas = []; }

  const viewport = root.querySelector('[data-map-viewport]');
  const stage = root.querySelector('[data-map-stage]');
  const mapContent = root.querySelector('[data-map-content]');
  const routesLayer = root.querySelector('[data-map-routes]');
  const cursorValue = root.querySelector('[data-map-cursor-value]');
  const image = root.querySelector('[data-map-image]');
  const markersLayer = root.querySelector('[data-map-markers]');
  const hotspotsLayer = root.querySelector('[data-map-hotspots]');
  let overviewLandmassSvg = null;
  const oceanTexture = root.dataset.oceanTexture || '';
  const svgNs = 'http://www.w3.org/2000/svg';
  if (viewport && oceanTexture) {
    viewport.style.setProperty('--world-map-ocean-texture', 'url(' + JSON.stringify(oceanTexture) + ')');
  }
  const breadcrumbs = root.querySelector('[data-map-breadcrumbs]');
  const zonePicker = root.querySelector('[data-map-zone-picker]');
  const zoneSelect = root.querySelector('[data-map-zone-select]');
  const selection = root.querySelector('[data-map-selection]');
  const zoneDirectory = root.querySelector('[data-map-zone-directory]');
  const zoneDirectoryTabs = root.querySelector('[data-map-zone-directory-tabs]');
  const zoneDirectoryList = root.querySelector('[data-map-zone-directory-list]');
  let directoryRegion = 'eastern-kingdoms';
  const search = root.querySelector('[data-map-search]');
  const factionFilter = root.querySelector('[data-map-faction]');
  const classFilter = root.querySelector('[data-map-class]');
  const placeSearch = root.querySelector('[data-map-place-search]');
  const layerInputs=[...root.querySelectorAll('[data-map-layer]')];
  const layerPanel=root.querySelector('[data-map-layer-panel]'),layerPanelBody=root.querySelector('[data-map-layer-panel-content]');
  const layerPanelToggle=root.querySelector('[data-map-panel-toggle]');
  const layerPanelPreferenceKey='yaniel-world-map-layer-panel-folded';
  let layerPanelCollapsed=false;
  try{const saved=localStorage.getItem(layerPanelPreferenceKey);layerPanelCollapsed=saved==='1'||(saved===null&&innerWidth<760);}
  catch(_){layerPanelCollapsed=innerWidth<760;}
  const setLayerPanelCollapsed=collapsed=>{
    layerPanelCollapsed=Boolean(collapsed);layerPanel?.classList.toggle('is-collapsed',layerPanelCollapsed);
    if(layerPanelBody)layerPanelBody.hidden=layerPanelCollapsed;
    if(layerPanelToggle){layerPanelToggle.textContent=layerPanelCollapsed?'Mostrar filtros':'Ocultar filtros';layerPanelToggle.setAttribute('aria-expanded',String(!layerPanelCollapsed));}
    try{localStorage.setItem(layerPanelPreferenceKey,layerPanelCollapsed?'1':'0');}catch(_){}
  };
  setLayerPanelCollapsed(layerPanelCollapsed);
  layerPanelToggle?.addEventListener('click',()=>setLayerPanelCollapsed(!layerPanelCollapsed));
  const layerPreferenceKey='yaniel-world-map-layers-wotlk',mapPreferenceKey='yaniel-world-map-map-wotlk';
  const validLayerNames=new Set(layerInputs.map(input=>input.dataset.mapLayer));
  let savedLayerNames=null;
  try{const stored=JSON.parse(localStorage.getItem(layerPreferenceKey)||'null');if(Array.isArray(stored))savedLayerNames=stored.filter(name=>validLayerNames.has(name));}catch(_){}
  const activeLayers=new Set(savedLayerNames===null?layerInputs.filter(input=>input.checked).map(input=>input.dataset.mapLayer):savedLayerNames);
  layerInputs.forEach(input=>{input.checked=activeLayers.has(input.dataset.mapLayer);});
  const visibleCount = root.querySelector('[data-map-visible-count]');
  const zoomLabel = root.querySelector('[data-map-zoom-reset]');
  const mapConfig = {
    azeroth: { src: 'continents/azeroth.webp', label: 'Azeroth · Reinos del Este, Kalimdor, Rasganorte y Terrallende', ids: [0, 1, 530, 609] },
    outland: { src: 'continents/outland.webp', label: 'Terrallende', ids: [530] },
    northrend: { src: 'continents/northrend.webp', label: 'Rasganorte', ids: [571] }
  };
  const layerPresets = {
    leveling: ['players'],
    travel: ['boat','zepp','tram','flight'],
    everything: ['players','boat','zepp','tram','flight','zones','cities']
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
  try{const savedMap=localStorage.getItem(mapPreferenceKey);if(['azeroth','outland','northrend'].includes(savedMap))activeMap=savedMap;}catch(_){}
  let zoom=1;
  let fitZoom = 1;
  let baseWidth = MAP_WIDTH;
  let baseHeight = MAP_HEIGHT;
  let currentView = {level:'world', continent:'', zone:null};
  const isCombinedWorldOverview = () => currentView.level === 'world' && activeMap === 'azeroth';
  const getMapCanvasWidth = () => isCombinedWorldOverview() ? WORLD_OVERVIEW_WIDTH : baseWidth;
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
        ['alterac-mountains','Montañas de Alterac',40,47,'30–38'],['arathi-highlands','Tierras Altas de Arathi',57,49,'30–38'],
        ['badlands','Tierras Inhóspitas',55,66,'36–43'],['blasted-lands','Tierras Devastadas',50,89,'46–61'],
        ['burning-steppes','Estepas Ardientes',52,71,'51–56'],['deadwind-pass-detail','Paso de la Muerte',55,78,'56–70'],
        ['dun-morogh','Dun Morogh',42,63,'2–10'],['duskwood','Bosque del Ocaso',45,81,'20–30'],
        ['eastern-plaguelands','Tierras de la Peste del Este',59,37,'54–58'],['elwynn-forest','Bosque de Elwynn',48,76,'3–10'],
        ['eversong-woods','Bosque Canción Eterna',54,20,'2–10'],['ghostlands','Tierras Fantasma',50,29,'10–18'],
        ['hillsbrad-foothills','Laderas de Trabalomas',43,52,'20–32'],['isle-of-quel-danas','Isla de Quel’Danas',56,8,'60–70'],
        ['loch-modan','Loch Modan',58,60,'10–36'],['redridge-mountains','Montañas Crestagrana',59,73,'16–24'],
        ['searing-gorge','Garganta de Fuego',48,66,'44–48'],['silverpine-forest','Bosque de Argénteos',37,40,'12–18'],
        ['stranglethorn-vale','Vega de Tuercespina',41,88,'32–44'],['swamp-of-sorrows','Pantano de las Penas',58,83,'36–44'],
        ['the-hinterlands','Tierras del Interior',61,45,'42–50'],['tirisfal-glades','Claros de Tirisfal',42,36,'2–10'],
        ['western-plaguelands','Tierras de la Peste del Oeste',47,39,'51–56'],['westfall','Páramos de Poniente',39,76,'12–18'],
        ['wetlands','Los Humedales',51,55,'22–29']
      ].map(([slug,label,x,y,levelRange])=>({slug,label,x,y,levelRange})),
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
        ['ashenvale','Vallefresno',49,43,'20–28'],['azshara','Azshara',61,35,'48–54'],['azuremyst-isle','Isla Bruma Azur',34,27,'3–9'],
        ['bloodmyst-isle','Isla Bruma de Sangre',31,17,'10–18'],['darkshore','Costa Oscura',43,36,'10–20'],
        ['desolace','Desolace',39,64,'31–38'],['durotar','Durotar',62,52,'4–10'],['dustwallow-marsh','Marjal Revolcafango',61,64,'36–40'],
        ['felwood','Frondavil',47,31,'48–54'],['feralas','Feralas',40,75,'40–53'],['moonglade','Claro de la Luna',62,27,'54–70'],
        ['mulgore','Mulgore',46,65,'3–10'],['silithus','Silithus',42,82,'56–60'],['stonetalon-mountains','Sierra Espolón',41,50,'16–25'],
        ['tanaris','Tanaris',58,82,'42–50'],['teldrassil','Teldrassil',43,11,'2–10'],['the-barrens','Los Baldíos',53,53,'12–22'],
        ['thousand-needles','Las Mil Agujas',57,74,'26–34'],['ungoro-crater','Cráter de Un’Goro',50,86,'49–54'],
        ['winterspring','Cuna del Invierno',58,22,'54–60']
      ].map(([slug,label,x,y,levelRange])=>({slug,label,x,y,levelRange})),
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
        ['blades-edge-mountains','Montañas Filospada',43,22,'66–72'],
        ['hellfire-peninsula','Península del Fuego Infernal',65,46,'58–69'],
        ['nagrand','Nagrand',37,71,'64–68'],
        ['netherstorm','Tormenta Abisal',62,18,'68–70'],
        ['shadowmoon-valley','Valle Sombraluna',63,80,'68–70'],
        ['terokkar-forest','Bosque de Terokkar',52,64,'62–70'],
        ['zangarmarsh','Marisma de Zangar',35,45,'60–64']
      ].map(([slug,label,x,y,levelRange])=>({slug,label,x,y,levelRange})),
      cities:[
        {slug:'shattrath-city',label:'Ciudad de Shattrath',x:51,y:63,city:true}
      ]
    },
    northrend: {
      label:'Rasganorte',
      zones:[
        ['borean-tundra','Tundra Boreal',26,63,'68–71'],
        ['crystalsong-forest','Bosque Canto de Cristal',49,46,'76–80'],
        ['dragonblight','Cementerio de Dragones',47,62,'70–74'],
        ['grizzly-hills','Colinas Pardas',62,60,'72–74'],
        ['howling-fjord','Fiordo Aquilonal',74,78,'68–70'],
        ['hrothgars-landing','Desembarco de Hrothgar',11,52,'79–80'],
        ['icecrown','Corona de Hielo',40,26,'80–80'],
        ['sholazar-basin','Cuenca de Sholazar',22,35,'76–78'],
        ['the-storm-peaks','Las Cumbres Tormentosas',61,25,'78–80'],
        ['wintergrasp','Conquista del Invierno',40,49,'80–80'],
        ['zuldrak','Zul’Drak',63,42,'74–76']
      ].map(([slug,label,x,y,levelRange])=>({slug,label,x,y,levelRange})),
      cities:[
        {slug:'dalaran',imagePath:'areas/northrend/crystalsong-forest.webp',label:'Dalaran',x:49,y:46,city:true}
      ]
    }
  };

  // Rango de niveles recomendado para cada zona de Wrath of the Lich King 3.3.5a.
  // Las ciudades no tienen rango propio y se muestran sin etiqueta de nivel.
  const zoneDisplayLabel = item => item && item.levelRange
    ? item.label + ' · Niveles ' + item.levelRange
    : (item?.label || 'Zona');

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
  const mapTooltip=document.createElement('div');mapTooltip.className='world-map-tooltip';mapTooltip.hidden=true;
  mapTooltip.setAttribute('role','tooltip');document.body.appendChild(mapTooltip);
  function placeMapTooltip(event,anchor){
    let x=10,y=10;
    if(event&&Number.isFinite(event.clientX)&&Number.isFinite(event.clientY)){x=event.clientX+14;y=event.clientY+14;}
    else if(anchor?.getBoundingClientRect){const r=anchor.getBoundingClientRect();x=r.left+r.width/2+12;y=r.top+r.height/2+12;}
    const r=mapTooltip.getBoundingClientRect();
    if(x+r.width>innerWidth-8)x=(event?.clientX??x)-r.width-14;
    if(y+r.height>innerHeight-8)y=(event?.clientY??y)-r.height-14;
    mapTooltip.style.left=Math.max(8,x)+'px';mapTooltip.style.top=Math.max(8,y)+'px';
  }
  function showMapTooltip(value,event=null,anchor=null){
    const label=String(value||'').trim();if(!label)return;mapTooltip.textContent=label;mapTooltip.hidden=false;
    requestAnimationFrame(()=>placeMapTooltip(event,anchor));
  }
  function moveMapTooltip(event){if(!mapTooltip.hidden)requestAnimationFrame(()=>placeMapTooltip(event,null));}
  function hideMapTooltip(){mapTooltip.hidden=true;}

  const factionIcon = faction => faction === 'horde' ? 'horde.gif' : 'allia.gif';

  // Coordenadas manuales sobre las imágenes locales del mapa (966x732).
  // Posiciones manuales en porcentaje del lienzo real 1002x668, no del mapa antiguo.
  // Transport markers are attached to their real WotLK zone IDs.
  // Their position is resolved through the local WorldMapArea reference like players.
  const worldMapMarkers = [
    {id:'zeppelin-orgrimmar-north',map:'azeroth',areaId:14,region:'kalimdor',zoneCoords:[50.5,12.7],icon:'zepp.png',type:'zepp',title:'Torre de zepelines de Orgrimmar · Ruta Grom’gol / Entrañas',detail:'Destinos: Campamento Grom’gol y Entrañas · Horda'},
    {id:'zeppelin-orgrimmar-south',map:'azeroth',areaId:14,region:'kalimdor',zoneCoords:[41.3,17.7],icon:'zepp.png',type:'zepp',title:'Torre de zepelines de Orgrimmar · Ruta Bastión / Cima del Trueno',detail:'Destinos: Bastión Grito de Guerra y Cima del Trueno · Horda'},
    {id:'zeppelin-gromgol',map:'azeroth',areaId:33,region:'eastern-kingdoms',zoneCoords:[31.5,29.1],icon:'zepp.png',type:'zepp',title:'Campamento Grom’gol',detail:'Destinos: Orgrimmar y Entrañas · Horda'},
    {id:'zeppelin-undercity-main',map:'azeroth',areaId:85,region:'eastern-kingdoms',zoneCoords:[61.9,58.9],icon:'zepp.png',type:'zepp',title:'Torre principal de zepelines de Entrañas',detail:'Destinos: Orgrimmar y Campamento Grom’gol · Horda'},
    {id:'zeppelin-undercity-northrend',map:'azeroth',areaId:85,region:'eastern-kingdoms',zoneCoords:[58.7,59.1],icon:'zepp.png',type:'zepp',title:'Torre norte de zepelines de Entrañas',detail:'Destino: Campo Venganza · Horda'},
    {id:'zeppelin-thunder-bluff',map:'azeroth',areaId:215,region:'kalimdor',zoneCoords:[13.5,25.4],icon:'zepp.png',type:'zepp',title:'Cima del Trueno',detail:'Destino: Orgrimmar · Horda'},
    {id:'tram-ironforge',map:'azeroth',areaId:1537,region:'eastern-kingdoms',icon:'tram.png',type:'tram',title:'Tranvía Subterráneo · Forjaz',detail:'Conexión directa con Ventormenta · Alianza'},
    {id:'tram-stormwind',map:'azeroth',areaId:1519,region:'eastern-kingdoms',icon:'tram.png',type:'tram',title:'Tranvía Subterráneo · Ventormenta',detail:'Conexión directa con Forjaz · Alianza'},
    {id:'zeppelin-orgrimmar-north',map:'kalimdor',areaId:14,region:'kalimdor',zoneCoords:[50.5,12.7],icon:'zepp.png',type:'zepp',title:'Torre de zepelines de Orgrimmar · Ruta Grom’gol / Entrañas',detail:'Destinos: Campamento Grom’gol y Entrañas · Horda'},
    {id:'zeppelin-orgrimmar-south',map:'kalimdor',areaId:14,region:'kalimdor',zoneCoords:[41.3,17.7],icon:'zepp.png',type:'zepp',title:'Torre de zepelines de Orgrimmar · Ruta Bastión / Cima del Trueno',detail:'Destinos: Bastión Grito de Guerra y Cima del Trueno · Horda'},
    {id:'zeppelin-thunder-bluff',map:'kalimdor',areaId:215,region:'kalimdor',zoneCoords:[13.5,25.4],icon:'zepp.png',type:'zepp',title:'Cima del Trueno',detail:'Destino: Orgrimmar · Horda'},
    {id:'zeppelin-gromgol',map:'eastern-kingdoms',areaId:33,region:'eastern-kingdoms',zoneCoords:[31.5,29.1],icon:'zepp.png',type:'zepp',title:'Campamento Grom’gol',detail:'Destinos: Orgrimmar y Entrañas · Horda'},
    {id:'zeppelin-undercity-main',map:'eastern-kingdoms',areaId:85,region:'eastern-kingdoms',zoneCoords:[61.9,58.9],icon:'zepp.png',type:'zepp',title:'Torre principal de zepelines de Entrañas',detail:'Destinos: Orgrimmar y Campamento Grom’gol · Horda'},
    {id:'zeppelin-undercity-northrend',map:'eastern-kingdoms',areaId:85,region:'eastern-kingdoms',zoneCoords:[58.7,59.1],icon:'zepp.png',type:'zepp',title:'Torre norte de zepelines de Entrañas',detail:'Destino: Campo Venganza · Horda'},
    {id:'tram-ironforge',map:'eastern-kingdoms',areaId:1537,region:'eastern-kingdoms',icon:'tram.png',type:'tram',title:'Tranvía Subterráneo · Forjaz',detail:'Conexión directa con Ventormenta · Alianza'},
    {id:'tram-stormwind',map:'eastern-kingdoms',areaId:1519,region:'eastern-kingdoms',icon:'tram.png',type:'tram',title:'Tranvía Subterráneo · Ventormenta',detail:'Conexión directa con Forjaz · Alianza'},
    {id:'zeppelin-vengeance',map:'northrend',areaId:495,region:'northrend',zoneCoords:[77.5,28],icon:'zepp.png',type:'zepp',title:'Campo Venganza',detail:'Destino: Entrañas · Horda'},
    {id:'zeppelin-warsong',map:'northrend',areaId:3537,region:'northrend',zoneCoords:[41.3,53.6],icon:'zepp.png',type:'zepp',title:'Bastión Grito de Guerra',detail:'Destino: Orgrimmar · Horda'},
    {id:'boat-ruttheran',map:'kalimdor',areaId:141,region:'kalimdor',zoneCoords:[54.9,97.1],icon:'boat.png',type:'boat',title:'Aldea Rut’theran',detail:'Barco · Aldea Rut’theran → Auberdine · Alianza',showInWorldOverview:true},
    {id:'boat-auberdine-ruttheran',map:'kalimdor',areaId:148,region:'kalimdor',zoneCoords:[33.2,39.8],icon:'boat.png',type:'boat',title:'Auberdine',detail:'Barco · Auberdine → Aldea Rut’theran · Alianza',showInWorldOverview:true},
    {id:'boat-auberdine-valaar',map:'kalimdor',areaId:148,region:'kalimdor',zoneCoords:[30.6,40.8],icon:'boat.png',type:'boat',title:'Auberdine',detail:'Barco · Auberdine → Amarre de Valaar · Alianza',showInWorldOverview:true},
    {id:'boat-valaar',map:'kalimdor',areaId:3524,region:'kalimdor',zoneCoords:[20.1,54.2],icon:'boat.png',type:'boat',title:'Amarre de Valaar',detail:'Barco · Amarre de Valaar → Auberdine · Alianza',showInWorldOverview:true},
    {id:'boat-auberdine-stormwind',map:'kalimdor',areaId:148,region:'kalimdor',zoneCoords:[32.3,44.1],icon:'boat.png',type:'boat',title:'Auberdine',detail:'Barco · Auberdine → Puerto de Ventormenta · Alianza',showInWorldOverview:true},
    {id:'boat-feathermoon',map:'kalimdor',areaId:357,region:'kalimdor',zoneCoords:[31.1,39.6],icon:'boat.png',type:'boat',title:'Fortaleza Plumaluna',detail:'Barco · Fortaleza Plumaluna → Costa Olvidada · Alianza',showInWorldOverview:true},
    {id:'boat-forgotten-coast',map:'kalimdor',areaId:357,region:'kalimdor',zoneCoords:[43.2,42.9],icon:'boat.png',type:'boat',title:'Costa Olvidada',detail:'Barco · Costa Olvidada → Fortaleza Plumaluna · Alianza',showInWorldOverview:true},
    {id:'boat-theramore',map:'kalimdor',areaId:15,region:'kalimdor',zoneCoords:[71,56],icon:'boat.png',type:'boat',title:'Isla Theramore',detail:'Barco · Isla Theramore → Puerto de Menethil · Alianza',showInWorldOverview:true},
    {id:'boat-ratchet',map:'kalimdor',areaId:17,region:'kalimdor',zoneCoords:[63.8,38.8],icon:'boat.png',type:'boat',title:'Trinquete',detail:'Barco · Trinquete → Bahía del Botín · Neutral',showInWorldOverview:true},
    {id:'boat-stormwind-auberdine',map:'eastern-kingdoms',areaId:1519,region:'eastern-kingdoms',zoneCoords:[21.7,56.5],icon:'boat.png',type:'boat',title:'Puerto de Ventormenta',detail:'Barco · Puerto de Ventormenta → Auberdine · Alianza',showInWorldOverview:true},
    {id:'boat-stormwind-valiance',map:'eastern-kingdoms',areaId:1519,region:'eastern-kingdoms',zoneCoords:[17.2,25.3],icon:'boat.png',type:'boat',title:'Puerto de Ventormenta',detail:'Barco · Puerto de Ventormenta → Fortaleza Denuedo · Alianza',showInWorldOverview:true},
    {id:'boat-menethil-theramore',map:'eastern-kingdoms',areaId:11,region:'eastern-kingdoms',zoneCoords:[4.7,63.8],icon:'boat.png',type:'boat',title:'Puerto de Menethil',detail:'Barco · Puerto de Menethil → Isla Theramore · Alianza',showInWorldOverview:true},
    {id:'boat-menethil-valgarde',map:'eastern-kingdoms',areaId:11,region:'eastern-kingdoms',zoneCoords:[4.4,56.8],icon:'boat.png',type:'boat',title:'Puerto de Menethil',detail:'Barco · Puerto de Menethil → Valgarde · Alianza',showInWorldOverview:true},
    {id:'boat-booty-bay',map:'eastern-kingdoms',areaId:33,region:'eastern-kingdoms',zoneCoords:[25.7,73.1],icon:'boat.png',type:'boat',title:'Bahía del Botín',detail:'Barco · Bahía del Botín → Trinquete · Neutral',showInWorldOverview:true},
    {id:'boat-valiance',map:'northrend',areaId:3537,region:'northrend',zoneCoords:[59.9,69.7],icon:'boat.png',type:'boat',title:'Fortaleza Denuedo',detail:'Barco · Fortaleza Denuedo → Puerto de Ventormenta · Alianza',showInWorldOverview:true},
    {id:'boat-valgarde',map:'northrend',areaId:495,region:'northrend',zoneCoords:[61.5,62.8],icon:'boat.png',type:'boat',title:'Valgarde',detail:'Barco · Valgarde → Puerto de Menethil · Alianza',showInWorldOverview:true},
    {id:'boat-kamagua',map:'northrend',areaId:495,region:'northrend',zoneCoords:[23.1,57.7],icon:'boat.png',type:'boat',title:'Komawa',detail:'Barco · Komawa → Puerto Moa’ki · Neutral',showInWorldOverview:true},
    {id:'boat-moaki-kamagua',map:'northrend',areaId:65,region:'northrend',zoneCoords:[50,78.6],icon:'boat.png',type:'boat',title:'Puerto Moa’ki',detail:'Barco · Puerto Moa’ki → Komawa · Neutral',showInWorldOverview:true},
    {id:'boat-moaki-unupe',map:'northrend',areaId:65,region:'northrend',zoneCoords:[47.6,79.1],icon:'boat.png',type:'boat',title:'Puerto Moa’ki',detail:'Barco · Puerto Moa’ki → Unu’pe · Neutral',showInWorldOverview:true},
    {id:'boat-unupe',map:'northrend',areaId:3537,region:'northrend',zoneCoords:[79,54.1],icon:'boat.png',type:'boat',title:'Unu’pe',detail:'Barco · Unu’pe → Puerto Moa’ki · Neutral',showInWorldOverview:true},
  ];
  const northrendFlightMarkers = [
    {id:'flight-northrend-horde-1',map:'northrend',screenCoords:[433,134],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-2',map:'northrend',screenCoords:[649,167],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-3',map:'northrend',screenCoords:[781,169],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-4',map:'northrend',screenCoords:[646,311],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-5',map:'northrend',screenCoords:[530,350],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-6',map:'northrend',screenCoords:[371,345],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-7',map:'northrend',screenCoords:[244,381],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-8',map:'northrend',screenCoords:[346,443],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-9',map:'northrend',screenCoords:[507,421],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-10',map:'northrend',screenCoords:[645,461],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-11',map:'northrend',screenCoords:[210,478],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-12',map:'northrend',screenCoords:[745,455],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-13',map:'northrend',screenCoords:[888,417],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-14',map:'northrend',screenCoords:[879,495],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-15',map:'northrend',screenCoords:[790,529],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-16',map:'northrend',screenCoords:[992,541],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-horde-17',map:'northrend',screenCoords:[890,637],icon:'flight-horde.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Rojo'},
    {id:'flight-northrend-neutral-1',map:'northrend',screenCoords:[548,128],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-2',map:'northrend',screenCoords:[625,129],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-3',map:'northrend',screenCoords:[686,104],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-4',map:'northrend',screenCoords:[337,196],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-5',map:'northrend',screenCoords:[767,203],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-6',map:'northrend',screenCoords:[863,228],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-7',map:'northrend',screenCoords:[573,260],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-8',map:'northrend',screenCoords:[606,274],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-9',map:'northrend',screenCoords:[669,273],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-10',map:'northrend',screenCoords:[575,296],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-11',map:'northrend',screenCoords:[236,310],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-12',map:'northrend',screenCoords:[305,315],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-13',map:'northrend',screenCoords:[685,333],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-14',map:'northrend',screenCoords:[741,336],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-15',map:'northrend',screenCoords:[772,314],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-16',map:'northrend',screenCoords:[831,296],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-17',map:'northrend',screenCoords:[182,437],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-18',map:'northrend',screenCoords:[227,435],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-19',map:'northrend',screenCoords:[348,480],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-20',map:'northrend',screenCoords:[589,431],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-21',map:'northrend',screenCoords:[546,487],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'},
    {id:'flight-northrend-neutral-22',map:'northrend',screenCoords:[787,613],icon:'flight-neutral.png',type:'flight',title:'Maestro de vuelo de Rasganorte',detail:'Punto de vuelo · Grupo Dorado'}
  ];

  const worldMapRoutes = [
    {id:'boat-ruttheran-auberdine',layer:'boat',label:'Barco: Aldea Rut’theran ↔ Auberdine',from:'boat-ruttheran',to:'boat-auberdine-ruttheran'},
    {id:'boat-valaar-auberdine',layer:'boat',label:'Barco: Amarre de Valaar ↔ Auberdine',from:'boat-valaar',to:'boat-auberdine-valaar'},
    {id:'boat-feathermoon-forgotten',layer:'boat',label:'Barco: Fortaleza Plumaluna ↔ Costa Olvidada',from:'boat-feathermoon',to:'boat-forgotten-coast'},
    {id:'boat-theramore-menethil',layer:'boat',label:'Barco: Isla Theramore ↔ Puerto de Menethil',from:'boat-theramore',to:'boat-menethil-theramore'},
    {id:'boat-menethil-valgarde',layer:'boat',label:'Barco: Puerto de Menethil ↔ Valgarde',from:'boat-menethil-valgarde',to:'boat-valgarde'},
    {id:'boat-stormwind-auberdine',layer:'boat',label:'Barco: Puerto de Ventormenta ↔ Auberdine',from:'boat-stormwind-auberdine',to:'boat-auberdine-stormwind'},
    {id:'boat-stormwind-valiance',layer:'boat',label:'Barco: Puerto de Ventormenta ↔ Fortaleza Denuedo',from:'boat-stormwind-valiance',to:'boat-valiance'},
    {id:'boat-moaki-kamagua',layer:'boat',label:'Barco: Puerto Moa’ki ↔ Komawa',from:'boat-moaki-kamagua',to:'boat-kamagua'},
    {id:'boat-moaki-unupe',layer:'boat',label:'Barco: Puerto Moa’ki ↔ Unu’pe',from:'boat-moaki-unupe',to:'boat-unupe'},
    {id:'boat-ratchet-booty-bay',layer:'boat',label:'Barco: Trinquete ↔ Bahía del Botín',from:'boat-ratchet',to:'boat-booty-bay'},
    {id:'zepp-gromgol-orgrimmar',layer:'zepp',label:'Zepelín: Campamento Grom’gol ↔ Orgrimmar',from:'zeppelin-gromgol',to:'zeppelin-orgrimmar-north'},
    {id:'zepp-gromgol-undercity',layer:'zepp',label:'Zepelín: Campamento Grom’gol ↔ Entrañas',from:'zeppelin-gromgol',to:'zeppelin-undercity-main'},
    {id:'zepp-orgrimmar-undercity',layer:'zepp',label:'Zepelín: Orgrimmar ↔ Entrañas',from:'zeppelin-orgrimmar-north',to:'zeppelin-undercity-main'},
    {id:'zepp-undercity-vengeance',layer:'zepp',label:'Zepelín: Entrañas ↔ Campo Venganza',from:'zeppelin-undercity-northrend',to:'zeppelin-vengeance'},
    {id:'zepp-orgrimmar-warsong',layer:'zepp',label:'Zepelín: Orgrimmar ↔ Bastión Grito de Guerra',from:'zeppelin-orgrimmar-south',to:'zeppelin-warsong'},
    {id:'zepp-orgrimmar-thunderbluff',layer:'zepp',label:'Zepelín: Orgrimmar ↔ Cima del Trueno',from:'zeppelin-orgrimmar-south',to:'zeppelin-thunder-bluff'},
    {id:'tram-ironforge-stormwind',layer:'tram',label:'Tranvía Subterráneo: Forjaz ↔ Ventormenta',from:'tram-ironforge',to:'tram-stormwind'}
  ];


  function renderTransportRoutes(projectedPoints) {
    if (!routesLayer) return;
    routesLayer.replaceChildren();
    const visibleRoutes = worldMapRoutes.filter(route =>
      activeLayers.has(route.layer)
      && projectedPoints.has(route.from)
      && projectedPoints.has(route.to)
    );
    if (!visibleRoutes.length) return;

    const svgNs = 'http://www.w3.org/2000/svg';
    visibleRoutes.forEach((route,index) => {
      const from = projectedPoints.get(route.from);
      const to = projectedPoints.get(route.to);
      const dx = to.x - from.x;
      const dy = to.y - from.y;
      const length = Math.hypot(dx,dy) || 1;
      const bend = (index % 2 === 0 ? 1 : -1) * Math.min(34,length * 0.14);
      const controlX = (from.x + to.x) / 2 - (dy / length) * bend;
      const controlY = (from.y + to.y) / 2 + (dx / length) * bend;
      const path = document.createElementNS(svgNs,'path');
      path.setAttribute('class','world-map-route is-' + route.layer);
      path.setAttribute('d','M ' + from.x.toFixed(2) + ' ' + from.y.toFixed(2)
        + ' Q ' + controlX.toFixed(2) + ' ' + controlY.toFixed(2)
        + ' ' + to.x.toFixed(2) + ' ' + to.y.toFixed(2));
      const title = document.createElementNS(svgNs,'title');
      title.textContent = route.label;
      path.appendChild(title);
      routesLayer.appendChild(path);
    });
  }

  // WorldMapArea.dbc is the authoritative bridge between zone IDs, world positions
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

  const zmpRegionMapIds = {
    'eastern-kingdoms':0,
    'kalimdor':1,
    'outland':530,
    'northrend':571
  };

  function decodeZmpUint16Grid(base64) {
    const binary = window.atob(String(base64 || ''));
    const expectedBytes = 128 * 128 * 2;
    if (binary.length !== expectedBytes) {
      throw new Error('La cuadrícula ZMP no contiene 128x128 valores UInt16.');
    }
    const values = new Uint16Array(128 * 128);
    for (let i = 0; i < values.length; i++) {
      values[i] = binary.charCodeAt(i * 2) | (binary.charCodeAt(i * 2 + 1) << 8);
    }
    return values;
  }

  function loadZmpZoneGrids() {
    if (zmpZoneGrids) return Promise.resolve(zmpZoneGrids);
    if (zmpZoneGridPromise) return zmpZoneGridPromise;

    zmpZoneGridPromise = fetch(localAssetUrl(mapDataBase, 'zmp-zones.json'), {credentials:'same-origin'})
      .then(response => {
        if (!response.ok) throw new Error('No se pudo leer zmp-zones.json.');
        return response.json();
      })
      .then(payload => {
        if (!payload || payload.schema !== 1 || payload.width !== 128 || payload.height !== 128 || !payload.regions) {
          throw new Error('El formato de las cuadrículas ZMP no es válido.');
        }
        const regions = {};
        Object.keys(zmpRegionMapIds).forEach(region => {
          regions[region] = decodeZmpUint16Grid(payload.regions[region]);
        });
        zmpZoneGrids = {width:128, height:128, regions};
        return zmpZoneGrids;
      })
      .catch(() => {
        zmpZoneGridPromise = null;
        return null;
      });

    return zmpZoneGridPromise;
  }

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

  function mapPointForRegion(region, anchor, localContinent = false) {
    if (!anchor) return null;
    let x = Number(anchor.x) / 100 * MAP_WIDTH;
    let y = Number(anchor.y) / 100 * MAP_HEIGHT;
    if (!localContinent && isCombinedWorldOverview()) {
      if(region==='outland'){
        x=OUTLAND_WORLD_RECT.left+Number(anchor.x)/100*OUTLAND_WORLD_WIDTH;
        y=OUTLAND_WORLD_RECT.top+Number(anchor.y)/100*OUTLAND_WORLD_HEIGHT;
      }else{
        const bounds=regionTargetBounds(region);
        if(bounds){
          x=(bounds.left+Number(anchor.x)/100*bounds.width)*MAP_WIDTH;
          y=(bounds.top+Number(anchor.y)/100*bounds.height)*MAP_HEIGHT;
        }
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
    if (activeMap === 'azeroth') return ['kalimdor','eastern-kingdoms','northrend','outland'];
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

  function playerMatchesCurrentView(player) {
    if (currentView.level === 'world') {
      const playerLayer = getMapKey(player);
      const belongsToOverview = playerLayer === activeMap
        || (activeMap === 'azeroth' && ['northrend','outland'].includes(playerLayer));
      return belongsToOverview && recordMatchesCurrentMap(player);
    }
    return recordMatchesCurrentMap(player);
  }

  const overviewContinentShapes=[
    {key:'kalimdor',label:'Kalimdor',shortLabel:'KALIMDOR',x:23.5,y:58.5,width:30,height:67,points:[[35,0],[68,2],[84,10],[91,22],[84,35],[91,48],[83,63],[88,77],[72,90],[56,100],[35,95],[17,98],[5,86],[0,65],[8,43],[6,23],[20,7]]},
    {key:'eastern-kingdoms',label:'Reinos del Este',shortLabel:'REINOS DEL ESTE',x:82.5,y:57,width:27,height:72,points:[[36,0],[65,4],[83,17],[96,32],[88,49],[96,64],[84,80],[76,95],[48,100],[24,93],[5,76],[0,55],[12,34],[18,16]]},
    {key:'northrend',label:'Rasganorte',shortLabel:'RASGANORTE',x:51.5,y:20.8,width:33,height:36,points:[[12,22],[28,4],[49,0],[69,7],[87,20],[100,41],[90,67],[76,88],[55,100],[36,92],[14,78],[0,56]]},
    {key:'outland',label:'Terrallende',shortLabel:'TERRALLENDE',
      x:(OUTLAND_WORLD_RECT.left+OUTLAND_WORLD_WIDTH/2)/MAP_WIDTH*100,
      y:(OUTLAND_WORLD_RECT.top+OUTLAND_WORLD_HEIGHT/2)/MAP_HEIGHT*100,
      width:OUTLAND_WORLD_WIDTH/MAP_WIDTH*100,height:OUTLAND_WORLD_HEIGHT/MAP_HEIGHT*100,
      points:[[0,0],[100,0],[100,100],[0,100]]}
  ];
  function regionTargetBounds(region){
    const bounds={kalimdor:{left:0.085,top:0.24,width:0.31,height:0.68},'eastern-kingdoms':{left:0.68,top:0.13,width:0.29,height:0.80},northrend:{left:0.355,top:0.025,width:0.32,height:0.36}};
    return bounds[region]||null;
  }
  function getOverviewRegionBounds(region){
    if(region==='outland')return{left:OUTLAND_WORLD_RECT.left,top:OUTLAND_WORLD_RECT.top,width:OUTLAND_WORLD_WIDTH,height:OUTLAND_WORLD_HEIGHT};
    const bounds=regionTargetBounds(region);
    return bounds?{left:bounds.left*MAP_WIDTH,top:bounds.top*MAP_HEIGHT,width:bounds.width*MAP_WIDTH,height:bounds.height*MAP_HEIGHT}:null;
  }
  function pointInPolygon(x,y,points){
    let inside=false;
    for(let i=0,j=points.length-1;i<points.length;j=i++){const a=points[i],b=points[j];if((a[1]>y)!==(b[1]>y)&&x<(b[0]-a[0])*(y-a[1])/(b[1]-a[1])+a[0])inside=!inside;}
    return inside;
  }

  // One shared transform for every feature positioned relative to a zone anchor.
  // Standalone continent maps keep a scale of 1; only the combined Azeroth
  // overview compresses each continent into its own rectangle.
  function regionOverviewScale(region) {
    if(isCombinedWorldOverview()&&region==='outland')return{x:OUTLAND_WORLD_WIDTH/MAP_WIDTH,y:OUTLAND_WORLD_HEIGHT/MAP_HEIGHT};
    const bounds=isCombinedWorldOverview()?regionTargetBounds(region):null;
    return{x:bounds?.width??1,y:bounds?.height??1};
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

    // The combined Azeroth overview scales each continent into a smaller
    // rectangle. Apply that same scale to local offsets; otherwise docks and
    // zeppelin towers are displaced several times farther from their zone anchors.
    const overviewScale = regionOverviewScale(region);
    const areaWidth = Math.abs(right-left)/spanY*MAP_WIDTH*widthFactor*overviewScale.x;
    const areaHeight = Math.abs(bottom-top)/spanX*MAP_HEIGHT*heightFactor*overviewScale.y;
    point.x += (localX-.5)*areaWidth;
    point.y += (localY-.5)*areaHeight;
    return point;
  }


  function areaImageScale(area,region) {
    const isDraeneiStart = Number(area.map_id) === 530
      && [3524,3525,3557].includes(Number(area.area_id))
      && Number(area.display_map_id) === 1;
    const isBloodElfStart = Number(area.map_id) === 530
      && [3430,3433,3487,4080].includes(Number(area.area_id))
      && Number(area.display_map_id) === 0;
    if (isDraeneiStart) return {x:0.56,y:1.05};
    if (isBloodElfStart) return {x:0.60,y:1.0};
    return ({
      'kalimdor':{x:0.52,y:0.88},
      'eastern-kingdoms':{x:0.29,y:0.90},
      'outland':{x:0.82,y:0.86},
      'northrend':{x:0.88,y:0.90}
    })[region] || {x:1,y:1};
  }

  function getZoneBoundsOnContinent(area,region,anchor) {
    if (!area || !anchor) return null;
    const anchorPoint = mapPointForRegion(region,anchor,true);
    const bounds = getRegionCoordinateBounds(region);
    if (!anchorPoint || !bounds) return null;
    const left = Number(area.loc_left), right = Number(area.loc_right);
    const top = Number(area.loc_top), bottom = Number(area.loc_bottom);
    const spanY = bounds.maxWorldY-bounds.minWorldY;
    const spanX = bounds.maxWorldX-bounds.minWorldX;
    if (![left,right,top,bottom,spanY,spanX].every(Number.isFinite)
        || left === right || top === bottom || spanY <= 0 || spanX <= 0) return null;
    const scale = areaImageScale(area,region);
    const width = Math.abs(right-left)/spanY*MAP_WIDTH*scale.x;
    const height = Math.abs(bottom-top)/spanX*MAP_HEIGHT*scale.y;
    if (![width,height].every(Number.isFinite) || width <= 0 || height <= 0) return null;
    return {
      x:anchorPoint.x-width/2,
      y:anchorPoint.y-height/2,
      width,
      height
    };
  }

  function getCursorZoneCoordinates(point,area,region) {
    if (!point || !area || !region) return null;
    const anchor = areaAnchor(area,region);
    const anchorPoint = mapPointForRegion(region,anchor);
    const bounds = getRegionCoordinateBounds(region);
    if (!anchorPoint || !bounds) return null;
    const left = Number(area.loc_left),right = Number(area.loc_right);
    const top = Number(area.loc_top),bottom = Number(area.loc_bottom);
    const spanY = bounds.maxWorldY-bounds.minWorldY;
    const spanX = bounds.maxWorldX-bounds.minWorldX;
    if (![left,right,top,bottom,spanY,spanX].every(Number.isFinite)
        || left === right || top === bottom || spanY <= 0 || spanX <= 0) return null;
    const scale = areaImageScale(area,region);
    const overviewScale = regionOverviewScale(region);
    const areaWidth = Math.abs(right-left)/spanY*MAP_WIDTH*scale.x*overviewScale.x;
    const areaHeight = Math.abs(bottom-top)/spanX*MAP_HEIGHT*scale.y*overviewScale.y;
    if (areaWidth <= 0 || areaHeight <= 0) return null;
    const x = 0.5 + (point.x-anchorPoint.x)/areaWidth;
    const y = 0.5 + (point.y-anchorPoint.y)/areaHeight;
    if (x < -0.02 || x > 1.02 || y < -0.02 || y > 1.02) return null;
    return {x:Math.max(0,Math.min(100,x*100)),y:Math.max(0,Math.min(100,y*100))};
  }

  let cursorCoordinateFrame = 0;
  let pendingCursorCoordinate = null;

  function queueCursorCoordinates(event) {
    if (!cursorValue || !mapContent) return;
    pendingCursorCoordinate = {
      clientX:event.clientX,
      clientY:event.clientY,
      target:event.target
    };
    if (cursorCoordinateFrame) return;
    cursorCoordinateFrame = window.requestAnimationFrame(() => {
      cursorCoordinateFrame = 0;
      const pending = pendingCursorCoordinate;
      pendingCursorCoordinate = null;
      if (!pending) return;
      const rect = mapContent.getBoundingClientRect();
      if (!rect.width || !rect.height
          || pending.clientX < rect.left || pending.clientX > rect.right
          || pending.clientY < rect.top || pending.clientY > rect.bottom) {
        cursorValue.textContent = 'X: — · Y: —';
        return;
      }
      const point = {
        x:(pending.clientX-rect.left)/rect.width*getMapCanvasWidth(),
        y:(pending.clientY-rect.top)/rect.height*MAP_HEIGHT
      };
      let result = null;
      let context = 'Mapa';
      if (currentView.level === 'zone') {
        result = {x:point.x/MAP_WIDTH*100,y:point.y/MAP_HEIGHT*100};
        context = currentView.zone?.label || 'Zona';
      } else {
        const region = currentView.level === 'continent'
          ? currentView.continent
          : (['outland','northrend'].includes(activeMap) ? activeMap : '');
        const shape = pending.target?.closest?.('.world-map-zone-shape');
        if (region && shape?.dataset.zoneSlug) {
          const area = getAreaForZoneSlug(shape.dataset.zoneSlug,region);
          result = getCursorZoneCoordinates(point,area,region);
          context = resolveZoneHoverLabel(region, shape.dataset.zoneSlug, area, shape.dataset.label);
        }
      }
      if (!result) result = {x:point.x/MAP_WIDTH*100,y:point.y/MAP_HEIGHT*100};
      const value = context + ' · X: ' + result.x.toFixed(2) + ' · Y: ' + result.y.toFixed(2);
      if (cursorValue.textContent !== value) cursorValue.textContent = value;
    });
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
      // The Azeroth overview also contains Northrend. Its coordinates belong to
      // the standalone Northrend map, so project them through the Northrend zone
      // anchors into the Northrend area of the combined artwork.
      if (activeMap === 'azeroth' && area && ['northrend','outland'].includes(areaRegion(area))) {
        return areaPositionInContinent(area,normalized,areaRegion(area));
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

  // Static travel markers use world coordinates mapped through the smallest
  // containing WorldMapArea rectangle for their zone.
  function projectMapFeature(x,y,mapId,record={}) {
    if (currentView.level==='zone') {
      return projectForCurrentView(x,y,mapId,record);
    }
    const worldX=Number(record.position_x??x);
    const worldY=Number(record.position_y??y);
    const numericMapId=Number(mapId);
    if (![worldX,worldY,numericMapId].every(Number.isFinite)) return null;

    // Use the smallest known WorldMapArea rectangle that actually contains
    // the feature position. This same local-zone projection is used on the combined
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
        ? ['kalimdor','eastern-kingdoms','northrend','outland'].includes(region)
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
    button.style.left = (x / getMapCanvasWidth() * 100) + '%';
    button.style.top = (y / MAP_HEIGHT * 100) + '%';
    button.setAttribute('aria-label',label);
    button.addEventListener('pointerenter',event=>showMapTooltip(label,event,button));
    button.addEventListener('pointermove',moveMapTooltip);
    button.addEventListener('pointerleave',hideMapTooltip);
    button.addEventListener('focus',()=>showMapTooltip(label,null,button));
    button.addEventListener('blur',hideMapTooltip);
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

  function resolveZoneHoverLabel(region, slug, area, fallbackLabel='') {
    const continent = continentData[region];
    const knownZone = continent
      ? continent.zones.concat(continent.cities).find(item => item.slug === slug)
      : null;
    if (knownZone && knownZone.label) return knownZone.label;

    const areaId = Number(area?.area_id || 0);
    const dbcArea = areaId
      ? mapAreas.find(item => Number(item.area_id) === areaId
        && areaRegion(item) === region && item.name)
      : null;
    if (dbcArea?.name) return dbcArea.name;

    if (fallbackLabel && !/^\d+$/.test(String(fallbackLabel).trim())) return fallbackLabel;
    const slugLabel = String(slug || '').replace(/-/g, ' ').trim();
    return slugLabel ? slugLabel.replace(/\b\w/g, letter => letter.toLocaleUpperCase()) : (continent?.label || 'Zona');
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
    const regions = currentView.level === 'continent'
      ? [currentView.continent]
      : (currentView.level === 'world' && activeMap === 'azeroth'
        ? getActiveRegionKeys()
        : (currentView.level === 'world' && ['outland','northrend'].includes(activeMap) ? [activeMap] : []));
    if (!regions.length || !activeLayers.has('cities')) return 0;

    let visibleCapitals = 0;
    regions.forEach(region => {
      const continent = continentData[region];
      if (!continent) return;
      continent.cities.forEach(city => {
        const area = getAreaForZoneSlug(city.slug,region);
        const point = area ? projectAreaCenter(area) : mapPointForRegion(region,city);
        if (!point || point.x < 0 || point.x > getMapCanvasWidth() || point.y < 0 || point.y > MAP_HEIGHT) return;
        makeMarker([],point.x,point.y,'capital.svg',city.label,
          () => openZone(region,city),'is-capital');
        visibleCapitals++;
      });
    });
    return visibleCapitals;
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

  function refreshLayerCounts() {
    const continentKey = getHotspotContinentKey();
    const currentPlayers = filteredPlayers.filter(playerMatchesCurrentView);
    const counts = {
      players: currentPlayers.length,
      zepp: worldMapMarkers.filter(marker => marker.type === 'zepp' && marker.map === (continentKey || activeMap)).length,
      tram: worldMapMarkers.filter(marker => marker.type === 'tram' && marker.map === (continentKey || activeMap)).length,
      boat: worldMapMarkers.filter(marker => marker.type === 'boat'
        && (marker.map === (continentKey || activeMap)
          || (!continentKey && activeMap === 'azeroth' && marker.showInWorldOverview === true))).length,
      flight: (currentView.level === 'continent' && currentView.continent === 'northrend'
        && activeLayers.has('flight')) ? northrendFlightMarkers.length : 0,
      zones: continentData[continentKey]?.zones.length || 0,
      cities: continentData[continentKey]?.cities.length || 0
    };
    root.querySelectorAll('[data-map-layer-count]').forEach(node => {
      node.textContent = String(counts[node.dataset.mapLayerCount] ?? 0);
    });
  }

  function setActiveLayers(layers) {
    activeLayers.clear();layers.forEach(layer=>activeLayers.add(layer));
    layerInputs.forEach(input=>{input.checked=activeLayers.has(input.dataset.mapLayer);});
    try{localStorage.setItem(layerPreferenceKey,JSON.stringify([...activeLayers]));}catch(_){};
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
      markersLayer.querySelectorAll(
        '.world-map-marker.is-group, .world-map-marker.is-alliance, .world-map-marker.is-horde'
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
      const point = projectForCurrentView(player.position_x,player.position_y,mapId,player);
      if (!point || !Number.isFinite(point.x) || !Number.isFinite(point.y)
          || point.x < 0 || point.x > getMapCanvasWidth() || point.y < 0 || point.y > MAP_HEIGHT) {
        noPosition.push(player);
        return;
      }
      let group = null;
      for (const candidate of groups.values()) {
        if (candidate.mapId === mapId && Math.hypot(candidate.x-point.x,candidate.y-point.y) < 3) {
          group = candidate;
          break;
        }
      }
      if (!group) {
        group = {mapId,x:point.x,y:point.y,players:[]};
        groups.set(mapId + ':' + groups.size,group);
      }
      group.players.push(player);
    });

    let visiblePlayerMarkers = 0;
    if (activeLayers.has('players')) {
      groups.forEach(group => {
        if (group.players.length > 1) {
          makeMarker(group,group.x,group.y,'group-icon.gif',
            group.players.length + ' personajes\\n' + group.players.map(playerTooltip).join('\\n'),
            () => showSelection(group.players.length + ' jugadores en este punto',
              'Personajes agrupados en la misma posición.',group.players),'is-group');
        } else {
          const player = group.players[0];
          makeMarker(group,group.x,group.y,factionIcon(player.faction),playerTooltip(player),
            () => showSelection(player.name,playerTooltip(player).replace(player.name + ' · ',''),[player]),
            player.faction === 'horde' ? 'is-horde' : 'is-alliance');
        }
        visiblePlayerMarkers++;
      });
    }

    // Characters inside instances remain visible as character markers only.
    // Only connected-character markers are rendered at these instance positions.
    let visibleInstancePlayerMarkers = 0;
    const currentMapKey = (currentView.level === 'continent' || currentView.level === 'zone')
      ? currentView.continent
      : activeMap;
    const defaultLayerIndex = currentMapKey === 'outland' ? 1 : currentMapKey === 'northrend' ? 2 : 0;
    const instanceLayerIndices = currentView.level === 'world' && activeMap === 'azeroth'
      ? [0,1,2]
      : [defaultLayerIndex];
    const instanceGroupsByLayer = new Map(instanceLayerIndices.map(index => [index,new Map()]));
    noPosition.forEach(player => {
      const id = Number(player.map_id);
      const groupsForLayer = instanceGroupsByLayer.get(instanceLayer(id));
      if (!groupsForLayer) return;
      if (!groupsForLayer.has(id)) groupsForLayer.set(id,[]);
      groupsForLayer.get(id).push(player);
    });
    if (activeLayers.has('players') && !zoneLevel) {
      instanceLayerIndices.forEach(layerIndex => {
        const instanceGroups = instanceGroupsByLayer.get(layerIndex);
        instanceGroups.forEach((entries,id) => {
          const oldX = instanceX[layerIndex]?.[id];
          const oldY = instanceY[layerIndex]?.[id];
          if (typeof oldX !== 'number' || typeof oldY !== 'number' || (oldX === 0 && oldY === 0)) return;
          const area = nearestAreaForLegacyPoint(layerIndex,oldX,oldY);
          const region = areaRegion(area);
          if (!area || !region || !getActiveRegionKeys().includes(region)) return;
          const point = currentView.level === 'world' && activeMap === 'azeroth'
            ? mapPointForRegion(region,areaAnchor(area,region))
            : currentView.level === 'world'
              ? {x:oldX*(MAP_WIDTH/966),y:oldY*(MAP_HEIGHT/732)}
              : mapPointForRegion(region,areaAnchor(area,region));
          if (!point || point.x < 0 || point.x > getMapCanvasWidth() || point.y < 0 || point.y > MAP_HEIGHT) return;
          if (entries.length > 1) {
            makeMarker(entries,point.x,point.y,'group-icon.gif',
              entries.length + ' personajes\\n' + entries.map(playerTooltip).join('\\n'),
              () => showSelection(entries.length + ' jugadores en instancia',
                'Personajes conectados en esta instancia.',entries),'is-group is-instance-player');
          } else {
            const player = entries[0];
            makeMarker(entries,point.x,point.y,factionIcon(player.faction),playerTooltip(player),
              () => showSelection(player.name,playerTooltip(player).replace(player.name + ' · ',''),[player]),
              (player.faction === 'horde' ? 'is-horde' : 'is-alliance') + ' is-instance-player');
          }
          visibleInstancePlayerMarkers++;
        });
      });
    }

    if (!liveOnly) {
      const mapMarkerKey = (currentView.level === 'continent' || currentView.level === 'zone')
        ? currentView.continent
        : activeMap;
      const visibleWorldMarkers = worldMapMarkers.filter(marker => (marker.map === mapMarkerKey
        || (currentView.level === 'world' && activeMap === 'azeroth'
          && marker.type !== 'flight' && (marker.map === 'northrend' || marker.map === 'outland' || marker.showInWorldOverview === true)))
        && marker.type !== 'flight' && activeLayers.has(marker.type) && markerMatchesMapFilters(marker));
      if (activeLayers.has('flight') && currentView.level === 'continent' && currentView.continent === 'northrend') {
        northrendFlightMarkers.forEach(marker => {
          const [sourceX,sourceY] = marker.screenCoords;
          const x = (0.0891 * sourceX - 1.94) * MAP_WIDTH / 100;
          const y = (0.1337 * sourceY + 0.9) * MAP_HEIGHT / 100;
          makeMarker([],x,y,marker.icon,marker.title + '\\n' + marker.detail,
            () => showSelection(marker.title,marker.detail,[]), 'is-world-marker is-flight');
        });
      }
      const projectedTransportPoints = new Map();
      let visibleTransportMarkers = 0;
      visibleWorldMarkers.forEach(marker => {
        const area = mapAreas.find(item => Number(item.area_id) === Number(marker.areaId)
          && (!marker.region || areaRegion(item) === marker.region));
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
        const featureRecord = {
          map_id:Number(area.map_id),zone_id:Number(area.area_id),
          position_x:centerX,position_y:centerY,x:centerX,y:centerY
        };
        const point = projectMapFeature(centerX,centerY,Number(area.map_id),featureRecord);
        if (!point) return;
        if (marker.id) projectedTransportPoints.set(marker.id,point);
        makeMarker([],point.x,point.y,marker.icon,marker.title + '\\n' + marker.detail,
          () => showSelection(marker.title,marker.detail,[]),
          'is-world-marker is-' + marker.type);
        visibleTransportMarkers++;
      });
      renderTransportRoutes(projectedTransportPoints);
      const visibleCapitals = renderZoneAndCityButtons();
      lastStaticVisibleMarkerCount = visibleTransportMarkers + visibleCapitals;
    }

    const visibleTotal = visiblePlayerMarkers + visibleInstancePlayerMarkers + lastStaticVisibleMarkerCount;
    if (visibleCount) visibleCount.textContent = visibleTotal + ' elementos visibles';
    if (!visibleTotal) {
      showSelection('No hay elementos visibles',
        'Activa alguna de las capas disponibles o cambia los filtros del mapa.',[]);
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
    const canvasWidth=getMapCanvasWidth();
    const availableWidth = Math.max(240, viewport?.clientWidth || canvasWidth);
    const availableHeight = Math.max(240, viewport?.clientHeight || Math.min(560, MAP_HEIGHT));
    // Los minimapas conservan su escala nativa: nunca se agrandan artificialmente.
    const calculated = Math.min(availableWidth / canvasWidth, availableHeight / baseHeight);
    const maximumScale = currentView.level === 'zone' ? 1 : 2.8;
    return Math.max(0.1, Math.min(maximumScale, calculated));
  }

  function getViewportCenterMapPoint(){
    const canvasWidth=getMapCanvasWidth();
    if(!viewport)return{x:canvasWidth/2,y:MAP_HEIGHT/2};
    const ox=zoom<=fitZoom+0.001?Math.max(0,(viewport.clientWidth-canvasWidth*zoom)/2):0;
    const oy=zoom<=fitZoom+0.001?Math.max(0,(viewport.clientHeight-baseHeight*zoom)/2):0;
    return{x:Math.max(0,Math.min(canvasWidth,(viewport.scrollLeft+viewport.clientWidth/2-ox)/zoom)),
      y:Math.max(0,Math.min(baseHeight,(viewport.scrollTop+viewport.clientHeight/2-oy)/zoom))};
  }
  function getRegionAtOverviewPoint(point){
    if(!point)return'';
    const x=point.x/MAP_WIDTH*100,y=point.y/MAP_HEIGHT*100;
    for(const shape of overviewContinentShapes){
      const left=shape.x-shape.width/2,top=shape.y-shape.height/2,lx=(x-left)/shape.width*100,ly=(y-top)/shape.height*100;
      if(lx>=0&&lx<=100&&ly>=0&&ly<=100&&pointInPolygon(lx,ly,shape.points))return shape.key;
    }
    return'';
  }
  function getZoneAtMapPoint(region,point){
    if(!zmpZoneGrids||!point||!continentData[region])return null;
    const grid=zmpZoneGrids.regions[region],size=zmpZoneGrids.width,mapId=zmpRegionMapIds[region];
    const continentArea=mapAreas.find(area=>Number(area.map_id)===mapId&&Number(area.area_id)===0);
    if(!grid||!continentArea||!size)return null;
    const left=Number(continentArea.loc_left),right=Number(continentArea.loc_right),top=Number(continentArea.loc_top),bottom=Number(continentArea.loc_bottom);
    const hs=left-right,vs=top-bottom;
    if(![left,right,top,bottom,hs,vs].every(Number.isFinite)||hs<=0||vs<=0)return null;
    const cell=1600/3,col=Math.floor(2*(32-(left-point.x/MAP_WIDTH*hs)/cell)),row=Math.floor(2*(32-(top-point.y/MAP_HEIGHT*vs)/cell));
    if(row<0||row>=size||col<0||col>=size)return null;
    const areaId=Number(grid[row*size+col]||0);if(!areaId)return null;
    const item=continentData[region].zones.concat(continentData[region].cities).find(candidate=>candidate.slug!=='dalaran'&&Number(getAreaForZoneSlug(candidate.slug,region)?.area_id)===areaId);
    if(!item)return null;const area=getAreaForZoneSlug(item.slug,region);return area?{item,area,row,column:col}:null;
  }
  let automaticLevelFrame=0;
  let automaticLevelTimer=0;
  let pendingAutomaticLevelPoint=null;
  function scheduleAutomaticLevelTransition(mapPoint=null){
    // Use the point under the wheel/pinch/click, not the unrelated viewport center.
    if(mapPoint&&Number.isFinite(Number(mapPoint.x))&&Number.isFinite(Number(mapPoint.y))){
      pendingAutomaticLevelPoint={x:Number(mapPoint.x),y:Number(mapPoint.y)};
    }else if(!pendingAutomaticLevelPoint){
      pendingAutomaticLevelPoint=getViewportCenterMapPoint();
    }
    if(automaticLevelTimer)window.clearTimeout(automaticLevelTimer);
    if(automaticLevelFrame)cancelAnimationFrame(automaticLevelFrame);
    automaticLevelTimer=window.setTimeout(()=>{
      automaticLevelTimer=0;
      automaticLevelFrame=requestAnimationFrame(()=>{
        automaticLevelFrame=0;
      const point=pendingAutomaticLevelPoint||getViewportCenterMapPoint();
      pendingAutomaticLevelPoint=null;
      const ratio=zoom/Math.max(fitZoom,0.1);
      if((currentView.level==='zone'&&ratio<=0.72)||(currentView.level==='continent'&&ratio<=0.66)){if(viewHistory.length)goBack();return;}
      if(isCombinedWorldOverview()){
        const region=getRegionAtOverviewPoint(point),bounds=region&&getOverviewRegionBounds(region);
        if(region&&bounds){
          const coverage=Math.max(bounds.width*zoom/Math.max(1,viewport.clientWidth),bounds.height*zoom/Math.max(1,viewport.clientHeight));
          if(coverage>=0.85){
            preloadMapImage('continents/'+region+'.webp');
            const x=Math.max(0,Math.min(1,(point.x-bounds.left)/bounds.width));
            const y=Math.max(0,Math.min(1,(point.y-bounds.top)/bounds.height));
            const localScale=Math.sqrt((bounds.width/MAP_WIDTH)*(bounds.height/MAP_HEIGHT));
            openContinent(region,{x:x*MAP_WIDTH,y:y*MAP_HEIGHT,zoom:zoom*localScale});
          }
        }
        return;
      }
      const region=currentView.level==='continent'?currentView.continent:(currentView.level==='world'&&['outland','northrend'].includes(activeMap)?activeMap:'');
      if(!region||(currentView.level!=='continent'&&currentView.level!=='world'))return;
      if(!zmpZoneGrids){loadZmpZoneGrids().then(data=>{if(data)scheduleAutomaticLevelTransition(point);});return;}
      const hit=getZoneAtMapPoint(region,point);if(!hit)return;
      const shape=hotspotsLayer?.querySelector('.world-map-zone-shape[data-zone-slug="'+hit.item.slug+'"]'),path=shape?.querySelector('.world-map-zone-fill');
      let bounds=null;try{const box=path?.getBBox();if(box&&box.width>0&&box.height>0)bounds={x:box.x,y:box.y,width:box.width,height:box.height};}catch(_){}
      if(!bounds)bounds=getZoneBoundsOnContinent(hit.area,region,hit.item);if(!bounds)return;
      const coverage=Math.max(bounds.width*zoom/Math.max(1,viewport.clientWidth),bounds.height*zoom/Math.max(1,viewport.clientHeight));
      if(coverage>=0.28)preloadMapImage(hit.item.imagePath||('areas/'+region+'/'+(hit.item.city?'cities/':'')+hit.item.slug+'.webp'));
      if(coverage<0.48)return;
      const lx=Math.max(0,Math.min(1,(point.x-bounds.x)/bounds.width)),ly=Math.max(0,Math.min(1,(point.y-bounds.y)/bounds.height));
      const scale=Math.sqrt((bounds.width/MAP_WIDTH)*(bounds.height/MAP_HEIGHT));
      openZone(region,hit.item,bounds,{x:lx*MAP_WIDTH,y:ly*MAP_HEIGHT,zoom:zoom*scale});

      });
    },130);
  }
  function syncMapOverlayScale(){
    const inverseScale=String(1/Math.max(zoom,0.1));
    if(markersLayer&&markersLayer.style.getPropertyValue('--map-marker-inverse-scale')!==inverseScale){
      markersLayer.style.setProperty('--map-marker-inverse-scale',inverseScale);
    }
    const label=hotspotsLayer?.querySelector(
      '.world-map-zone-shape:hover .world-map-zone-hover-label, .world-map-zone-shape:focus-visible .world-map-zone-hover-label'
    );
    if(!label)return;
    const x=Number(label.dataset.centerX),y=Number(label.dataset.centerY);
    if(!Number.isFinite(x)||!Number.isFinite(y))return;
    const inv=1/Math.max(zoom,0.1);
    const transform='translate('+x+' '+y+') scale('+inv+') translate('+(-x)+' '+(-y)+')';
    if(label.getAttribute('transform')!==transform)label.setAttribute('transform',transform);
  }
  function setZoom(next, focalX=null, focalY=null, allowAutomaticLevelTransition=false) {
    const previousZoom = zoom;
    const canvasWidth=getMapCanvasWidth();
    const viewportRect = viewport.getBoundingClientRect();
    const focusLocalX = (Number.isFinite(focalX) ? focalX : viewportRect.left + viewport.clientWidth / 2) - viewportRect.left;
    const focusLocalY = (Number.isFinite(focalY) ? focalY : viewportRect.top + viewport.clientHeight / 2) - viewportRect.top;
    const wasZoomed = previousZoom > fitZoom + 0.001;
    const oldOriginX = wasZoomed ? 0 : Math.max(0,(viewport.clientWidth-canvasWidth*previousZoom)/2);
    const oldOriginY = wasZoomed ? 0 : Math.max(0,(viewport.clientHeight-baseHeight*previousZoom)/2);
    const imagePointX = previousZoom > 0 ? (focusLocalX + viewport.scrollLeft - oldOriginX) / previousZoom : canvasWidth/2;
    const imagePointY = previousZoom > 0 ? (focusLocalY + viewport.scrollTop - oldOriginY) / previousZoom : baseHeight/2;

    zoom = Math.min(8,Math.max(fitZoom*0.28,next));
    if (Math.abs(zoom - previousZoom) > 0.001) playMapSound('map-zoom');
    const isZoomed = zoom > fitZoom + 0.001;
    viewport.classList.toggle('is-map-zoomed',isZoomed);

    // Maintain a correctly sized scroll area for the current zoom. Only the
    // map plane is transformed; the inner images, SVGs and markers stay laid out once.
    if(stage){
      stage.style.width=(canvasWidth*zoom)+'px';
      stage.style.height=(baseHeight*zoom)+'px';
      stage.style.transform='';
    }
    if (mapContent) {
      mapContent.style.width=canvasWidth+'px';
      mapContent.style.height=baseHeight+'px';
      mapContent.style.transform = 'translate3d(0,0,0) scale(' + zoom + ')';
    }

    if (isZoomed) {
      viewport.scrollLeft = Math.max(0,imagePointX*zoom-focusLocalX);
      viewport.scrollTop = Math.max(0,imagePointY*zoom-focusLocalY);
    } else {
      viewport.scrollLeft = 0;
      viewport.scrollTop = 0;
    }
    if (zoomLabel) zoomLabel.textContent = Math.round(zoom * 100) + '%';
    syncMapOverlayScale();
    if(allowAutomaticLevelTransition&&Math.abs(zoom-previousZoom)>0.001){
      const automaticPoint={
        x:Math.max(0,Math.min(canvasWidth,imagePointX)),
        y:Math.max(0,Math.min(MAP_HEIGHT,imagePointY))
      };
      scheduleAutomaticLevelTransition(automaticPoint);
    }
  }

  function syncMapStageSize() {
    const canvasWidth=getMapCanvasWidth();
    const width=Math.max(1,canvasWidth*Math.max(fitZoom,0.01));
    const height=Math.max(1,baseHeight*Math.max(fitZoom,0.01));
    if(stage){stage.style.width=width+'px';stage.style.height=height+'px';stage.style.transform='';}
    if(mapContent){
      mapContent.style.width=canvasWidth+'px';
      mapContent.style.height=baseHeight+'px';
      mapContent.style.transform='translate3d(0,0,0) scale('+fitZoom+')';
    }
    routesLayer?.setAttribute('viewBox','0 0 '+canvasWidth+' '+baseHeight);
  }

  function fitMapToViewport() {
    fitZoom = calculateFitZoom();
    syncMapStageSize();
    setZoom(fitZoom);
    viewport?.scrollTo({left:0,top:0,behavior:'auto'});
  }

  // Start every map selection from a clean native plane. The selected image
  // will be fitted again as soon as its own load event provides its dimensions.
  function resetMapViewport() {
    zoom = 1;
    fitZoom = 1;
    baseWidth = MAP_WIDTH;
    baseHeight = MAP_HEIGHT;
    viewport?.classList.remove('is-map-zoomed');
    const canvasWidth=getMapCanvasWidth();
    if (stage) {
      stage.style.width = canvasWidth + 'px';
      stage.style.height = MAP_HEIGHT + 'px';
      stage.style.transform = '';
    }
    if (mapContent) {
      mapContent.style.width = canvasWidth + 'px';
      mapContent.style.height = MAP_HEIGHT + 'px';
      mapContent.style.transform = 'translate3d(0,0,0) scale(1)';
    }
    routesLayer?.setAttribute('viewBox','0 0 '+canvasWidth+' '+MAP_HEIGHT);
    viewport?.scrollTo({left:0,top:0,behavior:'auto'});
    if (zoomLabel) zoomLabel.textContent = '100%';
  }

  function zoomToZoneBounds(bounds) {
    if (!bounds || !viewport || !Number.isFinite(bounds.x) || !Number.isFinite(bounds.y)
        || !Number.isFinite(bounds.width) || !Number.isFinite(bounds.height)
        || bounds.width <= 0 || bounds.height <= 0) return;

    const padding = 1.18;
    const target = Math.min(
      8,
      Math.max(fitZoom, Math.min(
        viewport.clientWidth / (bounds.width * padding),
        viewport.clientHeight / (bounds.height * padding)
      ))
    );
    // Primero se aplica la escala y después se desplaza el lienzo para que
    // el centro de los límites de la zona quede en el centro visible del viewport.
    // No se ancla al punto que estaba bajo el cursor ni se omiten los márgenes
    // que aparecen cuando la imagen ajustada queda centrada en el viewport.
    setZoom(target);
    viewport.scrollLeft = Math.max(0,
      (bounds.x + bounds.width / 2) * zoom - viewport.clientWidth / 2
    );
    viewport.scrollTop = Math.max(0,
      (bounds.y + bounds.height / 2) * zoom - viewport.clientHeight / 2
    );
  }

  const preloadedMapImages=new Map();
  function preloadMapImage(src){
    if(!src)return;const url=localAssetUrl(imageBase,src);if(preloadedMapImages.has(url))return;
    const pre=new Image();preloadedMapImages.set(url,pre);pre.decoding='async';
    pre.onload=()=>{if(pre.decode)pre.decode().catch(()=>{});};pre.onerror=()=>preloadedMapImages.delete(url);pre.src=url;
  }
  let mapImageRequest=0,mapTransitionGhost=null;
  function setMapImage(src,label,zoneBounds=null,fallbackSrc=null,applyBoundsToImage=false,camera=null){
    const request=++mapImageRequest;let sizeSynced=false;
    const nextUrl=localAssetUrl(imageBase,src),currentUrl=image.getAttribute('src')||'';let ghost=null;
    if(currentUrl&&currentUrl!==nextUrl&&image.complete&&image.naturalWidth>0&&mapContent){
      if(mapTransitionGhost?.parentNode)mapTransitionGhost.remove();
      ghost=image.cloneNode(false);ghost.removeAttribute('data-map-image');ghost.setAttribute('aria-hidden','true');
      ghost.classList.add('world-map-transition-ghost');ghost.style.opacity='1';mapContent.insertBefore(ghost,image);mapTransitionGhost=ghost;
    }
    const syncSize = () => {
      if (request !== mapImageRequest || sizeSynced) return;
      sizeSynced = true;
      if (image.naturalWidth > 0 && image.naturalHeight > 0) {
        baseWidth = image.naturalWidth;
        baseHeight = image.naturalHeight;
      } else {
        baseWidth = MAP_WIDTH;
        baseHeight = MAP_HEIGHT;
      }
      fitMapToViewport();
      if(camera&&Number.isFinite(Number(camera.x))&&Number.isFinite(Number(camera.y))){
        const cameraZoom=Math.min(8,Math.max(fitZoom,Number(camera.zoom)||fitZoom));
        if(cameraZoom>fitZoom+0.001){
          setZoom(cameraZoom);
          const cx=Number(camera.x)*(baseWidth/MAP_WIDTH),cy=Number(camera.y)*(baseHeight/MAP_HEIGHT);
          viewport.scrollLeft=Math.max(0,cx*zoom-viewport.clientWidth/2);viewport.scrollTop=Math.max(0,cy*zoom-viewport.clientHeight/2);
        }
      }
      if(ghost)requestAnimationFrame(()=>{
        if(request!==mapImageRequest)return;image.style.opacity='1';ghost.style.opacity='0';
        setTimeout(()=>{if(ghost.parentNode)ghost.remove();if(mapTransitionGhost===ghost)mapTransitionGhost=null;},240);
      });
      // Los límites del ZMP pertenecen al mapa del continente, nunca a la
      // imagen propia de la zona. Solo se usan cuando falla el minimapa local.
      if (applyBoundsToImage && zoneBounds) {
        window.requestAnimationFrame(() => {
          if (request === mapImageRequest) zoomToZoneBounds(zoneBounds);
        });
      }
    };
    image.addEventListener('load', syncSize, {once:true});
    image.addEventListener('error', () => {
      if (request !== mapImageRequest) return;
      if (fallbackSrc) {
        // Keep the selected area explicit when its dedicated local minimap is
        // unavailable; the continent image is only a visible fallback.
        root.querySelector('[data-map-label]').textContent = label + ' · Vista alternativa';
        setMapImage(fallbackSrc,label,zoneBounds,null,true,camera);
      }else{
        image.style.opacity='1';if(ghost?.parentNode)ghost.remove();
        root.querySelector('[data-map-label]').textContent=label+' · No se pudo cargar el mapa';
      }
    }, {once:true});
    image.style.opacity=ghost?'0':'1';image.src=nextUrl;image.alt='Mapa de '+label;
    if (image.complete && image.naturalWidth > 0) syncSize();
  }

  function addHotspot(config, onClick, kind) {
    if (!hotspotsLayer) return;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'world-map-hotspot is-' + kind;
    if(kind==='continent'&&isCombinedWorldOverview()){
      const canvasWidth=getMapCanvasWidth();
      button.style.left=(Number(config.x)*MAP_WIDTH/canvasWidth)+'%';
      button.style.top=config.y+'%';
      button.style.width=(Number(config.width||2.8)*MAP_WIDTH/canvasWidth)+'%';
      button.style.height=(config.height||4)+'%';
    }else{
      button.style.left = config.x + '%';
      button.style.top = config.y + '%';
      button.style.width = (config.width || (kind === 'city' ? 3.2 : 2.8)) + '%';
      button.style.height = (config.height || (kind === 'city' ? 4.3 : 4)) + '%';
    }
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

  // Trace the actual ZMP cell boundary, then smooth the path. This avoids
  // drawing hundreds of tiny rectangles around each zone, which looked jagged.
  function buildSmoothedZonePath(cells, areaId, areaAt, cellX, cellY, fmt) {
    const edges = [];
    const addEdge = (x, y, direction) => edges.push({x, y, direction});
    cells.forEach(({row, column}) => {
      if (areaAt(row - 1, column) !== areaId) addEdge(column, row, 0);       // top
      if (areaAt(row, column + 1) !== areaId) addEdge(column + 1, row, 1);   // right
      if (areaAt(row + 1, column) !== areaId) addEdge(column + 1, row + 1, 2); // bottom
      if (areaAt(row, column - 1) !== areaId) addEdge(column, row + 1, 3);   // left
    });
    if (!edges.length) return '';

    const key = (x, y) => x + ',' + y;
    const outgoing = new Map();
    edges.forEach((edge, index) => {
      const startKey = key(edge.x, edge.y);
      if (!outgoing.has(startKey)) outgoing.set(startKey, []);
      outgoing.get(startKey).push(index);
    });
    const used = new Uint8Array(edges.length);
    const loops = [];
    const endPoint = edge => {
      if (edge.direction === 0) return {x:edge.x + 1,y:edge.y};
      if (edge.direction === 1) return {x:edge.x,y:edge.y + 1};
      if (edge.direction === 2) return {x:edge.x - 1,y:edge.y};
      return {x:edge.x,y:edge.y - 1};
    };
    const turnPriority = delta => ({1:0,0:1,3:2,2:3})[delta] ?? 4;

    for (let first = 0; first < edges.length; first++) {
      if (used[first]) continue;
      const start = {x:edges[first].x,y:edges[first].y};
      const points = [];
      let current = first;
      let closed = false;

      for (let guard = 0; guard <= edges.length; guard++) {
        const edge = edges[current];
        if (used[current]) break;
        used[current] = 1;
        if (points.length === 0) points.push(start);
        const end = endPoint(edge);
        points.push(end);

        if (end.x === start.x && end.y === start.y) {
          closed = true;
          break;
        }

        const candidates = (outgoing.get(key(end.x, end.y)) || [])
          .filter(index => !used[index]);
        if (!candidates.length) break;
        candidates.sort((a, b) => {
          const deltaA = (edges[a].direction - edge.direction + 4) % 4;
          const deltaB = (edges[b].direction - edge.direction + 4) % 4;
          return turnPriority(deltaA) - turnPriority(deltaB);
        });
        current = candidates[0];
      }

      if (closed && points.length >= 5) {
        points.pop(); // The final point repeats the start.
        loops.push(points);
      }
    }

    return loops.map(loop => {
      let smooth = loop;
      // One Chaikin pass preserves more of the native 128x128 zone silhouette.
      for(let pass=0;pass<1;pass++){
        const next = [];
        for (let i = 0; i < smooth.length; i++) {
          const a = smooth[i];
          const b = smooth[(i + 1) % smooth.length];
          next.push(
            {x:a.x * .75 + b.x * .25,y:a.y * .75 + b.y * .25},
            {x:a.x * .25 + b.x * .75,y:a.y * .25 + b.y * .75}
          );
        }
        smooth = next;
      }

      const projected = smooth.map(point => ({
        x:fmt(cellX(point.x)),
        y:fmt(cellY(point.y))
      }));
      const midpoint = (a, b) => ({
        x:fmt((a.x + b.x) / 2),
        y:fmt((a.y + b.y) / 2)
      });
      const firstMid = midpoint(projected[projected.length - 1], projected[0]);
      let path = 'M' + firstMid.x + ' ' + firstMid.y;
      for (let i = 0; i < projected.length; i++) {
        const point = projected[i];
        const nextMid = midpoint(point, projected[(i + 1) % projected.length]);
        path += 'Q' + point.x + ' ' + point.y + ' ' + nextMid.x + ' ' + nextMid.y;
      }
      return path + 'Z';
    }).join(' ');
  }

  function renderZoneAreaHotspots(region) {
    const continent = continentData[region];
    if (!continent || !hotspotsLayer
        || (!activeLayers.has('zones') && !activeLayers.has('cities'))) return 0;

    if (!zmpZoneGrids) {
      loadZmpZoneGrids().then(data => {
        if (!data || !hotspotsLayer) return;
        const stillOnRequestedMap = (currentView.level === 'continent' && currentView.continent === region)
          || (currentView.level === 'world' && activeMap === region);
        if (stillOnRequestedMap) renderHotspots();
      });
      return 0;
    }

    const grid = zmpZoneGrids.regions[region];
    const mapId = zmpRegionMapIds[region];
    const continentArea = mapAreas.find(area => Number(area.map_id) === mapId && Number(area.area_id) === 0);
    if (!grid || !continentArea) return 0;

    const itemsByAreaId = new Map();
    continent.zones.forEach(item => {
      if (!activeLayers.has('zones')) return;
      const area = getAreaForZoneSlug(item.slug, region);
      if (area) itemsByAreaId.set(Number(area.area_id), {item, area});
    });
    continent.cities.forEach(item => {
      if (!activeLayers.has('cities') || item.slug === 'dalaran') return;
      const area = getAreaForZoneSlug(item.slug, region);
      if (!area) return;
      const areaId = Number(area.area_id);
      if (!itemsByAreaId.has(areaId)) itemsByAreaId.set(areaId, {item, area});
    });
    if (!itemsByAreaId.size) return 0;

    const gridSize = zmpZoneGrids.width;
    const left = Number(continentArea.loc_left);
    const right = Number(continentArea.loc_right);
    const top = Number(continentArea.loc_top);
    const bottom = Number(continentArea.loc_bottom);
    const horizontalSpan = left - right;
    const verticalSpan = top - bottom;
    if (![left, right, top, bottom, horizontalSpan, verticalSpan].every(Number.isFinite)
        || horizontalSpan <= 0 || verticalSpan <= 0) return 0;

    // El ZMP está en coordenadas globales del continente. Las ilustraciones
    // locales tienen una composición distinta; cada silueta se registra sobre
    // el mismo ancla y la misma escala que ya usan los jugadores y capitales.
    const gridCenter = 32;
    const cellX = column => ((left - (gridCenter - column / 2) * (1600 / 3)) / horizontalSpan) * MAP_WIDTH;
    const cellY = row => ((top - (gridCenter - row / 2) * (1600 / 3)) / verticalSpan) * MAP_HEIGHT;
    const areaAt = (row, column) => row < 0 || row >= gridSize || column < 0 || column >= gridSize
      ? 0 : Number(grid[row * gridSize + column] || 0);
    const fmt = value => Number(value.toFixed(2));
    const groups = new Map();

    for (let row = 0; row < gridSize; row++) {
      const y1 = cellY(row);
      const y2 = cellY(row + 1);
      for (let column = 0; column < gridSize; column++) {
        const areaId = Number(grid[row * gridSize + column] || 0);
        if (!areaId || !itemsByAreaId.has(areaId)) continue;

        let group = groups.get(areaId);
        if (!group) {
          const target = itemsByAreaId.get(areaId);
          group = {item:target.item,cells:[]};
          groups.set(areaId, group);
        }

        const x1 = cellX(column);
        const x2 = cellX(column + 1);
        group.cells.push({row, column});
      }
    }

    if (!groups.size) return 0;
    const svgNs = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNs, 'svg');
    svg.setAttribute('class', 'world-map-zone-overlay');
    svg.setAttribute('viewBox', '0 0 ' + MAP_WIDTH + ' ' + MAP_HEIGHT);
    svg.setAttribute('preserveAspectRatio', 'none');
    svg.setAttribute('aria-label', 'Zonas seleccionables de ' + continent.label);

    // Soft local highlight; clipping keeps the glow strictly inside each zone.
    const defs = document.createElementNS(svgNs, 'defs');
    const glowGradient = document.createElementNS(svgNs, 'radialGradient');
    glowGradient.setAttribute('id', 'world-map-zone-glow-gradient');
    glowGradient.setAttribute('cx', '50%');
    glowGradient.setAttribute('cy', '45%');
    glowGradient.setAttribute('r', '70%');
    [['0%','rgba(255,244,176,.62)'],['58%','rgba(255,197,58,.38)'],['100%','rgba(255,168,24,.10)']].forEach(([offset,color]) => {
      const stop = document.createElementNS(svgNs, 'stop');
      stop.setAttribute('offset', offset);
      stop.setAttribute('stop-color', color);
      glowGradient.appendChild(stop);
    });
    const glowFilter = document.createElementNS(svgNs, 'filter');
    glowFilter.setAttribute('id', 'world-map-zone-glow-blur');
    glowFilter.setAttribute('x', '-18%');
    glowFilter.setAttribute('y', '-18%');
    glowFilter.setAttribute('width', '136%');
    glowFilter.setAttribute('height', '136%');
    const blur = document.createElementNS(svgNs, 'feGaussianBlur');
    blur.setAttribute('stdDeviation', '2.2');
    glowFilter.appendChild(blur);
    defs.append(glowGradient, glowFilter);
    svg.appendChild(defs);

    // No se escala cada zona por separado: las celdas ZMP ya están en el
    // mismo espacio geográfico del continente. Mantenerlas en ese plano evita
    // que las áreas aproximadas se desplacen unas sobre otras y se roben el hover.
    groups.forEach(({item, cells}, areaId) => {
      const cacheKey = region + ':' + areaId;
      let boundaryPath = zoneBoundaryPathCache.get(cacheKey);
      if (!boundaryPath) {
        boundaryPath = buildSmoothedZonePath(cells, areaId, areaAt, cellX, cellY, fmt);
        if (boundaryPath) zoneBoundaryPathCache.set(cacheKey, boundaryPath);
      }
      if (!boundaryPath) return;
      const shape = document.createElementNS(svgNs, 'g');
      shape.setAttribute('class', 'world-map-zone-shape' + (item.city ? ' is-capital-area' : ''));
      shape.setAttribute('tabindex', '0');
      shape.setAttribute('role', 'button');
      shape.setAttribute('aria-label', 'Abrir minimapa de ' + zoneDisplayLabel(item));
      shape.setAttribute('data-zone-slug', item.slug);
      shape.setAttribute('data-label', item.label);

      const fill = document.createElementNS(svgNs, 'path');
      fill.setAttribute('class', 'world-map-zone-fill');
      fill.setAttribute('d', boundaryPath);
      fill.setAttribute('fill', 'rgba(255,255,255,.001)');
      fill.setAttribute('fill-rule', 'evenodd');
      fill.setAttribute('pointer-events', 'all');

      const clipId = 'world-map-zone-clip-' + region.replace(/[^a-z0-9-]/gi, '-') + '-' + areaId;
      const clipPath = document.createElementNS(svgNs, 'clipPath');
      clipPath.setAttribute('id', clipId);
      clipPath.setAttribute('clipPathUnits', 'userSpaceOnUse');
      const clipShape = document.createElementNS(svgNs, 'path');
      clipShape.setAttribute('d', boundaryPath);
      clipShape.setAttribute('fill-rule', 'evenodd');
      clipPath.appendChild(clipShape);
      defs.appendChild(clipPath);

      const glow = document.createElementNS(svgNs, 'path');
      glow.setAttribute('class', 'world-map-zone-glow');
      glow.setAttribute('d', boundaryPath);
      glow.setAttribute('fill', 'url(#world-map-zone-glow-gradient)');
      glow.setAttribute('filter', 'url(#world-map-zone-glow-blur)');
      glow.setAttribute('clip-path', 'url(#' + clipId + ')');
      glow.setAttribute('pointer-events', 'none');

      const outline = document.createElementNS(svgNs, 'path');
      outline.setAttribute('class', 'world-map-zone-outline');
      outline.setAttribute('d', boundaryPath);
      shape.append(fill, glow, outline);

      const center=cells.reduce((sum,cell)=>({x:sum.x+Number(cell.column)+.5,y:sum.y+Number(cell.row)+.5}),{x:0,y:0});
      const centroid={x:center.x/cells.length,y:center.y/cells.length};
      const labelCell=cells.reduce((best,cell)=>{
        const distance=Math.hypot(Number(cell.column)+.5-centroid.x,Number(cell.row)+.5-centroid.y);
        return !best||distance<best.distance?{cell,distance}:best;
      },null).cell;
      const centerX=fmt(cellX(Number(labelCell.column)+.5)),centerY=fmt(cellY(Number(labelCell.row)+.5));
      const rangeLabel = item.levelRange ? 'Niveles ' + item.levelRange : 'Ciudad';
      const labelWidth = Math.min(230, Math.max(item.label.length * 5.2, rangeLabel.length * 4.6) + 18);
      const label = document.createElementNS(svgNs, 'g');
      label.setAttribute('class','world-map-zone-hover-label');
      label.setAttribute('aria-hidden','true');label.dataset.centerX=String(centerX);label.dataset.centerY=String(centerY);
      const labelBackground = document.createElementNS(svgNs, 'rect');
      labelBackground.setAttribute('x', String(centerX - labelWidth / 2));
      labelBackground.setAttribute('y', String(centerY - 17));
      labelBackground.setAttribute('width', String(labelWidth));
      labelBackground.setAttribute('height', '29');
      labelBackground.setAttribute('rx', '5');
      const labelName = document.createElementNS(svgNs, 'text');
      labelName.setAttribute('class', 'zone-name');
      labelName.setAttribute('x', String(centerX));
      labelName.setAttribute('y', String(centerY - 4));
      labelName.textContent = item.label;
      const labelLevel = document.createElementNS(svgNs, 'text');
      labelLevel.setAttribute('class', 'zone-level');
      labelLevel.setAttribute('x', String(centerX));
      labelLevel.setAttribute('y', String(centerY + 7));
      labelLevel.textContent = rangeLabel;
      label.append(labelBackground, labelName, labelLevel);
      shape.appendChild(label);

      const title = document.createElementNS(svgNs, 'title');
      title.textContent = 'Abrir minimapa de ' + zoneDisplayLabel(item);
      shape.appendChild(title);
      const openSelectedZone = event => {
        event.preventDefault();
        event.stopPropagation();
        let mapBounds = null;
        try {
          const bounds = fill.getBBox();
          if (bounds && bounds.width > 0 && bounds.height > 0) {
            mapBounds = {x:bounds.x,y:bounds.y,width:bounds.width,height:bounds.height};
          }
        } catch (_) {
          // openZone calcula los límites equivalentes desde WorldMapArea.dbc.
        }
        flyToZone(region,item,mapBounds);
      };
      shape.addEventListener('pointerenter',event=>{syncMapOverlayScale();showMapTooltip(zoneDisplayLabel(item),event,shape);});
      shape.addEventListener('pointermove',moveMapTooltip);
      shape.addEventListener('pointerleave',hideMapTooltip);
      shape.addEventListener('focus',()=>{syncMapOverlayScale();showMapTooltip(zoneDisplayLabel(item),null,shape);});
      shape.addEventListener('blur',hideMapTooltip);
      shape.addEventListener('click',openSelectedZone);
      shape.addEventListener('keydown',event=>{
        if (event.key !== 'Enter' && event.key !== ' ') return;
        openSelectedZone(event);
      });
      svg.appendChild(shape);
    });

    hotspotsLayer.appendChild(svg);
    syncMapOverlayScale();
    return groups.size;
  }

  function renderHotspots() {
    if (!hotspotsLayer) return;
    hotspotsLayer.replaceChildren();
    hotspotsLayer.hidden = true;

    const region = currentView.level === 'continent'
      ? currentView.continent
      : (currentView.level === 'world' && ['outland','northrend'].includes(activeMap) ? activeMap : '');
    if (region) {
      hotspotsLayer.hidden = false;
      renderZoneAreaHotspots(region);
      return;
    }

    // On the Azeroth overview, the continent silhouettes themselves are
    // clickable. Labels appear on hover/focus (and remain visible on touch).
    if (currentView.level !== 'world' || activeMap !== 'azeroth') return;

    hotspotsLayer.hidden = false;
    overviewContinentShapes.forEach(continent=>{
      const hotspot={...continent,clipPath:'polygon('+continent.points.map(([x,y])=>x+'% '+y+'%').join(',')+')'};
      addHotspot(hotspot,()=>openContinent(continent.key),'continent');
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
        if(viewHistory.length)goBack();
        else{currentView={level:'continent',continent:currentView.continent,zone:null};renderCurrentView();}
      }, false);
      addCrumb(zoneDisplayLabel(currentView.zone), null, true);
    }
  }

  function syncMapHash(){
    const hash=String(location.hash||'');if(hash&&!hash.startsWith('#map=wrath/'))return;
    const parts=['wrath',activeMap];
    if(currentView.level!=='world'&&currentView.continent)parts.push(currentView.continent);
    if(currentView.level==='zone'&&currentView.zone?.slug)parts.push(currentView.zone.slug);
    const next='#map='+parts.join('/');
    if(location.hash!==next)history.replaceState(null,'',location.pathname+location.search+next);
  }
  function restoreMapHash(){
    const raw=String(location.hash||'').slice(1);if(!raw.startsWith('map=wrath/'))return false;
    const parts=raw.slice('map=wrath/'.length).split('/').filter(Boolean),map=parts[0];if(!mapConfig[map])return false;
    activeMap=map;viewHistory.length=0;currentView={level:'world',continent:'',zone:null};
    if(parts[1]&&continentData[parts[1]]){
      const region=parts[1];directoryRegion=region;
      viewHistory.push({view:{level:'world',continent:'',zone:null},camera:null,map});
      currentView={level:'continent',continent:region,zone:null};
      if(parts[2]){
        const zone=continentData[region].zones.concat(continentData[region].cities).find(item=>item.slug===parts[2]);
        if(zone){const area=getAreaForZoneSlug(zone.slug,region),bounds=getZoneBoundsOnContinent(area,region,zone);
          viewHistory.push({view:{level:'continent',continent:region,zone:null},camera:null,map});
          currentView={level:'zone',continent:region,zone:{...zone,mapBounds:bounds||null}};}
      }
    }
    return true;
  }

  function renderZoneDirectory() {
    if (!zoneDirectory || !zoneDirectoryTabs || !zoneDirectoryList) return;

    if (!continentData[directoryRegion]) {
      directoryRegion = currentView.level !== 'world'
        ? currentView.continent
        : (activeMap === 'outland' || activeMap === 'northrend' ? activeMap : 'eastern-kingdoms');
    }

    zoneDirectoryTabs.querySelectorAll('[data-map-zone-directory-region]').forEach(button => {
      const active = button.dataset.mapZoneDirectoryRegion === directoryRegion;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-pressed', String(active));
    });

    const continent = continentData[directoryRegion];
    const zones = continent.zones || [];
    const cities = continent.cities || [];
    const caption = zoneDirectory.querySelector('[data-map-zone-directory-caption]');
    if (caption) {
      caption.textContent = zones.length + ' zonas · ' + cities.length
        + (cities.length === 1 ? ' ciudad' : ' ciudades')
        + '. Pulsa una para abrir su mapa y consultar su rango de nivel.';
    }

    zoneDirectoryList.replaceChildren();
    zones.concat(cities).forEach(item => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'world-map-zone-directory-item';
      button.dataset.mapZoneDirectoryOpen = 'true';
      button.dataset.region = directoryRegion;
      button.dataset.zoneSlug = item.slug;

      const name = document.createElement('span');
      name.textContent = item.label;
      const level = document.createElement('span');
      level.className = 'world-map-zone-directory-level';
      level.textContent = item.levelRange ? item.levelRange : 'Ciudad';
      button.append(name, level);
      button.setAttribute('aria-label', item.levelRange
        ? 'Abrir ' + item.label + ', niveles ' + item.levelRange
        : 'Abrir ' + item.label);
      zoneDirectoryList.appendChild(button);
    });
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
        option.textContent = zoneDisplayLabel(zone);
        group.appendChild(option);
      });
      zoneSelect.appendChild(group);
    });

    zonePicker.hidden = regionKeys.length === 0;
    zoneSelect.value = '';
  }

  function syncOverviewOutlandLayer() {
    const shouldShow=isCombinedWorldOverview()&&mapContent;
    if(!shouldShow){
      overviewLandmassSvg?.remove();overviewLandmassSvg=null;
      mapContent?.classList.remove('is-world-overview-art');
      mapContent?.style.removeProperty('--world-map-ocean-texture');
      routesLayer?.setAttribute('viewBox','0 0 '+MAP_WIDTH+' '+MAP_HEIGHT);
      return;
    }
    if(overviewLandmassSvg?.parentNode===mapContent)return;
    overviewLandmassSvg?.remove();
    mapContent.classList.add('is-world-overview-art');
    if(oceanTexture)mapContent.style.setProperty('--world-map-ocean-texture','url('+JSON.stringify(oceanTexture)+')');
    const svg=document.createElementNS(svgNs,'svg');
    svg.setAttribute('class','world-map-overview-art');
    svg.setAttribute('viewBox','0 0 '+WORLD_OVERVIEW_WIDTH+' '+MAP_HEIGHT);
    svg.setAttribute('preserveAspectRatio','none');
    svg.setAttribute('aria-hidden','true');
    svg.setAttribute('focusable','false');
    const defs=document.createElementNS(svgNs,'defs');
    const landClip=document.createElementNS(svgNs,'clipPath');
    landClip.setAttribute('id','yaniel-world-overview-azeroth-land');
    landClip.setAttribute('clipPathUnits','userSpaceOnUse');
    overviewContinentShapes.filter(shape=>shape.key!=='outland').forEach(shape=>{
      const left=(shape.x-shape.width/2)/100*MAP_WIDTH,top=(shape.y-shape.height/2)/100*MAP_HEIGHT;
      const width=shape.width/100*MAP_WIDTH,height=shape.height/100*MAP_HEIGHT;
      const polygon=document.createElementNS(svgNs,'polygon');
      polygon.setAttribute('points',shape.points.map(([x,y])=>(left+x/100*width)+','+(top+y/100*height)).join(' '));
      landClip.appendChild(polygon);
    });
    defs.appendChild(landClip);svg.appendChild(defs);
    const azerothImage=document.createElementNS(svgNs,'image');
    azerothImage.setAttribute('x','0');azerothImage.setAttribute('y','0');
    azerothImage.setAttribute('width',String(MAP_WIDTH));azerothImage.setAttribute('height',String(MAP_HEIGHT));
    azerothImage.setAttribute('preserveAspectRatio','none');
    azerothImage.setAttribute('href',localAssetUrl(imageBase,'continents/azeroth.webp'));
    azerothImage.setAttribute('clip-path','url(#yaniel-world-overview-azeroth-land)');
    svg.appendChild(azerothImage);
    const outlandImage=document.createElementNS(svgNs,'image');
    outlandImage.setAttribute('x',String(OUTLAND_WORLD_RECT.left));outlandImage.setAttribute('y',String(OUTLAND_WORLD_RECT.top));
    outlandImage.setAttribute('width',String(OUTLAND_WORLD_WIDTH));outlandImage.setAttribute('height',String(OUTLAND_WORLD_HEIGHT));
    outlandImage.setAttribute('preserveAspectRatio','none');
    outlandImage.setAttribute('href',localAssetUrl(imageBase,'continents/outland.webp'));
    svg.appendChild(outlandImage);
    overviewLandmassSvg=svg;
    mapContent.insertBefore(svg,routesLayer||hotspotsLayer||markersLayer||null);
    routesLayer?.setAttribute('viewBox','0 0 '+WORLD_OVERVIEW_WIDTH+' '+MAP_HEIGHT);
  }

    function renderCurrentView(camera=null) {
    let src = mapConfig[activeMap].src;
    let label = mapConfig[activeMap].label;
    if (currentView.level === 'continent') {
      src = 'continents/' + currentView.continent + '.webp';
      label = continentData[currentView.continent].label + ' · Zonas';
    } else if (currentView.level === 'zone') {
      const zone = currentView.zone;
      // Prefer the dedicated local zone minimap. If an installation is
      // missing that image, fall back to the continent map and zoom to the
      // selected zone's exact ZMP/DBC bounds.
      src = zone.imagePath || ('areas/' + currentView.continent + '/' + (zone.city ? 'cities/' : '') + zone.slug + '.webp');
      label = zoneDisplayLabel(zone);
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
    renderZoneDirectory();
    resetMapViewport();
    syncOverviewOutlandLayer();
    setMapImage(
      src,
      label,
      currentView.level === 'zone' ? currentView.zone.mapBounds || null : null,
      currentView.level === 'zone' ? 'continents/' + currentView.continent + '.webp' : null,
      false,
      camera
    );
    syncMapHash();
    renderMarkers();
    renderHotspots();

    refreshLayerCounts();
  }

  let mapFlightFrame=0;
  function cancelMapFlight(){if(mapFlightFrame)cancelAnimationFrame(mapFlightFrame);mapFlightFrame=0;}
  function flyToZone(continent,zone,mapBounds=null){
    const same=(currentView.level==='continent'&&currentView.continent===continent)||(currentView.level==='world'&&activeMap===continent&&['outland','northrend'].includes(continent));
    if(!mapBounds||!same){openZone(continent,zone,mapBounds);return;}
    cancelMapFlight();
    const tx=mapBounds.x+mapBounds.width/2,ty=mapBounds.y+mapBounds.height/2,from=getViewportCenterMapPoint(),fz=zoom,r=viewport.getBoundingClientRect();
    const tz=Math.min(8,Math.max(fz,Math.min(viewport.clientWidth/(mapBounds.width*1.12),viewport.clientHeight/(mapBounds.height*1.12))));
    const start=performance.now(),duration=Math.min(760,Math.max(360,420+160*Math.abs(Math.log(tz/Math.max(fz,0.01)))));
    const cx=r.left+viewport.clientWidth/2,cy=r.top+viewport.clientHeight/2,ease=t=>t<.5?4*t*t*t:1-Math.pow(-2*t+2,3)/2;
    const step=now=>{
      const t=Math.min(1,(now-start)/duration),e=ease(t);setZoom(fz+(tz-fz)*e,cx,cy,false);
      const x=from.x+(tx-from.x)*e,y=from.y+(ty-from.y)*e;
      viewport.scrollLeft=Math.max(0,x*zoom-viewport.clientWidth/2);viewport.scrollTop=Math.max(0,y*zoom-viewport.clientHeight/2);
      if(t<1)mapFlightFrame=requestAnimationFrame(step);else{mapFlightFrame=0;openZone(continent,zone,mapBounds);}
    };
    mapFlightFrame=requestAnimationFrame(step);
  }
  function captureMapCamera(){const p=getViewportCenterMapPoint();return{x:p.x,y:p.y,zoom};}
  function pushCurrentView(){viewHistory.push({view:{...currentView},camera:captureMapCamera(),map:activeMap});}
  function openContinent(continent,camera=null){
    if(!continentData[continent])return;playMapSound('map-open');directoryRegion=continent;pushCurrentView();
    currentView={level:'continent',continent,zone:null};renderCurrentView(camera);
  }
  function openZone(continent,zone,mapBounds=null,camera=null){
    if (!continentData[continent] || !zone) return;
    playMapSound('map-select');
    directoryRegion = continent;
    activeMap = continent === 'outland' ? 'outland'
      : continent === 'northrend' ? 'northrend' : 'azeroth';
    const selectedZone = {...zone};
    if (mapBounds) {
      selectedZone.mapBounds = mapBounds;
    } else {
      // Los límites del selector deben corresponder al arte del continente,
      // no a un rectángulo global sin corregir del DBC.
      const area = getAreaForZoneSlug(zone.slug, continent);
      const bounds = getZoneBoundsOnContinent(area,continent,zone);
      if (bounds) selectedZone.mapBounds = bounds;
    }
    if(currentView.level==='world'&&activeMap==='azeroth'&&['eastern-kingdoms','kalimdor','northrend'].includes(continent)){
      viewHistory.push({view:{...currentView},camera:captureMapCamera(),map:activeMap});
      viewHistory.push({view:{level:'continent',continent,zone:null},camera:null,map:activeMap});
    }else pushCurrentView();
    currentView={level:'zone',continent,zone:selectedZone};renderCurrentView(camera);
  }
  function goBack(){
    if(!viewHistory.length)return;playMapSound('map-back');const previous=viewHistory.pop();
    if(previous.map&&mapConfig[previous.map])activeMap=previous.map;
    currentView=previous.view||previous;renderCurrentView(previous.camera||null);
  }

  function switchMap(map) {
    if (!mapConfig[map]) return;
    playMapSound('map-tab');
    if (map === 'outland' || map === 'northrend') directoryRegion = map;
    cancelMapFlight();
    activeMap=map;try{localStorage.setItem(mapPreferenceKey,map);}catch(_){}
    viewHistory.length=0;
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
    if(zone){const area=getAreaForZoneSlug(zone.slug,continentKey),bounds=getZoneBoundsOnContinent(area,continentKey,zone);flyToZone(continentKey,zone,bounds);}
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
    if(input.checked)activeLayers.add(input.dataset.mapLayer);else activeLayers.delete(input.dataset.mapLayer);
    try{localStorage.setItem(layerPreferenceKey,JSON.stringify([...activeLayers]));}catch(_){}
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
    const directoryTab = event.target.closest('[data-map-zone-directory-region]');
    if (directoryTab && zoneDirectory?.contains(directoryTab)) {
      const region = directoryTab.dataset.mapZoneDirectoryRegion;
      if (continentData[region]) {
        directoryRegion = region;
        renderZoneDirectory();
      }
      return;
    }

    const directoryZone = event.target.closest('[data-map-zone-directory-open]');
    if (directoryZone && zoneDirectory?.contains(directoryZone)) {
      const region = directoryZone.dataset.region || '';
      const slug = directoryZone.dataset.zoneSlug || '';
      const continent = continentData[region];
      const zone = continent ? continent.zones.concat(continent.cities).find(item => item.slug === slug) : null;
      if(zone){const area=getAreaForZoneSlug(zone.slug,region),bounds=getZoneBoundsOnContinent(area,region,zone);flyToZone(region,zone,bounds);}
      return;
    }

    const button = event.target.closest('.world-zone-toggle');
    if (!button || !root.contains(button)) return;
    const card = button.closest('[data-zone-card]');
    if (!card) return;
    const collapsed = card.classList.toggle('is-collapsed');
    button.setAttribute('aria-expanded', String(!collapsed));
  });
  markersLayer?.addEventListener('click', event => {
    const target = event.target;
    const marker = target instanceof Element ? target.closest('.world-map-marker') : null;
    if (marker && markersLayer.contains(marker)) playMapSound('map-marker');
  });
  const refreshButton = root.querySelector('[data-map-refresh]');
  root.querySelector('[data-map-zoom-in]')?.addEventListener('click',()=>setZoom(zoom+0.2,null,null,true));
  root.querySelector('[data-map-zoom-out]')?.addEventListener('click',()=>setZoom(zoom-0.2,null,null,true));
  root.querySelector('[data-map-zoom-reset]')?.addEventListener('click', () => fitMapToViewport());

  let pendingWheelZoom = 0;
  let pendingWheelFocus = null;
  let wheelZoomFrame = 0;
  window.addEventListener('resize', () => fitMapToViewport(), {passive:true});
  viewport?.addEventListener('wheel',event=>{
    cancelMapFlight();event.preventDefault();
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
        if(focus&&delta)setZoom(zoom+delta,focus.x,focus.y,true);
      });
    }
  }, {passive:false});
  viewport?.addEventListener('dblclick', event => {
    if (event.target.closest('.world-map-marker,.world-map-hotspot,.world-map-zone-shape')) return;
    event.preventDefault();
    setZoom(zoom+0.28,event.clientX,event.clientY,true);
  });
  viewport?.addEventListener('contextmenu', event => {
    if (currentView.level === 'world') return;
    event.preventDefault();
    goBack();
  });

  viewport?.addEventListener('pointerdown',event=>{
    if(event.target.closest('.world-map-marker,.world-map-hotspot,.world-map-zone-shape'))return;
    cancelMapFlight();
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
  let dragFrame = 0;
  let pendingDragPosition = null;
  viewport?.addEventListener('pointermove', event => {
    queueCursorCoordinates(event);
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
          if(pending)setZoom(pending.value,pending.x,pending.y,true);
        });
      }
      return;
    }
    if (!dragging || !dragStart) return;
    pendingDragPosition = {
      left:dragStart.left-(event.clientX-dragStart.x),
      top:dragStart.top-(event.clientY-dragStart.y)
    };
    if (!dragFrame) {
      dragFrame = window.requestAnimationFrame(() => {
        dragFrame = 0;
        const position = pendingDragPosition;
        pendingDragPosition = null;
        if (!position) return;
        viewport.scrollLeft=position.left;viewport.scrollTop=position.top;
        scheduleAutomaticLevelTransition();
      });
    }
  });
  viewport?.addEventListener('pointerleave', () => {
    if (cursorValue) cursorValue.textContent = 'X: — · Y: —';
  });
  ['pointerup','pointercancel','lostpointercapture'].forEach(type => viewport?.addEventListener(type, event => {
    activePointers.delete(event.pointerId);
    if (activePointers.size < 2) pinchDistance=0;
    if (activePointers.size === 0) { dragging=false; dragStart=null; }
  }));

  const focusGuid = Number(root.dataset.focusPlayerGuid || 0);
  const focusedPlayer = focusGuid > 0
    ? players.find(player => Number(player.guid) === focusGuid)
    : null;

  if (focusedPlayer) {
    const focusArea = getAreaForRecord(focusedPlayer);
    const focusRegion = focusArea
      ? areaRegion(focusArea)
      : mapRegionFor(focusedPlayer.map_id, focusedPlayer.position_x, focusedPlayer.position_y, focusedPlayer.zone_id);
    activeMap = focusRegion === 'outland'
      ? 'outland'
      : focusRegion === 'northrend'
        ? 'northrend'
        : 'azeroth';
    if (search) search.value = focusedPlayer.name || '';
  }

  const hasInitialMapHash=focusedPlayer?false:restoreMapHash();
  if(focusedPlayer)switchMap(activeMap);
  else if(hasInitialMapHash)renderCurrentView();
  else switchMap(activeMap);
  window.addEventListener('hashchange',()=>{if(!restoreMapHash())return;hideMapTooltip();renderCurrentView();});
  if (focusedPlayer) {
    const focusArea = getAreaForRecord(focusedPlayer);
    const focusRegion = focusArea
      ? areaRegion(focusArea)
      : mapRegionFor(focusedPlayer.map_id, focusedPlayer.position_x, focusedPlayer.position_y, focusedPlayer.zone_id);
    if(focusRegion&&continentData[focusRegion]){
      viewHistory.push({view:{level:'world',continent:'',zone:null},camera:null,map:activeMap});
      const focusAnchor=areaAnchor(focusArea,focusRegion);
      if(focusAnchor){viewHistory.push({view:{level:'continent',continent:focusRegion,zone:null},camera:null,map:activeMap});currentView={level:'zone',continent:focusRegion,zone:focusAnchor};}
      else currentView={level:'continent',continent:focusRegion,zone:null};
      renderCurrentView();
    }
    setActiveLayers(['players']);
  }
  fitMapToViewport();
  setActiveLayers([...activeLayers]);
  refreshLayerCounts();
  applyFilters();
  // The original Playermap refreshes its live data every five seconds without
  // resetting the selected continent, zoom, search, or filters.
  const refreshUrl = root.dataset.refreshUrl || '/mapa/datos';
  const requestedRefreshSeconds = Number(root.dataset.refreshSeconds);
  const refreshSeconds = Number.isFinite(requestedRefreshSeconds)
    ? Math.max(0, requestedRefreshSeconds)
    : 10;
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

      // Fail closed when auth or characters cannot be verified, but keep
      // the map interface quiet: clear live positions without a repeated alert.
      if (!response.ok || !data || data.ok !== true) {
        players = [];
        filteredPlayers = [];
        root.dataset.players = '[]';
        if (root.querySelector('.world-map-explorer')) {
          applyFilters();
          updateMapCounters({ total: 0, counts: {}, factions: {} });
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
  if (refreshSeconds > 0 && !(Number(root.dataset.focusPlayerGuid) > 0)) {
    window.setInterval(() => refreshMapData(false), refreshSeconds * 1000);
  }
})();

// ===== Barcos y zepelines en Azeroth (pegar al FINAL de assets/js/world-map.js) =====
(() => {
  'use strict';
  const root = document.querySelector('[data-world-map]');
  const layer = root?.querySelector('[data-map-markers]');
  const image = root?.querySelector('[data-map-image]');
  const routes = root?.querySelector('[data-map-routes]');
  if (!layer || !image || !routes) return;

  // clave: [texto que identifica el marcador, x, y] (x, y medidos en la captura)
  const P = {
    rut:['Aldea Rut’theran → Auberdine',190,215], aubR:['Auberdine → Aldea Rut’theran',190,260],
    aubV:['Auberdine → Amarre',202,260], aubS:['Auberdine → Puerto de Ventormenta',196,270],
    vala:['Amarre de Valaar → Auberdine',67,275], plu:['Fortaleza Plumaluna → Costa',151,515],
    olv:['Costa Olvidada → Fortaleza',163,515], trin:['Trinquete → Bahía',304,438],
    ther:['Isla Theramore → Puerto',324,508], menT:['Puerto de Menethil → Isla',881,420],
    menV:['Puerto de Menethil → Valgarde',893,420], boot:['Bahía del Botín → Trinquete',859,662],
    swA:['Puerto de Ventormenta → Auberdine',836,530], swD:['Puerto de Ventormenta → Fortaleza',848,530],
    den:['Fortaleza Denuedo → Puerto',505,177], unu:['Unu’pe → Puerto',517,177],
    moaK:['Puerto Moa’ki → Komawa',589,181], moaU:['Puerto Moa’ki → Unu’pe',577,181],
    kom:['Komawa → Puerto',671,224], valg:['Valgarde → Puerto',726,229],
    orgN:['Torre de zepelines de Orgrimmar · Ruta Grom',316,382], orgS:['Torre de zepelines de Orgrimmar · Ruta Bast',328,382],
    grom:['Campamento Grom’gol',868,617], entM:['Torre principal',861,281], entN:['Torre norte',873,281],
    cima:['Cima del Trueno',205,438], veng:['Campo Venganza',748,196], guer:['Bastión Grito de Guerra',460,176]
  };
  // [capa, origen, destino, puntos intermedios]
  const R = [
    ['boat','rut','aubR'], ['boat','vala','aubV',[[55,292],[65,307],[150,298]]],
    ['boat','aubS','swA',[[188,240],[280,162],[312,162]]], ['boat','den','swD',[[487,190],[776,463],[832,463]]],
    ['boat','valg','menV',[[760,300]]], ['boat','ther','menT',[[385,543],[530,543],[548,521],[842,540],[832,500]]],
    ['boat','trin','boot',[[530,523]]], ['boat','plu','olv'], ['boat','moaK','kom'], ['boat','moaU','unu'],
    ['zepp','guer','orgS'], ['zepp','veng','entN'], ['zepp','orgN','entM'],
    ['zepp','orgN','grom'], ['zepp','grom','entM'], ['zepp','orgS','cima']
  ];
  // Convierte la captura al lienzo de azeroth.webp (1002x668).
  const lienzo = (x, y) => [0.893 * x - 10.6, 0.893 * y + 16];

  function ajustar() {
    if (!/continents\/azeroth\.webp/.test(image.getAttribute('src') || '')) return;
    const vistos = new Set();
    layer.querySelectorAll('.world-map-marker.is-boat, .world-map-marker.is-zepp').forEach(m => {
      const texto = m.getAttribute('aria-label') || '';
      const clave = Object.keys(P).find(k => {
        const marca = P[k][0];
        return m.classList.contains('is-boat') ? texto.includes('· ' + marca) : texto.startsWith(marca);
      });
      if (!clave) return;
      const [x, y] = lienzo(P[clave][1], P[clave][2]);
      m.style.left = (x / 1002 * 100) + '%';
      m.style.top = (y / 668 * 100) + '%';
      vistos.add(clave);
    });
    routes.querySelectorAll('.world-map-route.is-boat, .world-map-route.is-zepp').forEach(n => n.remove());
    R.forEach(([capa, a, b, medio = []]) => {
      if (!vistos.has(a) || !vistos.has(b)) return;
      const puntos = [[P[a][1], P[a][2]], ...medio, [P[b][1], P[b][2]]].map(p => lienzo(...p).join(' '));
      const linea = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      linea.setAttribute('class', 'world-map-route is-' + capa);
      linea.setAttribute('d', 'M ' + puntos.join(' L '));
      routes.appendChild(linea);
    });
  }

  new MutationObserver(ajustar).observe(layer, {childList: true});
  image.addEventListener('load', ajustar);
  ajustar();
})();
