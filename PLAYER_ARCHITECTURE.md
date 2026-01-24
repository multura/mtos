# MTOS CLI Audio Player - Архитектура

## Обзор

Реализация реального CLI аудиоплеера с поддержкой системных плееров (mpv, ffplay, VLC). Система обеспечивает полный контроль над воспроизведением аудио и видео через веб-интерфейс.

## Структура компонентов

```
┌──────────────────────────────────────────────────────────┐
│                   Web Interface                          │
│              (index.php, JavaScript)                     │
└──────────────────────┬───────────────────────────────────┘
                       │
                       ▼
┌──────────────────────────────────────────────────────────┐
│                   REST API                               │
│                  (api.php)                               │
│         - executeCommand()                               │
│         - commandMusic()                                 │
└──────────────────────┬───────────────────────────────────┘
                       │
                       ▼
┌──────────────────────────────────────────────────────────┐
│            MTOSPlayer класс                              │
│          (mtos_player.php)                               │
│  - play(), pause(), resume(), stop()                     │
│  - volume control                                        │
│  - playlist management                                   │
│  - player detection                                      │
└──────────────────────┬───────────────────────────────────┘
                       │
        ┌──────────────┼──────────────┬────────────────┐
        ▼              ▼              ▼                 ▼
    ┌────────┐    ┌──────────┐  ┌───────────┐  ┌──────────┐
    │  mpv   │    │ ffplay   │  │ VLC/cvlc  │  │ ffmpeg   │
    │(system)│    │(system)  │  │ (system)  │  │ (system) │
    └────────┘    └──────────┘  └───────────┘  └──────────┘
```

## Главные компоненты

### 1. MTOSPlayer класс (`mtos_player.php`)

Основной класс для управления воспроизведением.

**Ключевые свойства:**

```php
private $pid                    // Process ID плеера
private $pidFile               // Файл состояния
private $currentTrack          // Текущий трек
private $status                // Статус (playing/paused/stopped)
private $playlist              // Массив треков
private $currentIndex          // Индекс текущего трека
private $volume               // Уровень громкости
private $isPaused             // Флаг паузы
```

**Ключевые методы:**

```php
// Основное управление
public function play($url)
public function pause()
public function resume()
public function stop()

// Управление громкостью
public function setVolume($volume)

// Работа с плейлистом
public function addToPlaylist($url, $title)
public function getPlaylist()
public function next()
public function previous()
public function clearPlaylist()

// Информация
public function getStatus()
public function getInfo()
public function checkPlayerAvailability()

// Внутренние методы
private function saveState()
private function loadState()
private function buildPlayerCommand($player, $url)
private function isCommandAvailable($command)
private function getRecommendedPlayer()
```

### 2. API слой (`api.php`)

Интеграция с веб-интерфейсом через REST API.

**Метод `commandMusic()`:**

```php
private function commandMusic($args)
```

Обрабатывает подкоманды:
- `play` - воспроизведение
- `pause` - пауза
- `resume` - возобновление
- `stop` - остановка
- `volume` - управление громкостью
- `add` - добавление в плейлист
- `playlist` - показать плейлист
- `next` - следующий трек
- `prev` - предыдущий трек
- `clear` - очистить плейлист
- `status` - статус плеера
- `info` - информация
- `help` - справка

### 3. Обнаружение плеера

**Система автоматически проверяет:**

1. Наличие `mpv`
2. Наличие `ffplay` (из ffmpeg)
3. Наличие `cvlc` (из VLC)
4. Наличие отдельно `ffmpeg`

**Алгоритм выбора:**

```php
if (isCommandAvailable('mpv')) return 'mpv';
if (isCommandAvailable('ffplay')) return 'ffplay';
if (isCommandAvailable('cvlc')) return 'vlc';
return null;
```

### 4. Управление процессом

**На Windows (proc_open):**

```php
$proc = proc_open($command, $descriptorspec, $pipes);
$this->pid = $proc;
```

**На Linux (exec с &):**

```php
exec($command . ' > /dev/null 2>&1 &', $output, $returnVar);
```

## Протокол передачи команд

### Запрос (Client → Server)

```json
{
  "command": "music play https://example.com/song.mp3"
}
```

или

```json
{
  "command": "music volume 80"
}
```

### Ответ (Server → Client)

**Успешно:**

```json
{
  "success": true,
  "output": "▶ Воспроизведение: song.mp3\nПлеер: mpv"
}
```

**Ошибка:**

```json
{
  "success": false,
  "output": "❌ Ошибка: Плеер не найден"
}
```

**С информацией о плеере:**

```json
{
  "success": true,
  "output": "ℹ️  Информация о плеере...",
  "available_players": {
    "ffplay": true,
    "mpv": true,
    "ffmpeg": true,
    "vlc": false,
    "available": true,
    "recommended": "mpv"
  }
}
```

## Сохранение состояния

Состояние плеера сохраняется в JSON файл:

**Путь:**
- Linux: `/tmp/mtos_player.pid`
- Windows: `C:\Users\<user>\AppData\Local\Temp\mtos_player.pid`

**Структура:**

```json
{
  "status": "playing",
  "current_track": "https://example.com/song.mp3",
  "current_time": 0,
  "duration": 0,
  "volume": 80,
  "playlist": [
    {
      "url": "https://example.com/song1.mp3",
      "title": "Song 1",
      "added": "2024-01-24 12:00:00"
    }
  ],
  "current_index": 0,
  "is_paused": false,
  "timestamp": 1706084400
}
```

## Жизненный цикл команды

```
1. Пользователь вводит команду в терминал
   └─> "music play https://example.com/song.mp3"

2. JavaScript отправляет POST запрос на api.php
   └─> POST /api.php?action=executeCommand

3. api.php обрабатывает команду
   └─> commandMusic(['play', 'https://example.com/song.mp3'])

4. MTOSPlayer.play() запускается
   └─> Проверка URL
   └─> Выбор плеера (mpv/ffplay/vlc)
   └─> Запуск процесса плеера
   └─> Сохранение состояния

5. JSON ответ возвращается клиенту
   └─> {"success": true, "output": "▶ Воспроизведение..."}

6. JavaScript выводит результат в терминал
   └─> Отображение ▶ символа и информации о плеере
```

## Обработка ошибок

### Уровни ошибок

**1. Уровень API:**
```php
if (!filter_var($url, FILTER_VALIDATE_URL) && !file_exists($url)) {
    return ['success' => false, 'error' => 'Неверный URL'];
}
```

**2. Уровень плеера:**
```php
if (!$player) {
    return ['success' => false, 'error' => 'Плеер не найден'];
}
```

**3. Уровень процесса:**
```php
if (!is_resource($proc)) {
    return ['success' => false, 'error' => 'Не удалось запустить плеер'];
}
```

## Поддерживаемые форматы

### Аудио форматы

| Формат | Расширение | Поддержка |
|--------|-----------|-----------|
| MPEG-1 Audio Layer 3 | .mp3 | ✓✓✓ |
| Free Lossless Audio | .flac | ✓✓✓ |
| Waveform Audio | .wav | ✓✓✓ |
| Ogg Vorbis | .ogg/.oga | ✓✓ |
| Advanced Audio Coding | .aac/.m4a | ✓✓ |
| Windows Media Audio | .wma | ✓ |
| ALAC | .m4a/.alac | ✓ |
| Opus | .opus | ✓ |
| Vorbis | .oga | ✓ |

### Видео форматы

| Формат | Расширение | Поддержка |
|--------|-----------|-----------|
| MPEG-4 | .mp4 | ✓✓✓ |
| Matroska | .mkv/.mka | ✓✓ |
| Audio Video Interleave | .avi | ✓✓ |
| QuickTime | .mov | ✓✓ |
| Flash Video | .flv | ✓ |
| WebM | .webm | ✓ |

### Потоки

| Тип | Поддержка |
|-----|-----------|
| HTTP/HTTPS | ✓✓✓ |
| HLS (M3U8) | ✓✓ |
| RTMP | ✓ |
| UDP | ✓ |
| TCP | ✓ |

## Производительность

### Требования к памяти

- **mpv**: ~20-50 MB
- **ffplay**: ~30-60 MB
- **VLC**: ~50-100 MB

### Требования к CPU

- Зависит от кодека видео
- Для аудио: ~5% CPU (в среднем)

### Рекомендации

1. Используйте **mpv** для оптимальной производительности
2. На слабых серверах ограничьте количество одновременных плееров
3. Очищайте плейлист после использования

## Безопасность

### Валидация входных данных

```php
// URL валидация
if (!filter_var($url, FILTER_VALIDATE_URL) && !file_exists($url)) {
    return ['success' => false, 'error' => 'Invalid URL'];
}

// Экранирование команд
$url = escapeshellarg($url);

// Проверка доступности команды перед выполнением
if (!$this->isCommandAvailable($player)) {
    return ['success' => false, 'error' => 'Player not available'];
}
```

### Ограничения

- Плеер запускается с правами веб-сервера
- Нет прямого доступа к файловой системе
- Поддерживаются только локальные файлы и интернет-URL

## Интеграция с MTOS

### Команда в CLI

```bash
music play https://example.com/song.mp3
```

### Обработка в API

```
HTTP POST /api.php
{
  "command": "music play https://example.com/song.mp3"
}
```

### Ответ в терминал

```
▶ Воспроизведение: song.mp3
Плеер: mpv
```

## Примеры использования в коде

### Прямое использование класса

```php
require_once 'mtos_player.php';

$player = new MTOSPlayer();

// Проверить наличие плеера
$status = $player->checkPlayerAvailability();

// Воспроизвести файл
$result = $player->play('https://example.com/song.mp3');

// Управление
$player->setVolume(80);
$player->pause();
$player->resume();

// Получить информацию
$status = $player->getStatus();
echo $status['status']; // "playing"
```

### Через веб-интерфейс

```javascript
// JavaScript отправляет команду
fetch('/mtos/api.php', {
  method: 'POST',
  headers: {'Content-Type': 'application/x-www-form-urlencoded'},
  body: 'command=music play https://example.com/song.mp3'
})
.then(r => r.json())
.then(data => console.log(data.output));
```

## Расширение функциональности

### Добавление новой подкоманды

В `api.php` метод `commandMusic()`:

```php
case 'mycommand':
    // ваш код
    $result = $player->myCustomMethod($subargs);
    return ['success' => $result['success'], 'output' => $result['message']];
```

### Добавление метода в MTOSPlayer

```php
public function myCustomMethod($args) {
    // ваша логика
    return ['success' => true, 'message' => 'Успешно'];
}
```

## Отладка

### Включение логирования

```php
error_log('DEBUG: ' . json_encode($status));
```

### Проверка состояния

```bash
# Проверить файл состояния (Linux)
cat /tmp/mtos_player.pid
```

## Версия и совместимость

- **PHP**: 7.4+
- **OS**: Windows, Linux, macOS
- **Плееры**: mpv 0.33+, ffmpeg 4.0+, VLC 3.0+

## История изменений

### v1.0 (текущая)
- ✨ Реальный CLI плеер с системными плеерами
- ✨ Полное управление воспроизведением
- ✨ Поддержка плейлистов
- ✨ Обнаружение доступных плееров
- 📖 Полная документация

## Ссылки и ресурсы

- [mpv документация](https://mpv.io/)
- [ffmpeg/ffplay](https://ffmpeg.org/)
- [VLC API](https://www.videolan.org/)
- [Инструкция установки](PLAYER_INSTALLATION.md)
- [Примеры использования](PLAYER_EXAMPLES.sh)
- [Основная документация](AUDIO_PLAYER_README.md)
