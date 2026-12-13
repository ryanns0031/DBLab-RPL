(() => {
    'use strict';

    const root = document.getElementById('shopkeeper-game');
    const canvas = document.getElementById('shop-world');
    if (!root || !canvas || typeof window.THREE === 'undefined') return;

    const THREE = window.THREE;
    const minimapCanvas = document.getElementById('shop-minimap');
    const minimapCtx = minimapCanvas ? minimapCanvas.getContext('2d') : null;
    const $ = (selector) => root.querySelector(selector);
    const state = JSON.parse(root.dataset.initialState || '{}');
    const products = JSON.parse(root.dataset.products || '{}');
    const missions = JSON.parse(root.dataset.missions || '{}');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const defaultSettings = { quality: 'medium', sensitivity: 5, zoom: 100, miniMap: false, controls: true, fps: false };
    let settings = { ...defaultSettings };
    try { settings = { ...defaultSettings, ...JSON.parse(localStorage.getItem('dblab-shopkeeper-settings') || '{}') }; } catch (_) {}
    if (!['low', 'medium', 'high'].includes(settings.quality)) settings.quality = defaultSettings.quality;
    settings.sensitivity = Math.max(1, Math.min(10, Number(settings.sensitivity) || 5));
    settings.zoom = Math.max(80, Math.min(130, Number(settings.zoom) || 100));
    settings.miniMap = Boolean(settings.miniMap);
    settings.controls = Boolean(settings.controls);
    settings.fps = Boolean(settings.fps);

    const keys = new Set();
    const selected = { itemId: 1, interaction: null, running: false, toastTimer: 0, hint: 0 };
    let historyPage = 1;
    let fpsFrames = 0;
    let fpsLast = performance.now();
    let lastFrame = performance.now();
    let simulationSeconds = 8 * 60 * 60;

    const productsList = Object.entries(products).map(([id, item]) => ({ id: Number(id), ...item }));
    const rackProducts = {
        'rack-left': [1, 4],
        'rack-mid-left': [2, 3],
        'rack-mid': [5, 2],
        'fridge': [1, 4, 5],
    };

    const objects = [
        { id: 'rack-left', type: 'rack', label: 'Beverage rack', x: -6, z: 6, w: 2.6, d: 1.35, h: 2.35 },
        { id: 'rack-mid-left', type: 'rack', label: 'Food rack', x: -2.4, z: 6, w: 2.6, d: 1.35, h: 2.35 },
        { id: 'rack-mid', type: 'rack', label: 'Product rack', x: 1.2, z: 6, w: 2.6, d: 1.35, h: 2.35 },
        { id: 'fridge', type: 'fridge', label: 'Chiller fridge', x: 5.8, z: 5.5, w: 2.2, d: 1.6, h: 2.65 },
        { id: 'counter', type: 'cashier', label: 'Cashier desk', x: 4.8, z: 12.1, w: 3.3, d: 1.5, h: 1.15 },
        { id: 'terminal', type: 'terminal', label: 'SQL Terminal', x: -7.5, z: 13.1, w: 1.3, d: 1.1, h: 1.5 },
        { id: 'stockroom', type: 'stockroom', label: 'Stockroom', x: 8.5, z: 3.2, w: 2.7, d: 2.0, h: 2.6 },
    ];

    const player = {
        x: 0,
        z: 14.5,
        facing: 0,
        targetFacing: 0,
        moving: false,
        sprinting: false,
        step: 0,
        carrying: null, // { itemId, kind: 'crate' | 'item', mesh }
        action: null,   // { type: 'pick' | 'place' | 'serve', progress: 0, duration: 0.6, onComplete }
        mesh: null,
    };

    const cameraState = {
        x: player.x,
        y: 6.4,
        z: player.z + 7.2,
        lookX: player.x,
        lookY: 1.15,
        lookZ: player.z - 2.4,
        orbitYaw: 0,
        dragging: false,
        lastPointerX: 0,
    };

    // =========================================================================
    // THREE.JS RENDERER, SCENE, LIGHTING & TEXTURES
    // =========================================================================
    const renderer = new THREE.WebGLRenderer({
        canvas,
        antialias: settings.quality !== 'low',
        powerPreference: 'high-performance',
    });
    renderer.outputEncoding = THREE.sRGBEncoding;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 0.94;
    renderer.shadowMap.enabled = settings.quality !== 'low';
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    const scene = new THREE.Scene();
    scene.background = new THREE.Color('#192536');

    const threeCamera = new THREE.PerspectiveCamera(44, 16 / 9, 0.1, 80);

    // Lighting: warm crisp convenience store interior with rich contrast (no washed-out fog)
    const hemiLight = new THREE.HemisphereLight('#fff3dc', '#7a6349', 0.62);
    hemiLight.position.set(0, 12, 8);
    scene.add(hemiLight);

    const sunLight = new THREE.DirectionalLight('#ffe6bd', 1.05);
    sunLight.position.set(-7, 15, 13);
    sunLight.castShadow = true;
    sunLight.shadow.mapSize.width = settings.quality === 'high' ? 2048 : 1024;
    sunLight.shadow.mapSize.height = settings.quality === 'high' ? 2048 : 1024;
    sunLight.shadow.camera.near = 2;
    sunLight.shadow.camera.far = 38;
    sunLight.shadow.camera.left = -14;
    sunLight.shadow.camera.right = 14;
    sunLight.shadow.camera.top = 16;
    sunLight.shadow.camera.bottom = -14;
    sunLight.shadow.bias = -0.0008;
    scene.add(sunLight);

    const fillLight = new THREE.DirectionalLight('#8ec5f0', 0.28);
    fillLight.position.set(10, 8, -4);
    scene.add(fillLight);

    // Warm interior pendant lights
    const lampPositions = [[-4.5, 4.3, 6.2], [2.5, 4.3, 6.2], [4.5, 4.3, 12.0], [-4.5, 4.3, 13.5]];
    lampPositions.forEach(([lx, ly, lz]) => {
        const pt = new THREE.PointLight('#ffdca0', 0.45, 13, 1.5);
        pt.position.set(lx, ly - 0.5, lz);
        scene.add(pt);
    });

    function flatMat(color, opts = {}) {
        return new THREE.MeshStandardMaterial({
            color,
            roughness: opts.roughness ?? 0.82,
            metalness: opts.metalness ?? 0.05,
            flatShading: opts.flatShading !== false,
            transparent: Boolean(opts.transparent),
            opacity: opts.opacity ?? 1,
            emissive: opts.emissive ? new THREE.Color(opts.emissive) : new THREE.Color('#000000'),
            emissiveIntensity: opts.emissiveIntensity ?? 0,
        });
    }

    function createTileTexture() {
        const c = document.createElement('canvas');
        c.width = 256; c.height = 256;
        const g = c.getContext('2d');
        g.fillStyle = '#d6be96';
        g.fillRect(0, 0, 256, 256);
        g.fillStyle = '#cab086';
        g.fillRect(0, 0, 128, 128);
        g.fillRect(128, 128, 128, 128);
        g.strokeStyle = '#a88f68';
        g.lineWidth = 4;
        g.strokeRect(2, 2, 124, 124);
        g.strokeRect(130, 2, 124, 124);
        g.strokeRect(2, 130, 124, 124);
        g.strokeRect(130, 130, 124, 124);
        const tex = new THREE.CanvasTexture(c);
        tex.wrapS = tex.wrapT = THREE.RepeatWrapping;
        tex.repeat.set(9, 9);
        tex.encoding = THREE.sRGBEncoding;
        return tex;
    }

    function createSignTexture(title, subtitle, bg, fg, accent = '#f6d488') {
        const c = document.createElement('canvas');
        c.width = 512; c.height = 160;
        const g = c.getContext('2d');
        g.fillStyle = bg;
        g.fillRect(0, 0, 512, 160);
        g.strokeStyle = accent;
        g.lineWidth = 8;
        g.strokeRect(8, 8, 496, 144);
        g.fillStyle = accent;
        g.font = '800 56px Inter, Segoe UI, sans-serif';
        g.textAlign = 'center';
        g.textBaseline = 'middle';
        g.fillText(title, 256, subtitle ? 64 : 82);
        if (subtitle) {
            g.fillStyle = fg;
            g.font = '700 24px Inter, Segoe UI, sans-serif';
            g.fillText(subtitle, 256, 118);
        }
        const tex = new THREE.CanvasTexture(c);
        tex.encoding = THREE.sRGBEncoding;
        return tex;
    }

    function createBadgeSprite(text, bg = '#0d1a2ee0', color = '#eef6ff', border = '#5fd8ff') {
        const c = document.createElement('canvas');
        c.width = 384; c.height = 84;
        const g = c.getContext('2d');
        const draw = (label, nextBg = bg, nextColor = color, nextBorder = border) => {
            g.clearRect(0, 0, 384, 84);
            g.fillStyle = nextBg;
            g.beginPath();
            g.roundRect(12, 12, 360, 60, 18);
            g.fill();
            g.strokeStyle = nextBorder;
            g.lineWidth = 4;
            g.stroke();
            g.fillStyle = nextColor;
            g.font = '800 26px Inter, Segoe UI, sans-serif';
            g.textAlign = 'center';
            g.textBaseline = 'middle';
            g.fillText(label, 192, 43);
        };
        draw(text);
        const tex = new THREE.CanvasTexture(c);
        tex.encoding = THREE.sRGBEncoding;
        const mat = new THREE.SpriteMaterial({ map: tex, transparent: true, depthTest: false });
        const sprite = new THREE.Sprite(mat);
        sprite.scale.set(2.15, 0.47, 1);
        sprite.userData.updateText = (nextLabel, nextBg, nextColor, nextBorder) => {
            draw(nextLabel, nextBg || bg, nextColor || color, nextBorder || border);
            tex.needsUpdate = true;
        };
        return sprite;
    }

    // Floating popups (+Rp 6.000, +8 Air Mineral!, etc.)
    const floatingPopups = [];
    function spawnPopup(x, y, z, text, color = '#9bf5c8', bg = '#102925e8', border = '#4be39f') {
        const sprite = createBadgeSprite(text, bg, color, border);
        sprite.position.set(x, y, z);
        sprite.scale.set(2.35, 0.52, 1);
        scene.add(sprite);
        floatingPopups.push({ sprite, age: 0, duration: 1.85, startY: y });
    }

    // =========================================================================
    // 3D PRODUCT MESHES & CRATES
    // =========================================================================
    const PRODUCT_COLORS = {
        1: { main: '#3ca7db', accent: '#e7f8ff', label: 'AIR' },
        2: { main: '#d95343', accent: '#ffd369', label: 'MIE' },
        3: { main: '#b97a42', accent: '#f6d59a', label: 'ROTI' },
        4: { main: '#ece5cf', accent: '#56a3b8', label: 'SUSU' },
        5: { main: '#4eb39c', accent: '#f7d89c', label: 'TEH' },
    };

    function createProductMesh(itemId, scale = 1) {
        const g = new THREE.Group();
        const pal = PRODUCT_COLORS[itemId] || PRODUCT_COLORS[1];
        if (itemId === 1 || itemId === 5) {
            // Bottle (Air Mineral / Es Teh Manis)
            const body = new THREE.Mesh(new THREE.CylinderGeometry(0.085, 0.095, 0.27, 7), flatMat(pal.main, { roughness: 0.45 }));
            body.position.y = 0.14; body.castShadow = true;
            const label = new THREE.Mesh(new THREE.CylinderGeometry(0.091, 0.092, 0.09, 7), flatMat(pal.accent));
            label.position.y = 0.14;
            const neck = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.075, 0.06, 6), flatMat(pal.main, { roughness: 0.45 }));
            neck.position.y = 0.30;
            const cap = new THREE.Mesh(new THREE.CylinderGeometry(0.042, 0.042, 0.035, 6), flatMat(itemId === 1 ? '#1f70a8' : '#b87a3b'));
            cap.position.y = 0.34;
            g.add(body, label, neck, cap);
        } else if (itemId === 2) {
            // Noodle cup / pack (Mie Instan)
            const pack = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.21, 0.16), flatMat(pal.main));
            pack.position.y = 0.11; pack.castShadow = true;
            const band = new THREE.Mesh(new THREE.BoxGeometry(0.248, 0.07, 0.168), flatMat(pal.accent));
            band.position.y = 0.13;
            g.add(pack, band);
        } else if (itemId === 3) {
            // Chocolate Bread loaf (Roti Cokelat)
            const base = new THREE.Mesh(new THREE.BoxGeometry(0.25, 0.15, 0.16), flatMat('#c98749'));
            base.position.y = 0.08; base.castShadow = true;
            const top = new THREE.Mesh(new THREE.CylinderGeometry(0.082, 0.082, 0.25, 6), flatMat('#7c4628'));
            top.rotation.z = Math.PI / 2; top.position.y = 0.15;
            const wrap = new THREE.Mesh(new THREE.BoxGeometry(0.09, 0.18, 0.175), flatMat(pal.accent));
            wrap.position.y = 0.10;
            g.add(base, top, wrap);
        } else {
            // Milk carton (Susu UHT)
            const box = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.25, 0.15), flatMat(pal.main));
            box.position.y = 0.125; box.castShadow = true;
            const gable = new THREE.Mesh(new THREE.ConeGeometry(0.115, 0.09, 4), flatMat(pal.accent));
            gable.rotation.y = Math.PI / 4; gable.position.y = 0.29;
            const stripe = new THREE.Mesh(new THREE.BoxGeometry(0.186, 0.08, 0.156), flatMat(pal.accent));
            stripe.position.y = 0.13;
            g.add(box, gable, stripe);
        }
        g.scale.setScalar(scale);
        return g;
    }

    function createSupplyCrateMesh(itemId) {
        const g = new THREE.Group();
        const pal = PRODUCT_COLORS[itemId] || PRODUCT_COLORS[1];
        const carton = new THREE.Mesh(new THREE.BoxGeometry(0.56, 0.42, 0.44), flatMat('#c48c53'));
        carton.castShadow = true; carton.receiveShadow = true;
        const tape = new THREE.Mesh(new THREE.BoxGeometry(0.11, 0.43, 0.45), flatMat('#e2c693'));
        const badge = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.16, 0.455), flatMat(pal.main));
        badge.position.y = 0.02;
        // Two sample items peeking out of the open top
        const itemA = createProductMesh(itemId, 0.78);
        itemA.position.set(-0.12, 0.14, 0);
        const itemB = createProductMesh(itemId, 0.78);
        itemB.position.set(0.12, 0.14, 0);
        g.add(carton, tape, badge, itemA, itemB);
        return g;
    }

    function createShoppingBasketMesh() {
        const g = new THREE.Group();
        const body = new THREE.Mesh(new THREE.BoxGeometry(0.34, 0.22, 0.24), flatMat('#d96846'));
        body.castShadow = true;
        const rim = new THREE.Mesh(new THREE.BoxGeometry(0.37, 0.04, 0.27), flatMat('#f2b677'));
        rim.position.y = 0.11;
        const handle = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.03, 0.03), flatMat('#444c59'));
        handle.position.set(0, 0.22, 0);
        const sideL = new THREE.Mesh(new THREE.BoxGeometry(0.03, 0.12, 0.03), flatMat('#444c59'));
        sideL.position.set(-0.14, 0.16, 0);
        const sideR = sideL.clone(); sideR.position.x = 0.14;
        const itemSlot = new THREE.Group();
        itemSlot.position.set(0, 0.02, 0);
        g.add(body, rim, handle, sideL, sideR, itemSlot);
        g.userData.itemSlot = itemSlot;
        return g;
    }

    function createPaperBagMesh() {
        const g = new THREE.Group();
        const bag = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.34, 0.18), flatMat('#d4a36a'));
        bag.castShadow = true;
        const stripe = new THREE.Mesh(new THREE.BoxGeometry(0.29, 0.07, 0.185), flatMat('#2a7a78'));
        stripe.position.y = 0.02;
        const handle = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.08, 0.03), flatMat('#9b6c3e'));
        handle.position.set(0, 0.2, 0);
        g.add(bag, stripe, handle);
        return g;
    }

    // =========================================================================
    // LOW-POLY FLAT-SHADED ARTICULATED CHARACTER BUILDER (NON-AI INDIE STYLE)
    // =========================================================================
    function createLowPolyCharacter(profile) {
        const rootGroup = new THREE.Group();
        const scale = profile.scale || 1;
        rootGroup.scale.setScalar(scale);

        // Soft grounding shadow disc
        const shadowDisc = new THREE.Mesh(
            new THREE.CircleGeometry(0.46, 12),
            new THREE.MeshBasicMaterial({ color: '#2b241d', transparent: true, opacity: 0.26, depthWrite: false })
        );
        shadowDisc.rotation.x = -Math.PI / 2;
        shadowDisc.position.y = 0.015;
        rootGroup.add(shadowDisc);

        const hips = new THREE.Group();
        hips.position.y = 0.78;
        rootGroup.add(hips);

        // Pelvis
        const pelvis = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.16, 0.25), flatMat(profile.pantsColor || '#2a374b'));
        pelvis.castShadow = true;
        hips.add(pelvis);

        // Torso
        const torsoGroup = new THREE.Group();
        torsoGroup.position.y = 0.08;
        hips.add(torsoGroup);

        const torso = new THREE.Mesh(new THREE.BoxGeometry(0.48, 0.56, 0.28), flatMat(profile.shirtColor || '#3366c2'));
        torso.position.y = 0.28;
        torso.castShadow = true;
        torso.receiveShadow = true;
        torsoGroup.add(torso);

        // Collar / inner shirt detail
        const collar = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.08, 0.29), flatMat(profile.accentColor || '#edf4ff'));
        collar.position.set(0, 0.54, 0.01);
        torsoGroup.add(collar);

        // Optional Apron (for Cashier Rina)
        if (profile.apronColor) {
            const apronFront = new THREE.Mesh(new THREE.BoxGeometry(0.44, 0.58, 0.05), flatMat(profile.apronColor));
            apronFront.position.set(0, 0.22, 0.155);
            apronFront.castShadow = true;
            const pocket = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.13, 0.03), flatMat('#1b5d5e'));
            pocket.position.set(0, 0.06, 0.185);
            const nametag = new THREE.Mesh(new THREE.BoxGeometry(0.11, 0.055, 0.02), flatMat('#ffe399'));
            nametag.position.set(0.11, 0.39, 0.185);
            torsoGroup.add(apronFront, pocket, nametag);
        }

        // Optional Backpack (for Player)
        if (profile.backpack) {
            const pack = new THREE.Mesh(new THREE.BoxGeometry(0.34, 0.40, 0.18), flatMat('#23384c'));
            pack.position.set(0, 0.30, -0.22);
            pack.castShadow = true;
            const packPocket = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.16, 0.06), flatMat('#3b718b'));
            packPocket.position.set(0, 0.21, -0.32);
            torsoGroup.add(pack, packPocket);
        }

        // Head (faceted low-poly, minimalist clean face — NOT Pixar/clay!)
        const headGroup = new THREE.Group();
        headGroup.position.set(0, 0.60, 0);
        torsoGroup.add(headGroup);

        const neck = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.09, 0.09, 6), flatMat(profile.skinColor || '#e2b58e'));
        neck.position.y = 0.02;
        headGroup.add(neck);

        const headMesh = new THREE.Mesh(new THREE.DodecahedronGeometry(0.21, 0), flatMat(profile.skinColor || '#e2b58e', { roughness: 0.88 }));
        headMesh.scale.set(0.95, 1.05, 0.96);
        headMesh.position.y = 0.22;
        headMesh.castShadow = true;
        headGroup.add(headMesh);

        // Minimalist geometric eyes (clean indie game look)
        const eyeMat = flatMat('#1d2433', { roughness: 0.5 });
        const eyeL = new THREE.Mesh(new THREE.BoxGeometry(0.042, 0.042, 0.03), eyeMat);
        eyeL.position.set(-0.07, 0.23, 0.185);
        const eyeR = eyeL.clone();
        eyeR.position.x = 0.07;
        headGroup.add(eyeL, eyeR);

        // Optional glasses
        if (profile.glasses) {
            const frameMat = flatMat('#222a38');
            const rimL = new THREE.Mesh(new THREE.BoxGeometry(0.085, 0.06, 0.02), frameMat);
            rimL.position.set(-0.075, 0.23, 0.195);
            const rimR = rimL.clone(); rimR.position.x = 0.075;
            const bridge = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.018, 0.02), frameMat);
            bridge.position.set(0, 0.24, 0.198);
            headGroup.add(rimL, rimR, bridge);
        }

        // Hair / Hijab / Cap styles
        const hairColor = profile.hairColor || '#2a2220';
        const style = profile.hairStyle || 'short';
        if (style === 'hijab') {
            const hijabColor = profile.hijabColor || '#6f9c8b';
            const wrap = new THREE.Mesh(new THREE.DodecahedronGeometry(0.235, 0), flatMat(hijabColor));
            wrap.position.set(0, 0.23, -0.02);
            wrap.scale.set(1.03, 1.08, 1.04);
            const drape = new THREE.Mesh(new THREE.ConeGeometry(0.26, 0.34, 7), flatMat(hijabColor));
            drape.position.set(0, 0.04, -0.01);
            headGroup.add(wrap, drape);
        } else if (style === 'bun') {
            const hairTop = new THREE.Mesh(new THREE.DodecahedronGeometry(0.22, 0), flatMat(hairColor));
            hairTop.position.set(0, 0.27, -0.03);
            hairTop.scale.set(1.0, 0.85, 1.0);
            const bun = new THREE.Mesh(new THREE.DodecahedronGeometry(0.11, 0), flatMat(hairColor));
            bun.position.set(0, 0.38, -0.17);
            headGroup.add(hairTop, bun);
        } else if (style === 'bob') {
            const hairMain = new THREE.Mesh(new THREE.BoxGeometry(0.43, 0.32, 0.39), flatMat(hairColor));
            hairMain.position.set(0, 0.24, -0.05);
            headGroup.add(hairMain);
        } else if (style === 'cap') {
            const capColor = profile.capColor || '#c94c4c';
            const dome = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.22, 0.14, 7), flatMat(capColor));
            dome.position.set(0, 0.35, -0.01);
            const brim = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.03, 0.20), flatMat(capColor));
            brim.position.set(0, 0.30, 0.19);
            headGroup.add(dome, brim);
        } else if (style === 'curly') {
            const puff = new THREE.Mesh(new THREE.IcosahedronGeometry(0.24, 0), flatMat(hairColor));
            puff.position.set(0, 0.30, -0.04);
            headGroup.add(puff);
        } else {
            // Short faceted hair
            const crown = new THREE.Mesh(new THREE.BoxGeometry(0.41, 0.16, 0.38), flatMat(hairColor));
            crown.position.set(0, 0.34, -0.02);
            const backHair = new THREE.Mesh(new THREE.BoxGeometry(0.39, 0.22, 0.15), flatMat(hairColor));
            backHair.position.set(0, 0.22, -0.15);
            headGroup.add(crown, backHair);
        }

        // Articulated Arms
        function makeArm(side) {
            const pivot = new THREE.Group();
            pivot.position.set(side * 0.31, 0.48, 0);
            const upper = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.30, 0.14), flatMat(profile.sleeveColor || profile.shirtColor || '#3366c2'));
            upper.position.y = -0.13;
            upper.castShadow = true;
            const lower = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.24, 0.12), flatMat(profile.skinColor || '#e2b58e'));
            lower.position.y = -0.37;
            lower.castShadow = true;
            const hand = new THREE.Mesh(new THREE.BoxGeometry(0.11, 0.10, 0.11), flatMat(profile.skinColor || '#e2b58e'));
            hand.position.y = -0.50;
            pivot.add(upper, lower, hand);
            return pivot;
        }
        const leftArm = makeArm(-1);
        const rightArm = makeArm(1);
        torsoGroup.add(leftArm, rightArm);

        // Sockets for holding items/crates/bags
        const carrySocket = new THREE.Group();
        carrySocket.position.set(0, 0.22, 0.44);
        torsoGroup.add(carrySocket);

        const rightHandSocket = new THREE.Group();
        rightHandSocket.position.set(0, -0.52, 0.12);
        rightArm.add(rightHandSocket);

        const leftHandSocket = new THREE.Group();
        leftHandSocket.position.set(0, -0.52, 0.10);
        leftArm.add(leftHandSocket);

        // Articulated Legs
        function makeLeg(side) {
            const pivot = new THREE.Group();
            pivot.position.set(side * 0.12, -0.04, 0);
            const thigh = new THREE.Mesh(new THREE.BoxGeometry(0.16, 0.40, 0.17), flatMat(profile.pantsColor || '#2a374b'));
            thigh.position.y = -0.20;
            thigh.castShadow = true;
            const shin = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.30, 0.15), flatMat(profile.pantsColor || '#2a374b'));
            shin.position.y = -0.52;
            shin.castShadow = true;
            const shoe = new THREE.Mesh(new THREE.BoxGeometry(0.16, 0.11, 0.25), flatMat(profile.shoeColor || '#ecece4'));
            shoe.position.set(0, -0.69, 0.04);
            shoe.castShadow = true;
            pivot.add(thigh, shin, shoe);
            return pivot;
        }
        const leftLeg = makeLeg(-1);
        const rightLeg = makeLeg(1);
        hips.add(leftLeg, rightLeg);

        rootGroup.userData.rig = {
            hips, torsoGroup, headGroup, leftArm, rightArm, leftLeg, rightLeg,
            carrySocket, rightHandSocket, leftHandSocket,
        };
        return rootGroup;
    }

    function animateCharacterRig(charMesh, opts) {
        const rig = charMesh.userData.rig;
        if (!rig) return;
        const t = opts.time || 0;
        const speed = opts.moving ? (opts.sprinting ? 13.5 : 8.5) : 0;
        const swing = opts.moving ? Math.sin(opts.step * speed) * (opts.sprinting ? 0.85 : 0.58) : 0;
        const bob = opts.moving ? Math.abs(Math.cos(opts.step * speed)) * 0.06 : Math.sin(t * 2.2) * 0.015;

        rig.hips.position.y = 0.78 + bob;
        rig.leftLeg.rotation.x = swing;
        rig.rightLeg.rotation.x = -swing;

        // Torso & arms
        let torsoLean = opts.moving ? (opts.sprinting ? 0.12 : 0.05) : 0;
        let lArmX = -swing * 0.75;
        let rArmX = swing * 0.75;
        let lArmZ = 0.08;
        let rArmZ = -0.08;

        if (opts.carryingCrate) {
            // Both arms raised holding crate in front
            lArmX = -1.18 + Math.sin(opts.step * speed) * 0.06;
            rArmX = -1.18 - Math.sin(opts.step * speed) * 0.06;
            lArmZ = -0.22;
            rArmZ = 0.22;
            torsoLean = -0.05;
        } else if (opts.carryingItem) {
            rArmX = -0.95;
            rArmZ = 0.12;
        }

        if (opts.holdingBasket) {
            lArmX = -0.28;
            lArmZ = 0.14;
        }

        if (opts.holdingBag) {
            rArmX = -0.22;
            rArmZ = -0.14;
        }

        if (opts.reachAmount > 0) {
            const r = opts.reachAmount;
            torsoLean = r * 0.24;
            rArmX = -1.45 * r + rArmX * (1 - r);
            if (opts.twoHandReach) {
                lArmX = -1.35 * r + lArmX * (1 - r);
            }
        }

        if (opts.waveAmount > 0) {
            rArmX = -2.35;
            rArmZ = -0.35 + Math.sin(t * 14) * 0.28;
        }

        rig.torsoGroup.rotation.x += (torsoLean - rig.torsoGroup.rotation.x) * 0.25;
        rig.leftArm.rotation.x += (lArmX - rig.leftArm.rotation.x) * 0.28;
        rig.rightArm.rotation.x += (rArmX - rig.rightArm.rotation.x) * 0.28;
        rig.leftArm.rotation.z += (lArmZ - rig.leftArm.rotation.z) * 0.25;
        rig.rightArm.rotation.z += (rArmZ - rig.rightArm.rotation.z) * 0.25;
        rig.headGroup.rotation.y = opts.headLookY || 0;
    }

    // =========================================================================
    // BUILD 3D STORE ENVIRONMENT
    // =========================================================================
    const rackDynamicGroups = {}; // object.id -> THREE.Group containing live 3D stock items
    const highlightRings = {};
    let scannerLaserMesh = null;
    let scannerGlowLight = null;
    let cashierCounterItemSlot = null;

    function buildStore() {
        // Floor
        const floor = new THREE.Mesh(
            new THREE.PlaneGeometry(20.4, 19.6),
            new THREE.MeshStandardMaterial({ map: createTileTexture(), roughness: 0.72, metalness: 0.04 })
        );
        floor.rotation.x = -Math.PI / 2;
        floor.position.set(0, 0, 9.5);
        floor.receiveShadow = true;
        scene.add(floor);

        // Exterior sidewalk outside entrance
        const sidewalk = new THREE.Mesh(new THREE.PlaneGeometry(34, 10), flatMat('#b7b0a5', { roughness: 0.95 }));
        sidewalk.rotation.x = -Math.PI / 2;
        sidewalk.position.set(0, -0.02, 24);
        sidewalk.receiveShadow = true;
        scene.add(sidewalk);

        // Walls (rich warm cream + deep teal wainscot; open cutaway front so camera is never blocked)
        const wallMat = flatMat('#d9c5a3', { roughness: 0.9 });
        const trimMat = flatMat('#1f4e68');
        const backWall = new THREE.Mesh(new THREE.BoxGeometry(20.6, 4.6, 0.5), wallMat);
        backWall.position.set(0, 2.3, -0.25); backWall.receiveShadow = true;
        scene.add(backWall);

        const leftWall = new THREE.Mesh(new THREE.BoxGeometry(0.5, 4.6, 19.6), wallMat);
        leftWall.position.set(-10.25, 2.3, 9.5); leftWall.receiveShadow = true;
        scene.add(leftWall);

        const rightWall = new THREE.Mesh(new THREE.BoxGeometry(0.5, 4.6, 19.6), wallMat);
        rightWall.position.set(10.25, 2.3, 9.5); rightWall.receiveShadow = true;
        scene.add(rightWall);

        // Baseboard stripe along back & side walls
        const stripe = new THREE.Mesh(new THREE.BoxGeometry(20.2, 0.85, 0.08), trimMat);
        stripe.position.set(0, 0.45, 0.04);
        scene.add(stripe);

        // Clean low doorway threshold & welcome mat at z = 18.6 (no overhead beam blocking camera!)
        const frameMat = flatMat('#2a3b4c');
        for (const side of [-1, 1]) {
            const curb = new THREE.Mesh(new THREE.BoxGeometry(6.8, 0.16, 0.22), frameMat);
            curb.position.set(side * 6.5, 0.08, 19.05);
            scene.add(curb);
            const bollard = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.55, 0.24), frameMat);
            bollard.position.set(side * 3.0, 0.28, 19.05);
            scene.add(bollard);
        }
        const welcomeMat = new THREE.Mesh(new THREE.BoxGeometry(3.6, 0.03, 1.25), flatMat('#1f4e68'));
        welcomeMat.position.set(0, 0.015, 18.2);
        scene.add(welcomeMat);

        // RPL MART Main Header Sign
        const mainSign = new THREE.Mesh(
            new THREE.BoxGeometry(5.6, 1.15, 0.22),
            [
                flatMat('#17435e'), flatMat('#17435e'), flatMat('#17435e'), flatMat('#17435e'),
                new THREE.MeshBasicMaterial({ map: createSignTexture('RPL MART', 'FRESH · DAILY · SQL', '#194e70', '#d9f2f5', '#f4d392') }),
                flatMat('#17435e'),
            ]
        );
        mainSign.position.set(0, 3.35, 0.14);
        scene.add(mainSign);

        // Wall posters
        const leftPoster = new THREE.Mesh(
            new THREE.PlaneGeometry(3.0, 1.25),
            new THREE.MeshBasicMaterial({ map: createSignTexture('SQL BASICS', 'SELECT · WHERE · ORDER BY', '#f3e5cb', '#4b433b', '#1d5d79') })
        );
        leftPoster.position.set(-5.6, 2.35, 0.05);
        scene.add(leftPoster);

        const rightPoster = new THREE.Mesh(
            new THREE.PlaneGeometry(3.0, 1.25),
            new THREE.MeshBasicMaterial({ map: createSignTexture('RPL MART', 'LEARN WHILE PLAYING', '#f3e5cb', '#4b433b', '#a65f3d') })
        );
        rightPoster.position.set(5.4, 2.35, 0.05);
        scene.add(rightPoster);

        // Hanging pendant lamps
        lampPositions.forEach(([lx, ly, lz]) => {
            const cord = new THREE.Mesh(new THREE.CylinderGeometry(0.02, 0.02, 1.2, 5), flatMat('#3c352f'));
            cord.position.set(lx, ly + 0.55, lz);
            const shade = new THREE.Mesh(new THREE.ConeGeometry(0.36, 0.28, 7), flatMat('#243b4e'));
            shade.position.set(lx, ly - 0.1, lz);
            const bulb = new THREE.Mesh(new THREE.IcosahedronGeometry(0.12, 0), flatMat('#ffe9a8', { emissive: '#ffdf8c', emissiveIntensity: 0.9 }));
            bulb.position.set(lx, ly - 0.25, lz);
            scene.add(cord, shade, bulb);
        });

        // Potted low-poly plants
        [[-8.9, 7.6], [8.9, 15.2], [-8.9, 17.5]].forEach(([px, pz]) => {
            const pot = new THREE.Mesh(new THREE.CylinderGeometry(0.34, 0.24, 0.55, 7), flatMat('#9b5e40'));
            pot.position.set(px, 0.275, pz); pot.castShadow = true;
            const foliage = new THREE.Mesh(new THREE.DodecahedronGeometry(0.48, 0), flatMat('#4a8e5f'));
            foliage.position.set(px, 0.85, pz); foliage.castShadow = true;
            const topLeaf = new THREE.Mesh(new THREE.DodecahedronGeometry(0.30, 0), flatMat('#68ad6f'));
            topLeaf.position.set(px + 0.12, 1.22, pz - 0.08);
            scene.add(pot, foliage, topLeaf);
        });

        // Stack of red shopping baskets near entrance
        for (let i = 0; i < 3; i++) {
            const b = createShoppingBasketMesh();
            b.position.set(-7.8, 0.14 + i * 0.22, 16.5);
            b.rotation.y = 0.25 * i;
            scene.add(b);
        }

        // Build all 7 interactive store fixtures
        objects.forEach((obj) => {
            // Ground highlight ring for active proximity / objective
            const ring = new THREE.Mesh(
                new THREE.RingGeometry(Math.max(obj.w, obj.d) * 0.55, Math.max(obj.w, obj.d) * 0.68, 24),
                new THREE.MeshBasicMaterial({ color: '#47f0df', transparent: true, opacity: 0, side: THREE.DoubleSide, depthWrite: false })
            );
            ring.rotation.x = -Math.PI / 2;
            ring.position.set(obj.x, 0.025, obj.z + 0.35);
            scene.add(ring);
            highlightRings[obj.id] = ring;

            if (obj.type === 'rack') buildRack(obj);
            else if (obj.type === 'fridge') buildFridge(obj);
            else if (obj.type === 'cashier') buildCashierDesk(obj);
            else if (obj.type === 'terminal') buildTerminal(obj);
            else if (obj.type === 'stockroom') buildStockroom(obj);
        });

        syncShelfProducts();
    }

    function buildRack(obj) {
        const g = new THREE.Group();
        g.position.set(obj.x, 0, obj.z);

        const postMat = flatMat('#2f3f4d');
        const boardMat = flatMat('#b78b5a');
        const base = new THREE.Mesh(new THREE.BoxGeometry(obj.w, 0.18, obj.d), flatMat('#594938'));
        base.position.y = 0.09; base.castShadow = true; base.receiveShadow = true;
        g.add(base);

        for (const sx of [-1, 1]) {
            for (const sz of [-1, 1]) {
                const post = new THREE.Mesh(new THREE.BoxGeometry(0.11, obj.h, 0.11), postMat);
                post.position.set(sx * (obj.w / 2 - 0.08), obj.h / 2, sz * (obj.d / 2 - 0.08));
                post.castShadow = true;
                g.add(post);
            }
        }

        // Back panel of shelf
        const back = new THREE.Mesh(new THREE.BoxGeometry(obj.w - 0.1, obj.h - 0.1, 0.06), flatMat('#dfd2bc'));
        back.position.set(0, obj.h / 2, -obj.d / 2 + 0.06);
        g.add(back);

        // 3 shelf levels
        [0.52, 1.18, 1.84].forEach((sy) => {
            const plank = new THREE.Mesh(new THREE.BoxGeometry(obj.w - 0.08, 0.09, obj.d - 0.04), boardMat);
            plank.position.y = sy; plank.castShadow = true; plank.receiveShadow = true;
            const priceStrip = new THREE.Mesh(new THREE.BoxGeometry(obj.w - 0.08, 0.07, 0.04), flatMat('#2c6b7a'));
            priceStrip.position.set(0, sy - 0.01, obj.d / 2);
            g.add(plank, priceStrip);
        });

        // Header label sign
        const header = new THREE.Mesh(
            new THREE.BoxGeometry(obj.w * 0.85, 0.34, 0.08),
            new THREE.MeshBasicMaterial({ map: createSignTexture(obj.label.toUpperCase(), '', '#244b5e', '#fff', '#f5da9a') })
        );
        header.position.set(0, obj.h + 0.22, 0);
        g.add(header);

        const dyn = new THREE.Group();
        g.add(dyn);
        rackDynamicGroups[obj.id] = dyn;
        scene.add(g);
    }

    function buildFridge(obj) {
        const g = new THREE.Group();
        g.position.set(obj.x, 0, obj.z);

        const body = new THREE.Mesh(new THREE.BoxGeometry(obj.w, obj.h, obj.d), flatMat('#367580'));
        body.position.y = obj.h / 2; body.castShadow = true; body.receiveShadow = true;
        g.add(body);

        const cavity = new THREE.Mesh(new THREE.BoxGeometry(obj.w - 0.28, obj.h - 0.55, 0.3), flatMat('#d9f7fa', { emissive: '#9be7f2', emissiveIntensity: 0.32 }));
        cavity.position.set(0, obj.h / 2 - 0.05, obj.d / 2 - 0.14);
        g.add(cavity);

        const glass = new THREE.Mesh(
            new THREE.BoxGeometry(obj.w - 0.24, obj.h - 0.5, 0.05),
            new THREE.MeshStandardMaterial({ color: '#c4f4ff', transparent: true, opacity: 0.32, roughness: 0.1 })
        );
        glass.position.set(0, obj.h / 2 - 0.05, obj.d / 2 + 0.04);
        const handle = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.65, 0.08), flatMat('#e6eff2'));
        handle.position.set(obj.w / 2 - 0.24, 1.35, obj.d / 2 + 0.09);
        g.add(glass, handle);

        const header = new THREE.Mesh(
            new THREE.BoxGeometry(obj.w + 0.06, 0.36, 0.14),
            new THREE.MeshBasicMaterial({ map: createSignTexture('COLD DRINKS', '', '#1d5d6b', '#e5ffff', '#86f2ff') })
        );
        header.position.set(0, obj.h + 0.16, obj.d / 2 - 0.05);
        g.add(header);

        const dyn = new THREE.Group();
        g.add(dyn);
        rackDynamicGroups[obj.id] = dyn;
        scene.add(g);
    }

    function buildCashierDesk(obj) {
        const g = new THREE.Group();
        g.position.set(obj.x, 0, obj.z);

        const deskBody = new THREE.Mesh(new THREE.BoxGeometry(obj.w, obj.h, obj.d), flatMat('#8b5638'));
        deskBody.position.y = obj.h / 2; deskBody.castShadow = true; deskBody.receiveShadow = true;
        g.add(deskBody);

        // Decorative wood slats on front
        for (let i = -3; i <= 3; i++) {
            const slat = new THREE.Mesh(new THREE.BoxGeometry(0.12, obj.h - 0.22, 0.05), flatMat('#ba8455'));
            slat.position.set(i * 0.42, obj.h / 2, obj.d / 2 + 0.02);
            g.add(slat);
        }

        const top = new THREE.Mesh(new THREE.BoxGeometry(obj.w + 0.18, 0.12, obj.d + 0.14), flatMat('#e5be84'));
        top.position.y = obj.h + 0.06; top.castShadow = true; top.receiveShadow = true;
        g.add(top);

        // POS Monitor & Stand
        const stand = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.32, 0.14), flatMat('#2c3944'));
        stand.position.set(0.68, obj.h + 0.26, -0.15);
        const monitor = new THREE.Mesh(new THREE.BoxGeometry(0.66, 0.44, 0.10), flatMat('#1b2a38'));
        monitor.position.set(0.68, obj.h + 0.56, -0.15);
        monitor.rotation.y = -0.18;
        const screen = new THREE.Mesh(
            new THREE.PlaneGeometry(0.56, 0.34),
            new THREE.MeshBasicMaterial({ map: createSignTexture('RPL POS', 'READY', '#133d4b', '#b8f7eb', '#6ef5d6') })
        );
        screen.position.set(0.68, obj.h + 0.56, -0.09);
        screen.rotation.y = -0.18;
        g.add(stand, monitor, screen);

        // Barcode Scanner + animated green laser beam
        const scannerBase = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.08, 0.34), flatMat('#2a3d4a'));
        scannerBase.position.set(-0.52, obj.h + 0.14, 0.08);
        const scannerGlass = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.02, 0.22), flatMat('#42e3d0', { emissive: '#22d4be', emissiveIntensity: 0.45 }));
        scannerGlass.position.set(-0.52, obj.h + 0.19, 0.08);
        g.add(scannerBase, scannerGlass);

        scannerLaserMesh = new THREE.Mesh(
            new THREE.ConeGeometry(0.26, 0.55, 4),
            new THREE.MeshBasicMaterial({ color: '#39ff9d', transparent: true, opacity: 0, side: THREE.DoubleSide, depthWrite: false })
        );
        scannerLaserMesh.position.set(-0.52, obj.h + 0.46, 0.08);
        scannerLaserMesh.rotation.x = Math.PI;
        g.add(scannerLaserMesh);

        scannerGlowLight = new THREE.PointLight('#39ff9d', 0, 3.5);
        scannerGlowLight.position.set(obj.x - 0.52, obj.h + 0.45, obj.z + 0.08);
        scene.add(scannerGlowLight);

        // Slot on counter where scanned item briefly appears
        cashierCounterItemSlot = new THREE.Group();
        cashierCounterItemSlot.position.set(-0.52, obj.h + 0.22, 0.08);
        g.add(cashierCounterItemSlot);

        // Stack of kraft bags ready behind counter
        const bagStack = createPaperBagMesh();
        bagStack.position.set(-1.18, obj.h + 0.26, -0.2);
        bagStack.rotation.y = 0.3;
        g.add(bagStack);

        scene.add(g);
    }

    function buildTerminal(obj) {
        const g = new THREE.Group();
        g.position.set(obj.x, 0, obj.z);

        const desk = new THREE.Mesh(new THREE.BoxGeometry(obj.w, 1.02, obj.d), flatMat('#597685'));
        desk.position.y = 0.51; desk.castShadow = true; desk.receiveShadow = true;
        const monitor = new THREE.Mesh(new THREE.BoxGeometry(1.06, 0.64, 0.12), flatMat('#162c40'));
        monitor.position.set(0, 1.42, -0.15); monitor.castShadow = true;
        const screen = new THREE.Mesh(
            new THREE.PlaneGeometry(0.94, 0.52),
            new THREE.MeshBasicMaterial({ map: createSignTexture('SQL LAB', 'SELECT * FROM barang', '#0d3145', '#93f4df', '#6ae8ff') })
        );
        screen.position.set(0, 1.42, -0.08);
        const kb = new THREE.Mesh(new THREE.BoxGeometry(0.68, 0.05, 0.28), flatMat('#cfd8e0'));
        kb.position.set(0, 1.05, 0.22);
        g.add(desk, monitor, screen, kb);
        scene.add(g);
    }

    function buildStockroom(obj) {
        const g = new THREE.Group();
        g.position.set(obj.x, 0, obj.z);

        // Wooden pallets
        const pallet = new THREE.Mesh(new THREE.BoxGeometry(obj.w, 0.16, obj.d), flatMat('#9a734a'));
        pallet.position.y = 0.08; pallet.receiveShadow = true;
        g.add(pallet);

        // Stacked cardboard supply crates
        const crates = [
            [-0.68, 0.38, -0.35, 1], [0.02, 0.38, -0.35, 2], [0.72, 0.38, -0.35, 3],
            [-0.55, 0.38, 0.42, 4], [0.22, 0.38, 0.42, 5],
            [-0.32, 0.82, -0.32, 1], [0.40, 0.82, -0.32, 2],
        ];
        crates.forEach(([cx, cy, cz, id]) => {
            const c = createSupplyCrateMesh(id);
            c.position.set(cx, cy, cz);
            c.rotation.y = (id % 3 - 1) * 0.08;
            g.add(c);
        });

        const sign = new THREE.Mesh(
            new THREE.BoxGeometry(2.3, 0.42, 0.1),
            new THREE.MeshBasicMaterial({ map: createSignTexture('STOCKROOM', 'PICK UP CRATES [E]', '#5f4630', '#ffecc7', '#ffcf78') })
        );
        sign.position.set(0, 2.35, -obj.d / 2 + 0.08);
        g.add(sign);

        scene.add(g);
    }

    function syncShelfProducts() {
        objects.forEach((obj) => {
            const dyn = rackDynamicGroups[obj.id];
            if (!dyn) return;
            while (dyn.children.length) dyn.remove(dyn.children[0]);

            const groupIds = rackProducts[obj.id] || [];
            if (obj.type === 'rack') {
                const levels = [0.57, 1.23, 1.89];
                levels.forEach((sy, levelIdx) => {
                    const itemId = groupIds[levelIdx % groupIds.length];
                    const stock = Number(state.inventory?.[itemId] ?? 0);
                    const count = stock > 0 ? Math.min(5, Math.max(1, Math.ceil(stock / 3))) : 0;
                    for (let slot = 0; slot < count; slot++) {
                        const px = -((count - 1) * 0.42) / 2 + slot * 0.42;
                        const mesh = createProductMesh(itemId, 1.0);
                        mesh.position.set(px, sy, 0.22);
                        dyn.add(mesh);
                    }
                });
            } else if (obj.type === 'fridge') {
                const levels = [0.46, 1.06, 1.66];
                levels.forEach((sy, levelIdx) => {
                    const itemId = groupIds[levelIdx % groupIds.length];
                    const stock = Number(state.inventory?.[itemId] ?? 0);
                    const count = stock > 0 ? Math.min(4, Math.max(1, Math.ceil(stock / 3))) : 0;
                    for (let slot = 0; slot < count; slot++) {
                        const px = -((count - 1) * 0.38) / 2 + slot * 0.38;
                        const mesh = createProductMesh(itemId, 0.92);
                        mesh.position.set(px, sy, obj.d / 2 - 0.16);
                        dyn.add(mesh);
                    }
                });
            }
        });
    }

    // =========================================================================
    // PLAYER CHARACTER + PHYSICAL CARRY / PICK / PLACE SYSTEM
    // =========================================================================
    player.mesh = createLowPolyCharacter({
        shirtColor: '#2d66c7',
        sleeveColor: '#295cb5',
        accentColor: '#98c7ff',
        pantsColor: '#263447',
        shoeColor: '#f2f2e9',
        skinColor: '#e2b58e',
        hairColor: '#2d221f',
        hairStyle: 'short',
        backpack: true,
        scale: 1.02,
    });
    player.mesh.position.set(player.x, 0, player.z);
    scene.add(player.mesh);

    const playerTag = createBadgeSprite('YOU', '#152b4ad8', '#f5f9ff', '#62b6ff');
    playerTag.position.set(0, 2.18, 0);
    playerTag.scale.set(0.76, 0.19, 1);
    player.mesh.add(playerTag);

    function updateCarryUI() {
        const pill = $('#world-carry-pill');
        if (!pill) return;
        if (!player.carrying) {
            pill.hidden = true;
            pill.innerHTML = '';
            return;
        }
        const item = products[player.carrying.itemId];
        const label = player.carrying.kind === 'crate'
            ? `Carrying: ${item?.nama_barang || 'Supply'} crate`
            : `Holding: ${item?.nama_barang || 'Item'}`;
        pill.hidden = false;
        pill.innerHTML = `<i></i> ${label}`;
    }

    function setPlayerCarrying(itemId, kind) {
        clearPlayerCarrying();
        if (!itemId) return;
        const rig = player.mesh.userData.rig;
        let mesh;
        if (kind === 'crate') {
            mesh = createSupplyCrateMesh(itemId);
            rig.carrySocket.add(mesh);
        } else {
            mesh = createProductMesh(itemId, 1.15);
            rig.rightHandSocket.add(mesh);
        }
        player.carrying = { itemId, kind, mesh };
        updateCarryUI();
    }

    function clearPlayerCarrying() {
        if (!player.carrying) return;
        const rig = player.mesh.userData.rig;
        if (player.carrying.mesh?.parent) player.carrying.mesh.parent.remove(player.carrying.mesh);
        while (rig.carrySocket.children.length) rig.carrySocket.remove(rig.carrySocket.children[0]);
        while (rig.rightHandSocket.children.length) rig.rightHandSocket.remove(rig.rightHandSocket.children[0]);
        player.carrying = null;
        updateCarryUI();
    }

    function startPlayerAction(type, duration, faceX, faceZ, onComplete) {
        if (faceX !== null && faceZ !== null) {
            player.targetFacing = Math.atan2(faceX - player.x, -(faceZ - player.z));
        }
        player.action = { type, progress: 0, duration, onComplete };
    }

    // =========================================================================
    // DEDICATED CASHIER NPC ("RINA") + CHECKOUT INTERACTION
    // =========================================================================
    const cashierNpc = {
        x: 4.8,
        z: 10.95,
        facing: Math.PI, // faces +z (towards waiting customer & front counter)
        state: 'idle',   // 'idle' | 'scanning' | 'handing' | 'waving'
        timer: 0,
        mesh: null,
        badge: null,
    };

    cashierNpc.mesh = createLowPolyCharacter({
        shirtColor: '#f2f0e6',
        sleeveColor: '#f2f0e6',
        apronColor: '#257d7a',
        pantsColor: '#2b3442',
        shoeColor: '#363b45',
        skinColor: '#e4b792',
        hairColor: '#2a1f1c',
        hairStyle: 'bun',
        scale: 0.98,
    });
    cashierNpc.mesh.position.set(cashierNpc.x, 0, cashierNpc.z);
    cashierNpc.mesh.rotation.y = 0; // faces +z
    scene.add(cashierNpc.mesh);

    cashierNpc.badge = createBadgeSprite('Rina · Cashier', '#10353be0', '#d8fff8', '#48e5cf');
    cashierNpc.badge.position.set(0, 2.22, 0);
    cashierNpc.badge.scale.set(1.32, 0.28, 1);
    cashierNpc.mesh.add(cashierNpc.badge);

    function triggerCashierScanAnimation(itemId, customerName, amountText, onDone) {
        cashierNpc.state = 'scanning';
        cashierNpc.timer = 1.15;
        cashierNpc.badge.userData.updateText('Scanning item...', '#103b31e8', '#9effd3', '#39ff9d');

        // Put item on counter scanner
        if (cashierCounterItemSlot) {
            while (cashierCounterItemSlot.children.length) cashierCounterItemSlot.remove(cashierCounterItemSlot.children[0]);
            if (itemId) {
                const m = createProductMesh(itemId, 1.15);
                cashierCounterItemSlot.add(m);
            }
        }
        setTimeout(() => {
            if (cashierCounterItemSlot) {
                while (cashierCounterItemSlot.children.length) cashierCounterItemSlot.remove(cashierCounterItemSlot.children[0]);
            }
            cashierNpc.state = 'handing';
            cashierNpc.timer = 0.55;
            cashierNpc.badge.userData.updateText(`Thank you, ${customerName}!`, '#153a4ce8', '#e5f9ff', '#62d7ff');
            spawnPopup(4.8, 2.65, 12.1, amountText || 'Order Served!');
            if (onDone) onDone();
            setTimeout(() => {
                cashierNpc.state = 'idle';
                cashierNpc.badge.userData.updateText('Rina · Cashier', '#10353be0', '#d8fff8', '#48e5cf');
            }, 1300);
        }, 680);
    }

    // =========================================================================
    // DYNAMIC, VARIED AUTONOMOUS CUSTOMER NPCs
    // =========================================================================
    const SHIRT_PALETTE = ['#e0785a', '#e8b948', '#569c87', '#4e6fa8', '#996fb8', '#c95c68', '#5f8754', '#d4874c', '#3c8ea8'];
    const PANTS_PALETTE = ['#2d3a4f', '#3d3935', '#524b3f', '#242c3b', '#4d5d6e'];
    const SKIN_PALETTE = ['#f0c8a5', '#e2b48d', '#d19b72', '#b9825a', '#f3d2b5'];
    const HAIR_PALETTE = ['#241c1a', '#3b2820', '#4f3626', '#1b1d24', '#694732'];
    const HIJAB_PALETTE = ['#6f9c8b', '#c78c8c', '#4c6582', '#c9b38c', '#8a739e'];
    const HAIR_STYLES = ['short', 'bob', 'bun', 'hijab', 'cap', 'curly'];
    const AMBIENT_NAMES = ['Dina', 'Fajar', 'Laras', 'Raka', 'Putri', 'Bagas', 'Citra', 'Ilham', 'Maya', 'Kevin'];
    let customerUid = 1;

    function generateCustomerProfile(name, seedOffset = 0) {
        const hash = Array.from(name).reduce((acc, ch) => acc * 31 + ch.charCodeAt(0), 7) + seedOffset * 17 + customerUid * 13;
        const pick = (arr, salt) => arr[Math.abs(hash + salt * 29) % arr.length];
        const hairStyle = pick(HAIR_STYLES, 3);
        return {
            shirtColor: pick(SHIRT_PALETTE, 1),
            pantsColor: pick(PANTS_PALETTE, 2),
            skinColor: pick(SKIN_PALETTE, 4),
            hairColor: pick(HAIR_PALETTE, 5),
            hairStyle,
            hijabColor: pick(HIJAB_PALETTE, 6),
            capColor: pick(SHIRT_PALETTE, 7),
            glasses: Math.abs(hash) % 3 === 0,
            shoeColor: Math.abs(hash) % 2 === 0 ? '#ebe8df' : '#323842',
            scale: 0.93 + (Math.abs(hash) % 12) * 0.01,
        };
    }

    function rackForItem(itemId) {
        if (itemId === 1 || itemId === 4) return objects.find((o) => o.id === 'rack-left');
        if (itemId === 2 || itemId === 3) return objects.find((o) => o.id === 'rack-mid-left');
        return objects.find((o) => o.id === 'rack-mid');
    }

    const activeCustomers = [];

    function spawnCustomer({ name, itemId, qty = 1, isMissionQueue = false, startAtCashier = false }) {
        const uid = customerUid++;
        const profile = generateCustomerProfile(name, uid);
        const mesh = createLowPolyCharacter(profile);
        const rig = mesh.userData.rig;

        // Give customer a low-poly shopping basket in left hand
        const basket = createShoppingBasketMesh();
        basket.scale.setScalar(0.88);
        basket.position.set(0, -0.06, 0.04);
        rig.leftHandSocket.add(basket);

        const targetRack = rackForItem(itemId) || objects[0];
        const startX = startAtCashier ? 4.4 : (-1.6 + (uid % 4) * 1.0);
        const startZ = startAtCashier ? 13.75 : 18.6;
        mesh.position.set(startX, 0, startZ);
        scene.add(mesh);

        const item = products[itemId];
        let badge = null;
        if (isMissionQueue) {
            const badgeText = `${name} · ${item?.nama_barang || 'Item'} x${qty}`;
            badge = createBadgeSprite(badgeText, '#2b1e10e0', '#ffe7b3', '#ffb85c');
            badge.position.set(0, 2.22, 0);
            badge.scale.set(1.65, 0.33, 1);
            mesh.add(badge);
        }

        const npc = {
            uid,
            name,
            itemId,
            qty,
            isMissionQueue,
            mesh,
            badge,
            basket,
            x: startX,
            z: startZ,
            facing: 0,
            step: 0,
            moving: false,
            reachAmount: 0,
            holdingBag: false,
            state: startAtCashier ? 'queued' : 'walking_to_rack',
            waitTimer: 0,
            targetX: targetRack.x + ((uid % 3) - 1) * 0.45,
            targetZ: targetRack.z + 1.55,
            speed: 2.15 + (uid % 4) * 0.22,
        };

        if (startAtCashier) {
            const picked = createProductMesh(itemId, 0.72);
            basket.userData.itemSlot.add(picked);
            npc.facing = 0; // face cashier desk (-z)
            mesh.rotation.y = Math.PI;
        }

        activeCustomers.push(npc);
        return npc;
    }

    function ensureCustomers() {
        // 1. Ensure active mission queue customer matches state.waiting
        const existingQueue = activeCustomers.find((c) => c.isMissionQueue && c.state !== 'exiting');
        if (state.waiting) {
            if (!existingQueue || existingQueue.name !== state.waiting.name) {
                if (existingQueue) {
                    existingQueue.isMissionQueue = false;
                    existingQueue.state = 'exiting';
                    existingQueue.targetX = 0;
                    existingQueue.targetZ = 18.9;
                }
                spawnCustomer({
                    name: state.waiting.name,
                    itemId: Number(state.waiting.item_id) || 1,
                    qty: Number(state.waiting.qty) || 1,
                    isMissionQueue: true,
                    startAtCashier: !existingQueue && activeCustomers.length === 0,
                });
            }
        }

        // 2. Keep 3 ambient varied shoppers browsing the store so it feels alive
        const ambientCount = activeCustomers.filter((c) => !c.isMissionQueue && c.state !== 'exiting').length;
        for (let i = ambientCount; i < 3; i++) {
            const name = AMBIENT_NAMES[Math.floor(Math.random() * AMBIENT_NAMES.length)];
            const itemId = (Math.floor(Math.random() * 5) % 5) + 1;
            const c = spawnCustomer({ name, itemId, qty: 1, isMissionQueue: false });
            // Spread initial spawns nicely inside the store on first load
            if (activeCustomers.length <= 4) {
                c.x = -5.5 + i * 4.8;
                c.z = 9.5 + (i % 2) * 3.2;
                c.mesh.position.set(c.x, 0, c.z);
            }
        }
    }

    function updateCustomers(delta, nowSec) {
        for (let i = activeCustomers.length - 1; i >= 0; i--) {
            const c = activeCustomers[i];
            c.moving = false;
            c.reachAmount = Math.max(0, c.reachAmount - delta * 3.2);

            const moveToward = (tx, tz, stopDist = 0.25) => {
                const dx = tx - c.x;
                const dz = tz - c.z;
                const dist = Math.hypot(dx, dz);
                if (dist <= stopDist) return true;
                const stepDist = Math.min(dist, c.speed * delta);
                const nx = c.x + (dx / dist) * stepDist;
                const nz = c.z + (dz / dist) * stepDist;
                // Gentle avoidance of other NPCs
                let pushX = 0, pushZ = 0;
                for (const other of activeCustomers) {
                    if (other === c) continue;
                    const ox = nx - other.x, oz = nz - other.z;
                    const od = Math.hypot(ox, oz);
                    if (od > 0.001 && od < 0.95) {
                        pushX += (ox / od) * (0.95 - od) * 1.4 * delta;
                        pushZ += (oz / od) * (0.95 - od) * 1.4 * delta;
                    }
                }
                c.x = Math.max(-9.0, Math.min(9.0, nx + pushX));
                c.z = Math.max(1.5, Math.min(19.2, nz + pushZ));
                c.facing = Math.atan2(dx, -dz);
                c.moving = true;
                c.step += delta;
                return false;
            };

            if (c.state === 'walking_to_rack') {
                if (moveToward(c.targetX, c.targetZ, 0.35)) {
                    c.state = 'picking';
                    c.waitTimer = 1.45;
                    c.facing = 0; // face rack (-z)
                }
            } else if (c.state === 'picking') {
                c.waitTimer -= delta;
                c.reachAmount = Math.sin(Math.min(1, (1.45 - c.waitTimer) / 1.0) * Math.PI);
                if (c.waitTimer <= 0.7 && c.basket.userData.itemSlot.children.length === 0) {
                    const picked = createProductMesh(c.itemId, 0.72);
                    c.basket.userData.itemSlot.add(picked);
                }
                if (c.waitTimer <= 0) {
                    if (c.isMissionQueue) {
                        c.state = 'walking_to_cashier';
                        c.targetX = 4.45;
                        c.targetZ = 13.75;
                    } else if (Math.random() < 0.55) {
                        // Browse a second rack or chiller fridge
                        const nextId = ((c.itemId + Math.floor(Math.random() * 4)) % 5) + 1;
                        c.itemId = nextId;
                        const nextRack = Math.random() < 0.35 ? objects.find((o) => o.id === 'fridge') : rackForItem(nextId);
                        c.targetX = nextRack.x + (Math.random() - 0.5) * 0.9;
                        c.targetZ = nextRack.z + 1.65;
                        c.state = 'walking_to_rack_2';
                    } else {
                        c.state = 'ambient_checkout';
                        c.targetX = 5.65;
                        c.targetZ = 13.85;
                    }
                }
            } else if (c.state === 'walking_to_rack_2') {
                if (moveToward(c.targetX, c.targetZ, 0.35)) {
                    c.state = 'picking_2';
                    c.waitTimer = 1.3;
                    c.facing = 0;
                }
            } else if (c.state === 'picking_2') {
                c.waitTimer -= delta;
                c.reachAmount = Math.sin(Math.min(1, (1.3 - c.waitTimer) / 1.0) * Math.PI);
                if (c.waitTimer <= 0) {
                    c.state = 'ambient_checkout';
                    c.targetX = 5.75;
                    c.targetZ = 13.85;
                }
            } else if (c.state === 'walking_to_cashier') {
                if (moveToward(c.targetX, c.targetZ, 0.28)) {
                    c.state = 'queued';
                    c.facing = 0; // face cashier Rina
                }
            } else if (c.state === 'queued') {
                c.facing = 0;
                // Gentle impatient bob/look while waiting
            } else if (c.state === 'ambient_checkout') {
                if (moveToward(c.targetX, c.targetZ, 0.32)) {
                    c.state = 'ambient_paying';
                    c.waitTimer = 1.6;
                    c.facing = 0;
                }
            } else if (c.state === 'ambient_paying') {
                c.waitTimer -= delta;
                if (c.waitTimer <= 0.8 && !c.holdingBag) {
                    giveCustomerPaperBag(c);
                }
                if (c.waitTimer <= 0) {
                    c.state = 'exiting';
                    c.targetX = (Math.random() - 0.5) * 1.4;
                    c.targetZ = 19.1;
                }
            } else if (c.state === 'exiting') {
                if (moveToward(c.targetX, c.targetZ, 0.35)) {
                    scene.remove(c.mesh);
                    activeCustomers.splice(i, 1);
                    continue;
                }
            }

            c.mesh.position.set(c.x, 0, c.z);
            const targetRotY = Math.PI - c.facing;
            const rotDiff = ((targetRotY - c.mesh.rotation.y + Math.PI * 3) % (Math.PI * 2)) - Math.PI;
            c.mesh.rotation.y += rotDiff * Math.min(1, delta * 9);

            animateCharacterRig(c.mesh, {
                time: nowSec + c.uid,
                moving: c.moving,
                sprinting: false,
                step: c.step,
                holdingBasket: !c.holdingBag,
                holdingBag: c.holdingBag,
                reachAmount: c.reachAmount,
                headLookY: c.state === 'queued' ? Math.sin(nowSec * 1.4 + c.uid) * 0.22 : 0,
            });
        }

        ensureCustomers();
    }

    function giveCustomerPaperBag(customer) {
        const rig = customer.mesh.userData.rig;
        if (!rig) return;
        while (rig.leftHandSocket.children.length) rig.leftHandSocket.remove(rig.leftHandSocket.children[0]);
        while (rig.rightHandSocket.children.length) rig.rightHandSocket.remove(rig.rightHandSocket.children[0]);
        const bag = createPaperBagMesh();
        bag.position.set(0, -0.06, 0.04);
        rig.rightHandSocket.add(bag);
        customer.holdingBag = true;
    }

    // =========================================================================
    // COLLISION DETECTION (AABB)
    // =========================================================================
    function collidesWithObjects(nx, nz, radius = 0.48) {
        if (nx < -9.25 || nx > 9.25 || nz < 0.85 || nz > 18.1) return true;
        for (const obj of objects) {
            const halfW = obj.w / 2 + radius;
            const halfD = obj.d / 2 + radius;
            if (Math.abs(nx - obj.x) < halfW && Math.abs(nz - obj.z) < halfD) return true;
        }
        return false;
    }

    // =========================================================================
    // INTERACTION LOGIC (PRESERVES ALL 5 MISSIONS + ADDS PHYSICAL PICK/CARRY)
    // =========================================================================
    function objectiveObject() {
        if (player.carrying?.kind === 'crate') {
            return rackForItem(player.carrying.itemId) || objects[0];
        }
        if ([1, 5].includes(Number(state.highestLevel)) && state.queryPassed?.[String(state.highestLevel)]) {
            return objects.find((item) => item.type === 'stockroom');
        }
        if (Number(state.highestLevel) === 1) return objects.find((item) => item.id === 'rack-left');
        if (Number(state.highestLevel) >= 2) return objects.find((item) => item.type === 'cashier');
        return null;
    }

    function nearestInteraction() {
        let nearest = null;
        let distance = Infinity;
        for (const object of objects) {
            const dx = Math.max(0, Math.abs(player.x - object.x) - object.w / 2);
            const dz = Math.max(0, Math.abs(player.z - object.z) - object.d / 2);
            const d = Math.hypot(dx, dz);
            if (d < distance) { nearest = object; distance = d; }
        }
        if (distance > 1.95) return null;
        return { ...nearest, distance };
    }

    function chooseRestockProduct(object) {
        let candidates = (object.type === 'rack' || object.type === 'fridge')
            ? productsList.filter((item) => rackProducts[object.id]?.includes(item.id))
            : object.type === 'stockroom' ? productsList : [];

        if (Number(state.highestLevel) === 1) {
            candidates = candidates.filter((item) => Number(state.inventory[item.id]) < item.stok_minimum
                && !(state.restockedItems || []).includes(item.id));
            candidates.sort((a, b) => Number(state.inventory[a.id]) - Number(state.inventory[b.id]) || a.id - b.id);
            return candidates.find((item) => item.id === Number(selected.itemId)) || candidates[0] || null;
        }

        if (Number(state.highestLevel) === 5) {
            const priority = productsList.filter((item) => Number(state.inventory[item.id]) < item.stok_minimum)
                .sort((a, b) => (b.stok_minimum - Number(state.inventory[b.id])) - (a.stok_minimum - Number(state.inventory[a.id])) || a.nama_barang.localeCompare(b.nama_barang))[0];
            if (object.type === 'stockroom') return priority || null;
            return candidates.find((item) => item.id === priority?.id) || null;
        }

        const selectedItem = productsList.find((item) => item.id === Number(selected.itemId));
        return candidates.find((item) => item.id === selectedItem?.id) || candidates[0] || null;
    }

    function updateInteraction(interaction) {
        selected.interaction = interaction;
        const text = $('#world-interaction-text');
        const key = $('#world-interaction-key');
        const button = $('#world-interaction-button');
        if (!interaction) {
            text.textContent = player.carrying
                ? `Carrying ${products[player.carrying.itemId]?.nama_barang || 'item'} · walk to a rack and press E`
                : 'Approach a rack, stockroom, cashier, or terminal';
            key.textContent = 'E';
            button.hidden = true;
            return;
        }

        key.textContent = 'E';
        button.hidden = false;
        const restockUnlocked = (state.highestLevel === 1 || state.highestLevel === 5) && state.queryPassed?.[String(state.highestLevel)];

        if (interaction.type === 'terminal') {
            text.textContent = 'SQL Terminal · press E to open';
            button.textContent = 'Open terminal';
        } else if (interaction.type === 'cashier') {
            text.textContent = state.waiting
                ? `Cashier Rina · press E to serve ${state.waiting.name}`
                : 'Cashier desk · queue empty';
            button.textContent = 'Serve customer';
        } else if (interaction.type === 'stockroom') {
            if (player.carrying) {
                text.textContent = 'Stockroom · press E to put down crate';
                button.textContent = 'Put down';
            } else {
                const targetItem = chooseRestockProduct(interaction) || productsList[0];
                text.textContent = `Stockroom · press E to pick up ${targetItem?.nama_barang || 'supply'} crate`;
                button.textContent = 'Pick up crate';
            }
        } else {
            // Rack or fridge
            if (player.carrying) {
                const carried = products[player.carrying.itemId];
                text.textContent = `${interaction.label} · press E to place ${carried?.nama_barang || 'item'}`;
                button.textContent = 'Place on shelf';
            } else {
                const item = chooseRestockProduct(interaction) || products[rackProducts[interaction.id]?.[0]];
                if (restockUnlocked && item) {
                    text.textContent = `${interaction.label} · press E to restock ${item.nama_barang}`;
                    button.textContent = 'Restock';
                } else {
                    text.textContent = `${interaction.label} · press E to grab ${item?.nama_barang || 'item'}`;
                    button.textContent = 'Grab item';
                }
            }
        }
    }

    function interact() {
        if (player.action || selected.running) return;
        const object = selected.interaction || nearestInteraction();
        if (!object) {
            if (player.carrying) {
                clearPlayerCarrying();
                toast('Item put away.');
            } else {
                toast('Approach a rack, stockroom, cashier, or terminal to interact.');
            }
            return;
        }

        if (object.type === 'terminal') {
            openTerminal();
            return;
        }

        if (object.type === 'cashier') {
            handleServeCustomer();
            return;
        }

        const restockUnlocked = (state.highestLevel === 1 || state.highestLevel === 5) && state.queryPassed?.[String(state.highestLevel)];

        if (object.type === 'stockroom') {
            if (player.carrying) {
                startPlayerAction('place', 0.45, object.x, object.z, () => {
                    clearPlayerCarrying();
                    toast('Supply crate returned to Stockroom.');
                });
                return;
            }
            const item = chooseRestockProduct(object) || productsList.find((p) => p.id === Number(selected.itemId)) || productsList[0];
            if (!item) { toast('No supply crates available.'); return; }
            selected.itemId = item.id;
            root.querySelectorAll('[data-item-id]').forEach((row) => row.classList.toggle('is-selected', Number(row.dataset.itemId) === item.id));
            startPlayerAction('pick', 0.55, object.x, object.z, () => {
                setPlayerCarrying(item.id, 'crate');
                const destRack = rackForItem(item.id);
                spawnPopup(object.x, 2.2, object.z, `Picked ${item.nama_barang} crate`, '#ffe6a3', '#2e220fe8', '#ffbe55');
                toast(`Picked up ${item.nama_barang} crate! Carry it to ${destRack?.label || 'the shelf'} and press E to restock.`, 'is-success');
            });
            return;
        }

        // Rack or Chiller Fridge
        if (player.carrying) {
            const carriedId = player.carrying.itemId;
            const carriedKind = player.carrying.kind;
            const carriedItem = products[carriedId];
            startPlayerAction('place', 0.58, object.x, object.z, () => {
                clearPlayerCarrying();
                if (carriedKind === 'crate' && restockUnlocked) {
                    gameAction('restock', carriedId);
                    spawnPopup(object.x, 2.55, object.z, `+Restocked ${carriedItem?.nama_barang || 'item'}!`);
                } else if (carriedKind === 'crate') {
                    toast(`Placed ${carriedItem?.nama_barang || 'crate'} on ${object.label}. Run & submit the mission SQL query to record restock!`);
                } else {
                    toast(`Returned ${carriedItem?.nama_barang || 'item'} to ${object.label}.`);
                }
            });
            return;
        }

        // Not carrying anything at a rack:
        const restockTarget = chooseRestockProduct(object);
        if (restockUnlocked && restockTarget) {
            selected.itemId = restockTarget.id;
            root.querySelectorAll('[data-item-id]').forEach((row) => row.classList.toggle('is-selected', Number(row.dataset.itemId) === restockTarget.id));
            // Physical quick restock animation (pick box -> place on shelf -> trigger backend restock)
            setPlayerCarrying(restockTarget.id, 'crate');
            startPlayerAction('place', 0.62, object.x, object.z, () => {
                clearPlayerCarrying();
                gameAction('restock', restockTarget.id);
                spawnPopup(object.x, 2.55, object.z, `+Restocked ${restockTarget.nama_barang}!`);
            });
            return;
        }

        // Otherwise allow physically grabbing a real 3D product from the rack!
        const rackItemIds = rackProducts[object.id] || [1];
        const grabId = rackItemIds.includes(Number(selected.itemId)) ? Number(selected.itemId) : rackItemIds[0];
        const grabItem = products[grabId];
        selected.itemId = grabId;
        root.querySelectorAll('[data-item-id]').forEach((row) => row.classList.toggle('is-selected', Number(row.dataset.itemId) === grabId));
        startPlayerAction('pick', 0.48, object.x, object.z, () => {
            setPlayerCarrying(grabId, 'item');
            toast(`Grabbed ${grabItem?.nama_barang || 'item'} (stock ${state.inventory[grabId]}). Press E at a rack to put it back, or submit the SQL mission first to restock.`);
        });
    }

    async function handleServeCustomer() {
        if (!state.waiting) {
            toast('No customer waiting in queue right now.');
            return;
        }
        const servingName = state.waiting.name;
        const servingItemId = Number(state.waiting.item_id);
        const servingQty = Number(state.waiting.qty) || 1;
        const servingItem = products[servingItemId];
        const total = (servingItem?.harga || 0) * servingQty;
        const queueNpc = activeCustomers.find((c) => c.isMissionQueue);

        const ok = await gameAction('serve_customer');
        if (!ok) return;

        // If queue NPC is still walking, nudge them right to the counter for the visual handoff
        if (queueNpc && queueNpc.state !== 'queued') {
            queueNpc.x = 4.45;
            queueNpc.z = 13.75;
            queueNpc.state = 'queued';
        }

        triggerCashierScanAnimation(servingItemId, servingName, `+${formatMoney(total)} · Served!`, () => {
            if (queueNpc) {
                giveCustomerPaperBag(queueNpc);
                queueNpc.isMissionQueue = false;
                queueNpc.state = 'exiting';
                queueNpc.targetX = 0;
                queueNpc.targetZ = 19.1;
            }
        });
    }

    // =========================================================================
    // MAIN ANIMATION LOOP & RESIZE
    // =========================================================================
    function resize() {
        const rect = canvas.getBoundingClientRect();
        const w = Math.max(1, rect.width);
        const h = Math.max(1, rect.height);
        const cap = settings.quality === 'low' ? 1 : settings.quality === 'high' ? 1.75 : 1.35;
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, cap));
        renderer.setSize(w, h, false);
        renderer.shadowMap.enabled = settings.quality !== 'low';
        threeCamera.aspect = w / h;
        threeCamera.updateProjectionMatrix();
    }

    function drawMiniMap() {
        if (!minimapCanvas || !minimapCtx) return;
        const mapButton = $('[data-toggle-map]');
        const active = settings.miniMap && mapButton?.classList.contains('is-open');
        minimapCanvas.hidden = !active;
        if (!active) return;

        const w = minimapCanvas.width;
        const h = minimapCanvas.height;
        minimapCtx.clearRect(0, 0, w, h);
        minimapCtx.fillStyle = '#091222';
        minimapCtx.fillRect(0, 0, w, h);

        for (const obj of objects) {
            const mx = w * ((obj.x + 10) / 20);
            const my = h * (obj.z / 19);
            minimapCtx.fillStyle = obj.type === 'cashier' ? '#ffc265' : obj.type === 'terminal' ? '#6ce8ff' : '#7f93ba';
            minimapCtx.fillRect(mx - 3, my - 3, 6, 6);
        }
        // Customers
        for (const c of activeCustomers) {
            minimapCtx.fillStyle = c.isMissionQueue ? '#ffbd70' : '#7adcb5';
            minimapCtx.beginPath();
            minimapCtx.arc(w * ((c.x + 10) / 20), h * (c.z / 19), 2.8, 0, Math.PI * 2);
            minimapCtx.fill();
        }
        // Objective
        const obj = objectiveObject();
        if (obj) {
            minimapCtx.fillStyle = '#b98cff';
            minimapCtx.fillRect(w * ((obj.x + 10) / 20) - 3, h * (obj.z / 19) - 3, 6, 6);
        }
        // Player arrow
        const px = w * ((player.x + 10) / 20);
        const py = h * (player.z / 19);
        minimapCtx.save();
        minimapCtx.translate(px, py);
        minimapCtx.rotate(player.facing);
        minimapCtx.fillStyle = '#5ca8ff';
        minimapCtx.beginPath();
        minimapCtx.moveTo(0, -6); minimapCtx.lineTo(4, 5); minimapCtx.lineTo(0, 3); minimapCtx.lineTo(-4, 5);
        minimapCtx.closePath(); minimapCtx.fill();
        minimapCtx.restore();
    }

    function frame(time) {
        const delta = Math.min(0.05, Math.max(0.001, (time - lastFrame) / 1000));
        lastFrame = time;
        const nowSec = time * 0.001;

        simulationSeconds += delta * 30;
        const clockMinutes = Math.floor(simulationSeconds / 60);
        $('#shop-clock').textContent = `${String(Math.floor(clockMinutes / 60) % 24).padStart(2, '0')}:${String(clockMinutes % 60).padStart(2, '0')}`;

        // Player movement & collision
        const panelOpen = !$('[data-shop-panel]').hidden;
        const inputX = (panelOpen || player.action) ? 0 : (keys.has('d') || keys.has('arrowright') ? 1 : 0) - (keys.has('a') || keys.has('arrowleft') ? 1 : 0);
        const inputY = (panelOpen || player.action) ? 0 : (keys.has('s') || keys.has('arrowdown') ? 1 : 0) - (keys.has('w') || keys.has('arrowup') ? 1 : 0);
        const len = Math.hypot(inputX, inputY);
        player.moving = len > 0.05;
        player.sprinting = player.moving && keys.has('shift') && !player.carrying;

        if (player.moving) {
            const speed = (player.sprinting ? 6.1 : player.carrying?.kind === 'crate' ? 3.5 : 4.4) * delta;
            // Rotate movement by camera orbitYaw so W is always camera-forward
            const sinY = Math.sin(cameraState.orbitYaw);
            const cosY = Math.cos(cameraState.orbitYaw);
            const nxDir = (inputX / len) * cosY + (inputY / len) * sinY;
            const nzDir = -(inputX / len) * sinY + (inputY / len) * cosY;

            const tryX = player.x + nxDir * speed;
            const tryZ = player.z + nzDir * speed;
            if (!collidesWithObjects(tryX, player.z)) player.x = tryX;
            if (!collidesWithObjects(player.x, tryZ)) player.z = tryZ;

            player.targetFacing = Math.atan2(nxDir, -nzDir);
            player.step += delta;
        }

        // Player physical pick/place action progress
        let playerReach = 0;
        if (player.action) {
            player.action.progress += delta / player.action.duration;
            playerReach = Math.sin(Math.min(1, player.action.progress) * Math.PI);
            if (player.action.progress >= 1) {
                const done = player.action.onComplete;
                player.action = null;
                if (done) done();
            }
        }

        // Smooth rotation & rig animation for player
        const turnDelta = ((player.targetFacing - player.facing + Math.PI * 3) % (Math.PI * 2)) - Math.PI;
        player.facing += turnDelta * Math.min(1, delta * 11);
        player.mesh.position.set(player.x, 0, player.z);
        player.mesh.rotation.y = Math.PI - player.facing;

        animateCharacterRig(player.mesh, {
            time: nowSec,
            moving: player.moving,
            sprinting: player.sprinting,
            step: player.step,
            carryingCrate: player.carrying?.kind === 'crate',
            carryingItem: player.carrying?.kind === 'item',
            reachAmount: playerReach,
            twoHandReach: player.action?.type === 'place' || player.carrying?.kind === 'crate',
        });

        // Animate Cashier NPC Rina & Scanner Laser
        if (cashierNpc.timer > 0) cashierNpc.timer -= delta;
        const scanningActive = cashierNpc.state === 'scanning';
        if (scannerLaserMesh) {
            scannerLaserMesh.material.opacity = scanningActive ? (0.38 + Math.sin(nowSec * 36) * 0.22) : 0;
        }
        if (scannerGlowLight) {
            scannerGlowLight.intensity = scanningActive ? 1.8 : 0;
        }
        const playerNearCashier = Math.hypot(player.x - cashierNpc.x, player.z - cashierNpc.z) < 3.8;
        animateCharacterRig(cashierNpc.mesh, {
            time: nowSec,
            moving: false,
            step: 0,
            reachAmount: scanningActive ? 0.72 : cashierNpc.state === 'handing' ? 0.55 : 0,
            twoHandReach: scanningActive,
            waveAmount: (!scanningActive && cashierNpc.state === 'idle' && playerNearCashier && !state.waiting) ? 1 : 0,
            headLookY: playerNearCashier ? Math.max(-0.5, Math.min(0.5, (player.x - cashierNpc.x) * 0.16)) : Math.sin(nowSec * 0.9) * 0.18,
        });

        // Update dynamic autonomous customers
        updateCustomers(delta, nowSec);

        // Update floating popups
        for (let i = floatingPopups.length - 1; i >= 0; i--) {
            const p = floatingPopups[i];
            p.age += delta;
            p.sprite.position.y = p.startY + p.age * 0.65;
            p.sprite.material.opacity = Math.max(0, 1 - Math.max(0, p.age - 0.8) / 1.05);
            if (p.age >= p.duration) {
                scene.remove(p.sprite);
                floatingPopups.splice(i, 1);
            }
        }

        // Update proximity & objective ground highlight rings
        const near = nearestInteraction();
        const objTarget = objectiveObject();
        objects.forEach((o) => {
            const ring = highlightRings[o.id];
            if (!ring) return;
            const isNear = near && near.id === o.id;
            const isObj = objTarget && objTarget.id === o.id;
            if (isNear) {
                ring.material.color.set('#47f0df');
                ring.material.opacity = 0.52 + Math.sin(nowSec * 5) * 0.15;
            } else if (isObj) {
                ring.material.color.set('#ffbe55');
                ring.material.opacity = 0.34 + Math.sin(nowSec * 3.5) * 0.15;
            } else {
                ring.material.opacity = 0;
            }
        });

        // Smooth 3rd-person elevated camera follow (warm cozy store framing)
        const zoomFactor = 100 / settings.zoom;
        const dist = 6.3 * zoomFactor;
        const camH = 4.6 * zoomFactor;
        const targetCamX = player.x + Math.sin(cameraState.orbitYaw) * dist;
        const targetCamZ = player.z + Math.cos(cameraState.orbitYaw) * dist;
        const follow = 1 - Math.exp(-delta * (settings.sensitivity * 1.45));

        cameraState.x += (targetCamX - cameraState.x) * follow;
        cameraState.y += (camH - cameraState.y) * follow;
        cameraState.z += (targetCamZ - cameraState.z) * follow;
        cameraState.lookX += (player.x - Math.sin(cameraState.orbitYaw) * 1.8 - cameraState.lookX) * follow;
        cameraState.lookZ += (player.z - Math.cos(cameraState.orbitYaw) * 1.8 - cameraState.lookZ) * follow;

        threeCamera.position.set(cameraState.x, cameraState.y, cameraState.z);
        threeCamera.lookAt(cameraState.lookX, 1.1, cameraState.lookZ);

        renderer.render(scene, threeCamera);
        drawMiniMap();
        updateInteraction(near);

        if (!$('[data-shop-panel]').hidden && !$('[data-panel-view="map"]').hidden) updateMap();
        if (settings.fps) {
            fpsFrames++;
            if (time - fpsLast >= 600) {
                $('#world-fps').querySelector('b').textContent = String(Math.round(fpsFrames * 1000 / (time - fpsLast)));
                fpsFrames = 0;
                fpsLast = time;
            }
        }
        requestAnimationFrame(frame);
    }

    // =========================================================================
    // UI, SQL TERMINAL, API & PANELS (100% COMPATIBLE WITH EXISTING BACKEND)
    // =========================================================================
    function formatMoney(amount) { return `Rp ${new Intl.NumberFormat('id-ID').format(amount || 0)}`; }

    function renderState(next) {
        Object.assign(state, next);
        $('#shop-balance').textContent = formatMoney(state.balance);
        $('#shop-reputation').textContent = state.reputation;
        $('#customer-progress').style.width = `${Math.min(100, state.servedCount * 20)}%`;
        $('#customer-mission-text').textContent = `${state.servedCount}/5 customers served`;
        $('#queue-count').textContent = `${state.queueCount} waiting`;
        const waiting = $('#waiting-customer');
        if (state.waiting) {
            waiting.innerHTML = `<span class="customer-avatar"></span><span><b id="customer-name"></b><small id="customer-order"></small></span>`;
            waiting.querySelector('.customer-avatar').textContent = state.waiting.name.slice(0, 1);
            waiting.querySelector('#customer-name').textContent = state.waiting.name;
            const item = products[state.waiting.item_id];
            waiting.querySelector('#customer-order').textContent = `Looking for ${item?.nama_barang || 'item'} · ${state.waiting.qty} unit(s)`;
        } else {
            waiting.innerHTML = '<span class="customer-empty">Today\'s customer queue is complete. Great job!</span>';
        }
        const serve = $('[data-serve-customer]');
        serve.disabled = !state.waiting;
        for (const [id, qty] of Object.entries(state.inventory || {})) {
            const stock = $(`[data-stock-for="${id}"]`);
            if (stock) stock.textContent = qty;
            const item = products[id];
            const row = $(`[data-item-id="${id}"]`);
            if (row && item) row.classList.toggle('is-low', qty < item.stok_minimum);
        }
        const progress = $('#shopkeeper-game');
        progress.dataset.initialState = JSON.stringify(state);
        if (next.highestLevel) updateMission(next.highestLevel, next.completedLevels || []);
        syncShelfProducts();
        ensureCustomers();
    }

    function updateMission(level, completed) {
        const mission = missions[level];
        if (!mission) return;
        const previous = Number($('#terminal-level').textContent.match(/\d+/)?.[0] || 1);
        $('#terminal-level').textContent = `LEVEL ${level} / 5`;
        $('#terminal-concept').textContent = mission.concept;
        $('#mission-title').textContent = mission.title;
        $('#mission-brief').textContent = mission.brief;
        $('.mission-card .side-card-heading small').textContent = `LEVEL ${level} · ${level < 4 ? 'BEGINNER' : 'INTERMEDIATE'}`;
        $('.mission-card .side-card-heading h2').textContent = `Store Mission · ${mission.title}`;
        $('.mission-action b').textContent = mission.action;
        $('.mission-badge').textContent = `${level}/5`;
        for (const link of root.querySelectorAll('[data-mission-level]')) {
            const n = Number(link.dataset.missionLevel);
            link.classList.toggle('is-complete', completed.includes(n) || n < level);
            link.classList.toggle('is-current', n === level);
            link.classList.toggle('is-locked', n > level);
            link.textContent = completed.includes(n) || n < level ? '✓' : n === level ? String(n) : '⌑';
        }
        if (level !== previous) {
            $('#shop-query').value = mission.starter;
            $('#shop-hint').dataset.hint = '0';
        }
    }

    function toast(message, kind = '') {
        const element = $('#shop-toast');
        element.textContent = message;
        element.className = `world-toast is-visible ${kind}`;
        clearTimeout(selected.toastTimer);
        selected.toastTimer = setTimeout(() => element.classList.remove('is-visible'), 3800);
    }

    async function send(url, payload) {
        const response = await fetch(url, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || `Request failed (${response.status}).`);
        return data;
    }

    function busy(flag) {
        selected.running = flag;
        $('#shop-run').disabled = flag;
        $('#shop-submit').disabled = flag;
        $('[data-serve-customer]').disabled = flag || !state.waiting;
        $('#shop-run').classList.toggle('is-loading', flag);
    }

    function showMessage(message, success = false) {
        const element = $('#terminal-message');
        element.textContent = message;
        element.className = `terminal-message is-visible ${success ? 'is-success' : 'is-error'}`;
        toast(message, success ? 'is-success' : '');
    }

    async function runQuery(submit) {
        if (selected.running) return;
        busy(true);
        $('#terminal-message').classList.remove('is-visible');
        try {
            const start = performance.now();
            const result = await send(root.dataset.queryUrl, { query: $('#shop-query').value, level: state.highestLevel, submit });
            const elapsed = result.elapsed ?? Math.round(performance.now() - start);
            renderResults(result.columns || [], result.rows || [], elapsed);
            if (result.progress) renderState(result.progress);
            showMessage(result.message, result.missionComplete || (submit && result.success && state.highestLevel > Number($('#terminal-level').textContent.match(/\d+/)?.[0] || 0)));
            if (result.success && (state.highestLevel === 1 || state.highestLevel === 5)) {
                selected.interaction = nearestInteraction();
                updateInteraction(selected.interaction);
            }
        } catch (error) { showMessage(error.message, false); }
        finally { busy(false); }
    }

    function renderResults(columns, rows, elapsed) {
        const results = $('#terminal-results');
        results.hidden = false;
        $('#result-count').textContent = `${rows.length} rows · ${elapsed} ms`;
        const head = $('#result-head');
        const body = $('#result-body');
        head.replaceChildren(); body.replaceChildren();
        const headerRow = document.createElement('tr');
        columns.forEach((column) => { const th = document.createElement('th'); th.textContent = column; headerRow.append(th); });
        head.append(headerRow);
        rows.forEach((row) => {
            const tr = document.createElement('tr');
            columns.forEach((column) => { const td = document.createElement('td'); td.textContent = row[column] === null ? 'NULL' : String(row[column] ?? ''); tr.append(td); });
            body.append(tr);
        });
        if (!rows.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = Math.max(1, columns.length);
            td.textContent = 'Query returned no rows.';
            tr.append(td); body.append(tr);
        }
    }

    async function gameAction(action, itemId = null) {
        if (selected.running) return false;
        busy(true);
        try {
            const result = await send(root.dataset.actionUrl, { action, item_id: itemId });
            if (result.progress) renderState(result.progress);
            showMessage(result.message, result.success || result.missionComplete);
            if (result.success || result.missionComplete) toast(result.message, 'is-success');
            return Boolean(result.success || result.missionComplete);
        } catch (error) {
            toast(error.message);
            showMessage(error.message, false);
            return false;
        } finally {
            busy(false);
        }
    }

    function openTerminal() {
        const terminal = $('#shop-terminal');
        terminal.classList.add('is-open');
        $('[data-open-terminal]').setAttribute('aria-expanded', 'true');
        if (window.matchMedia('(max-width: 900px)').matches) document.body.classList.add('shop-terminal-open');
        terminal.scrollIntoView({ behavior: 'smooth', block: window.matchMedia('(max-width: 900px)').matches ? 'start' : 'nearest' });
        setTimeout(() => $('#shop-query').focus({ preventScroll: true }), 250);
    }

    function closeTerminal() {
        $('#shop-terminal').classList.remove('is-open');
        document.body.classList.remove('shop-terminal-open');
        $('[data-open-terminal]').setAttribute('aria-expanded', 'false');
    }

    function openPanel(tab = 'map') {
        const panel = $('[data-shop-panel]');
        panel.hidden = false; root.classList.add('panel-open'); keys.clear(); releaseJoystick(); switchPanel(tab);
        if (tab === 'history') loadHistory(1);
        if (tab === 'settings') fillSettingsForm();
        $('[data-close-panel]').focus();
    }

    function closePanel() { $('[data-shop-panel]').hidden = true; root.classList.remove('panel-open'); keys.clear(); releaseJoystick(); }

    function switchPanel(tab) {
        const titles = { map: 'Store Map', history: 'Query History', settings: 'Settings' };
        $('#shop-panel-title').textContent = titles[tab] || titles.map;
        root.querySelectorAll('[data-panel-tab]').forEach((button) => button.setAttribute('aria-selected', String(button.dataset.panelTab === tab)));
        root.querySelectorAll('[data-panel-view]').forEach((view) => { view.hidden = view.dataset.panelView !== tab; });
        if (tab === 'map') updateMap();
    }

    function mapPoint(x, z) { return { left: `${5 + ((x + 10) / 20) * 90}%`, top: `${5 + (z / 19) * 90}%` }; }

    function updateMap() {
        const playerMarker = $('#map-player');
        const point = mapPoint(player.x, player.z);
        playerMarker.style.left = point.left; playerMarker.style.top = point.top;
        playerMarker.style.transform = `translate(-50%,-50%) rotate(${player.facing}rad)`;
        root.querySelectorAll('[data-map-object]').forEach((button) => {
            const pos = mapPoint(Number(button.dataset.x), Number(button.dataset.z));
            button.style.left = pos.left; button.style.top = pos.top;
        });
        const objective = objectiveObject();
        const objectiveMarker = $('#map-objective');
        objectiveMarker.hidden = !objective;
        if (objective) { const pos = mapPoint(objective.x, objective.z); objectiveMarker.style.left = pos.left; objectiveMarker.style.top = pos.top; }
        const customerMarker = $('#map-customer');
        const qNpc = activeCustomers.find((c) => c.isMissionQueue);
        customerMarker.hidden = !state.waiting || !qNpc;
        if (state.waiting && qNpc) { const pos = mapPoint(qNpc.x, qNpc.z); customerMarker.style.left = pos.left; customerMarker.style.top = pos.top; }
        const mapActive = settings.miniMap && $('[data-toggle-map]').classList.contains('is-open');
        $('[data-toggle-map]').hidden = !settings.miniMap;
        root.classList.toggle('map-hidden', !mapActive);
        if (objective) {
            const distance = Math.hypot(player.x - objective.x, player.z - objective.z);
            $('#map-distance').textContent = `Objective: ${objective.label} · ${distance.toFixed(1)} m from you`;
        }
    }

    function objectDetails(id) {
        const item = objects.find((entry) => entry.id === id);
        if (!item) return;
        const info = { title: item.label, text: '' };
        if (item.type === 'rack') {
            const rackItems = productsList.filter((p) => rackProducts[item.id]?.includes(p.id));
            info.text = rackItems.map((p) => `${p.nama_barang}: ${state.inventory[p.id]} stock${state.inventory[p.id] < p.stok_minimum ? ' · needs restock' : ''}`).join(' · ');
        } else if (item.type === 'cashier') info.text = state.waiting ? `Cashier Rina · ${state.queueCount} waiting, ${state.servedCount} customers served.` : `Cashier Rina · queue empty, ${state.servedCount} served.`;
        else if (item.type === 'terminal') info.text = `Practice terminal ready. Queries run in an in-memory SQLite sandbox at Level ${state.highestLevel}; application database access is unavailable.`;
        else if (item.type === 'stockroom') info.text = `Stockroom · store balance ${formatMoney(state.balance)}. Press E here to pick up a supply crate and carry it to the shelf.`;
        else if (item.type === 'fridge') info.text = `Chiller fridge · ${productsList.filter((p) => p.kategori === 'Minuman').map((p) => `${p.nama_barang} (${state.inventory[p.id]})`).join(', ')}.`;
        $('#map-info-title').textContent = info.title;
        $('#map-info-text').textContent = info.text;
    }

    function applySettings(next) {
        settings = { ...settings, ...next };
        root.querySelectorAll('[data-toggle-map]').forEach((button) => {
            button.classList.toggle('is-open', settings.miniMap);
            button.setAttribute('aria-pressed', String(settings.miniMap));
        });
        $('#world-controls-hint').hidden = !settings.controls;
        $('#world-fps').hidden = !settings.fps;
        resize();
        updateMap();
    }

    function fillSettingsForm() {
        const form = $('#shop-settings');
        form.elements.quality.value = settings.quality;
        form.elements.sensitivity.value = settings.sensitivity;
        form.elements.zoom.value = settings.zoom;
        form.elements.miniMap.checked = settings.miniMap;
        form.elements.controls.checked = settings.controls;
        form.elements.fps.checked = settings.fps;
        $('#camera-sensitivity-value').value = settings.sensitivity;
        $('#camera-sensitivity-value').textContent = settings.sensitivity;
        $('#camera-zoom-value').value = settings.zoom;
        $('#camera-zoom-value').textContent = `${settings.zoom}%`;
    }

    function readSettingsForm() {
        const form = $('#shop-settings');
        return {
            quality: form.elements.quality.value,
            sensitivity: Number(form.elements.sensitivity.value),
            zoom: Number(form.elements.zoom.value),
            miniMap: form.elements.miniMap.checked,
            controls: form.elements.controls.checked,
            fps: form.elements.fps.checked,
        };
    }

    function saveSettings(next = readSettingsForm()) {
        applySettings(next);
        try { localStorage.setItem('dblab-shopkeeper-settings', JSON.stringify(settings)); toast('Settings saved on this device.', 'is-success'); }
        catch (_) { toast('Settings applied, but local storage is blocked by the browser.'); }
        fillSettingsForm();
    }

    function loadHistory(page = 1) {
        historyPage = page;
        const list = $('#history-list');
        list.innerHTML = '<p class="history-empty">Loading history…</p>';
        const params = new URLSearchParams(new FormData($('#history-filters')));
        params.set('page', String(page));
        fetch(`${root.dataset.historyUrl}?${params}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then((response) => { if (!response.ok) throw new Error('Unable to load query history.'); return response.json(); })
            .then(renderHistory).catch((error) => { list.textContent = error.message; });
    }

    function renderHistory(data) {
        const list = $('#history-list');
        list.replaceChildren();
        if (!data.data?.length) { const empty = document.createElement('p'); empty.className = 'history-empty'; empty.textContent = 'No query history matches these filters yet.'; list.append(empty); }
        for (const entry of data.data || []) {
            const card = document.createElement('article'); card.className = 'history-entry';
            const head = document.createElement('div'); head.className = 'history-entry-head';
            const when = document.createElement('time'); when.textContent = entry.created_at ? new Date(entry.created_at).toLocaleString('en-US') : 'Time unavailable'; head.append(when);
            const command = document.createElement('span'); command.textContent = `${entry.command} · Level ${entry.level} · ${entry.mission_title}`; head.append(command);
            const status = document.createElement('span'); status.className = `history-status ${entry.status ? 'is-ok' : ''}`; status.textContent = entry.status ? 'Success' : 'Failed'; head.append(status);
            if (entry.duration_ms !== null) { const time = document.createElement('span'); time.textContent = `${entry.duration_ms} ms`; head.append(time); }
            const sql = document.createElement('code'); sql.className = 'history-query'; sql.textContent = entry.query; card.append(head, sql);
            if (entry.error_message) { const error = document.createElement('p'); error.className = 'history-error'; error.textContent = entry.error_message; card.append(error); }
            const actions = document.createElement('div'); actions.className = 'history-actions';
            const copy = document.createElement('button'); copy.type = 'button'; copy.textContent = 'Copy query';
            copy.addEventListener('click', async () => { try { await navigator.clipboard.writeText(entry.query); toast('Query copied.', 'is-success'); } catch (_) { toast('Clipboard is unavailable in this browser.'); } });
            const reuse = document.createElement('button'); reuse.type = 'button'; reuse.textContent = 'Reuse';
            reuse.addEventListener('click', () => { $('#shop-query').value = entry.query; $('#shop-query').dispatchEvent(new Event('input')); closePanel(); openTerminal(); $('#shop-query').focus({ preventScroll: true }); });
            const detail = document.createElement('details'); detail.className = 'history-detail';
            const summary = document.createElement('summary'); summary.textContent = 'Result details'; detail.append(summary);
            const result = document.createElement('pre'); result.textContent = entry.result_summary ? JSON.stringify(entry.result_summary, null, 2) : (entry.error_message || 'No result summary.'); detail.append(result);
            actions.append(copy, reuse); card.append(actions, detail); list.append(card);
        }
        const pagination = $('#history-pagination');
        pagination.replaceChildren();
        const label = document.createElement('span');
        label.textContent = `Page ${data.current_page || 1} of ${data.last_page || 1} · ${data.total || 0} queries`;
        pagination.append(label);
        if (data.last_page > 1) {
            const previous = document.createElement('button'); previous.type = 'button'; previous.textContent = '← Previous'; previous.disabled = data.current_page <= 1; previous.addEventListener('click', () => loadHistory(data.current_page - 1));
            const next = document.createElement('button'); next.type = 'button'; next.textContent = 'Next →'; next.disabled = data.current_page >= data.last_page; next.addEventListener('click', () => loadHistory(data.current_page + 1));
            pagination.prepend(previous); pagination.append(next);
        }
    }

    function releaseJoystick() {
        root.querySelectorAll('[data-move-key]').forEach((button) => button.classList.remove('is-pressed'));
        for (const key of ['w', 'a', 's', 'd']) keys.delete(key);
    }

    // Optional smooth camera orbit by dragging on the 3D canvas
    canvas.addEventListener('pointerdown', (e) => {
        cameraState.dragging = true;
        cameraState.lastPointerX = e.clientX;
        canvas.setPointerCapture?.(e.pointerId);
    });
    canvas.addEventListener('pointermove', (e) => {
        if (!cameraState.dragging) return;
        const dx = e.clientX - cameraState.lastPointerX;
        cameraState.lastPointerX = e.clientX;
        cameraState.orbitYaw = Math.max(-0.85, Math.min(0.85, cameraState.orbitYaw - dx * 0.0045));
    });
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((ev) => {
        canvas.addEventListener(ev, () => { cameraState.dragging = false; });
    });

    // Event bindings
    $('#shop-run').addEventListener('click', () => runQuery(false));
    $('#shop-submit').addEventListener('click', () => runQuery(true));
    $('[data-open-terminal]').addEventListener('click', openTerminal);
    $('[data-close-terminal]').addEventListener('click', closeTerminal);
    $('[data-serve-customer]').addEventListener('click', handleServeCustomer);
    $('#world-interaction-button').addEventListener('click', interact);
    $('[data-touch-interact]').addEventListener('click', interact);
    $('#shop-hint').addEventListener('click', (event) => {
        const mission = missions[state.highestLevel];
        const hints = (mission.hint || '').split(/(?<=\.)\s+/).filter(Boolean);
        selected.hint = Math.min(Number(event.currentTarget.dataset.hint || 0), Math.max(0, hints.length - 1));
        toast(hints[selected.hint] || mission.hint);
        event.currentTarget.dataset.hint = String(Math.min(selected.hint + 1, Math.max(0, hints.length - 1)));
    });
    $('[data-toggle-map]').addEventListener('click', (event) => { event.currentTarget.classList.toggle('is-open'); updateMap(); });
    $('[data-fullscreen]').addEventListener('click', () => root.requestFullscreen?.());
    $('#schema-toggle').addEventListener('click', (event) => {
        const list = $('#schema-list');
        list.hidden = !list.hidden;
        event.currentTarget.setAttribute('aria-expanded', String(!list.hidden));
        event.currentTarget.textContent = list.hidden ? 'Show tables⌄' : 'Hide tables⌃';
    });
    $('#shop-query').addEventListener('input', (event) => {
        $('#terminal-lines').textContent = Array.from({ length: event.target.value.split('\n').length }, (_, index) => index + 1).join('\n');
    });
    $('#shop-query').addEventListener('keydown', (event) => {
        if (event.key === 'Tab') {
            event.preventDefault();
            const start = event.target.selectionStart;
            const end = event.target.selectionEnd;
            event.target.setRangeText('    ', start, end, 'end');
            event.target.dispatchEvent(new Event('input'));
        }
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') { event.preventDefault(); runQuery(false); }
    });
    root.querySelectorAll('[data-item-id]').forEach((button) => button.addEventListener('click', () => {
        selected.itemId = Number(button.dataset.itemId);
        root.querySelectorAll('[data-item-id]').forEach((row) => row.classList.toggle('is-selected', row === button));
        const item = products[selected.itemId];
        toast(`${item.nama_barang} selected. Approach a rack or Stockroom and press E.`);
    }));
    const runButton = $('[data-touch-run]');
    runButton.addEventListener('pointerdown', (event) => { event.preventDefault(); keys.add('shift'); runButton.setPointerCapture(event.pointerId); });
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((type) => runButton.addEventListener(type, () => keys.delete('shift')));
    root.querySelectorAll('[data-open-panel]').forEach((button) => button.addEventListener('click', () => openPanel(button.dataset.openPanel)));
    root.querySelectorAll('[data-close-panel]').forEach((button) => button.addEventListener('click', closePanel));
    root.querySelectorAll('[data-panel-tab]').forEach((button) => button.addEventListener('click', () => switchPanel(button.dataset.panelTab)));
    root.querySelectorAll('[data-map-object]').forEach((button) => button.addEventListener('click', () => objectDetails(button.dataset.mapObject)));
    $('#history-filters').addEventListener('submit', (event) => { event.preventDefault(); loadHistory(1); });
    $('#shop-settings').addEventListener('input', (event) => {
        if (event.target.name === 'sensitivity') $('#camera-sensitivity-value').textContent = event.target.value;
        if (event.target.name === 'zoom') $('#camera-zoom-value').textContent = `${event.target.value}%`;
        applySettings(readSettingsForm());
    });
    $('#shop-settings').addEventListener('change', () => applySettings(readSettingsForm()));
    $('#shop-settings').addEventListener('submit', (event) => { event.preventDefault(); saveSettings(); });
    $('[data-settings-reset]').addEventListener('click', () => { fillSettingsForm(); saveSettings({ ...defaultSettings }); });
    $('[data-camera-reset]').addEventListener('click', () => {
        player.facing = 0; player.targetFacing = 0; cameraState.orbitYaw = 0;
        updateMap(); toast('Camera reset to starting angle.', 'is-success');
    });
    document.addEventListener('keydown', (event) => {
        if (!root.isConnected) return;
        const target = event.target;
        const typing = target instanceof HTMLElement && (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName));
        if (event.key === 'Escape') { if (!$('[data-shop-panel]').hidden) closePanel(); else closeTerminal(); return; }
        if (typing) return;
        const key = event.key.toLowerCase();
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright', 'shift'].includes(key)) { event.preventDefault(); keys.add(key); }
        if (key === 'e' && !event.repeat) { event.preventDefault(); interact(); }
    });
    document.addEventListener('keyup', (event) => keys.delete(event.key.toLowerCase()));
    window.addEventListener('blur', () => { keys.clear(); releaseJoystick(); });
    window.addEventListener('resize', resize);
    root.querySelectorAll('[data-mission-level]').forEach((link) => link.addEventListener('click', (event) => event.preventDefault()));

    // Boot 3D Store & Start Loop
    buildStore();
    ensureCustomers();
    resize();
    applySettings(settings);
    updateMission(state.highestLevel, state.completedLevels || []);
    requestAnimationFrame(frame);
})();
