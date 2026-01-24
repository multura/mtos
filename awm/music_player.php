<?php
/**
 * AWM Music Player
 * Графический музыкальный плеер для AWM
 */
session_start();
$url = $_GET['url'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AWM Music Player</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', 'Roboto', 'Arial', sans-serif;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);
            color: #e0e0e0;
            width: 100%;
            height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .player-container {
            width: 100%;
            max-width: 500px;
            background: rgba(20, 20, 20, 0.95);
            border: 1px solid rgba(0, 255, 0, 0.2);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6);
        }
        
        .player-title {
            font-size: 24px;
            color: #00ff00;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }
        
        .url-input-container {
            margin-bottom: 20px;
        }
        
        .url-label {
            display: block;
            font-size: 12px;
            color: #888;
            margin-bottom: 8px;
        }
        
        .url-input {
            width: 100%;
            padding: 12px;
            background: rgba(40, 40, 40, 0.8);
            border: 1px solid rgba(60, 60, 60, 0.5);
            border-radius: 6px;
            color: #e0e0e0;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            transition: all 0.2s;
        }
        
        .url-input:focus {
            border-color: rgba(0, 255, 0, 0.4);
            background: rgba(50, 50, 50, 0.9);
        }
        
        .player-controls {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .btn {
            flex: 1;
            padding: 12px;
            background: rgba(0, 255, 0, 0.1);
            border: 1px solid rgba(0, 255, 0, 0.2);
            border-radius: 6px;
            color: #00ff00;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }
        
        .btn:hover {
            background: rgba(0, 255, 0, 0.15);
            border-color: rgba(0, 255, 0, 0.4);
        }
        
        .btn:active {
            transform: scale(0.98);
        }
        
        .btn-primary {
            background: rgba(0, 255, 0, 0.2);
            border-color: rgba(0, 255, 0, 0.4);
        }
        
        .btn-primary:hover {
            background: rgba(0, 255, 0, 0.25);
        }
        
        .audio-container {
            width: 100%;
            margin-top: 20px;
        }
        
        audio {
            width: 100%;
            outline: none;
        }
        
        .status {
            text-align: center;
            font-size: 12px;
            color: #888;
            margin-top: 15px;
        }
        
        .status.playing {
            color: #00ff00;
        }
    </style>
</head>
<body>
    <div class="player-container">
        <div class="player-title">🎵 AWM Music Player</div>
        
        <div class="url-input-container">
            <label class="url-label">URL аудио файла:</label>
            <input type="text" class="url-input" id="audioUrl" placeholder="https://example.com/music.mp3" value="<?php echo htmlspecialchars($url); ?>">
        </div>
        
        <div class="player-controls">
            <button class="btn btn-primary" onclick="loadAudio()">▶ Загрузить</button>
            <button class="btn" onclick="playAudio()">▶ Воспроизвести</button>
            <button class="btn" onclick="pauseAudio()">⏸ Пауза</button>
            <button class="btn" onclick="stopAudio()">⏹ Стоп</button>
        </div>
        
        <div class="audio-container">
            <audio id="audioPlayer" controls></audio>
        </div>
        
        <div class="status" id="status">Готов к загрузке</div>
    </div>
    
    <script>
        const audioPlayer = document.getElementById('audioPlayer');
        const audioUrlInput = document.getElementById('audioUrl');
        const status = document.getElementById('status');
        
        function loadAudio() {
            const url = audioUrlInput.value.trim();
            if (!url) {
                status.textContent = 'Ошибка: URL не указан';
                status.className = 'status';
                return;
            }
            
            status.textContent = 'Загрузка...';
            status.className = 'status';
            
            audioPlayer.src = url;
            audioPlayer.load();
            
            audioPlayer.addEventListener('loadeddata', () => {
                status.textContent = 'Загружено: ' + url;
                status.className = 'status';
            });
            
            audioPlayer.addEventListener('error', () => {
                status.textContent = 'Ошибка загрузки аудио';
                status.className = 'status';
            });
        }
        
        function playAudio() {
            if (audioPlayer.src) {
                audioPlayer.play();
                status.textContent = 'Воспроизведение...';
                status.className = 'status playing';
            } else {
                status.textContent = 'Сначала загрузите аудио';
                status.className = 'status';
            }
        }
        
        function pauseAudio() {
            audioPlayer.pause();
            status.textContent = 'Пауза';
            status.className = 'status';
        }
        
        function stopAudio() {
            audioPlayer.pause();
            audioPlayer.currentTime = 0;
            status.textContent = 'Остановлено';
            status.className = 'status';
        }
        
        audioPlayer.addEventListener('play', () => {
            status.textContent = 'Воспроизведение...';
            status.className = 'status playing';
        });
        
        audioPlayer.addEventListener('pause', () => {
            status.textContent = 'Пауза';
            status.className = 'status';
        });
        
        audioPlayer.addEventListener('ended', () => {
            status.textContent = 'Воспроизведение завершено';
            status.className = 'status';
        });
        
        // Автозагрузка если URL передан
        if (audioUrlInput.value) {
            loadAudio();
        }
        
        // Enter для загрузки
        audioUrlInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                loadAudio();
            }
        });
    </script>
</body>
</html>

