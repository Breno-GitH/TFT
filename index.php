<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invasão Alien: Defesa 3D</title>
    <style>
        body { margin: 0; overflow: hidden; font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #1a1c23; color: #f8fafc; font-family: monospace; user-select: none; }
        canvas { display: block; width: 100vw; height: 100vh; }
        
        /* UI OVERLAY */
        #ui-layer { position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; display: flex; flex-direction: column; justify-content: space-between; }
        
        .top-bar { pointer-events: auto; background: rgba(15, 23, 42, 0.95); border-bottom: 2px solid #334155; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 20px rgba(0,0,0,0.5); }
        .stat { margin-right: 20px; font-size: 1.1rem; }
        .gold { color: #fbbf24; font-weight: bold; }
        .health { color: #ef4444; font-weight: bold; }
        .wave { color: #38bdf8; font-weight: bold; }
        .btn-round { background: #38bdf8; color: #1a1c23; border: none; padding: 10px 30px; font-size: 1rem; font-weight: bold; border-radius: 8px; cursor: pointer; transition: 0.2s; }
        .btn-round:hover { background: #7dd3fc; }
        .btn-round:disabled { background: #475569; cursor: not-allowed; }

        .shop-container { pointer-events: auto; background: rgba(15, 23, 42, 0.9); padding: 15px; border-top: 2px solid #334155; display: flex; justify-content: center; gap: 10px; }
        .shop-card { background: #1e293b; border: 2px solid #475569; border-radius: 8px; width: 120px; text-align: center; padding: 10px; cursor: pointer; transition: 0.2s; }
        .shop-card:hover { transform: translateY(-10px); border-color: #3b82f6; }
        .shop-card.selected { border-color: #fbbf24; box-shadow: 0 0 10px rgba(251, 191, 36, 0.5); transform: translateY(-10px); }
        .cost { color: #fbbf24; font-weight: bold; }

        #instruction { position: absolute; top: 80px; left: 50%; transform: translateX(-50%); color: white; font-weight: bold; font-size: 1.1rem; pointer-events: none; text-shadow: 0px 2px 4px rgba(0,0,0,0.8); }
        #gameover { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); display: none; justify-content: center; align-items: center; flex-direction: column; z-index: 100; color: #ef4444; text-align: center; pointer-events: auto; }
    </style>
    
    <script type="importmap">
        {
            "imports": {
                "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
                "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/"
            }
        }
    </script>
</head>
<body>

    <div id="ui-layer">
        <div class="top-bar">
            <div>
                <span class="stat gold">🪙 <span id="ui-gold">30</span></span>
                <span class="stat health">❤️ <span id="ui-health">10</span></span>
                <span class="stat wave">🏆 Round <span id="ui-wave">1</span></span>
            </div>
            <button id="btn-start" class="btn-round">🔥 Iniciar Onda</button>
        </div>
        
        <div id="instruction">Compre uma torre embaixo e clique num quadrado metálico para posicionar!</div>

        <div class="shop-container" id="shop">
            <div class="shop-card" data-type="machine_gun" data-cost="10">
                <div style="font-size: 1.8rem;">🔫</div>
                <strong>Metralha</strong><br>
                <small>Rápida/Pouco Dano</small><br>
                <span class="cost">10 🪙</span>
            </div>
            <div class="shop-card" data-type="cannon" data-cost="20">
                <div style="font-size: 1.8rem;">💣</div>
                <strong>Canhão</strong><br>
                <small>Lenta/Dano Área</small><br>
                <span class="cost">20 🪙</span>
            </div>
        </div>
    </div>

    <div id="gameover">
        <h1 style="font-size: 4rem;">O SETOR FALHOU</h1>
        <p style="font-size: 1.5rem;">Os alienígenas invadiram a colónia.</p>
        <button id="btn-retry" class="btn-round mt-4" style="margin-top: 20px;">🔄 Tentar Novamente</button>
    </div>

    <script type="module">
        import * as THREE from 'three';
        import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

        // --- CONFIGURAÇÃO BÁSICA THREE.JS ---
        const scene = new THREE.Scene();
        scene.background = new THREE.Color(0x1a1c23); 
        
        const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 1000);
        camera.position.set(0, 45, 55); 
        
        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.shadowMap.enabled = true;
        document.body.appendChild(renderer.domElement);

        const controls = new OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;
        controls.maxPolarAngle = Math.PI / 2.3;

        // --- ILUMINAÇÃO ---
        const ambientLight = new THREE.AmbientLight(0xffffff, 0.7);
        scene.add(ambientLight);

        const dirLight = new THREE.DirectionalLight(0xfffbeb, 1.3);
        dirLight.position.set(30, 60, -20);
        dirLight.castShadow = true;
        scene.add(dirLight);

        // --- LÓGICA DO JOGO: ESTADO ---
        let gold = 30;
        let playerHealth = 10;
        let round = 1;
        let phase = 'prep'; // 'prep' ou 'battle'
        
        const entities = {
            tiles: [],
            pathWaypoints: [],
            enemies: [],
            towers: [],
            projectiles: []
        };
        
        const GRID_ROWS = 10;
        const GRID_COLS = 12;
        const TILE_SIZE = 5;
        const boardOffsetZ = (GRID_ROWS * TILE_SIZE) / 2;
        const boardOffsetX = (GRID_COLS * TILE_SIZE) / 2;

        // --- CONSTRUIR O MAPA ---
        const groundGeo = new THREE.PlaneGeometry(100, 100);
        const groundMat = new THREE.MeshStandardMaterial({ color: 0x475569 }); 
        const ground = new THREE.Mesh(groundGeo, groundMat);
        ground.rotation.x = -Math.PI / 2;
        ground.position.y = -0.5;
        ground.receiveShadow = true;
        scene.add(ground);

        // Caminho dos Alienígenas
        entities.pathWaypoints = [
            { x: -25, y: 1, z: 20 }, 
            { x: 10,  y: 1, z: 20 },
            { x: 10,  y: 1, z: 0 },
            { x: -20, y: 1, z: 0 },
            { x: -20, y: 1, z: -20 },
            { x: 25,  y: 1, z: -20 }  
        ];

        // Nascer (Spawn - Vermelho) e Base (Cristal Azul)
        const spawnGeo = new THREE.SphereGeometry(2, 8, 8);
        const spawnMat = new THREE.MeshBasicMaterial({ color: 0xef4444 });
        const spawnPoint = new THREE.Mesh(spawnGeo, spawnMat);
        spawnPoint.position.set(-25, 2, 20);
        scene.add(spawnPoint);

        const crystalGeo = new THREE.IcosahedronGeometry(2.5, 0);
        const crystalMat = new THREE.MeshStandardMaterial({ color: 0x38bdf8, emissive: 0x38bdf8, emissiveIntensity: 1.5, metalness: 1 });
        const crystalBase = new THREE.Mesh(crystalGeo, crystalMat);
        crystalBase.position.set(25, 2.5, -20);
        scene.add(crystalBase);

        function isOnPath(tilePos) {
            const range = TILE_SIZE * 0.9;
            for(let i=0; i<entities.pathWaypoints.length-1; i++) {
                let start = entities.pathWaypoints[i];
                let end = entities.pathWaypoints[i+1];
                let minDistX = Math.min(start.x, end.x);
                let maxDistX = Math.max(start.x, end.x);
                let minDistZ = Math.min(start.z, end.z);
                let maxDistZ = Math.max(start.z, end.z);

                if (tilePos.x >= minDistX - range && tilePos.x <= maxDistX + range &&
                    tilePos.z >= minDistZ - range && tilePos.z <= maxDistZ + range) {
                    return true;
                }
            }
            return false;
        }

        // Criar grelha para posicionamento
        for (let row = 0; row < GRID_ROWS; row++) {
            for (let col = 0; col < GRID_COLS; col++) {
                const tilePos = {
                    x: (col * TILE_SIZE) - boardOffsetX + (TILE_SIZE / 2),
                    y: 0,
                    z: (row * TILE_SIZE) - boardOffsetZ + (TILE_SIZE / 2)
                };

                if (Math.hypot(tilePos.x - spawnPoint.position.x, tilePos.z - spawnPoint.position.z) < TILE_SIZE ||
                    Math.hypot(tilePos.x - crystalBase.position.x, tilePos.z - crystalBase.position.z) < TILE_SIZE) {
                    continue;
                }

                if (!isOnPath(tilePos)) {
                    const tileGeo = new THREE.BoxGeometry(TILE_SIZE * 0.9, 0.5, TILE_SIZE * 0.9);
                    const tileMat = new THREE.MeshStandardMaterial({ color: 0x64748b, roughness: 1 });
                    const tile = new THREE.Mesh(tileGeo, tileMat);
                    tile.position.set(tilePos.x, tilePos.y, tilePos.z);
                    tile.receiveShadow = true;
                    tile.userData = { occupied: false, originalColor: 0x64748b };
                    scene.add(tile);
                    entities.tiles.push(tile);
                }
            }
        }

        // --- SISTEMA DE POSICIONAMENTO ---
        const raycaster = new THREE.Raycaster();
        const mouse = new THREE.Vector2();
        let selectedShopItem = null;

        document.querySelectorAll('.shop-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.shop-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                selectedShopItem = {
                    type: card.dataset.type,
                    cost: parseInt(card.dataset.cost)
                };
                document.getElementById('instruction').innerText = "Clique num quadrado metálico para posicionar!";
            });
        });

        window.addEventListener('pointerdown', (event) => {
            if (!selectedShopItem || event.clientY > window.innerHeight - 130) return; 
            mouse.x = (event.clientX / window.innerWidth) * 2 - 1;
            mouse.y = -(event.clientY / window.innerHeight) * 2 + 1;
            raycaster.setFromCamera(mouse, camera);
            const intersects = raycaster.intersectObjects(entities.tiles);

            if (intersects.length > 0) {
                const clickedTile = intersects[0].object;
                if (!clickedTile.userData.occupied && gold >= selectedShopItem.cost) {
                    gold -= selectedShopItem.cost;
                    updateUI();
                    clickedTile.userData.occupied = true;
                    spawnTower(selectedShopItem.type, clickedTile.position.x, clickedTile.position.z);
                    selectedShopItem = null;
                    document.querySelectorAll('.shop-card').forEach(c => c.classList.remove('selected'));
                    document.getElementById('instruction').innerText = "Torre posicionada! Compre mais ou Inicie a Onda.";
                }
            }
        });

        window.addEventListener('pointermove', (e) => {
             if (!selectedShopItem || e.clientY > window.innerHeight - 130) return;
             mouse.x = (e.clientX / window.innerWidth) * 2 - 1;
             mouse.y = -(e.clientY / window.innerHeight) * 2 + 1;
             raycaster.setFromCamera(mouse, camera);
             const intersects = raycaster.intersectObjects(entities.tiles);
             
             entities.tiles.forEach(t => t.material.color.setHex(t.userData.originalColor)); 
             if (intersects.length > 0) {
                 const tile = intersects[0].object;
                 if (!tile.userData.occupied) tile.material.color.setHex(0xfbbf24); 
             }
        });

        // --- CLASSES DAS ENTIDADES ---
        const alienData = {
            'swarm': { size: 1.5, color: 0xf472b6, hp: 50, speed: 0.1, dropGold: 2 },
            'tank':  { size: 2.5, color: 0x22c55e, hp: 150, speed: 0.05, dropGold: 5 }
        };

        class AlienEnemy {
            constructor(type, x, z) {
                this.data = alienData[type];
                this.hp = this.data.hp + (round * 20); 
                this.active = true;
                
                const unitGroup = new THREE.Group();
                const geo = new THREE.IcosahedronGeometry(this.data.size, 0);
                const mat = new THREE.MeshStandardMaterial({ color: this.data.color, metalness: 0.8, roughness: 0.2, emissive: this.data.color, emissiveIntensity: 0.5 });
                this.mesh = new THREE.Mesh(geo, mat);
                this.mesh.castShadow = true;
                unitGroup.add(this.mesh);

                unitGroup.position.set(x, 2, z); 
                scene.add(unitGroup);
                this.group = unitGroup;
                this.currentWaypoint = 0;
            }

            update() {
                if (!this.active) return;

                let target = entities.pathWaypoints[this.currentWaypoint];
                let dist = Math.hypot(target.x - this.group.position.x, target.z - this.group.position.z);

                if (dist > this.data.speed) {
                    let dirX = (target.x - this.group.position.x) / dist;
                    let dirZ = (target.z - this.group.position.z) / dist;
                    this.group.position.x += dirX * this.data.speed;
                    this.group.position.z += dirZ * this.data.speed;
                    // Rodar um pouco para parecer vivo
                    this.mesh.rotation.x += 0.05;
                    this.mesh.rotation.y += 0.05;
                } else {
                    this.currentWaypoint++;
                    if (this.currentWaypoint >= entities.pathWaypoints.length) {
                        this.active = false;
                        playerHealth--;
                        if(playerHealth <= 0) endGame();
                        updateUI();
                        createParticles(this.group.position.x, this.group.position.z, 0xef4444, 20);
                        scene.remove(this.group);
                    }
                }
            }

            takeDamage(amount) {
                if(!this.active) return;
                this.hp -= amount;
                createParticles(this.group.position.x, this.group.position.z, 0xffffff, 3);
                
                if (this.hp <= 0) {
                    this.active = false;
                    gold += this.data.dropGold;
                    updateUI();
                    createParticles(this.group.position.x, this.group.position.z, this.data.color, 15);
                    scene.remove(this.group);
                }
            }
        }

        const towerData = {
            'machine_gun': { cost: 10, dmg: 10, range: 25, fireRate: 20 }, 
            'cannon':      { cost: 20, dmg: 40, range: 20, fireRate: 60 }
        };

        class HumanTower {
            constructor(type, x, z) {
                this.data = towerData[type];
                this.cooldown = 0;
                this.active = true;

                const towerGroup = new THREE.Group();
                const baseMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 1 });
                
                const baseGeo = new THREE.BoxGeometry(4, 1, 4);
                const base = new THREE.Mesh(baseGeo, baseMat);
                base.position.y = 0.5;
                base.castShadow = true; base.receiveShadow = true;
                towerGroup.add(base);

                const bodyGeo = new THREE.CylinderGeometry(1.5, 2, 4, 16);
                const body = new THREE.Mesh(bodyGeo, baseMat);
                body.position.y = 2.5;
                body.castShadow = true; body.receiveShadow = true;
                towerGroup.add(body);

                const cannonMat = new THREE.MeshStandardMaterial({ color: type === 'cannon' ? 0xdc2626 : 0x0ea5e9, metalness: 1 });
                const cannonGeo = new THREE.CylinderGeometry(0.8, 0.8, 4, 16);
                const cannon = new THREE.Mesh(cannonGeo, cannonMat);
                cannon.rotation.x = Math.PI / 2;
                cannon.position.set(0, 4.5, type === 'cannon' ? 1 : 0);
                cannon.castShadow = true;
                towerGroup.add(cannon);

                towerGroup.position.set(x, 0.5, z);
                scene.add(towerGroup);
                this.group = towerGroup;
            }

            update() {
                if(!this.active) return;
                let aliveEnemies = entities.enemies.filter(e => e.active);
                if (aliveEnemies.length === 0) return;

                let closest = null; let minDist = this.data.range;
                for(let e of aliveEnemies) {
                    let dist = this.group.position.distanceTo(e.group.position);
                    if (dist < minDist) { minDist = dist; closest = e; }
                }

                if (closest) {
                    this.group.lookAt(closest.group.position.x, 0.5, closest.group.position.z);
                    if (this.cooldown <= 0) {
                        this.fire(closest);
                        this.cooldown = this.data.fireRate;
                    }
                }
                if (this.cooldown > 0) this.cooldown--;
            }

            fire(target) {
                createProjectile(this.group.position.x, this.group.position.y + 4.5, this.group.position.z, target, this.data.dmg);
            }
        }

        class Projectile {
            constructor(x, y, z, target, damage) {
                this.target = target;
                this.damage = damage;
                this.speed = 1.5;
                this.active = true;

                const geo = new THREE.SphereGeometry(0.6, 8, 8);
                const mat = new THREE.MeshBasicMaterial({ color: 0xfbbf24 });
                this.mesh = new THREE.Mesh(geo, mat);
                this.mesh.position.set(x, y, z);
                scene.add(this.mesh);
            }

            update() {
                if (!this.active) return;
                if (!this.target.active) { this.active = false; scene.remove(this.mesh); return; }

                let dx = this.target.group.position.x - this.mesh.position.x;
                let dy = this.target.group.position.y - this.mesh.position.y;
                let dz = this.target.group.position.z - this.mesh.position.z;
                let dist = Math.sqrt(dx*dx + dy*dy + dz*dz);

                if (dist < this.speed) {
                    this.target.takeDamage(this.damage);
                    this.active = false;
                    scene.remove(this.mesh);
                } else {
                    this.mesh.position.x += (dx / dist) * this.speed;
                    this.mesh.position.y += (dy / dist) * this.speed;
                    this.mesh.position.z += (dz / dist) * this.speed;
                }
            }
        }

        function spawnTower(type, x, z) { entities.towers.push(new HumanTower(type, x, z)); }
        function createProjectile(x, y, z, target, damage) { entities.projectiles.push(new Projectile(x, y, z, target, damage)); }

        // --- SISTEMA DE COMBATE E EVENTOS ---
        document.getElementById('btn-start').addEventListener('click', () => {
            if (phase !== 'prep' || playerHealth <= 0) return;
            
            phase = 'battle';
            document.getElementById('btn-start').disabled = true;
            document.getElementById('instruction').innerText = "COMBATE EM CURSO! Alienígenas a chegar.";
            
            const count = 5 + round * 3;
            for(let i=0; i<count; i++) {
                setTimeout(() => {
                    if (phase !== 'battle') return; 
                    let type = Math.random() < 0.7 ? 'swarm' : 'tank';
                    entities.enemies.push(new AlienEnemy(type, -25, 20));
                }, i * 800); 
            }
        });

        document.getElementById('btn-retry').addEventListener('click', () => {
            location.reload();
        });

        function checkRoundEnd() {
            if (phase !== 'battle') return;
            let aliveEnemies = entities.enemies.filter(e => e.active);
            if (aliveEnemies.length === 0) {
                phase = 'prep';
                round++;
                updateUI();
                document.getElementById('btn-start').disabled = false;
                document.getElementById('instruction').innerText = "Onda repelida! Compre mais defesas.";
            }
        }

        // Sistema de Partículas
        let particles = [];
        class Particle {
            constructor(x, y, z, color) {
                const geo = new THREE.BoxGeometry(0.4, 0.4, 0.4);
                const mat = new THREE.MeshBasicMaterial({ color: color, transparent: true, opacity: 1 });
                this.mesh = new THREE.Mesh(geo, mat);
                this.mesh.position.set(x, y, z);
                this.vx = (Math.random() - 0.5) * 0.8;
                this.vy = (Math.random() + 0.2) * 0.5;
                this.vz = (Math.random() - 0.5) * 0.8;
                this.life = 40; 
                scene.add(this.mesh);
            }
            update() {
                this.mesh.position.x += this.vx; this.mesh.position.y += this.vy; this.mesh.position.z += this.vz;
                this.vy -= 0.02; 
                this.life--; this.mesh.material.opacity = this.life / 40;
                if(this.life <= 0) scene.remove(this.mesh);
            }
        }
        function createParticles(x, z, color, amount) { for(let i=0; i<amount; i++) particles.push(new Particle(x, 2+Math.random()*2, z, color)); }

        function updateUI() {
            document.getElementById('ui-gold').innerText = gold;
            document.getElementById('ui-health').innerText = Math.max(0, playerHealth);
            document.getElementById('ui-wave').innerText = round;
        }

        function endGame() {
            controls.enabled = false;
            document.getElementById('gameover').style.display = 'flex';
            phase = 'gameover';
        }

        // --- GAME LOOP ---
        function gameLoop() {
            if (phase === 'battle') {
                entities.enemies.forEach(e => e.update());
                entities.projectiles.forEach(p => p.update());
                
                // Limpeza de arrays
                entities.projectiles = entities.projectiles.filter(p => p.active);
                entities.enemies = entities.enemies.filter(e => e.active || e.mesh.parent); 
                
                checkRoundEnd();
            }
            
            entities.towers.forEach(t => t.update());
            particles.forEach(p => p.update());
            particles = particles.filter(p => p.life > 0);

            renderer.render(scene, camera);
            controls.update();
            requestAnimationFrame(gameLoop);
        }

        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });

        updateUI();
        requestAnimationFrame(gameLoop);
    </script>
</body>
</html>