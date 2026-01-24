# MTOS Audio Player (CLI)

## Описание

CLI аудиоплеер для MTOS с поддержкой системных плееров (mpv, ffplay, VLC). Позволяет воспроизводить аудиофайлы и видео непосредственно из командной строки с полным контролем над воспроизведением.

## Требования

Для работы CLI плеера нужен один из следующих системных плееров:

- **mpv** (рекомендуется) - легкий и быстрый плеер
- **ffplay** - часть ffmpeg, универсальный плеер
- **VLC** - полнофункциональный медиаплеер (используется `cvlc` интерфейс)

### Установка плееров

#### Windows

```bash
# С помощью Chocolatey (если установлен)
choco install mpv
choco install ffmpeg
choco install vlc

# Или вручную
# mpv: https://mpv.io/installation/
# ffmpeg: https://ffmpeg.org/download.html
# VLC: https://www.videolan.org/vlc/
```

#### Linux (Ubuntu/Debian)

```bash
sudo apt-get install mpv
sudo apt-get install ffmpeg
sudo apt-get install vlc
```

#### macOS

```bash
brew install mpv
brew install ffmpeg
brew install vlc
```

## Использование

### Базовые команды

```bash
# Показать справку
music

# Проверить доступные плееры
music info

# Воспроизвести аудиофайл
music play https://example.com/song.mp3
music play /path/to/local/file.mp3

# Пауза
music pause

# Возобновить
music resume

# Остановить
music stop
```

### Управление громкостью

```bash
# Установить громкость (0-100%)
music volume 80

# Минимум
music volume 0

# Максимум
music volume 100
```

### Работа с плейлистом

```bash
# Добавить трек в плейлист
music add https://example.com/song1.mp3
music add https://example.com/song2.mp3

# Показать плейлист
music playlist

# Следующий трек
music next

# Предыдущий трек
music prev

# Очистить плейлист
music clear
```

### Информация о статусе

```bash
# Показать статус плеера
music status

# Показать информацию о системе и доступных плеерах
music info
```

## Примеры

### Воспроизведение одного файла

```bash
$ music play https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3
▶ Воспроизведение: SoundHelix-Song-1.mp3
Плеер: mpv
```

### Создание плейлиста и воспроизведение

```bash
$ music add https://example.com/song1.mp3 "Song 1"
➕ Добавлено в плейлист
playlist_count: 1

$ music add https://example.com/song2.mp3 "Song 2"  
➕ Добавлено в плейлист
playlist_count: 2

$ music playlist
📋 Плейлист (2 треков):
► 1. Song 1
  2. Song 2

$ music play https://example.com/song1.mp3
▶ Воспроизведение: song1.mp3
Плеер: mpv

$ music next
⏭ Воспроизведение началось
```

### Управление звуком

```bash
$ music volume 50
🔊 Громкость: 50%

$ music status
🎵 Статус плеера:
Статус: playing
Громкость: 50%
Трек: song.mp3
Позиция: 1/2
```

### Проверка доступных плееров

```bash
$ music info
ℹ️  Информация о плеере:
Имя: MTOS Audio Player
Версия: 1.0

Доступные плееры:
  [✓] mpv
  [✓] ffplay
  [✗] cvlc
  [✗] ffplay

Рекомендуемый: mpv
```

## Поддерживаемые форматы

### Аудио
- MP3 (.mp3)
- FLAC (.flac)
- WAV (.wav)
- OGG Vorbis (.ogg)
- AAC (.m4a, .aac)
- Windows Media Audio (.wma)

### Видео
- MP4 (.mp4)
- Matroska (.mkv, .mka)
- AVI (.avi)
- MOV (.mov)
- FLV (.flv)

### Потоковые протоколы
- HTTP/HTTPS потоки
- RTMP потоки
- HLS потоки (плей-листы M3U)

## Архитектура

### Класс MTOSPlayer

Основной класс плеера находится в файле `mtos_player.php`.

**Основные методы:**

```php
// Воспроизведение
play($url)              // Воспроизвести файл по URL
pause()                 // Пауза
resume()                // Возобновить
stop()                  // Остановить

// Управление громкостью
setVolume($volume)      // Установить громкость (0-100)

// Плейлист
addToPlaylist($url, $title)  // Добавить в плейлист
getPlaylist()                // Получить плейлист
next()                       // Следующий трек
previous()                   // Предыдущий трек
clearPlaylist()              // Очистить плейлист

// Информация
getStatus()             // Получить статус плеера
getInfo()               // Информация о плеере
checkPlayerAvailability() // Проверить доступные плееры
```

### API интеграция

Все команды обрабатываются в `api.php` через метод `commandMusic()`.

Система автоматически:
1. Проверяет доступность системных плееров
2. Выбирает оптимальный плеер (mpv > ffplay > vlc)
3. Запускает плеер в фоновом режиме
4. Сохраняет состояние плеера в сессии

## Особенности

### ✓ Преимущества системного плеера

- **Реальное воспроизведение** - использует настоящие плееры ОС
- **Универсальность** - поддерживает все форматы, которые поддерживает плеер
- **Производительность** - оптимизировано под системные плееры
- **Совместимость** - работает с разными ОС (Windows, Linux, macOS)
- **Потоковая передача** - полная поддержка интернет-потоков

### Ограничения

- Требует установки системного плеера на сервер
- Плеер работает на стороне сервера (Windows) в браузере
- Для прямого контроля воспроизведения используйте операционную систему

## Интеграция в веб-интерфейс

### Команды в терминале

```bash
# Простое воспроизведение
music play https://example.com/song.mp3

# С параметрами
music play https://example.com/song.mp3
music volume 80
music pause

# Полный плейлист
music add https://example.com/track1.mp3
music add https://example.com/track2.mp3
music playlist
music next
```

### Вывод команд

Результаты команд выводятся в терминал с эмодзи:

- `▶` - воспроизведение
- `⏸` - пауза
- `⏹` - остановка
- `⏭` - далее
- `⏮` - назад
- `🔊` - громкость
- `📋` - плейлист
- `🎵` - статус
- `ℹ️` - информация
- `➕` - добавление
- `🗑` - удаление
- `❌` - ошибка

## Переменные состояния

Состояние плеера сохраняется в файле:
```
/tmp/mtos_player.pid (Unix/Linux)
C:\Users\<user>\AppData\Local\Temp\mtos_player.pid (Windows)
```

Содержит JSON с текущим статусом, плейлистом и параметрами.

## Примеры использования

### Использование с плейлистами M3U

```bash
$ music play https://example.com/playlist.m3u
▶ Воспроизведение: playlist.m3u
Плеер: mpv
```

### Потоковое вещание

```bash
# Интернет радио
$ music play https://stream.example.com:8000/live.mp3
▶ Воспроизведение: live.mp3
Плеер: ffplay

# YouTube (если поддерживается)
$ music play https://www.youtube.com/watch?v=dQw4w9WgXcQ
```

### Работа с локальными файлами

```bash
$ music play /home/user/Music/mysong.mp3
▶ Воспроизведение: mysong.mp3
Плеер: mpv
```

## Отладка

### Проверка установки плеера

```bash
$ music info
```

Если плеер не найден, вы увидите:
```
⚠️  Системные плееры не найдены!
Установите: ffmpeg, mpv или VLC
```

### Логирование

Ошибки записываются в логи PHP. Проверьте:
- `/tmp/mtos_player.pid` - состояние плеера
- Логи веб-сервера - ошибки запуска

## Лицензия

Часть системы MTOS, использует соответствующую лицензию.

## Дополнительно

- Документация MTOS: [основной README]
- Класс MTOSPlayer: [mtos_player.php](mtos_player.php)
- API интеграция: [api.php](api.php#L3050+)
