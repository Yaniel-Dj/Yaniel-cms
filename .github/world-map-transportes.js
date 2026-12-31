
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
