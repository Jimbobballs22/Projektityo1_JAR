<!DOCTYPE html>
<html lang="fi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Jarin Trimmeri Ongelma</title>
        <style>
    #game-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 100%;
        padding: 20px 0 40px 0;
    }

    #game-container {
        position: relative;
        width: 800px;
        height: 600px;
        box-shadow: 0 0 30px rgba(0, 0, 0, 0.8);
        border: 4px solid #333;
        background-color: #3a3a3a;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        color: white;
        overflow: hidden;
    }

    #game-container canvas {
        display: block;
        width: 100%;
        height: 100%;
    }

    #overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.72);
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        opacity: 1;
        transition: opacity 0.6s ease;
        z-index: 10;
    }

    #overlay.hidden {
        opacity: 0;
        pointer-events: none;
    }

    #game-container h1 {
        font-size: 46px;
        margin-bottom: 10px;
        color: #1f8b28;
        text-shadow: 3px 3px 0px #000;
        letter-spacing: 1px;
    }

    #status-message {
        font-size: 28px;
        color: #ff4d4d;
        font-weight: bold;
        margin-bottom: 20px;
        text-shadow: 2px 2px 0px #000;
        min-height: 36px;
    }

    #game-container .instructions {
        font-size: 16px;
        color: #ddd;
        margin-bottom: 30px;
        line-height: 1.5;
    }

    #game-container button {
        padding: 15px 45px;
        font-size: 24px;
        font-weight: bold;
        color: #1a1a1a;
        background-color: #33ff00;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        box-shadow: 0 5px 0 #29c702;
        transition: transform 0.1s, background-color 0.2s;
    }

    #game-container button:hover {
        background-color: #21a001;
    }

    #game-container button:active {
        transform: translateY(4px);
        box-shadow: 0 1px 0 #1b8102;
    }

    #hud {
        position: absolute;
        top: 15px;
        left: 20px;
        font-size: 22px;
        font-weight: bold;
        text-shadow: 2px 2px 2px #000;
        z-index: 5;
        pointer-events: none;
    }
</style>

<div id="game-wrapper">
    <div id="game-container">
        <div id="hud">Aika: 0.0 s</div>
        <canvas id="gameCanvas" width="800" height="600"></canvas>

        <div id="overlay">
            <div id="status-message"></div>
            <h1>Jarin Trimmeri Ongelma!</h1>
            <p class="instructions">Voi ei! Jari on taas sekapäissään kävelly tielle mistä ei ole pois pääsyä! <br>
                Auta Jaria väistelemällä vastaan tulevia trimmereitä!<br>Liiku: <b>WASD</b> tai <b>Nuolinäppäimet</b></p>
            <button id="play-btn" onclick="startGame()">Pelaa</button>
        </div>
    </div>
</div>

<script>
    const canvas = document.getElementById('gameCanvas');
    const ctx = canvas.getContext('2d');
    const overlay = document.getElementById('overlay');
    const statusMsg = document.getElementById('status-message');
    const hud = document.getElementById('hud');

    const COLS = 5;
    const ROWS = 6;
    const CELL_W = canvas.width / COLS;
    const CELL_H = canvas.height / ROWS;

    let gameState = 'MENU';
    let player = { col: 2, row: 5 };
    let trimmers = new Array();
    let startTime = 0;
    let elapsedTime = 0;
    let lastSpawnTime = 0;
    let lastFrameTime = 0;

    let stateTimer = 0;
    let spinnerAlpha = 0;
    let needleAngle = 0;
    let spinStartAngle = 0;
    let spinTargetAngle = 0;
    let spinDuration = 3.8;
    let spinResultText = '';
    let spinResultColor = '#ffffff';
    let wonShampoo = false;

    let coin = null;
    let coinCheckTimer = 0;
    let coinCooldown = 0;
    let slowTimer = 0;
    const SLOW_DURATION = 30.0;
    let slowNoticeTimer = 0;

    let timeCoin = null;
    let timeCoinCheckTimer = 0;
    let timeCoinCooldown = 0;
    let doubleTimeTimer = 0;
    const DOUBLE_TIME_DURATION = 30.0;
    let doubleTimeNoticeTimer = 0;

    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

    class SeamlessMusic {
        constructor(url, volume = 0.5) {
            this.url = url;
            this.volume = volume;
            this.buffer = null;
            this.source = null;
            this.gainNode = audioCtx.createGain();
            this.gainNode.gain.value = volume;
            this.gainNode.connect(audioCtx.destination);

            this.paused = true;
            this.startTime = 0;
            this.pausedAt = 0;
            this.shouldPlay = false;

            this.load();
        }

        async load() {
            try {
                const response = await fetch(this.url);
                const arrayBuffer = await response.arrayBuffer();
                this.buffer = await audioCtx.decodeAudioData(arrayBuffer);
                if (this.shouldPlay) {
                    this.play();
                }
            } catch (e) {
                console.warn('Äänen lataus epäonnistui (varmista, että ajat peliä palvelimen kautta):', this.url);
            }
        }

        play() {
            this.shouldPlay = true;
            if (audioCtx.state === 'suspended') {
                audioCtx.resume();
            }
            if (!this.buffer || !this.paused) return Promise.resolve();

            this.source = audioCtx.createBufferSource();
            this.source.buffer = this.buffer;
            this.source.loop = true;
            this.source.connect(this.gainNode);

            const offset = this.pausedAt % this.buffer.duration;
            this.source.start(0, offset);
            this.startTime = audioCtx.currentTime - offset;
            this.paused = false;

            return Promise.resolve();
        }

        pause() {
            this.shouldPlay = false;
            if (this.paused || !this.source) return;

            this.pausedAt = audioCtx.currentTime - this.startTime;
            this.source.stop();
            this.source.disconnect();
            this.source = null;
            this.paused = true;
        }

        set currentTime(val) {
            this.pausedAt = val;
            if (!this.paused) {
                this.pause();
                this.play();
            }
        }
    }

    const menuMusic = new SeamlessMusic('Menu.mp3', 0.2);
    const gameMusic = new SeamlessMusic('Peli.mp3', 0.2);

    const hitSound = new Audio('JTO Assets/Osuma.mp3');
    hitSound.volume = 0.2;
    hitSound.wasPlaying = false;

    const wheelSound = new Audio('JTO Assets/Pyörä.mp3');
    wheelSound.volume = 0.2;
    wheelSound.wasPlaying = false;

    const coinSound = new Audio('JTO Assets/Kolikko.mp3');
    coinSound.volume = 0.2;
    coinSound.wasPlaying = false;

    const sfxList = [hitSound, wheelSound, coinSound];

    function resetAllSfx() {
        for (const sfx of sfxList) {
            sfx.pause();
            sfx.currentTime = 0;
            sfx.wasPlaying = false;
        }
    }

    menuMusic.play();

    function unlockAudio() {
        audioCtx.resume();
        if (gameState === 'MENU' && menuMusic.buffer && menuMusic.paused) {
            menuMusic.play();
        }
        if (audioCtx.state === 'running') {
            window.removeEventListener('click', unlockAudio);
            window.removeEventListener('keydown', unlockAudio);
            window.removeEventListener('pointerdown', unlockAudio);
        }
    }
    window.addEventListener('click', unlockAudio);
    window.addEventListener('keydown', unlockAudio);
    window.addEventListener('pointerdown', unlockAudio);

    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            gameMusic.pause();
            menuMusic.pause();

            for (const sfx of sfxList) {
                if (!sfx.paused && !sfx.ended) {
                    sfx.wasPlaying = true;
                    sfx.pause();
                } else {
                    sfx.wasPlaying = false;
                }
            }
        } else {
            const now = performance.now();
            lastFrameTime = now;
            lastSpawnTime = now;

            if (gameState === 'PLAYING') {
                gameMusic.play();
            } else if (gameState === 'MENU') {
                menuMusic.play();
            }

            for (const sfx of sfxList) {
                if (sfx.wasPlaying) {
                    sfx.wasPlaying = false;
                    sfx.play().catch(function() {});
                }
            }
        }
    });

    const jariImg = new Image();
    let jariImgLoaded = false;
    jariImg.onload = function() { jariImgLoaded = true; };
    jariImg.src = 'JTO Assets/Jari_front.png';

    const trimmerImg = new Image();
    let trimmerImgLoaded = false;
    trimmerImg.onload = function() { trimmerImgLoaded = true; };
    trimmerImg.src = 'JTO Assets/Trimmeri.png';

    const spinnerImg = new Image();
    let spinnerImgLoaded = false;
    spinnerImg.onload = function() { spinnerImgLoaded = true; };
    spinnerImg.src = 'JTO Assets/Spinner.png';

    const coinImg = new Image();
    let coinImgLoaded = false;
    coinImg.onload = function() { coinImgLoaded = true; };
    coinImg.src = 'JTO Assets/KolikkoTrimmeri.png';

    const timeCoinImg = new Image();
    let timeCoinImgLoaded = false;
    timeCoinImg.onload = function() { timeCoinImgLoaded = true; };
    timeCoinImg.src = 'JTO Assets/KolikkoAika.png';

    function getFreeCoinCell(otherCoin) {
        let c, r;
        let attempts = 0;
        do {
            c = Math.floor(Math.random() * COLS);
            r = Math.floor(Math.random() * (ROWS - 1)) + 1;
            attempts++;
        } while (otherCoin && otherCoin.col === c && otherCoin.row === r && attempts < 50);
        return { col: c, row: r };
    }

    function startGame() {
        resetAllSfx();
gameState = 'PLAYING';
player = { col: 2, row: 5 };
jariImg.src = 'JTO Assets/Jari_front.png';
trimmers = new Array();
coin = null;
coinCheckTimer = 0;
coinCooldown = 0;
slowTimer = 0;
slowNoticeTimer = 0;
timeCoin = null;
timeCoinCheckTimer = 0;
timeCoinCooldown = 0;
doubleTimeTimer = 0;
doubleTimeNoticeTimer = 0;
startTime = performance.now();
lastFrameTime = startTime;
lastSpawnTime = startTime;
elapsedTime = 0;
statusMsg.textContent = '';
overlay.classList.add('hidden');
menuMusic.pause();
menuMusic.currentTime = 0;
gameMusic.currentTime = 0;
gameMusic.play().catch(function() {});
}
function startHitSequence() {
gameState = 'HIT_FREEZE';
stateTimer = 0;
spinnerAlpha = 0;
needleAngle = -Math.PI / 2;
spinResultText = '';
gameMusic.pause();
hitSound.currentTime = 0;
hitSound.play().catch(function() {});
}
function triggerFinalGameOver() {
resetAllSfx();
gameState = 'MENU';
jariImg.src = 'JTO Assets/Jari_front.png';
statusMsg.textContent = 'Osuit trimmeriin! (Selvisit ' + elapsedTime.toFixed(1) + ' s)';
overlay.classList.remove('hidden');
gameMusic.pause();
gameMusic.currentTime = 0;
menuMusic.currentTime = 0;
menuMusic.play().catch(function() {});
}
function resumeFromShampoo() {
resetAllSfx();
gameState = 'PLAYING';
player = { col: 2, row: 5 };
jariImg.src = 'JTO Assets/Jari_front.png';
trimmers = new Array();
coin = null;
coinCheckTimer = 0;
coinCooldown = 0;
slowTimer = 0;
slowNoticeTimer = 0;
timeCoin = null;
timeCoinCheckTimer = 0;
timeCoinCooldown = 0;
doubleTimeTimer = 0;
doubleTimeNoticeTimer = 0;
const now = performance.now();
lastFrameTime = now;
lastSpawnTime = now;
gameMusic.play().catch(function() {});
}
window.addEventListener('keydown', function(e) {
if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', ' ', 'Enter'].includes(e.key)) {
e.preventDefault();
}
if (gameState !== 'PLAYING') return;
const key = e.key.toLowerCase();
if (key === 'w' || key === 'arrowup') {
jariImg.src = 'JTO Assets/Jari_front.png';
if (player.row > 0) player.row--;
} else if (key === 's' || key === 'arrowdown') {
jariImg.src = 'JTO Assets/Jari_front.png';
if (player.row < ROWS - 1) player.row++;
} else if (key === 'a' || key === 'arrowleft') {
jariImg.src = 'JTO Assets/Jari_left.png';
if (player.col > 0) player.col--;
} else if (key === 'd' || key === 'arrowright') {
jariImg.src = 'JTO Assets/Jari_right.png';
if (player.col < COLS - 1) player.col++;
}
});
function drawRoad() {
ctx.fillStyle = '#3d3d3d';
ctx.fillRect(0, 0, canvas.width, canvas.height);
ctx.fillStyle = '#555555';
ctx.fillRect(10, 0, 8, canvas.height);
ctx.fillRect(canvas.width - 18, 0, 8, canvas.height);
const centerX = canvas.width / 2;
ctx.fillStyle = '#ffdd00';
ctx.fillRect(centerX - 14, 0, 9, canvas.height);
ctx.fillRect(centerX + 5, 0, 9, canvas.height);
}
function drawPlayer() {
const x = player.col * CELL_W;
const y = player.row * CELL_H;
let bobOffsetY = 0;
if (gameState === 'PLAYING') {
const frame = Math.floor(elapsedTime * (80 / 60)) % 2;
bobOffsetY = (frame === 1) ? -4 : 0;
}
if (jariImgLoaded) {
const drawH = CELL_H * 1.65;
const aspect = (jariImg.naturalWidth && jariImg.naturalHeight)
? (jariImg.naturalWidth / jariImg.naturalHeight)
: 0.85;
const drawW = drawH * aspect;
const offsetX = (CELL_W - drawW) / 2;
const offsetY = CELL_H - drawH + bobOffsetY;
ctx.drawImage(jariImg, x + offsetX, y + offsetY, drawW, drawH);
} else {
const cx = x + CELL_W / 2;
const cy = y + CELL_H / 2 + bobOffsetY;
ctx.fillStyle = '#5c4033';
ctx.beginPath();
ctx.arc(cx, cy + 35, 32, Math.PI, 0);
ctx.fill();
ctx.fillStyle = '#f1c27d';
ctx.beginPath();
ctx.arc(cx, cy - 5, 22, 0, Math.PI * 2);
ctx.fill();
}
}
function drawTrimmer(t) {
const x = t.col * CELL_W;
const y = t.y;
if (trimmerImgLoaded) {
ctx.drawImage(trimmerImg, x + 65, y + 5, 30, 90);
} else {
ctx.save();
ctx.translate(x + CELL_W / 2, y + CELL_H / 2);
ctx.rotate(Math.PI / 5);
ctx.fillStyle = '#141414';
ctx.fillRect(-14, -30, 28, 65);
ctx.fillStyle = '#c0c0c0';
ctx.fillRect(-18, -38, 36, 10);
ctx.restore();
}
}
function drawCoins() {
const size = 60;
if (coin) {
let visible = true;
if (coin.timer >= 10.0 && Math.floor(coin.timer * 8) % 2 === 0) {
visible = false;
}
if (visible) {
const cx = coin.col * CELL_W + CELL_W / 2;
const cy = coin.row * CELL_H + CELL_H / 2;
if (coinImgLoaded) {
ctx.drawImage(coinImg, cx - size / 2, cy - size / 2, size, size);
} else {
ctx.fillStyle = '#ffd700';
ctx.beginPath();
ctx.arc(cx, cy, 24, 0, Math.PI * 2);
ctx.fill();
ctx.strokeStyle = '#b8860b';
ctx.lineWidth = 3;
ctx.stroke();
}
}
}
if (timeCoin) {
let visible = true;
if (timeCoin.timer >= 10.0 && Math.floor(timeCoin.timer * 8) % 2 === 0) {
visible = false;
}
if (visible) {
const cx = timeCoin.col * CELL_W + CELL_W / 2;
const cy = timeCoin.row * CELL_H + CELL_H / 2;
if (timeCoinImgLoaded) {
ctx.drawImage(timeCoinImg, cx - size / 2, cy - size / 2, size, size);
} else {
ctx.fillStyle = '#00e5ff';
ctx.beginPath();
ctx.arc(cx, cy, 24, 0, Math.PI * 2);
ctx.fill();
ctx.strokeStyle = '#007799';
ctx.lineWidth = 3;
ctx.stroke();
}
}
}
}
function drawNotices() {
let currentY = 100;
if (slowNoticeTimer > 0) {
ctx.save();
ctx.font = 'bold 26px "Segoe UI", sans-serif';
ctx.textAlign = 'center';
ctx.fillStyle = '#000';
ctx.fillText('Trimmerit on hidastettu!', canvas.width / 2 + 2, currentY + 2);
ctx.fillStyle = '#00e5ff';
ctx.fillText('Trimmerit on hidastettu!', canvas.width / 2, currentY);
ctx.restore();
currentY += 35;
}
if (doubleTimeNoticeTimer > 0) {
ctx.save();
ctx.font = 'bold 26px "Segoe UI", sans-serif';
ctx.textAlign = 'center';
ctx.fillStyle = '#000';
ctx.fillText('Aika tuplattu!', canvas.width / 2 + 2, currentY + 2);
ctx.fillStyle = '#f1e42a';
ctx.fillText('Aika tuplattu!', canvas.width / 2, currentY);
ctx.restore();
}
}
function drawSpinnerOverlay() {
if (spinnerAlpha <= 0) return;
ctx.save();
ctx.globalAlpha = spinnerAlpha;
ctx.fillStyle = 'rgba(0, 0, 0, 0.78)';
ctx.fillRect(0, 0, canvas.width, canvas.height);
const imgCx = canvas.width / 2;
const imgCy = canvas.height / 2;
const radius = 215;
if (spinnerImgLoaded) {
ctx.drawImage(spinnerImg, imgCx - radius, imgCy - radius, radius * 2, radius * 2);
} else {
ctx.beginPath();
ctx.arc(imgCx, imgCy, radius, 0, Math.PI * 2);
ctx.fillStyle = '#222';
ctx.fill();
ctx.strokeStyle = '#fff';
ctx.lineWidth = 4;
ctx.stroke();
}
const needleCx = imgCx - 0.05;
const needleCy = imgCy + 3.5;
ctx.save();
ctx.translate(needleCx, needleCy);
ctx.rotate(needleAngle);
ctx.shadowColor = 'rgba(0, 0, 0, 0.9)';
ctx.shadowBlur = 8;
ctx.strokeStyle = '#ffffff';
ctx.lineWidth = 7;
ctx.lineCap = 'butt';
ctx.beginPath();
ctx.moveTo(0, 0);
ctx.lineTo(radius - 32, 0);
ctx.stroke();
ctx.fillStyle = '#ffdd00';
ctx.beginPath();
ctx.moveTo(radius - 18, 0);
ctx.lineTo(radius - 42, -11);
ctx.lineTo(radius - 42, 11);
ctx.closePath();
ctx.fill();
ctx.restore();
const topText = (spinResultText !== '') ? spinResultText : 'Jatkuuko peli, vai ei?';
const topColor = (spinResultText !== '') ? spinResultColor : '#ffffff';
ctx.font = 'bold 20px "Segoe UI", sans-serif';
ctx.textAlign = 'center';
ctx.fillStyle = '#000';
ctx.fillText(topText, imgCx + 3, 58);
ctx.fillStyle = topColor;
ctx.fillText(topText, imgCx, 55);
ctx.restore();
}
function spawnTrimmers(minAtOnce, maxAtOnce) {
    const rawCount = Math.floor(Math.random() * (maxAtOnce - minAtOnce + 1)) + minAtOnce;
    const count = Math.min(COLS - 1, rawCount);
    let availableCols = new Array();
    for (let c = 0; c < COLS; c++) {
        availableCols.push(c);
    }
    availableCols.sort(function() { return Math.random() - 0.5; });
    for (let i = 0; i < count; i++) {
        trimmers.push({
            col: availableCols.at(i),
            y: -CELL_H
        });
    }
}
function update(now) {
if (lastFrameTime === 0) lastFrameTime = now;
if (document.hidden) {
lastFrameTime = now;
requestAnimationFrame(update);
return;
}
const dt = (now - lastFrameTime) / 1000;
lastFrameTime = now;
drawRoad();
if (gameState !== 'PLAYING' && gameState !== 'MENU') {
for (let i = 0; i < trimmers.length; i++) {
drawTrimmer(trimmers.at(i));
}
}
if (gameState === 'PLAYING') {
if (doubleTimeNoticeTimer > 0) doubleTimeNoticeTimer -= dt;
let timeMultiplier = 1.0;
if (doubleTimeTimer > 0) {
doubleTimeTimer -= dt;
timeMultiplier = 2.0;
}
elapsedTime += dt * timeMultiplier;
hud.textContent = 'Aika: ' + elapsedTime.toFixed(1) + ' s' + (doubleTimeTimer > 0 ? ' (2x!)' : '');
        // Hidastuskolikon ajastus (muutettu 30.0 -> 45.0)
        if (coinCooldown > 0) {
            coinCooldown -= dt;
        } else if (elapsedTime >= 45.0 && !coin) {
            coinCheckTimer += dt;
            if (coinCheckTimer >= 1.0) {
                coinCheckTimer -= 1.0;
                if (Math.random() < 0.1) {
                    const pos = getFreeCoinCell(timeCoin);
                    coin = { col: pos.col, row: pos.row, timer: 0 };
                }
            }
        }

        // Tuplaaikakolikon ajastus (muutettu 30.0 -> 45.0)
        if (timeCoinCooldown > 0) {
            timeCoinCooldown -= dt;
        } else if (elapsedTime >= 45.0 && !timeCoin) {
            timeCoinCheckTimer += dt;
            if (timeCoinCheckTimer >= 1.0) {
                timeCoinCheckTimer -= 1.0;
                if (Math.random() < 0.1) {
                    const pos = getFreeCoinCell(coin);
                    timeCoin = { col: pos.col, row: pos.row, timer: 0 };
                }
            }
        }

        // Hidastuskolikon katoaminen ja keräys (cooldown muutettu 30.0 -> 45.0)
        if (coin) {
            coin.timer += dt;
            if (coin.timer >= 15.0) {
                coin = null;
                coinCooldown = 45.0;
                coinCheckTimer = 0;
            } else if (player.col === coin.col && player.row === coin.row) {
                coin = null;
                coinCooldown = 45.0;
                coinCheckTimer = 0;
                slowTimer = SLOW_DURATION;
                slowNoticeTimer = 5.0;
                coinSound.currentTime = 0;
                coinSound.play().catch(function() {});
            }
        }

        // Tuplaaikakolikon katoaminen ja keräys (cooldown muutettu 30.0 -> 45.0)
        if (timeCoin) {
            timeCoin.timer += dt;
            if (timeCoin.timer >= 15.0) {
                timeCoin = null;
                timeCoinCooldown = 45.0;
                timeCoinCheckTimer = 0;
            } else if (player.col === timeCoin.col && player.row === timeCoin.row) {
                timeCoin = null;
                timeCoinCooldown = 45.0;
                timeCoinCheckTimer = 0;
                doubleTimeTimer = DOUBLE_TIME_DURATION;
                doubleTimeNoticeTimer = 5.0;
                coinSound.currentTime = 0;
                coinSound.play().catch(function() {});
            }
        }
if (slowNoticeTimer > 0) slowNoticeTimer -= dt;
let speedMultiplier = 1.0;
if (slowTimer > 0) {
slowTimer -= dt;
if (slowTimer > 12.0) {
speedMultiplier = 0.45;
} else {
const recoveryProgress = 1 - Math.max(0, slowTimer / 12.0);
speedMultiplier = 0.45 + 0.55 * recoveryProgress;
}
}
const activeTime = Math.min(54, Math.max(0, elapsedTime - 6.0));
const baseSpeed = 2.5 + activeTime * 0.090;
const currentSpeed = baseSpeed * speedMultiplier;
const spawnInterval = (1550 - activeTime * 13.8) / speedMultiplier;
const maxWaveCount = 3;
if (elapsedTime >= 6.0 && now - lastSpawnTime > spawnInterval) {
const minWaveCount = (elapsedTime >= 45.0) ? 2 : 1;
const maxWaveCount = 3;
if (elapsedTime >= 6.0 && now - lastSpawnTime > spawnInterval) {
    spawnTrimmers(minWaveCount, maxWaveCount);
    lastSpawnTime = now;
}

lastSpawnTime = now;
}
const playerTop = (player.row + 1) * CELL_H - (CELL_H * 1.5);
const playerBottom = (player.row + 1) * CELL_H - 8;
for (let i = trimmers.length - 1; i >= 0; i--) {
let t = trimmers.at(i);
t.y += currentSpeed;
drawTrimmer(t);
const trimmerTop = t.y + 15;
const trimmerBottom = t.y + CELL_H - 15;
if (t.col === player.col && trimmerBottom > playerTop && trimmerTop < playerBottom) {
startHitSequence();
break;
}
if (t.y > canvas.height) {
trimmers.splice(i, 1);
}
}
} else if (gameState === 'HIT_FREEZE') {
stateTimer += dt;
if (stateTimer >= 0.5) {
gameState = 'SPINNER_FADE';
stateTimer = 0;
}
} else if (gameState === 'SPINNER_FADE') {
stateTimer += dt;
spinnerAlpha = Math.min(1, stateTimer / 0.6);
if (spinnerAlpha >= 1) {
gameState = 'SPINNER_WAIT';
stateTimer = 0;
}
} else if (gameState === 'SPINNER_WAIT') {
stateTimer += dt;
if (stateTimer >= 1.0) {
gameState = 'SPINNER_SPIN';
stateTimer = 0;
wheelSound.currentTime = 0;
wheelSound.play().catch(function() {});
spinStartAngle = needleAngle;
const extraSpins = (6 + Math.floor(Math.random() * 3)) * Math.PI * 2;
const randomOffset = Math.random() * Math.PI * 2;
spinTargetAngle = spinStartAngle + extraSpins + randomOffset;
}
} else if (gameState === 'SPINNER_SPIN') {
stateTimer += dt;
const progress = Math.min(1, stateTimer / spinDuration);
const easeOut = 1 - Math.pow(1 - progress, 4);
needleAngle = spinStartAngle + (spinTargetAngle - spinStartAngle) * easeOut;
if (progress >= 1) {
let deg = ((needleAngle * 180 / Math.PI) % 360 + 360) % 360;
const sectorIndex = Math.floor(deg / 45);
wonShampoo = (sectorIndex % 2 === 1);
if (wonShampoo) {
spinResultText = 'KALJUSHAMPOO! Tukka taakse ja elämä eteenpäin!';
spinResultColor = '#33ff00';
} else {
spinResultText = 'TRIMMERI! Kaljuun jäljet...';
spinResultColor = '#ff4d4d';
}
gameState = 'SPINNER_RESULT';
stateTimer = 0;
}
} else if (gameState === 'SPINNER_RESULT') {
stateTimer += dt;
if (stateTimer >= 1.4) {
spinnerAlpha = 0;
if (wonShampoo) {
resumeFromShampoo();
} else {
triggerFinalGameOver();
}
}
}
drawCoins();
drawPlayer();
drawNotices();
drawSpinnerOverlay();
requestAnimationFrame(update);
}
requestAnimationFrame(update);
</script>
</body>
</html>