(() => {
  'use strict';

  const host = document.getElementById('contenedor-3d');
  if (!host) return;

  const loaderElement = document.getElementById('loader-3d');
  const modelPath = host.dataset.modelPath || '';
  const characterName = (host.dataset.characterName || 'personaje').replace(/[\\/:*?"<>|]+/g, '-');

  if (!modelPath) {
    if (loaderElement) loaderElement.innerHTML = '<p class="model-error">No hay un modelo configurado para esta raza.</p>';
    return;
  }

  if (typeof window.THREE === 'undefined' || !THREE.GLTFLoader || !THREE.OrbitControls) {
    if (loaderElement) loaderElement.innerHTML = '<p class="model-error">No se pudieron cargar las bibliotecas 3D.</p>';
    return;
  }

  let renderer;
  let model = null;
  let mixer = null;
  let rotating = true;
  const clock = new THREE.Clock();

  try {
    const width = Math.max(150, host.clientWidth || 180);
    const height = Math.max(300, host.clientHeight || 400);
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 100);
    camera.position.set(0, 1.5, 5);

    renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, preserveDrawingBuffer: true });
    renderer.setSize(width, height);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    host.appendChild(renderer.domElement);

    scene.add(new THREE.AmbientLight(0xffffff, 0.6));
    const keyLight = new THREE.DirectionalLight(0xffffff, 2);
    keyLight.position.set(5, 10, 7);
    scene.add(keyLight);
    const fillLight = new THREE.DirectionalLight(0x8888ff, 0.8);
    fillLight.position.set(-5, 5, 5);
    scene.add(fillLight);
    const rimLight = new THREE.DirectionalLight(0xffffff, 1.2);
    rimLight.position.set(0, 5, -8);
    scene.add(rimLight);

    const controls = new THREE.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.enablePan = false;
    controls.minDistance = 3;
    controls.maxDistance = 8;
    controls.target.set(0, 1.5, 0);
    controls.addEventListener('start', () => { rotating = false; });
    controls.addEventListener('end', () => { rotating = true; });

    const loader = new THREE.GLTFLoader();
    if (loader.manager && typeof loader.manager.setURLModifier === 'function') {
      loader.manager.setURLModifier((url) => {
        if (url.includes('eyereflect') || url.includes('hd_eye')) {
          return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        }
        return url;
      });
    }

    loader.load(modelPath, (gltf) => {
      if (loaderElement) loaderElement.remove();
      model = gltf.scene;
      model.scale.set(1, 1, 1);
      model.position.y = 0.5;
      scene.add(model);

      if (Array.isArray(gltf.animations) && gltf.animations.length > 0) {
        mixer = new THREE.AnimationMixer(model);
        gltf.animations.forEach((clip) => mixer.clipAction(clip).play());
      }

      const captureButton = document.createElement('button');
      captureButton.type = 'button';
      captureButton.className = 'armory-capture-button';
      captureButton.textContent = '📸 Descargar captura';
      captureButton.addEventListener('click', () => {
        renderer.render(scene, camera);
        const link = document.createElement('a');
        link.href = renderer.domElement.toDataURL('image/png');
        link.download = `personaje-${characterName}.png`;
        link.click();
      });
      host.appendChild(captureButton);
    }, undefined, (error) => {
      console.error('Error cargando el modelo 3D de la armería:', error);
      if (loaderElement) loaderElement.innerHTML = '<p class="model-error">Modelo 3D no encontrado.</p>';
    });

    const animate = () => {
      window.requestAnimationFrame(animate);
      if (model && rotating) model.rotation.y += 0.005;
      if (mixer) mixer.update(clock.getDelta());
      controls.update();
      renderer.render(scene, camera);
    };
    animate();

    window.addEventListener('resize', () => {
      const nextWidth = Math.max(150, host.clientWidth || 180);
      const nextHeight = Math.max(300, host.clientHeight || 400);
      camera.aspect = nextWidth / nextHeight;
      camera.updateProjectionMatrix();
      renderer.setSize(nextWidth, nextHeight);
    });
  } catch (error) {
    console.error('Error iniciando el visor 3D de la armería:', error);
    if (loaderElement) loaderElement.innerHTML = '<p class="model-error">No se pudo iniciar el visor 3D.</p>';
  }
})();
