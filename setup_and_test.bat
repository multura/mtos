@echo off
REM MTOS Quick Setup & Test Script
REM Быстрая установка и тестирование MTOS

setlocal enabledelayedexpansion

echo.
echo ============================
echo  MTOS System Setup & Test
echo ============================
echo.

REM Проверяем Python
echo [1/5] Проверка Python...
where python3 >nul 2>&1
if %errorlevel% equ 0 (
    echo   ✓ Python3 найден
    set PYTHON_CMD=python3
) else (
    where python >nul 2>&1
    if !errorlevel! equ 0 (
        echo   ✓ Python найден
        set PYTHON_CMD=python
    ) else (
        echo   ✗ Python НЕ найден
        echo   Установите Python с https://www.python.org/downloads/
        set PYTHON_CMD=
    )
)

REM Проверяем mpv
echo [2/5] Проверка плеев...
where mpv >nul 2>&1
if %errorlevel% equ 0 (
    echo   ✓ mpv найден
) else (
    echo   ✗ mpv не найден
)

where ffplay >nul 2>&1
if %errorlevel% equ 0 (
    echo   ✓ ffplay найден
) else (
    echo   ✗ ffplay не найден
)

where vlc >nul 2>&1
if %errorlevel% equ 0 (
    echo   ✓ vlc найден
) else (
    echo   ✗ vlc не найден
)

REM Проверяем файлы
echo [3/5] Проверка файлов...
if exist "mtos_player_win.py" (
    echo   ✓ mtos_player_win.py найден
) else (
    echo   ✗ mtos_player_win.py НЕ найден
)

if exist "api.php" (
    echo   ✓ api.php найден
) else (
    echo   ✗ api.php НЕ найден
)

if exist "awm\browser.php" (
    echo   ✓ awm/browser.php найден
) else (
    echo   ✗ awm/browser.php НЕ найден
)

REM Тестируем Python плеер
echo [4/5] Тестирование Python плеера...
if not "!PYTHON_CMD!"=="" (
    if exist "mtos_player_win.py" (
        !PYTHON_CMD! mtos_player_win.py info >nul 2>&1
        if !errorlevel! equ 0 (
            echo   ✓ Python плеер работает
        ) else (
            echo   ✗ Python плеер не отвечает
        )
    ) else (
        echo   - Скрипт не найден
    )
) else (
    echo   - Python не установлен
)

REM Проверяем PHP
echo [5/5] Проверка PHP...
where php >nul 2>&1
if %errorlevel% equ 0 (
    echo   ✓ PHP найден
    for /f "tokens=*" %%a in ('php --version') do (
        echo   Версия: %%a
        goto php_done
    )
    :php_done
) else (
    echo   ✗ PHP НЕ найден
)

echo.
echo ============================
echo     Итоги проверки
echo ============================
echo.
echo Рекомендуемые действия:
echo.
if "!PYTHON_CMD!"=="" (
    echo 1. Установите Python 3
    echo    https://www.python.org/downloads/
    echo    Убедитесь выбрать "Add Python to PATH"
    echo.
) else (
    echo 1. ✓ Python установлен и готов к использованию
    echo.
)

echo 2. Для лучшей работы плеера установите mpv:
echo    https://mpv.io/installation/
echo.

echo 3. Для полной функциональности установите:
echo    - ffmpeg (для ffplay): https://ffmpeg.org/
echo    - VLC (резервный вариант): https://www.videolan.org/vlc/
echo.

echo 4. Запустите MTOS:
echo    - Откройте http://localhost/mtos/ в браузере
echo    - Или используйте: php -S localhost:8000
echo.

echo 5. Тестируйте плеер:
echo    - Откройте AWM desktop
echo    - Нажмите на иконку музыкального плеера
echo    - Используйте команду: music info
echo.

echo 6. Используйте браузер AWM:
echo    - Нажмите на иконку браузера 🌐 на рабочем столе
echo    - Используйте горячие клавиши (F5, Ctrl+T и т.д.)
echo.

echo ============================
echo.
pause
