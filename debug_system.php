#!/usr/bin/env php
<?php
/**
 * MTOS Debugger & Tester
 * Утилита для отладки и тестирования системы
 */

class MTOSDebugger {
    private $tests_passed = 0;
    private $tests_failed = 0;
    
    public function run() {
        echo "\n╔════════════════════════════════════════════════════╗\n";
        echo "║          MTOS System Debugger & Tester             ║\n";
        echo "╚════════════════════════════════════════════════════╝\n\n";
        
        // Тестируем разные компоненты
        $this->testPHPEnvironment();
        $this->testPlayerDetection();
        $this->testPythonIntegration();
        $this->testFileStructure();
        $this->testAPIEndpoints();
        
        // Выводим результаты
        $this->printResults();
    }
    
    private function testPHPEnvironment() {
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "1. PHP Environment Tests\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        // PHP версия
        $version = PHP_VERSION;
        echo "PHP Version: $version\n";
        if (version_compare($version, '7.4', '>=')) {
            $this->pass("PHP версия 7.4+");
        } else {
            $this->fail("PHP версия должна быть 7.4+");
        }
        
        // OS
        $os = PHP_OS_FAMILY;
        echo "OS: $os\n";
        $this->pass("OS определена: $os");
        
        // Extensions
        $required_extensions = ['json', 'curl', 'spl'];
        foreach ($required_extensions as $ext) {
            if (extension_loaded($ext)) {
                $this->pass("Расширение: $ext");
            } else {
                $this->fail("Расширение отсутствует: $ext");
            }
        }
        
        echo "\n";
    }
    
    private function testPlayerDetection() {
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "2. Player Detection Tests\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        $players = ['mpv', 'ffplay', 'vlc', 'cvlc', 'ffmpeg'];
        
        foreach ($players as $player) {
            if ($this->commandExists($player)) {
                $path = $this->getCommandPath($player);
                $this->pass("$player найден: $path");
            } else {
                echo "  ✗ $player не найден\n";
            }
        }
        
        echo "\n";
    }
    
    private function testPythonIntegration() {
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "3. Python Integration Tests\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        // Проверяем Python
        $python_cmd = $this->findPython();
        if ($python_cmd) {
            $this->pass("Python команда: $python_cmd");
            
            // Проверяем версию
            $version = shell_exec("$python_cmd --version 2>&1");
            echo "  Версия: " . trim($version) . "\n";
            $this->pass("Python версия получена");
        } else {
            $this->fail("Python не найден");
        }
        
        // Проверяем скрипты плеера
        $scripts = ['mtos_player_win.py', 'mtos_player.py'];
        foreach ($scripts as $script) {
            if (file_exists($script)) {
                $size = filesize($script);
                $this->pass("Скрипт: $script ($size bytes)");
                
                // Проверяем синтаксис Python
                if ($python_cmd) {
                    $output = shell_exec("$python_cmd -m py_compile $script 2>&1");
                    if (empty($output) || strpos($output, 'SyntaxError') === false) {
                        $this->pass("Синтаксис $script корректен");
                    } else {
                        $this->fail("Синтаксис $script ошибка: $output");
                    }
                }
            } else {
                echo "  - $script не найден\n";
            }
        }
        
        echo "\n";
    }
    
    private function testFileStructure() {
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "4. File Structure Tests\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        $required_files = [
            'api.php' => 'REST API',
            'mtos.php' => 'Main system',
            'awm/index.php' => 'AWM desktop',
            'awm/browser.php' => 'Browser component',
            'awm/music_player.php' => 'Music player UI',
            'mtos_player.php' => 'PHP player class',
            'mtos_player_enhanced.php' => 'Enhanced player',
            'awm_helpers.php' => 'Helper functions',
        ];
        
        foreach ($required_files as $file => $description) {
            if (file_exists($file)) {
                $size = filesize($file);
                $lines = count(file($file));
                $this->pass("$file ($description) - $lines строк");
            } else {
                $this->fail("Файл не найден: $file ($description)");
            }
        }
        
        echo "\n";
    }
    
    private function testAPIEndpoints() {
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "5. API Endpoints Tests\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        // Проверяем что файл api.php имеет правильную структуру
        if (file_exists('api.php')) {
            $api_content = file_get_contents('api.php');
            
            $endpoints = [
                'music' => 'Музыкальный плеер',
                'browser' => 'Браузер',
                'terminal' => 'Терминал',
                'file' => 'Файловый менеджер',
            ];
            
            foreach ($endpoints as $endpoint => $description) {
                if (strpos($api_content, $endpoint) !== false) {
                    $this->pass("API $endpoint ($description) найден");
                } else {
                    $this->fail("API $endpoint ($description) не найден");
                }
            }
        }
        
        echo "\n";
    }
    
    private function commandExists($cmd) {
        if (PHP_OS_FAMILY === 'Windows') {
            $result = @shell_exec("where $cmd 2>&1");
        } else {
            $result = @shell_exec("which $cmd 2>&1");
        }
        return !empty($result);
    }
    
    private function getCommandPath($cmd) {
        if (PHP_OS_FAMILY === 'Windows') {
            $result = @shell_exec("where $cmd 2>&1");
        } else {
            $result = @shell_exec("which $cmd 2>&1");
        }
        return trim($result);
    }
    
    private function findPython() {
        if ($this->commandExists('python3')) {
            return 'python3';
        } elseif ($this->commandExists('python')) {
            return 'python';
        }
        return null;
    }
    
    private function pass($message) {
        echo "  ✓ $message\n";
        $this->tests_passed++;
    }
    
    private function fail($message) {
        echo "  ✗ $message\n";
        $this->tests_failed++;
    }
    
    private function printResults() {
        $total = $this->tests_passed + $this->tests_failed;
        
        echo "╔════════════════════════════════════════════════════╗\n";
        echo "║                   ИТОГИ ТЕСТИРОВАНИЯ                ║\n";
        echo "╠════════════════════════════════════════════════════╣\n";
        printf("║  Пройдено:   %-45s ║\n", $this->tests_passed);
        printf("║  Ошибок:     %-45s ║\n", $this->tests_failed);
        printf("║  Всего:      %-45s ║\n", $total);
        echo "╚════════════════════════════════════════════════════╝\n\n";
        
        if ($this->tests_failed === 0) {
            echo "✓ ВСЕ ТЕСТЫ ПРОЙДЕНЫ УСПЕШНО!\n\n";
            echo "Система готова к использованию:\n";
            echo "  1. Откройте http://localhost/mtos/ в браузере\n";
            echo "  2. Используйте AWM Desktop для управления приложениями\n";
            echo "  3. Нажмите на иконку музыкального плеера для управления музыкой\n";
            echo "  4. Нажмите на иконку браузера для открытия встроенного браузера\n";
        } else {
            echo "⚠ ОБНАРУЖЕНЫ ПРОБЛЕМЫ:\n\n";
            echo "Решение:\n";
            echo "  1. Если не найдены плеи - установите mpv или ffmpeg\n";
            echo "  2. Если Python не найден - установите Python 3 и добавьте в PATH\n";
            echo "  3. Если не найдены файлы - проверьте структуру директорий\n";
        }
        
        echo "\n";
    }
}

// Запускаем отладчик
$debugger = new MTOSDebugger();
$debugger->run();
?>
