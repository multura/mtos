# MTOS System - Инструкция по использованию

## 🎵 Музыкальный плеер

### Установка зависимостей

#### Вариант 1: Python (Рекомендуется - Кроссплатформенно)

1. **Установите Python 3:**
   - Windows: https://www.python.org/downloads/
   - Linux: `sudo apt-get install python3`
   - macOS: `brew install python3`

2. **Убедитесь что Python в PATH:**
   ```bash
   python3 --version
   ```

3. **Скопируйте файл плеера:**
   - `mtos_player_win.py` - Windows версия
   - `mtos_player.py` - Linux/Mac версия

#### Вариант 2: Системные плеи

Выберите один из:

**mpv (Лучший выбор):**
- Windows: https://mpv.io/installation/
- Linux: `sudo apt-get install mpv`
- macOS: `brew install mpv`

**ffplay (Альтернатива):**
- Windows: https://ffmpeg.org/download.html
- Linux: `sudo apt-get install ffmpeg`
- macOS: `brew install ffmpeg`

**VLC (Резервный вариант):**
- Windows: https://www.videolan.org/vlc/
- Linux: `sudo apt-get install vlc`
- macOS: `brew install vlc`

### Использование

#### Через веб-интерфейс (AWM)

1. Откройте http://localhost/mtos/
2. Нажмите на иконку музыкального плеера в AWM
3. Используйте команды:
   - `music play <url>` - Воспроизведение
   - `music pause` - Пауза
   - `music resume` - Продолжить
   - `music stop` - Остановить
   - `music volume <0-100>` - Громкость
   - `music status` - Статус
   - `music info` - Информация

#### Через CLI (Прямой вызов Python)

```bash
# Использование Windows версии
python mtos_player_win.py play "https://example.com/song.mp3"
python mtos_player_win.py pause
python mtos_player_win.py resume
python mtos_player_win.py stop
python mtos_player_win.py volume 75
python mtos_player_win.py status
python mtos_player_win.py info

# Управление плейлистом
python mtos_player_win.py add "https://example.com/song2.mp3"
python mtos_player_win.py next
python mtos_player_win.py prev
python mtos_player_win.py clear
```

### Диагностика проблем

#### Плеер не работает

1. **Проверьте доступные плеи:**
   ```bash
   php check_system.php
   ```

2. **Проверьте Python:**
   ```bash
   python3 --version
   ```

3. **Проверьте системный плеей:**
   ```bash
   # Windows
   where mpv
   where ffplay
   where vlc
   
   # Linux/Mac
   which mpv
   which ffplay
   which vlc
   ```

4. **Используйте Python плеей напрямую:**
   ```bash
   python mtos_player_win.py info
   ```

#### Python работает, но плеер не воспроизводит

- Убедитесь что URL правильный
- Проверьте доступность URL в браузере
- Скопируйте весь вывод команды и проверьте JSON

#### Нет звука

- Проверьте громкость системы
- Проверьте что плеер не в режиме паузы
- Убедитесь что устройство воспроизведения работает

---

## 🌐 Браузер AWM

### Особенности

- **Встроенный браузер** прямо в AWM desktop
- **Многовкладочность** - несколько вкладок с независимой историей
- **Адресная строка** с автоматическим добавлением протокола
- **История навигации** для каждой вкладки
- **Контекстное меню** (правый клик)
- **Горячие клавиши:**
  - `F5` - Обновить
  - `Ctrl+T` - Новая вкладка
  - `Ctrl+W` - Закрыть вкладку
  - `Ctrl+L` - Фокус на адресную строку
  - `Alt+Стрелка влево` - Назад
  - `Alt+Стрелка вправо` - Вперед
  - `Ctrl+Plus` - Увеличить
  - `Ctrl+Minus` - Уменьшить

### Запуск

1. Откройте AWM (http://localhost/mtos/awm/)
2. Нажмите на иконку браузера 🌐 на рабочем столе
3. Введите URL в адресную строку и нажмите Enter

### Поддерживаемые протоколы

- `http://` и `https://` - Веб-сайты
- `file://` - Локальные файлы (если разрешено CORS)
- `about:blank` - Пустая страница

---

## 🛠️ Файлы системы

### Основные файлы

| Файл | Назначение |
|------|-----------|
| `api.php` | REST API для всех команд |
| `mtos.php` | Основной PHP скрипт системы |
| `mtos_player.php` | PHP плеер (deprecated) |
| `mtos_player_win.py` | Python плеер для Windows |
| `mtos_player.py` | Python плеер для Linux/Mac |
| `mtos_player_enhanced.php` | Улучшенный PHP класс плеера |
| `awm_helpers.php` | Вспомогательные функции для AWM |
| `check_system.php` | Проверка системы |

### AWM файлы

| Файл | Назначение |
|------|-----------|
| `awm/index.php` | Основной AWM desktop |
| `awm/browser.php` | Встроенный браузер |
| `awm/music_player.php` | Интерфейс плеера |
| `awm/file_manager.php` | Файловый менеджер |
| `awm/terminal.php` | Терминал |

---

## 🐛 Исправление багов

### Известные проблемы и решения

#### Проблема: Плеер не запускается
**Решение:**
1. Убедитесь что Python 3 установлен
2. Запустите `php check_system.php`
3. Проверьте что файл `mtos_player_win.py` в корне проекта

#### Проблема: Окна AWM не перемещаются
**Решение:**
1. Обновите страницу (F5)
2. Очистите кэш браузера (Ctrl+Shift+Delete)
3. Откройте консоль браузера (F12) и проверьте ошибки

#### Проблема: Браузер не открывается в новой вкладке
**Решение:**
1. Убедитесь что JavaScript включен
2. Попробуйте Ctrl+T вместо иконки
3. Проверьте консоль браузера на ошибки

#### Проблема: Слышно звук, но плеер говорит что не работает
**Решение:**
1. Проверьте что процесс плеера запущен
2. Убедитесь что это процесс правильного плеера
3. Переустановите Python плеер

---

## 📊 Архитектура

### Слои системы

```
┌─────────────────────────────────────┐
│  Веб-интерфейс AWM (JavaScript)      │
├─────────────────────────────────────┤
│  PHP API (api.php)                  │
├─────────────────────────────────────┤
│  Обработчики команд (mtos.php)       │
├─────────────────────────────────────┤
│  Плеер (PHP или Python)             │
├─────────────────────────────────────┤
│  Системные плеи (mpv/ffplay/vlc)     │
└─────────────────────────────────────┘
```

### Приоритет плеев

1. **Python** (если установлен) - Кроссплатформенный, полные возможности
2. **mpv** - Быстрый, легкий, универсальный
3. **ffplay** - Часть ffmpeg, широко распространен
4. **VLC** - Полнофункциональный, всегда работает

---

## 📝 Лицензия и поддержка

Система MTOS разработана для локального использования.
При проблемах обратитесь к документации или проверьте логи сервера.

Успешного использования! 🚀
