<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TFT 3D Web Prototype</title>
    <style>
        body { margin: 0; overflow: hidden; font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #111; user-select: none; }
        canvas { display: block; width: 100vw; height: 100vh; }
        
        /* UI OVERLAY */
        #ui-layer { position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; display: flex; flex-direction: column; justify-content: space-between; }
        
        .top-bar { pointer-events: auto; background: rgba(15, 23, 42, 0.9); border-bottom: 2px solid #334155; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; color: white; box-shadow: 0 4px 20px rgba(0,0,0,0.5); }
        .gold { color: #fbbf24; font-weight: bold; font-size: 1.2rem; }
        .btn-fight { background: #ef4444; color: white; border: none; padding: 10px 30px; font-size: 1.2rem; font-weight: bold; border-radius: 8px; cursor: pointer; transition: 0.2s; }
        .btn-fight:hover { background: #dc2626; transform: scale(1.05); }
        .btn-fight:disabled { background: #475569; cursor: not-allowed; transform: none; }

        .shop-container { pointer-events: auto; background: rgba(15, 23, 42, 0.85); padding: 20px; border-top: 2px solid #334155; display: flex; justify-content: center; gap: 15px; backdrop-filter: blur(5px); }
        .shop-card { background: #1e293b; border: 2px solid #475569; border-radius: 10px; width: 140px; text-align: center; padding: 15px 10px; cursor: pointer; transition: 0.2s; color: white; }
        .shop-card:hover { transform: translateY(-10px); border-color: #3b82f6; }
        .shop-card.selected { border-color: #fbbf24; box-shadow: 0 0 15px rgba(251, 191, 36, 0.5); transform: translateY(-10px); }
        
        #instruction { position: absolute; top: 80px; left: 50%; transform: translateX(-50%); color: white; font-weight: bold; text-shadow: 0 2px 4px black; font-size: 1.2rem; pointer-events: none; }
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
                <h3 style="margin:0; color: #38bdf8;">🏰 Arena 3D</h3>
                <small id="phase-text" style="color: #4ade80;">Fase de Preparação</small>
            </div>
            <div style="display: flex; gap: 30px; align-items: center;">
                <div class="gold">🪙 Ouro: <span id="gold-val">15</span></div>
                <button id="btn-fight" class="btn-fight">🔥 Iniciar Combate</button>
            </div>
        </div>
        
        <div id="instruction">Selecione uma tropa embaixo e clique num quadrado azul para posicionar!</div>

        <div class="shop-container" id="shop">
            <div class="shop-card" data-type="tank" data-cost="3">
                <div style="font-size: 2rem; margin-bottom: 5px;">🗿</div>
                <strong style="color: #94a3b8;">Golem</strong><br>
                <small>Tank</small><br>
                <span style="color: #fbbf24; font-weight: bold;">3 🪙</span>
            </div>
            <div class="shop-card" data-type="mage" data-cost="4">
                <div style="font-size: 2rem; margin-bottom: 5px;">🦊</div>
                <strong style="color: #f87171;">Mago Fogo</strong><br>
                <small>À Distância</small><br>
                <span style="color: #fbbf24; font-weight: bold;">4 🪙</span>
            </div>
            <div class="shop-card" data-type="wolf" data-cost="2">
                <div style="font-size: 2rem; margin-bottom: 5px;">🐺</div>
                <strong style="color: #60a5fa;">Lobo Gelo</strong><br>
                <small>Lutador</small><br>
                <span style="color: #fbbf24; font-weight: bold;">2 🪙</span>
            </div>
        </div>
    </div>

    <script type="module">
        import * as THREE from 'three';
        import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

        // --- CONFIGURAÇÃO BÁSICA THREE.JS ---
        const scene = new THREE.Scene();
        scene.background = new THREE.Color(0x0f172a); // Fundo escuro
        
        const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 1000);
        // Posicionar câmera como num jogo de estratégia
        camera.position.set(0, 40, 50); 
        
        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.shadowMap.enabled = true; // Ativar sombras
        document.body.appendChild(renderer.domElement);

        const controls = new OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;
        controls.maxPolarAngle = Math.PI / 2.2; // Não deixa a câmera ir por baixo do chão

        // --- ILUMINAÇÃO ---
        const ambientLight = new THREE.AmbientLight(0xffffff, 0.6);
        scene.add(ambientLight);

        const dirLight = new THREE.DirectionalLight(0xffffff, 1.5);
        dirLight.position.set(20, 50, 20);
        dirLight.castShadow = true;
        dirLight.shadow.mapSize.width = 1024;
        dirLight.shadow.mapSize.height = 1024;
        scene.add(dirLight);

        // --- LÓGICA DO JOGO ---
        let gold = 15;
        let phase = 'prep'; // 'prep' ou 'combat'
        let selectedShopItem = null;
        let playerUnits = [];
        let enemyUnits = [];
        
        const tiles = []; // Para guardar os quadrados da grelha
        const TILE_SIZE = 5;
        const GRID_ROWS = 8;
        const GRID_COLS = 8;

        // Base de Dados de Tropas 3D
        const unitData = {
            'tank': { color: 0x94a3b8, hp: 300, dmg: 10, speed: 0.1, range: 6, size: 2.5 }, // Golem cinza, maior
            'mage': { color: 0xef4444, hp: 100, dmg: 35, speed: 0.15, range: 25, size: 1.5 }, // Mago vermelho
            'wolf': { color: 0x3b82f6, hp: 150, dmg: 20, speed: 0.3, range: 6, size: 1.8 }    // Lobo azul, rápido
        };

        // --- CONSTRUIR A ARENA (Grelha) ---
        const boardOffsetZ = (GRID_ROWS * TILE_SIZE) / 2;
        const boardOffsetX = (GRID_COLS * TILE_SIZE) / 2;

        for (let row = 0; row < GRID_ROWS; row++) {
            for (let col = 0; col < GRID_COLS; col++) {
                // Metade de baixo é do jogador (azul), metade de cima é inimiga (vermelha)
                const isPlayerZone = row >= GRID_ROWS / 2;
                const tileColor = isPlayerZone ? 0x1e3a8a : 0x7f1d1d; // Azul escuro vs Vermelho escuro
                
                const tileGeo = new THREE.BoxGeometry(TILE_SIZE * 0.95, 1, TILE_SIZE * 0.95);
                const tileMat = new THREE.MeshStandardMaterial({ color: tileColor });
                const tile = new THREE.Mesh(tileGeo, tileMat);
                
                // Posicionar calculando do centro
                tile.position.x = (col * TILE_SIZE) - boardOffsetX + (TILE_SIZE / 2);
                tile.position.z = (row * TILE_SIZE) - boardOffsetZ + (TILE_SIZE / 2);
                tile.position.y = 0;
                tile.receiveShadow = true;
                
                // Propriedades lógicas
                tile.userData = { isPlayerZone: isPlayerZone, occupied: false };
                
                scene.add(tile);
                tiles.push(tile);
            }
        }

        // --- SISTEMA DE POSICIONAMENTO (Raycaster) ---
        const raycaster = new THREE.Raycaster();
        const mouse = new THREE.Vector2();

        // Gerenciar UI da Loja
        document.querySelectorAll('.shop-card').forEach(card => {
            card.addEventListener('click', (e) => {
                if (phase !== 'prep') return;
                document.querySelectorAll('.shop-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                selectedShopItem = {
                    type: card.dataset.type,
                    cost: parseInt(card.dataset.cost)
                };
                document.getElementById('instruction').innerText = "Clique num quadrado AZUL para posicionar!";
            });
        });

        // Clique no cenário 3D
        window.addEventListener('pointerdown', (event) => {
            if (phase !== 'prep' || !selectedShopItem) return;
            if (event.clientY > window.innerHeight - 150) return; // Ignora clique se for na área da loja

            mouse.x = (event.clientX / window.innerWidth) * 2 - 1;
            mouse.y = -(event.clientY / window.innerHeight) * 2 + 1;

            raycaster.setFromCamera(mouse, camera);
            const intersects = raycaster.intersectObjects(tiles);

            if (intersects.length > 0) {
                const clickedTile = intersects[0].object;

                // Verifica se é zona do jogador, se está vazio e se tem dinheiro
                if (clickedTile.userData.isPlayerZone && !clickedTile.userData.occupied && gold >= selectedShopItem.cost) {
                    gold -= selectedShopItem.cost;
                    document.getElementById('gold-val').innerText = gold;
                    clickedTile.userData.occupied = true;

                    spawnUnit(selectedShopItem.type, clickedTile.position.x, clickedTile.position.z, 'player');
                    
                    // Reset selecao
                    selectedShopItem = null;
                    document.querySelectorAll('.shop-card').forEach(c => c.classList.remove('selected'));
                    document.getElementById('instruction').innerText = "Tropa posicionada! Compre mais ou Inicie o Combate.";
                }
            }
        });

        // Função para criar a representação 3D da unidade
        function spawnUnit(type, x, z, team) {
            const data = unitData[type];
            // Criar um Cilindro para representar o personagem
            const geo = new THREE.CylinderGeometry(data.size * 0.5, data.size * 0.7, data.size * 2, 16);
            const mat = new THREE.MeshStandardMaterial({ 
                color: data.color, 
                metalness: 0.3, 
                roughness: 0.4 
            });
            const mesh = new THREE.Mesh(geo, mat);
            
            mesh.position.set(x, data.size, z);
            mesh.castShadow = true;
            scene.add(mesh);

            // Adicionar argola na base para indicar o time (Azul = Jogador, Vermelho = Inimigo)
            const ringGeo = new THREE.RingGeometry(data.size, data.size + 0.3, 16);
            const ringMat = new THREE.MeshBasicMaterial({ color: team === 'player' ? 0x3b82f6 : 0xef4444, side: THREE.DoubleSide });
            const ring = new THREE.Mesh(ringGeo, ringMat);
            ring.rotation.x = Math.PI / 2;
            ring.position.y = -data.size + 0.1;
            mesh.add(ring);

            const unitInfo = {
                mesh: mesh, team: team, type: type, hp: data.hp, maxHp: data.hp, dmg: data.dmg, speed: data.speed, range: data.range, startX: x, startZ: z
            };

            if (team === 'player') playerUnits.push(unitInfo);
            else enemyUnits.push(unitInfo);
        }

        // --- SISTEMA DE COMBATE ---
        document.getElementById('btn-fight').addEventListener('click', () => {
            if (phase !== 'prep' || playerUnits.length === 0) return;
            
            phase = 'combat';
            document.getElementById('phase-text').innerText = "Combate em Curso!";
            document.getElementById('phase-text').style.color = "#ef4444";
            document.getElementById('btn-fight').disabled = true;
            document.getElementById('shop').style.opacity = '0.5';
            document.getElementById('shop').style.pointerEvents = 'none';
            document.getElementById('instruction').innerText = "";

            // Gerar 3 inimigos aleatórios na zona vermelha
            enemyUnits.forEach(u => scene.remove(u.mesh)); // Limpa antigos
            enemyUnits = [];
            
            const enemyTypes = ['tank', 'mage', 'wolf'];
            for(let i=0; i<3; i++) {
                let randomType = enemyTypes[Math.floor(Math.random() * enemyTypes.length)];
                let randomCol = Math.floor(Math.random() * GRID_COLS);
                let randomRow = Math.floor(Math.random() * (GRID_ROWS / 2)); // Metade de cima
                
                let posX = (randomCol * TILE_SIZE) - boardOffsetX + (TILE_SIZE / 2);
                let posZ = (randomRow * TILE_SIZE) - boardOffsetZ + (TILE_SIZE / 2);
                
                spawnUnit(randomType, posX, posZ, 'enemy');
            }
        });

        // Loop de Combate e Animação
        function updateCombat() {
            if (phase !== 'combat') return;

            let alivePlayers = playerUnits.filter(p => p.hp > 0);
            let aliveEnemies = enemyUnits.filter(e => e.hp > 0);

            // Se alguém ganhou
            if (alivePlayers.length === 0 || aliveEnemies.length === 0) {
                phase = 'prep';
                gold += 5; // Recompensa
                document.getElementById('gold-val').innerText = gold;
                document.getElementById('phase-text').innerText = "Fase de Preparação";
                document.getElementById('phase-text').style.color = "#4ade80";
                document.getElementById('btn-fight').disabled = false;
                document.getElementById('shop').style.opacity = '1';
                document.getElementById('shop').style.pointerEvents = 'auto';
                
                // Resetar posição e vida do jogador
                playerUnits.forEach(u => {
                    u.hp = u.maxHp;
                    u.mesh.position.set(u.startX, unitData[u.type].size, u.startZ);
                    u.mesh.material.opacity = 1; u.mesh.material.transparent = false;
                });
                
                // Remover inimigos mortos da cena
                enemyUnits.forEach(u => scene.remove(u.mesh));
                enemyUnits = [];
                return;
            }

            // Lógica de Movimento e Ataque (Simplificada)
            const allUnits = [...alivePlayers, ...aliveEnemies];
            
            allUnits.forEach(unit => {
                let targets = unit.team === 'player' ? aliveEnemies : alivePlayers;
                if (targets.length === 0) return;

                // Encontrar alvo mais próximo
                let closest = targets.reduce((prev, curr) => {
                    let d1 = unit.mesh.position.distanceTo(prev.mesh.position);
                    let d2 = unit.mesh.position.distanceTo(curr.mesh.position);
                    return d2 < d1 ? curr : prev;
                });

                let dist = unit.mesh.position.distanceTo(closest.mesh.position);

                if (dist > unit.range) {
                    // Mover na direção do alvo
                    let dir = new THREE.Vector3().subVectors(closest.mesh.position, unit.mesh.position).normalize();
                    unit.mesh.position.x += dir.x * unit.speed;
                    unit.mesh.position.z += dir.z * unit.speed;
                } else {
                    // Atacar (Simulação: dano contínuo pequeno por frame)
                    closest.hp -= (unit.dmg / 60); 
                    
                    if (closest.hp <= 0) {
                        // "Morte" visual
                        closest.mesh.material.transparent = true;
                        closest.mesh.material.opacity = 0.2;
                    }
                }
            });
        }

        // Tratamento do Resize da Tela
        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });

        // --- GAME LOOP PRINCIPAL ---
        function animate() {
            requestAnimationFrame(animate);
            controls.update(); // Necessário para o Damping da câmera
            updateCombat();
            renderer.render(scene, camera);
        }
        animate();
    </script>
</body>
</html>