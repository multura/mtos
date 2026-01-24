#!/usr/bin/env bash
# MTOS Music Player Examples
# Примеры использования музыкального плеера

# ============================================================
# Примеры использования Python плеера напрямую
# ============================================================

# Windows примеры
echo "=== Windows примеры ==="
python mtos_player_win.py info                                    # Информация о плеере
python mtos_player_win.py play "https://example.com/song.mp3"    # Воспроизведение
python mtos_player_win.py volume 75                              # Громкость 75%
python mtos_player_win.py pause                                  # Пауза
python mtos_player_win.py resume                                 # Продолжить
python mtos_player_win.py stop                                   # Остановить
python mtos_player_win.py add "https://example.com/song2.mp3"   # Добавить в плейлист
python mtos_player_win.py next                                   # Следующий трек
python mtos_player_win.py prev                                   # Предыдущий трек
python mtos_player_win.py status                                 # Статус
python mtos_player_win.py clear                                  # Очистить плейлист

# Linux/Mac примеры (то же самое, но с python3)
echo "=== Linux/Mac примеры ==="
python3 mtos_player_win.py info
python3 mtos_player_win.py play "file:///home/user/music/song.mp3"

# ============================================================
# Примеры использования через веб-API (AWM)
# ============================================================

echo "=== Использование через веб-интерфейс ==="

# Музыкальный плеер в AWM (введите в терминал)
music info                                    # Информация о плеере
music play https://example.com/song.mp3      # Воспроизведение
music volume 50                               # Громкость 50%
music pause                                   # Пауза
music resume                                  # Продолжить
music stop                                    # Остановить
music add https://example.com/song2.mp3      # Добавить в плейлист
music next                                    # Следующий
music prev                                    # Предыдущий
music clear                                   # Очистить плейлист
music playlist                                # Показать плейлист
music status                                  # Статус
music help                                    # Справка

# ============================================================
# Примеры использования через PHP API
# ============================================================

echo "=== Примеры PHP API ==="

# GET запросы
curl "http://localhost:8000/api.php?action=music&command=info"
curl "http://localhost:8000/api.php?action=music&command=play&url=https://example.com/song.mp3"
curl "http://localhost:8000/api.php?action=music&command=volume&volume=75"
curl "http://localhost:8000/api.php?action=music&command=status"

# POST запросы
curl -X POST "http://localhost:8000/api.php" \
  -d "action=music&command=play&url=https://example.com/song.mp3"

# JSON формат (если поддерживается)
curl -X POST "http://localhost:8000/api.php" \
  -H "Content-Type: application/json" \
  -d '{"action":"music","command":"play","url":"https://example.com/song.mp3"}'

# ============================================================
# Примеры использования с различными URL
# ============================================================

echo "=== Примеры различных URL ==="

# Локальные файлы
music play "file:///c:/music/song.mp3"              # Windows
music play "file:///home/user/music/song.mp3"      # Linux
music play "file:///Users/user/Music/song.mp3"     # macOS

# Локальный сервер
music play "http://localhost:8080/streams/song.mp3"
music play "http://192.168.1.100:8080/stream.m3u8"

# Интернет радио
music play "http://example.com/stream"
music play "https://radio.example.com:8000/live"

# YouTube (если поддерживается ffmpeg)
music play "https://www.youtube.com/watch?v=..."

# SoundCloud (если поддерживается)
music play "https://soundcloud.com/artist/track"

# ============================================================
# Примеры скриптов для автоматизации
# ============================================================

echo "=== Скрипты для автоматизации ==="

# Скрипт для плейлиста (run_playlist.sh)
#!/bin/bash
python3 mtos_player_win.py add "https://example.com/song1.mp3"
python3 mtos_player_win.py add "https://example.com/song2.mp3"
python3 mtos_player_win.py add "https://example.com/song3.mp3"
python3 mtos_player_win.py play "https://example.com/song1.mp3"

# Скрипт для радио (run_radio.sh)
#!/bin/bash
python3 mtos_player_win.py play "http://radio.example.com/stream"
sleep 60
python3 mtos_player_win.py volume 80

# Скрипт для будильника (alarm.sh)
#!/bin/bash
echo "Будильник: музыка начинается в..."
python3 mtos_player_win.py volume 20
sleep 2
python3 mtos_player_win.py play "https://example.com/alarm.mp3"

# ============================================================
# Примеры использования в PHP коде
# ============================================================

echo "=== Примеры PHP кода ==="

# Прямое использование класса
<?php
require_once 'mtos_player_enhanced.php';

$player = new MTOSPlayerEnhanced();

// Проверка доступности
if ($player->isPlayerAvailable()) {
    echo "Плеер доступен!\n";
}

// Воспроизведение
$result = $player->play('https://example.com/song.mp3');
if ($result['success']) {
    echo "Воспроизведение: " . $result['message'] . "\n";
}

// Управление громкостью
$player->setVolume(75);

// Получение статуса
$status = $player->getStatus();
echo "Статус: " . print_r($status, true) . "\n";

// Получение информации
$info = $player->getInfo();
echo "Информация: " . print_r($info, true) . "\n";
?>

# ============================================================
# Примеры использования в JavaScript (для веб-интерфейса)
# ============================================================

echo "=== Примеры JavaScript ==="

// Воспроизведение через AJAX
fetch('/api.php?action=music&command=play', {
    method: 'GET',
    headers: {'Content-Type': 'application/json'},
})
.then(r => r.json())
.then(data => console.log(data));

// Управление громкостью
fetch('/api.php?action=music&command=volume&volume=50')
    .then(r => r.json())
    .then(data => console.log(data));

// Получение статуса
async function getPlayerStatus() {
    const response = await fetch('/api.php?action=music&command=status');
    const data = await response.json();
    return data;
}

// Обновление статуса каждую секунду
setInterval(async () => {
    const status = await getPlayerStatus();
    console.log('Текущий статус:', status);
}, 1000);

# ============================================================
# Примеры использования браузера AWM
# ============================================================

echo "=== Примеры браузера AWM ==="

# Горячие клавиши при открытом браузере:
F5                   # Обновить страницу
Ctrl+T              # Новая вкладка
Ctrl+W              # Закрыть вкладку
Ctrl+L              # Выделить адресную строку
Alt+Left Arrow      # Назад
Alt+Right Arrow     # Вперед
Ctrl+Plus           # Увеличить масштаб
Ctrl+Minus          # Уменьшить масштаб
Right Click         # Контекстное меню

# Примеры URL для браузера:
https://google.com
https://github.com
https://stackoverflow.com
http://localhost:8000
file:///c:/path/to/file.html
about:blank

# ============================================================
# Примеры отладки и диагностики
# ============================================================

echo "=== Отладка и диагностика ==="

# Быстрая проверка системы
php check_system.php

# Подробная диагностика
php debug_system.php

# Windows - автопроверка
setup_and_test.bat

# Проверка Python напрямую
python3 --version
python3 -m py_compile mtos_player_win.py

# Проверка плеев
where mpv           # Windows
where ffplay        # Windows
where vlc           # Windows

which mpv           # Linux/Mac
which ffplay        # Linux/Mac
which vlc           # Linux/Mac

# Запуск Python плеера в режиме отладки
python3 mtos_player_win.py info > output.json
cat output.json | python3 -m json.tool

# ============================================================
# Примеры расширенной функциональности
# ============================================================

echo "=== Расширенная функциональность ==="

# Создание плейлиста программно
cat > create_playlist.py << 'EOF'
import json
from mtos_player_win import WindowsMTOSPlayer

player = WindowsMTOSPlayer()

# Добавляем треки
tracks = [
    "https://example.com/song1.mp3",
    "https://example.com/song2.mp3",
    "https://example.com/song3.mp3",
]

for track in tracks:
    result = json.loads(player.add_to_playlist(track))
    print(f"Добавлен трек: {track}")

# Воспроизводим первый трек
result = json.loads(player.play(tracks[0]))
print(f"Воспроизведение: {result}")

# Получаем статус
status = json.loads(player.get_status())
print(f"Статус: {status}")
EOF

# Запуск скрипта создания плейлиста
python3 create_playlist.py

# ============================================================
# Примеры обработки ошибок
# ============================================================

echo "=== Обработка ошибок ==="

# Проверка доступности плеера
if python3 mtos_player_win.py info > /dev/null 2>&1; then
    echo "Плеер доступен"
else
    echo "Плеер НЕ доступен"
    echo "Установите Python 3 или системный плеей"
fi

# Проверка доступности URL
curl -I "https://example.com/song.mp3" 2>/dev/null | grep "200\|404\|403"

# Обработка JSON ошибок
response=$(python3 mtos_player_win.py play "wrong_url")
if echo "$response" | grep -q "error"; then
    echo "Ошибка: $(echo $response | grep -o '\"error\":\"[^\"]*\"')"
else
    echo "Успех: $response"
fi

# ============================================================
# Примеры интеграции с другими приложениями
# ============================================================

echo "=== Интеграция с другими приложениями ==="

# Интеграция с cron (задачи по расписанию)
# 0 9 * * * python3 /home/user/mtos/mtos_player_win.py play "http://radio.example.com"

# Интеграция с systemd (запуск при загрузке)
# [Service]
# ExecStart=python3 /home/user/mtos/mtos_player_win.py play "http://stream.example.com"

# Интеграция с Docker
# FROM python:3.9
# COPY mtos_player_win.py /app/
# CMD ["python3", "/app/mtos_player_win.py", "play", "https://example.com/song.mp3"]

# ============================================================
# Примеры производительности и тестирования
# ============================================================

echo "=== Тестирование производительности ==="

# Время загрузки плеера
time python3 mtos_player_win.py info

# Тест множественных команд
for i in {1..100}; do
    python3 mtos_player_win.py info > /dev/null
done

# Мониторинг памяти (Linux)
ps aux | grep python3
top -p $(pgrep -f mtos_player)

# ============================================================
# Примеры расширения функциональности
# ============================================================

echo "=== Расширение функциональности ==="

# Создание custom плейера
class CustomPlayer(WindowsMTOSPlayer):
    def play_with_visualization(self, url):
        """Воспроизведение с визуализацией"""
        self.play(url)
        # Добавить визуализацию...
    
    def smart_volume(self, time_of_day):
        """Умная громкость в зависимости от времени"""
        hour = time_of_day.hour
        if 6 <= hour < 9:    # Утро - потише
            self.set_volume(30)
        elif 9 <= hour < 17:  # День - нормально
            self.set_volume(60)
        else:                 # Вечер - погромче
            self.set_volume(80)

# ============================================================

echo "Все примеры готовы к использованию!"
echo "Выберите нужный вам пример и адаптируйте под свои нужды"
echo ""
echo "Дополнительная информация в README_USAGE.md"
