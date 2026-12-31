
// ===== Puntos de vuelo de Rasganorte (pegar al FINAL de assets/js/world-map.js) =====
(() => {
  'use strict';
  const root = document.querySelector('[data-world-map]');
  const layer = root?.querySelector('[data-map-markers]');
  const image = root?.querySelector('[data-map-image]');
  if (!layer || !image) return;

  // Coordenadas [x, y] medidas en la captura de referencia.
  const rojos = [[433,134],[649,167],[781,169],[646,311],[530,350],[371,345],[244,381],[346,443],[507,421],
    [645,461],[210,478],[745,455],[888,417],[879,495],[790,529],[992,541],[890,637]];
  const dorados = [[548,128],[625,129],[686,104],[337,196],[767,203],[863,228],[573,260],[606,274],[669,273],
    [575,296],[236,310],[305,315],[685,333],[741,336],[772,314],[831,296],[182,437],[227,435],[348,480],
    [589,431],[546,487],[787,613]];

  const icono = color => 'data:image/svg+xml,' + encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="' + color +
    '" stroke="#1b1008" stroke-width="1.5" d="M2 6l11 3 9-5-4 9 2 5-8 2-7-2 4-3-5-2 5-1z"/></svg>');

  function pintar() {
    const enRasganorte = /continents\/northrend\.webp/.test(image.getAttribute('src') || '');
    const puestos = layer.querySelectorAll('.is-flight');
    if (!enRasganorte) { puestos.forEach(n => n.remove()); return; }
    if (puestos.length) return;
    [[rojos, '#c0392b'], [dorados, '#f1c40f']].forEach(([lista, color]) => {
      lista.forEach(([sx, sy]) => {
        const punto = document.createElement('button');
        punto.type = 'button';
        punto.className = 'world-map-marker is-world-marker is-flight';
        // Conversión de la captura a porcentaje de northrend.webp (1002x668).
        punto.style.left = (0.0891 * sx - 1.94) + '%';
        punto.style.top = (0.1337 * sy + 0.9) + '%';
        punto.title = 'Punto de vuelo';
        punto.setAttribute('aria-label', 'Punto de vuelo');
        const img = document.createElement('img');
        img.src = icono(color);
        img.alt = '';
        img.draggable = false;
        punto.appendChild(img);
        layer.appendChild(punto);
      });
    });
  }

  new MutationObserver(pintar).observe(layer, {childList: true});
  new MutationObserver(pintar).observe(image, {attributes: true, attributeFilter: ['src']});
  pintar();
})();
