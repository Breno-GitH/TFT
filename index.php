<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multiverse Gwent</title>
    <style>
        body { margin: 0; background-color: #121214; color: #e1e1e6; font-family: 'Segoe UI', Tahoma, sans-serif; display: flex; flex-direction: column; height: 100vh; overflow: hidden; user-select: none; }
        
        /* CABEÇALHO */
        header { padding: 15px; text-align: center; background: #202024; border-bottom: 2px solid #323238; }
        header h1 { margin: 0; font-size: 1.5rem; letter-spacing: 2px; text-transform: uppercase; }

        /* TABULEIRO */
        .board { flex: 1; display: flex; flex-direction: column; padding: 20px; gap: 10px; position: relative; }
        
        .score-panel { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); background: #202024; padding: 20px; border-radius: 10px; border: 2px solid #323238; text-align: center; min-width: 100px; box-shadow: 0 0 20px rgba(0,0,0,0.5); }
        .score-value { font-size: 3rem; font-weight: bold; margin: 10px 0; }
        .score-enemy { color: #ef4444; }
        .score-player { color: #3b82f6; }

        .battlefield { margin-left: 160px; display: flex; flex-direction: column; gap: 5px; height: 100%; justify-content: center; }
        
        .row { background: rgba(32, 32, 36, 0.8); border: 2px dashed #4f4f5c; border-radius: 8px; height: 120px; display: flex; align-items: center; padding: 10px; gap: 10px; position: relative; transition: 0.3s; }
        .row::before { content: attr(data-name); position: absolute; left: -120px; color: #8d8d99; font-weight: bold; font-size: 0.9rem; text-transform: uppercase; width: 100px; text-align: right; }
        .row.active { border-color: #fbbf24; background: rgba(251, 191, 36, 0.1); cursor: pointer; }
        .row-score { position: absolute; right: -40px; background: #323238; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }

        .divider { height: 4px; background: #323238; margin: 10px 0; border-radius: 2px; }

        /* MÃO DO JOGADOR */
        .hand-container { background: #1a1a1e; padding: 20px; border-top: 2px solid #323238; display: flex; justify-content: center; gap: 15px; height: 180px; align-items: flex-end; }
        
        /* CARTAS */
        .card { width: 100px; height: 140px; background: #29292e; border-radius: 8px; border: 2px solid #4f4f5c; position: relative; cursor: pointer; transition: 0.2s; display: flex; flex-direction: column; box-shadow: 0 4px 10px rgba(0,0,0,0.5); }
        .card:hover { transform: translateY(-15px); z-index: 10; box-shadow: 0 10px 20px rgba(0,0,0,0.8); }
        .card.selected { transform: translateY(-20px); border-color: #fbbf24; box-shadow: 0 0 15px #fbbf24; z-index: 20; }
        
        .card-power { position: absolute; top: -10px; left: -10px; background: white; color: black; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.2rem; border: 2px solid #121214; }
        .card-icon { font-size: 3rem; text-align: center; margin-top: 20px; }
        .card-name { text-align: center; font-size: 0.8rem; font-weight: bold; margin-top: auto; padding-bottom: 10px; }
        .card-type { position: absolute; top: 5px; right: 5px; font-size: 0.8rem; }

        /* ESTILOS DAS FAÇÕES */
        .faction-alien { border-color: #22c55e; background: linear-gradient(180deg, #14532d 0%, #29292e 100%); }
        .faction-monster { border-color: #ef4444; background: linear-gradient(180deg, #7f1d1d 0%, #29292e 100%); }
        .faction-mystic { border-color: #a855f7; background: linear-gradient(180deg, #581c87 0%, #29292e 100%); }
        .faction-human { border-color: #3b82f6; background: linear-gradient(180deg, #1e3a8a 0%, #29292e 100%); }

        #instruction { text-align: center; padding: 10px; font-weight: bold; color: #fbbf24; }
    </style>
</head>
<body>

    <header>
        <h1>Multiverse Confrontation</h1>
    </header>

    <div id="instruction">Selecione uma carta da sua mão!</div>

    <div class="board">
        <div class="score-panel">
            <div style="color: #8d8d99;">INIMIGO</div>
            <div class="score-value score-enemy" id="total-enemy">0</div>
            <div style="margin: 20px 0; border-top: 2px solid #323238;"></div>
            <div class="score-value score-player" id="total-player">0</div>
            <div style="color: #8d8d99;">VOCÊ</div>
        </div>

        <div class="battlefield">
            <div class="row" data-name="Cerco" id="enemy-siege">
                <div class="row-score" id="score-enemy-siege">0</div>
            </div>
            <div class="row" data-name="Corpo-a-Corpo" id="enemy-melee">
                <div class="row-score" id="score-enemy-melee">0</div>
            </div>
            
            <div class="divider"></div>
            
            <div class="row player-row" data-name="Corpo-a-Corpo" id="player-melee" data-type="melee">
                <div class="row-score" id="score-player-melee">0</div>
            </div>
            <div class="row player-row" data-name="Cerco" id="player-siege" data-type="siege">
                <div class="row-score" id="score-player-siege">0</div>
            </div>
        </div>
    </div>

    <div class="hand-container" id="hand">
        </div>

    <script>
        // --- BASE DE DADOS DE CARTAS ---
        const dbCards = [
            { id: 1, name: "Soldado", faction: "human", power: 4, type: "melee", icon: "⚔️" },
            { id: 2, name: "Franco-Atirador", faction: "human", power: 5, type: "siege", icon: "🏹" },
            { id: 3, name: "Invasor Xen", faction: "alien", power: 6, type: "melee", icon: "👽" },
            { id: 4, name: "Nave Laser", faction: "alien", power: 7, type: "siege", icon: "🛸" },
            { id: 5, name: "Lobisomem", faction: "monster", power: 8, type: "melee", icon: "🐺" },
            { id: 6, name: "Aranha Gigante", faction: "monster", power: 5, type: "siege", icon: "🕷️" },
            { id: 7, name: "Mago Arcano", faction: "mystic", power: 6, type: "siege", icon: "🧙‍♂️" },
            { id: 8, name: "Golem de Pedra", faction: "mystic", power: 9, type: "melee", icon: "🗿" }
        ];

        // Estado do Jogo
        let playerHand = [];
        let playerBoard = { melee: [], siege: [] };
        let enemyBoard = { melee: [], siege: [] };
        let selectedCardIndex = null;

        // Distribui 5 cartas aleatórias para o jogador
        function drawHand() {
            for(let i=0; i<5; i++) {
                let randomCard = Object.assign({}, dbCards[Math.floor(Math.random() * dbCards.length)]);
                playerHand.push(randomCard);
            }
            renderHand();
        }

        function createCardHTML(card, index, inHand = true) {
            const typeIcon = card.type === 'melee' ? '⚔️' : '🏹';
            const html = `
                <div class="card faction-${card.faction} ${inHand && index === selectedCardIndex ? 'selected' : ''}" 
                     ${inHand ? `onclick="selectCard(${index})"` : ''}>
                    <div class="card-power">${card.power}</div>
                    <div class="card-type">${typeIcon}</div>
                    <div class="card-icon">${card.icon}</div>
                    <div class="card-name">${card.name}</div>
                </div>
            `;
            return html;
        }

        function renderHand() {
            const handDiv = document.getElementById('hand');
            handDiv.innerHTML = playerHand.map((card, idx) => createCardHTML(card, idx)).join('');
        }

        function selectCard(index) {
            selectedCardIndex = index;
            renderHand();
            
            const card = playerHand[index];
            document.getElementById('instruction').innerText = `Selecione a linha de ${card.type === 'melee' ? 'Corpo-a-Corpo (Frente)' : 'Cerco (Trás)'} para jogar!`;
            
            // Destacar a linha correta
            document.querySelectorAll('.player-row').forEach(row => row.classList.remove('active'));
            document.getElementById(`player-${card.type}`).classList.add('active');
        }

        // Lógica de clicar na linha para jogar a carta
        document.querySelectorAll('.player-row').forEach(row => {
            row.addEventListener('click', () => {
                if (selectedCardIndex === null) return;
                
                const card = playerHand[selectedCardIndex];
                const rowType = row.dataset.type; // 'melee' ou 'siege'

                if (card.type === rowType) {
                    // Remove da mão e adiciona ao tabuleiro
                    playerHand.splice(selectedCardIndex, 1);
                    playerBoard[rowType].push(card);
                    
                    selectedCardIndex = null;
                    document.querySelectorAll('.player-row').forEach(r => r.classList.remove('active'));
                    document.getElementById('instruction').innerText = "Carta jogada! Turno do Inimigo (Simulado).";
                    
                    renderHand();
                    renderBoard();
                    simulateEnemyTurn();
                } else {
                    document.getElementById('instruction').innerText = "❌ Esta carta não pode ser jogada nessa linha!";
                }
            });
        });

        function renderBoard() {
            // Renderizar Jogador
            document.getElementById('player-melee').innerHTML = '<div class="row-score" id="score-player-melee">0</div>' + 
                playerBoard.melee.map(c => createCardHTML(c, -1, false)).join('');
            document.getElementById('player-siege').innerHTML = '<div class="row-score" id="score-player-siege">0</div>' + 
                playerBoard.siege.map(c => createCardHTML(c, -1, false)).join('');

            // Renderizar Inimigo
            document.getElementById('enemy-melee').innerHTML = '<div class="row-score" id="score-enemy-melee">0</div>' + 
                enemyBoard.melee.map(c => createCardHTML(c, -1, false)).join('');
            document.getElementById('enemy-siege').innerHTML = '<div class="row-score" id="score-enemy-siege">0</div>' + 
                enemyBoard.siege.map(c => createCardHTML(c, -1, false)).join('');

            updateScores();
        }

        function updateScores() {
            const sumPower = (arr) => arr.reduce((acc, card) => acc + card.power, 0);

            const pMelee = sumPower(playerBoard.melee);
            const pSiege = sumPower(playerBoard.siege);
            const eMelee = sumPower(enemyBoard.melee);
            const eSiege = sumPower(enemyBoard.siege);

            document.getElementById('score-player-melee').innerText = pMelee;
            document.getElementById('score-player-siege').innerText = pSiege;
            document.getElementById('score-enemy-melee').innerText = eMelee;
            document.getElementById('score-enemy-siege').innerText = eSiege;

            document.getElementById('total-player').innerText = pMelee + pSiege;
            document.getElementById('total-enemy').innerText = eMelee + eSiege;
        }

        function simulateEnemyTurn() {
            if (playerHand.length === 0) {
                document.getElementById('instruction').innerText = "Fim da Partida!";
                return;
            }
            
            setTimeout(() => {
                let randomCard = Object.assign({}, dbCards[Math.floor(Math.random() * dbCards.length)]);
                enemyBoard[randomCard.type].push(randomCard);
                renderBoard();
                document.getElementById('instruction').innerText = "Sua vez! Selecione uma carta.";
            }, 1000);
        }

        // Inicia o jogo
        drawHand();
    </script>
</body>
</html>