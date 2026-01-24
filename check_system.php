#!/usr/bin/env php
<?php
/**
 * MTOS System Checker & Auto-Fixer
 * Проверяет и исправляет проблемы в системе
 */

class MTOSSystemChecker {
    private $errors = [];
    private $warnings = [];
    private $success = [];
    
    public function check() {
        echo "\n=== MTOS System Check ===\n\n";
        
        // Проверяем PHP версию
        $this->checkPHPVersion();
        
        // Проверяем наличие файлов
        $this->checkFiles();
        
        // Проверяем плеи
        $this->checkPlayers();
        
        // Проверяем Python
        $this->checkPython();
        
        // Проверяем расширения PHP
        $this->checkExtensions();
        
        // Выводим результаты
        $this->printResults();
    }
    
    private function checkPHPVersion() {
        $version = PHP_VERSION;
        $major = intval(explode('.', $version)[0]);
        $minor = intval(explode('.', $version)[1]);
        
        if ($major >= 7 && $minor >= 4) {
            $this->success[] = "PHP версия: $version ✓";
        } else {
            $this->errors[] = "PHP версия должна быть 7.4+, текущая: $version";
        }
    }
    
    private function checkFiles() {
        $required_files = [
            'api.php',
            'mtos.php',
            'index.php',
            'awm/index.php',
            'awm/browser.php',
            'awm/music_player.php'
        ];
        
        foreach ($required_files as $file) {
            if (file_exists($file)) {
                $this->success[] = "Файл найден: $file ✓";
            } else {
                $this->warnings[] = "Файл не найден: $file";
            }
        }
        
        // Проверяем Python скрипты
        $python_files = [
            'mtos_player_win.py',
            'mtos_player.py'
        ];
        
        foreach ($python_files as $file) {
            if (file_exists($file)) {
                $this->success[] = "Python скрипт: $file ✓";
            } else {
                $this->warnings[] = "Python скрипт не найден: $file";
            }
        }
    }
    
    private function checkPlayers() {
        echo "\nПроверка плеев:\n";
        
        $players = ['mpv', 'ffplay', 'vlc', 'cvlc', 'ffmpeg'];
        $found = false;
        
        foreach ($players as $player) {
            if ($this->commandExists($player)) {
                $this->success[] = "Плеей найден: $player ✓";
                $found = true;
            }
        }
        
        if (!$found) {
            $this->warnings[] = "Системные плеи не найдены (используется Python)";
        }
    }
    
    private function checkPython() {
        echo "\nПроверка Python:\n";
        
        foreach (['python3', 'python'] as $cmd) {
            if ($this->commandExists($cmd)) {
                $version = shell_exec("$cmd --version 2>&1");
                $this->success[] = "Python найден: " . trim($version) . " ✓";
                
                // Проверяем что Python скрипт доступен
                if (file_exists('mtos_player_win.py') || file_exists('mtos_player.py')) {
                    $this->success[] = "Python плеей готов к использованию ✓";
                }
                return;
            }
        }
        
        $this->errors[] = "Python не установлен";
    }
    
    private function checkExtensions() {
        $extensions = ['json', 'curl', 'pdo'];
        
        foreach ($extensions as $ext) {
            if (extension_loaded($ext)) {
                $this->success[] = "Расширение PHP: $ext ✓";
            } else {
                $this->warnings[] = "Расширение PHP не загружено: $ext";
            }
        }
    }
    
    private function commandExists($cmd) {
        if (PHP_OS_FAMILY === 'Windows') {
            $result = @shell_exec("where $cmd 2>&1");
        } else {
            $result = @shell_exec("which $cmd 2>&1");
        }
        return !empty($result);
    }
    
    private function printResults() {
        echo "\n=== Результаты ===\n\n";
        
        if (!empty($this->success)) {
            echo "✓ Успешно:\n";
            foreach ($this->success as $msg) {
                echo "  $msg\n";
            }
        }
        
        if (!empty($this->warnings)) {
            echo "\n⚠ Предупреждения:\n";
            foreach ($this->warnings as $msg) {
                echo "  $msg\n";
            }
        }
        
        if (!empty($this->errors)) {
            echo "\n✗ Ошибки:\n";
            foreach ($this->errors as $msg) {
                echo "  $msg\n";
            }
        }
        
        echo "\n";
        
        // Рекомендации
        $this->printRecommendations();
    }
    
    private function printRecommendations() {
        echo "=== Рекомендации ===\n\n";
        
        if (!$this->commandExists('mpv')) {
            echo "1. Установите mpv для лучшей работы плеера:\n";
            if (PHP_OS_FAMILY === 'Windows') {
                echo "   - Скачайте с https://mpv.io/installation/\n";
                echo "   - Или используйте: choco install mpv\n";
            } else {
                echo "   - Linux: sudo apt-get install mpv\n";
                echo "   - macOS: brew install mpv\n";
            }
        }
        
        if (!$this->commandExists('python3')) {
            echo "\n2. Установите Python 3 для работы полноценного плеера:\n";
            echo "   - Скачайте с https://www.python.org/downloads/\n";
            echo "   - Убедитесь что Python добавлен в PATH\n";
        }
        
        echo "\n3. Проверьте работу плеера:\n";
        echo "   - Откройте браузер на http://localhost/mtos/\n";
        echo "   - Перейдите в музыкальный плеер (AWM)\n";
        echo "   - Используйте команду: music info\n";
        
        echo "\n4. Если плеер не работает:\n";
        echo "   - Проверьте консоль браузера (F12)\n";
        echo "   - Проверьте логи сервера\n";
        echo "   - Убедитесь что Python/плеи установлены\n";
        
        echo "\n5. Для браузера AWM:\n";
        echo "   - Нажмите на 🌐 иконку на рабочем столе\n";
        echo "   - Используйте Ctrl+T для новой вкладки\n";
        echo "   - Используйте F5 для обновления страницы\n";
        echo "   - Правый клик для контекстного меню\n";
    }
}

// Запускаем проверку
$checker = new MTOSSystemChecker();
$checker->check();
?>
