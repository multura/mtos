# MTOS CLI Audio Player - Инструкция по установке

## Быстрая установка системного плеера

Для работы реального CLI плеера необходимо установить хотя бы один из следующих плееров на сервер.

## Требования

### Для Windows

#### Вариант 1: Использование Chocolatey (рекомендуется)

Если Chocolatey не установлен, установите его сначала:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://community.chocolatey.org/install.ps1'))
```

Затем установите плеер:

```powershell
choco install mpv -y
# или
choco install ffmpeg -y
# или
choco install vlc -y
```

#### Вариант 2: Ручная установка

**mpv** (рекомендуется):
- Скачайте: https://mpv.io/installation/
- Распакуйте в `C:\Program Files\mpv\`
- Добавьте в PATH переменную окружения

**ffmpeg**:
- Скачайте: https://ffmpeg.org/download.html
- Распакуйте в `C:\Program Files\ffmpeg\`
- Добавьте в PATH переменную окружения

**VLC**:
- Скачайте: https://www.videolan.org/vlc/
- Установите обычным способом
- VLC автоматически добавляется в PATH

### Для Linux (Ubuntu/Debian)

```bash
# Обновите репозитории
sudo apt-get update

# Установите mpv (рекомендуется)
sudo apt-get install mpv -y

# или ffmpeg
sudo apt-get install ffmpeg -y

# или VLC
sudo apt-get install vlc -y

# Проверьте установку
mpv --version
ffplay -version
cvlc --version
```

### Для Linux (Fedora/CentOS/RHEL)

```bash
# Обновите репозитории
sudo dnf update

# Установите mpv
sudo dnf install mpv -y

# или ffmpeg
sudo dnf install ffmpeg -y

# или VLC
sudo dnf install vlc -y
```

### Для macOS

Используйте Homebrew:

```bash
# Установите Homebrew если еще не установлен
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"

# Установите mpv (рекомендуется)
brew install mpv

# или ffmpeg
brew install ffmpeg

# или VLC
brew install vlc

# Проверьте установку
mpv --version
```

## Проверка установки

### Через веб-интерфейс MTOS

1. Откройте http://localhost/mtos/
2. Введите в терминал: `music info`
3. Вы должны увидеть список доступных плееров

Пример вывода успешной установки:

```
ℹ️  Информация о плеере:
Имя: MTOS Audio Player
Версия: 1.0

Доступные плееры:
  [✓] mpv
  [✓] ffplay
  [✓] cvlc
  [✓] ffmpeg

Рекомендуемый: mpv
```

### Проверка через командную строку

**Windows (PowerShell):**
```powershell
where mpv
where ffplay
where cvlc
```

**Linux/macOS:**
```bash
which mpv
which ffplay
which cvlc
```

Если команда найдена - все хорошо!

## Поддерживаемые плееры и их особенности

### 1. mpv (Рекомендуется)

**Преимущества:**
- ✓ Минималистичный и быстрый
- ✓ Отличная поддержка всех форматов
- ✓ Низкое потребление памяти
- ✓ Поддержка интернет-потоков

**Установка:**
```bash
# Windows: choco install mpv
# Linux: sudo apt-get install mpv
# macOS: brew install mpv
```

**Проверка:**
```bash
mpv --version
```

### 2. ffplay (часть ffmpeg)

**Преимущества:**
- ✓ Часть стандартного ffmpeg
- ✓ Универсальный плеер
- ✓ Поддержка всех видео форматов
- ✓ Хороший выбор если уже установлен ffmpeg

**Установка:**
```bash
# Windows: choco install ffmpeg
# Linux: sudo apt-get install ffmpeg
# macOS: brew install ffmpeg
```

**Проверка:**
```bash
ffplay -version
```

### 3. VLC (cvlc)

**Преимущества:**
- ✓ Полнофункциональный медиаплеер
- ✓ Отличная поддержка потоков
- ✓ Большое количество кодеков
- ✓ Экспортирует CLI интерфейс cvlc

**Установка:**
```bash
# Windows: choco install vlc
# Linux: sudo apt-get install vlc
# macOS: brew install vlc
```

**Проверка:**
```bash
cvlc --version
```

## Приоритет выбора плеера

Система автоматически выбирает плеер в следующем порядке:

1. **mpv** (если установлен)
2. **ffplay** (если установлен ffmpeg)
3. **VLC/cvlc** (если установлен VLC)

Вы можете использовать любой из них - система автоматически обнаружит и выберет оптимальный.

## Проблемы и решения

### Проблема: "Системные плееры не найдены"

**Решение:**
1. Проверьте установку: `music info`
2. Убедитесь, что плеер в PATH:
   - Windows: `where mpv` должен вернуть путь
   - Linux: `which mpv` должен вернуть путь
3. Переустановите плеер
4. Перезагрузите веб-сервер

### Проблема: Плеер установлен, но не обнаруживается

**Решение:**
1. Проверьте переменную окружения PATH
2. Убедитесь, что плеер находится в PATH
3. Перезагрузите компьютер (особенно важно для Windows)
4. Проверьте правильность пути

### Проблема: Нет звука

**Решение:**
1. Проверьте системный уровень громкости
2. Убедитесь, что устройство воспроизведения включено
3. Попробуйте другой URL/файл
4. Проверьте уровень громкости плеера: `music volume 100`

### Проблема: Плеер завис

**Решение:**
1. Остановите текущее воспроизведение: `music stop`
2. Очистите плейлист: `music clear`
3. Перезагрузите сервер приложений

## Тестирование установки

После установки плеера протестируйте его:

```bash
# Проверка доступности
music info

# Тестовое воспроизведение (используется тестовый файл)
music play https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3

# Проверка управления
music pause
music resume
music volume 75
music stop
```

## Оптимизация

### Для высокой нагрузки

Если сервер обрабатывает много запросов:

1. Используйте **mpv** - самый легкий плеер
2. Установите лимит на процессы
3. Очищайте плейлист после использования: `music clear`

### Для потоков

Если используете интернет-потоки:

1. **VLC (cvlc)** - лучше для потоков
2. **ffplay** - хорошая поддержка потоков
3. **mpv** - поддержка есть, но менее оптимизировано

## Обновление плеера

### Windows

```powershell
choco upgrade mpv
```

### Linux

```bash
sudo apt-get update
sudo apt-get upgrade mpv
```

### macOS

```bash
brew upgrade mpv
```

## Удаление плеера

### Windows

```powershell
choco uninstall mpv
```

### Linux

```bash
sudo apt-get remove mpv
```

### macOS

```bash
brew uninstall mpv
```

## Дополнительные ресурсы

- [mpv документация](https://mpv.io/)
- [ffmpeg документация](https://ffmpeg.org/)
- [VLC документация](https://www.videolan.org/)
- [MTOS Audio Player README](AUDIO_PLAYER_README.md)

## Версии

- **mpv**: 0.33+ (рекомендуется 0.35+)
- **ffmpeg**: 4.0+ (рекомендуется 5.0+)
- **VLC**: 3.0+ (рекомендуется 3.0.16+)

## Контроль версии

Проверьте версию установленного плеера:

```bash
# mpv
mpv --version

# ffplay
ffplay -version

# VLC
cvlc --version
```

## Следующие шаги

После успешной установки плеера:

1. Проверьте работу: `music info`
2. Прочитайте документацию: [AUDIO_PLAYER_README.md](AUDIO_PLAYER_README.md)
3. Посмотрите примеры: [PLAYER_EXAMPLES.sh](PLAYER_EXAMPLES.sh)
4. Начните использовать плеер!

```bash
music play https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3
```

Наслаждайтесь музыкой! 🎵
