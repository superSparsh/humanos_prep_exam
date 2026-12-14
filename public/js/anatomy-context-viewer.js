import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/addons/loaders/DRACOLoader.js';

const cacheName = 'humanos-anatomy-assets';

function cameraOffset(view) {
    const key = String(view || '').toLowerCase();
    if (key.includes('lateral') || key.includes('side') || key === 'lat') return { x: 1, y: 0.15, z: 0.15 };
    if (key.includes('posterior') || key.includes('back') || key === 'post') return { x: 0.1, y: 0.15, z: -1 };
    if (key.includes('inferior') || key.includes('bottom') || key === 'inf') return { x: 0.1, y: -1, z: 0.25 };
    if (key.includes('superior') || key.includes('top') || key === 'sup') return { x: 0.1, y: 1, z: 0.25 };
    return { x: 0.35, y: 0.18, z: 1 };
}

function cacheRequestFor(file) {
    return new Request(`https://anatomy.local/pack/${encodeURIComponent(file.zid)}?v=${encodeURIComponent(file.version)}`);
}

async function blobUrlForFile(file) {
    if (!file?.url) return null;
    if ('caches' in window) {
        const cache = await caches.open(cacheName);
        let res = await cache.match(cacheRequestFor(file));
        if (!res) {
            res = await fetch(file.url, { credentials: 'same-origin' });
            if (!res.ok) return null;
            await cache.put(cacheRequestFor(file), res.clone());
        }
        const blob = await res.blob();
        return URL.createObjectURL(blob);
    }
    return file.url;
}

function namesOf(obj) {
    const names = [];
    let cur = obj;
    while (cur) {
        if (cur.name) names.push(cur.name);
        cur = cur.parent;
    }
    return names;
}

function matchesTarget(obj, zid) {
    if (!zid) return false;
    return namesOf(obj).some((name) => name === zid || name.includes(zid));
}

function paintHighlight(mesh, colour) {
    const source = Array.isArray(mesh.material) ? mesh.material : [mesh.material];
    const next = source.map((mat) => {
        const cloned = mat.clone();
        if (cloned.color) cloned.color = new THREE.Color(colour);
        if (cloned.emissive) {
            cloned.emissive = new THREE.Color(colour);
            cloned.emissiveIntensity = 0.9;
        }
        cloned.depthTest = false;
        cloned.depthWrite = false;
        cloned.needsUpdate = true;
        mesh.userData.highlighted = true;
        return cloned;
    });
    mesh.material = Array.isArray(mesh.material) ? next : next[0];
    mesh.renderOrder = 8;
    if (mesh.geometry) {
        const edges = new THREE.EdgesGeometry(mesh.geometry, 18);
        const line = new THREE.LineSegments(edges, new THREE.LineBasicMaterial({
            color: colour,
            depthTest: false,
            transparent: true,
            opacity: 1,
        }));
        line.renderOrder = 9;
        mesh.add(line);
    }
}

function addHighlightMarker(root, colour) {
    const highlighted = [];
    root.traverse((obj) => {
        if (obj.isMesh && obj.userData.highlighted) highlighted.push(obj);
    });
    if (!highlighted.length) return;
    const box = highlighted.reduce((acc, mesh) => acc.expandByObject(mesh), new THREE.Box3());
    if (box.isEmpty()) return;
    const full = visibleBox(root);
    const fullSize = full.getSize(new THREE.Vector3()).length();
    const size = box.getSize(new THREE.Vector3());
    const meshSpan = size.length();
    if (meshSpan > fullSize * 0.12) return;
    const center = box.getCenter(new THREE.Vector3());
    const radius = Math.max(meshSpan * 1.15, fullSize * 0.028);
    const marker = new THREE.Mesh(
        new THREE.SphereGeometry(radius, 18, 14),
        new THREE.MeshBasicMaterial({
            color: colour,
            transparent: true,
            opacity: 0.32,
            depthTest: false,
            depthWrite: false,
        }),
    );
    marker.position.copy(root.worldToLocal(center.clone()));
    marker.renderOrder = 7;
    marker.userData.highlightMarker = true;
    root.add(marker);
}

function makeLoader() {
    const loader = new GLTFLoader();
    const draco = new DRACOLoader();
    draco.setDecoderPath('https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/libs/draco/');
    loader.setDRACOLoader(draco);
    return loader;
}

async function loadGltf(loader, url) {
    if (!url) return null;
    try {
        return await loader.loadAsync(url);
    } catch (err) {
        console.error(err);
        return null;
    }
}

function visibleBox(root) {
    const box = new THREE.Box3();
    root.updateWorldMatrix(true, true);
    root.traverse((obj) => {
        if (!obj.isMesh || !obj.visible || !obj.geometry) return;
        let parent = obj.parent;
        while (parent) {
            if (parent.visible === false) return;
            parent = parent.parent;
        }
        if (!obj.geometry.boundingBox) obj.geometry.computeBoundingBox();
        if (!obj.geometry.boundingBox) return;
        box.union(obj.geometry.boundingBox.clone().applyMatrix4(obj.matrixWorld));
    });
    return box;
}

function fitCamera(camera, controls, root, view) {
    const box = visibleBox(root);
    if (box.isEmpty()) return null;
    const center = box.getCenter(new THREE.Vector3());
    const sphere = box.getBoundingSphere(new THREE.Sphere());
    const radius = Math.max(sphere.radius, 0.05);
    const offset = cameraOffset(view);
    const direction = new THREE.Vector3(offset.x, offset.y, offset.z).normalize();
    const vFov = camera.fov * Math.PI / 180;
    const aspect = Math.max(camera.aspect || 1, 0.2);
    const hFov = 2 * Math.atan(Math.tan(vFov / 2) * aspect);
    const distance = (radius / Math.sin(Math.min(vFov, hFov) / 2)) * 1.18;
    camera.position.copy(center).addScaledVector(direction, distance);
    camera.near = Math.max(0.01, distance / 200);
    camera.far = Math.max(80, distance * 24);
    camera.updateProjectionMatrix();
    controls.target.copy(center);
    controls.minDistance = Math.max(radius * 0.08, 0.02);
    controls.maxDistance = distance * 4;
    controls.update();
    return {
        position: camera.position.clone(),
        target: center.clone(),
        distance,
    };
}

export async function mountAnatomyContext(container, options = {}) {
    if (!container) return null;

    const packs = options.packs || {};
    const targetZid = options.targetZid || '';
    const highlight = options.highlight || '#E85D04';
    const cameraView = options.cameraView || 'ANT';
    const allowRotate = options.allowRotate !== false;

    container.innerHTML = '';
    const canvas = document.createElement('canvas');
    canvas.style.display = 'block';
    canvas.style.width = '100%';
    canvas.style.height = '100%';
    container.appendChild(canvas);

    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x0d1822);

    const camera = new THREE.PerspectiveCamera(45, 1, 0.01, 200);
    const controls = new OrbitControls(camera, canvas);
    controls.enableDamping = true;
    controls.dampingFactor = 0.14;
    controls.enablePan = true;
    controls.screenSpacePanning = true;
    controls.panSpeed = 1.15;
    controls.enableRotate = allowRotate;
    controls.zoomSpeed = 2.8;
    controls.rotateSpeed = 1.05;
    controls.enableZoom = false;
    controls.mouseButtons = {
        LEFT: allowRotate ? THREE.MOUSE.ROTATE : THREE.MOUSE.PAN,
        MIDDLE: THREE.MOUSE.PAN,
        RIGHT: THREE.MOUSE.PAN,
    };
    canvas.style.touchAction = 'none';
    canvas.addEventListener('contextmenu', (event) => event.preventDefault());
    container.style.position = 'relative';

    let moveMode = !allowRotate;
    const tools = document.createElement('div');
    tools.style.cssText = 'position:absolute;top:10px;right:10px;z-index:3;display:flex;gap:6px;';
    const makeTool = (label) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.style.cssText = 'border:0;border-radius:999px;padding:5px 10px;font:600 12px/1.2 sans-serif;cursor:pointer;background:rgba(15,28,40,0.78);color:#d7e2ec;';
        return button;
    };
    const rotateBtn = makeTool('Rotate');
    const moveBtn = makeTool('Move');
    if (allowRotate) tools.appendChild(rotateBtn);
    tools.appendChild(moveBtn);
    container.appendChild(tools);

    function syncTools() {
        rotateBtn.style.background = moveMode ? 'rgba(15,28,40,0.78)' : '#E85D04';
        rotateBtn.style.color = moveMode ? '#d7e2ec' : '#fff';
        moveBtn.style.background = moveMode ? '#E85D04' : 'rgba(15,28,40,0.78)';
        moveBtn.style.color = moveMode ? '#fff' : '#d7e2ec';
        controls.enableRotate = allowRotate && !moveMode;
    }
    rotateBtn.addEventListener('click', () => {
        moveMode = false;
        syncTools();
    });
    moveBtn.addEventListener('click', () => {
        moveMode = true;
        syncTools();
    });
    syncTools();

    scene.add(new THREE.AmbientLight(0xffffff, 0.78));
    const key = new THREE.DirectionalLight(0xffffff, 0.9);
    key.position.set(2, 3, 4);
    scene.add(key);
    const fill = new THREE.DirectionalLight(0xffffff, 0.35);
    fill.position.set(-3, 1, -2);
    scene.add(fill);

    const root = new THREE.Group();
    scene.add(root);

    const loader = makeLoader();
    const skeletonUrl = packs.pack_skeleton || options.skeletonUrl;
    const musclesUrl = packs.pack_muscles || options.musclesUrl;
    const nervesUrl = packs.pack_nerves || options.nervesUrl;

    const previewPack = targetZid === 'pack_muscles' || targetZid === 'pack_nerves';
    const skeleton = previewPack ? null : await loadGltf(loader, skeletonUrl);
    if (skeleton) root.add(skeleton.scene);

    let foundInSkeleton = false;
    let skeletonHits = 0;
    if (skeleton && targetZid && targetZid !== 'pack_skeleton') {
        skeleton.scene.traverse((obj) => {
            if (obj.isMesh && matchesTarget(obj, targetZid)) {
                foundInSkeleton = true;
                skeletonHits += 1;
                paintHighlight(obj, highlight);
            }
        });
    }
    container.dataset.skeletonHits = String(skeletonHits);

    if (targetZid === 'pack_muscles' && musclesUrl) {
        const muscles = await loadGltf(loader, musclesUrl);
        if (muscles) root.add(muscles.scene);
        foundInSkeleton = true;
    }

    if (targetZid === 'pack_nerves' && nervesUrl) {
        const nerves = await loadGltf(loader, nervesUrl);
        if (nerves) root.add(nerves.scene);
        foundInSkeleton = true;
    }

    if (!foundInSkeleton && targetZid && musclesUrl) {
        const muscles = await loadGltf(loader, musclesUrl);
        if (muscles) {
            let found = false;
            muscles.scene.traverse((obj) => {
                if (!obj.isMesh) return;
                const hit = matchesTarget(obj, targetZid);
                obj.visible = hit;
                if (hit) {
                    found = true;
                    paintHighlight(obj, highlight);
                }
            });
            container.dataset.muscleHits = found ? '1' : '0';
            if (found) root.add(muscles.scene);
        }
    }

    if (!foundInSkeleton && targetZid && nervesUrl) {
        const nerves = await loadGltf(loader, nervesUrl);
        if (nerves) {
            let found = false;
            nerves.scene.traverse((obj) => {
                if (!obj.isMesh) return;
                const hit = matchesTarget(obj, targetZid);
                if (hit) {
                    found = true;
                    paintHighlight(obj, highlight);
                }
            });
            if (found) {
                nerves.scene.traverse((obj) => {
                    if (obj.isMesh) obj.visible = matchesTarget(obj, targetZid) || namesOf(obj).some((n) => n.toLowerCase().includes('nerve'));
                });
                root.add(nerves.scene);
            }
        }
    }

    addHighlightMarker(root, highlight);
    container.dataset.sceneChildren = String(root.children.length);

    if (!root.children.length && options.fallbackUrl) {
        const fallback = await loadGltf(loader, options.fallbackUrl);
        if (fallback) root.add(fallback.scene);
    }

    if (!root.children.length) {
        const note = document.createElement('div');
        note.textContent = '3D model could not be loaded.';
        note.style.cssText = 'position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#d7e2ec;font:14px sans-serif;padding:16px;text-align:center;';
        container.appendChild(note);
    }

    function resize() {
        const width = container.clientWidth || 320;
        const height = container.clientHeight || 320;
        renderer.setSize(width, height, false);
        camera.aspect = width / Math.max(height, 1);
        camera.updateProjectionMatrix();
    }

    let userMoved = false;
    let home = null;
    const markMoved = () => { userMoved = true; };
    controls.addEventListener('start', markMoved);

    function frameFullSkeleton() {
        home = fitCamera(camera, controls, root, cameraView);
        userMoved = false;
    }

    function resize() {
        const width = container.clientWidth || 320;
        const height = container.clientHeight || 320;
        renderer.setSize(width, height, false);
        camera.aspect = width / Math.max(height, 1);
        camera.updateProjectionMatrix();
        if (!userMoved) frameFullSkeleton();
    }

    function dollyTo(distance) {
        const offset = camera.position.clone().sub(controls.target);
        if (offset.lengthSq() === 0) return;
        const next = THREE.MathUtils.clamp(distance, controls.minDistance || 0.02, controls.maxDistance || Infinity);
        offset.setLength(next);
        camera.position.copy(controls.target).add(offset);
        controls.update();
    }

    canvas.addEventListener('wheel', (event) => {
        event.preventDefault();
        userMoved = true;
        const delta = THREE.MathUtils.clamp(event.deltaY, -180, 180);
        dollyTo(camera.position.distanceTo(controls.target) * Math.pow(0.9962, -delta));
    }, { passive: false });

    let pinchStart = 0;
    let pinchDistance = 0;
    canvas.addEventListener('touchstart', (event) => {
        if (event.touches.length !== 2) return;
        pinchStart = Math.hypot(
            event.touches[0].clientX - event.touches[1].clientX,
            event.touches[0].clientY - event.touches[1].clientY,
        );
        pinchDistance = camera.position.distanceTo(controls.target);
        userMoved = true;
    }, { passive: true });
    function panBy(dx, dy) {
        const distance = camera.position.distanceTo(controls.target);
        const height = container.clientHeight || 320;
        const factor = (2 * distance * Math.tan((camera.fov * Math.PI / 180) / 2)) / Math.max(height, 1);
        const right = new THREE.Vector3().setFromMatrixColumn(camera.matrix, 0);
        const up = new THREE.Vector3().setFromMatrixColumn(camera.matrix, 1);
        const offset = right.multiplyScalar(-dx * factor).add(up.multiplyScalar(dy * factor));
        camera.position.add(offset);
        controls.target.add(offset);
        controls.update();
    }

    let panning = false;
    let panX = 0;
    let panY = 0;
    canvas.addEventListener('pointerdown', (event) => {
        const wantsPan = event.button === 1 || event.button === 2 || event.shiftKey || moveMode;
        if (!wantsPan || event.pointerType === 'touch' && event.isPrimary === false) return;
        if (event.pointerType === 'touch' && !moveMode && event.button === 0 && !event.shiftKey) return;
        panning = true;
        panX = event.clientX;
        panY = event.clientY;
        controls.enabled = false;
        userMoved = true;
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', (event) => {
        if (!panning) return;
        panBy(event.clientX - panX, event.clientY - panY);
        panX = event.clientX;
        panY = event.clientY;
    });
    const endPan = () => {
        panning = false;
        controls.enabled = true;
    };
    canvas.addEventListener('pointerup', endPan);
    canvas.addEventListener('pointercancel', endPan);

    let lastMid = null;
    canvas.addEventListener('touchmove', (event) => {
        if (event.touches.length !== 2 || pinchStart <= 0) return;
        event.preventDefault();
        const now = Math.hypot(
            event.touches[0].clientX - event.touches[1].clientX,
            event.touches[0].clientY - event.touches[1].clientY,
        );
        dollyTo(pinchDistance * (pinchStart / Math.max(now, 1)));
        const mid = {
            x: (event.touches[0].clientX + event.touches[1].clientX) / 2,
            y: (event.touches[0].clientY + event.touches[1].clientY) / 2,
        };
        if (lastMid) panBy(mid.x - lastMid.x, mid.y - lastMid.y);
        lastMid = mid;
    }, { passive: false });
    canvas.addEventListener('touchend', () => {
        lastMid = null;
    });

    resize();
    frameFullSkeleton();
    requestAnimationFrame(() => {
        resize();
        frameFullSkeleton();
    });

    let frame = 0;
    const tick = () => {
        frame = requestAnimationFrame(tick);
        controls.update();
        renderer.render(scene, camera);
    };
    tick();

    const observer = new ResizeObserver(() => resize());
    observer.observe(container);
    const visibility = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting) && !userMoved) {
            resize();
            frameFullSkeleton();
        }
    });
    visibility.observe(container);

    container._anatomyCleanup = () => {
        cancelAnimationFrame(frame);
        observer.disconnect();
        visibility.disconnect();
        controls.removeEventListener('start', markMoved);
        renderer.dispose();
    };
    container._anatomyHome = () => home;

    return { scene, root };
}

export async function packsToBlobUrls(files) {
    const packs = {};
    for (const file of files || []) {
        packs[file.zid] = await blobUrlForFile(file);
    }
    return packs;
}

export async function mountAllContextViewers(root = document) {
    const nodes = [...root.querySelectorAll('[data-anatomy-context]')];
    for (const node of nodes) {
        const packs = JSON.parse(node.dataset.packs || '{}');
        await mountAnatomyContext(node, {
            packs,
            targetZid: node.dataset.targetZid || '',
            highlight: node.dataset.highlight || '#E85D04',
            cameraView: node.dataset.cameraView || 'ANT',
            allowRotate: node.dataset.allowRotate !== '0',
            fallbackUrl: node.dataset.src || '',
        });
    }
}

if (document.querySelector('[data-anatomy-context]')) {
    mountAllContextViewers().catch((err) => {
        console.error(err);
    });
}
