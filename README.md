# MTOS - MT Operating System

Веб-интерфейс для виртуальной операционной системы MTOS с поддержкой различных приложений и утилит.

## Новое! CLI Аудиоплеер 🎵

Реализована полная поддержка системного CLI плеера с использованием real плееров (mpv, ffplay, VLC). 

**Быстрый старт:**

```bash
# Проверить доступные плееры
music info

# Воспроизвести аудио
music play https://example.com/song.mp3

# Управление
music pause
music volume 80
music next
music status
```

**Подробная документация:** [AUDIO_PLAYER_README.md](AUDIO_PLAYER_README.md)

### Возможности

- ✅ Реальное воспроизведение через системные плееры
- ✅ Поддержка плейлистов
- ✅ Управление громкостью
- ✅ Потоковая передача (HTTP, RTMP, HLS)
- ✅ Поддержка всех основных форматов (MP3, FLAC, WAV, OGG, MP4, MKV, и др.)
- ✅ Интеграция с веб-интерфейсом MTOS

## Основные возможности

### Команды терминала

- **Файловая система**: `ls`, `cd`, `pwd`, `cat`, `mkdir`, `rm`, `touch`
- **Редактирование**: `nano`, `cat`, `echo`
- **Утилиты**: `date`, `whoami`, `find`, `grep`, `curl`, `wget`, `ping`
- **Система**: `ps`, `top`, `df`, `du`, `uptime`, `neofetch`
- **Пользователи**: `useradd`, `su`, `ssh`, `chmod`, `chown`
- **Визуализация**: `cowsay`, `fortune`, `banner`, `imgview`, `imgascii`

### Приложения

- **Текстовый редактор** (`nano`)
- **Редактор приложений** - встроенный редактор кода
- **Видеокодек** (`mtav`) - Анализ видео
- **Кодек аудио** (`mtac`) - Анализ аудио
- **Музыкальный плеер** (`music`) - CLI плеер с системными плеерами
- **AWM** - Графическая оболочка
- **VNC** - Подключение к VNC серверу

### Игры

- 🎮 Змейка (`snake`)
- 🎮 Тетрис (`tetris`)
- 🎮 2048 (`2048`)
- 🎮 Крестики-нолики (`tictactoe`)
- 🎮 Матрица (`cmatrix`)

## Установка

### Требования

- PHP 7.4+
- Веб-сервер (Apache, Nginx, IIS)
- Для CLI плеера: mpv, ffmpeg или VLC

### Быстрый старт

1. Распакуйте файлы в веб-корень
2. Откройте в браузере: `http://localhost/mtos/`
3. Введите команду `help` для справки

### Установка плееров (опционально)

**Windows:**
```bash
choco install mpv ffmpeg vlc
```

**Linux:**
```bash
sudo apt-get install mpv ffmpeg vlc
```

**macOS:**
```bash
brew install mpv ffmpeg vlc
```

## Структура проекта

```
mtos/
├── index.php              # Главный веб-интерфейс
├── api.php                # API для команд
├── mtos.php               # Основной класс системы
├── mtos_player.php        # CLI аудиоплеер ⭐ НОВОЕ
├── mtac.php               # Кодек аудио
├── mtav.php               # Кодек видео
├── kernel.php             # Ядро системы
├── boot.php               # Экран загрузки
├── awm/                   # Графическая оболочка
│   ├── index.php
│   └── music_player.php
├── games/                 # Встроенные игры
│   ├── 2048.html
│   ├── snake.html
│   ├── tetris.html
│   ├── tictactoe.html
│   └── cmatrix.html
├── AUDIO_PLAYER_README.md # Документация плеера 📖
└── README.md             # Этот файл
```

## Примеры команд

### Базовые операции

```bash
# Просмотр файлов
ls -la
ls Documents

# Навигация
cd Documents
cd ..
pwd

# Создание файлов
touch myfile.txt
mkdir myfolder

# Чтение файлов
cat myfile.txt

# Удаление
rm myfile.txt
rm -r myfolder
```

### Работа с плеером

```bash
# Информация о плеере и доступных плеерах
music info

# Воспроизведение файла
music play https://example.com/song.mp3

# Управление воспроизведением
music pause
music resume
music stop

# Управление громкостью
music volume 80

# Работа с плейлистом
music add https://example.com/song1.mp3
music playlist
music next
music prev
music clear
```

### Системные команды

```bash
# Информация о системе
neofetch
uname -a
uptime
whoami

# Работа с процессами
ps
top

# Сетевые команды
ping google.com
curl https://example.com
wget https://example.com/file.zip
```

### Игры

```bash
# Запуск игр
snake
tetris
2048
tictactoe
cmatrix
```

## Архитектура CLI плеера

### Новый класс MTOSPlayer

Файл: `mtos_player.php`

Основные методы:
- `play($url)` - воспроизведение
- `pause()` - пауза
- `resume()` - возобновление
- `stop()` - остановка
- `setVolume($volume)` - установить громкость
- `addToPlaylist($url, $title)` - добавить в плейлист
- `getPlaylist()` - получить плейлист
- `next()`, `previous()` - навигация
- `getStatus()` - статус плеера
- `checkPlayerAvailability()` - проверить доступные плееры

### Интеграция с API

В `api.php` добавлена обработка команды `music` с поддержкой всех подкоманд.

### Преимущества реального плеера

1. **Реальное воспроизведение** - не эмуляция
2. **Универсальность** - поддерживает все форматы
3. **Контроль** - полное управление воспроизведением
4. **Производительность** - оптимизировано под ОС
5. **Потоки** - поддержка интернет-потоков

## Использование в веб-интерфейсе

Просто вводите команды в терминал:

```
user@mtos:~$ music play https://example.com/song.mp3
▶ Воспроизведение: song.mp3
Плеер: mpv
```

## Проблемы и решения

### Плеер не найден

**Проблема:** При команде `music info` видно, что плееры не установлены.

**Решение:** Установите один из системных плееров:
- Windows: `choco install mpv` или скачайте вручную
- Linux: `sudo apt-get install mpv`
- macOS: `brew install mpv`

### Нет звука

**Проблема:** Плеер запускается, но звука нет.

**Решение:** 
- Проверьте уровень громкости: `music volume 100`
- Проверьте громкость системы
- Убедитесь, что URL доступен: `ping example.com`

### Плеер зависает

**Проблема:** Плеер зависает при воспроизведении.

**Решение:**
- Остановите: `music stop`
- Очистите плейлист: `music clear`
- Проверьте доступность URL

## API

### REST API

Команды отправляются на `/api.php` методом POST:

```bash
curl -X POST http://localhost/mtos/api.php \
  -d "command=music play https://example.com/song.mp3"
```

Ответ (JSON):
```json
{
  "success": true,
  "output": "▶ Воспроизведение: song.mp3\nПлеер: mpv"
}
```

## Требования к браузеру

- Chrome/Edge 60+
- Firefox 55+
- Safari 12+
- Opera 47+

## Лицензия

MIT License - свободное использование и модификация

## Автор

MTOS Team

## Благодарности

- ffmpeg/ffplay - видео кодирование
- mpv - легкий плеер
- VLC - универсальный плеер

## Версия

**Текущая версия:** 1.1 (с поддержкой CLI плеера)

### Что нового в 1.1

- ✨ Реальный CLI аудиоплеер с поддержкой системных плееров
- ✨ Команда `music` с полным управлением воспроизведением
- 🎵 Поддержка плейлистов и потоковой передачи
- 📖 Полная документация плеера
- 🐛 Исправления и улучшения

## Контакты и поддержка

Вопросы и предложения приветствуются!
