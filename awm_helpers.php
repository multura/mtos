<?php
/**
 * MTOS Player API Handler - Python fallback support
 * Обработчик для работы с Python плеером
 */

class PyMTOSPlayerAPI {
    private $pythonScript = '';
    private $pythonCmd = '';
    
    public function __construct() {
        $this->pythonScript = __DIR__ . '/mtos_player.py';
        $this->detectPython();
    }
    
    private function detectPython() {
        if ($this->isCommandAvailable('python3')) {
            $this->pythonCmd = 'python3';
        } elseif ($this->isCommandAvailable('python')) {
            $this->pythonCmd = 'python';
        }
    }
    
    private function isCommandAvailable($cmd) {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = shell_exec("where $cmd 2>&1");
            return !empty($output);
        } else {
            $output = shell_exec("which $cmd 2>&1");
            return !empty($output);
        }
    }
    
    public function isPythonAvailable() {
        return !empty($this->pythonCmd) && file_exists($this->pythonScript);
    }
    
    public function executeCommand($command, $args = []) {
        if (!$this->isPythonAvailable()) {
            return [
                'success' => false,
                'error' => 'Python плеер недоступен'
            ];
        }
        
        $cmd = escapeshellarg($this->pythonScript);
        $cmdStr = "{$this->pythonCmd} {$cmd} {$command}";
        
        foreach ($args as $arg) {
            $cmdStr .= ' ' . escapeshellarg($arg);
        }
        
        // Выполняем команду и получаем JSON результат
        $output = shell_exec($cmdStr . ' 2>&1');
        
        if ($output) {
            $result = json_decode($output, true);
            if (is_array($result)) {
                return $result;
            }
        }
        
        return [
            'success' => false,
            'error' => 'Ошибка выполнения команды'
        ];
    }
    
    public function play($url) {
        return $this->executeCommand('play', [$url]);
    }
    
    public function pause() {
        return $this->executeCommand('pause');
    }
    
    public function resume() {
        return $this->executeCommand('resume');
    }
    
    public function stop() {
        return $this->executeCommand('stop');
    }
    
    public function setVolume($volume) {
        return $this->executeCommand('volume', [$volume]);
    }
    
    public function getStatus() {
        return $this->executeCommand('status');
    }
    
    public function getInfo() {
        return $this->executeCommand('info');
    }
}

/**
 * AWM Window Manager Fixes
 * Исправления и улучшения для AWM
 */
class AWMFixes {
    /**
     * Фиксит проблемы с Z-index для окон
     */
    public static function fixWindowZIndex(&$window) {
        if (isset($window['z-index'])) {
            return true;
        }
        return false;
    }
    
    /**
     * Проверяет корректность позиционирования окна
     */
    public static function validateWindowPosition($x, $y, $width, $height) {
        $maxX = 1920;
        $maxY = 1080;
        
        // Проверяем, что окно не выходит за границы
        if ($x < 0) $x = 0;
        if ($y < 0) $y = 0;
        if ($x + $width > $maxX) $x = $maxX - $width;
        if ($y + $height > $maxY) $y = $maxY - $height;
        
        return ['x' => $x, 'y' => $y];
    }
    
    /**
     * Фиксит проблемы с iframe в окнах
     */
    public static function fixIframeAccess($src) {
        // Убедимся, что путь корректный
        $src = htmlspecialchars($src, ENT_QUOTES, 'UTF-8');
        return $src;
    }
    
    /**
     * Проверяет и исправляет CSS для окон
     */
    public static function validateWindowCSS($windowId) {
        $validIds = [
            'browserWindow',
            'musicPlayerWindow',
            'terminalWindow',
            'fileManagerWindow',
            'systemInfoWindow'
        ];
        
        return in_array($windowId, $validIds);
    }
}

/**
 * Browser Helper Functions
 * Вспомогательные функции для браузера
 */
class BrowserHelper {
    /**
     * Проверяет и валидирует URL
     */
    public static function validateURL($url) {
        // Проверяем различные форматы URL
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        
        // Если это localhost без протокола
        if (strpos($url, 'localhost') !== false) {
            return 'http://' . $url;
        }
        
        // Если это просто текст, добавляем https://
        if (!empty($url)) {
            return 'https://' . $url;
        }
        
        return null;
    }
    
    /**
     * Получает информацию о URL
     */
    public static function getURLInfo($url) {
        $parsed = parse_url($url);
        
        return [
            'scheme' => $parsed['scheme'] ?? 'https',
            'host' => $parsed['host'] ?? '',
            'path' => $parsed['path'] ?? '/',
            'is_secure' => (isset($parsed['scheme']) && $parsed['scheme'] === 'https'),
            'is_local' => strpos($parsed['host'] ?? '', 'localhost') !== false
        ];
    }
    
    /**
     * Генерирует стандартную домашнюю страницу
     */
    public static function getHomePage() {
        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body {
                    background: #0a0a0a;
                    color: #e0e0e0;
                    font-family: Arial;
                    padding: 40px;
                }
                h1 { color: #00ff00; }
                .shortcuts {
                    display: grid;
                    grid-template-columns: repeat(4, 1fr);
                    gap: 20px;
                    margin-top: 30px;
                }
                .shortcut {
                    background: rgba(0, 255, 0, 0.1);
                    padding: 20px;
                    border-radius: 8px;
                    text-align: center;
                    cursor: pointer;
                    transition: all 0.2s;
                    border: 1px solid rgba(0, 255, 0, 0.2);
                }
                .shortcut:hover {
                    background: rgba(0, 255, 0, 0.2);
                    border-color: rgba(0, 255, 0, 0.4);
                }
                .shortcut-icon {
                    font-size: 32px;
                    margin-bottom: 10px;
                }
            </style>
        </head>
        <body>
            <h1>🌐 AWM Browser</h1>
            <p>Встроенный браузер для AWM Desktop</p>
            
            <div class="shortcuts">
                <div class="shortcut" onclick="top.location='https://google.com'">
                    <div class="shortcut-icon">🔍</div>
                    <div>Google</div>
                </div>
                <div class="shortcut" onclick="top.location='https://github.com'">
                    <div class="shortcut-icon">📱</div>
                    <div>GitHub</div>
                </div>
                <div class="shortcut" onclick="top.location='https://stackoverflow.com'">
                    <div class="shortcut-icon">❓</div>
                    <div>StackOverflow</div>
                </div>
                <div class="shortcut" onclick="top.location='https://wikipedia.org'">
                    <div class="shortcut-icon">📖</div>
                    <div>Wikipedia</div>
                </div>
                <div class="shortcut" onclick="top.location='https://youtube.com'">
                    <div class="shortcut-icon">▶️</div>
                    <div>YouTube</div>
                </div>
                <div class="shortcut" onclick="top.location='https://reddit.com'">
                    <div class="shortcut-icon">💬</div>
                    <div>Reddit</div>
                </div>
                <div class="shortcut" onclick="top.location='http://localhost'">
                    <div class="shortcut-icon">🖥️</div>
                    <div>Localhost</div>
                </div>
                <div class="shortcut" onclick="top.location='about:blank'">
                    <div class="shortcut-icon">📄</div>
                    <div>Новая вкладка</div>
                </div>
            </div>
        </body>
        </html>
HTML;
    }
}

/**
 * Window Manager Helper
 * Помощник для управления окнами
 */
class WindowManager {
    /**
     * Получает стандартные размеры окна
     */
    public static function getWindowDefaults($windowType) {
        $defaults = [
            'browser' => [
                'width' => 900,
                'height' => 600,
                'left' => 50,
                'top' => 50
            ],
            'terminal' => [
                'width' => 800,
                'height' => 500,
                'left' => 150,
                'top' => 100
            ],
            'filemanager' => [
                'width' => 700,
                'height' => 500,
                'left' => 250,
                'top' => 150
            ],
            'music' => [
                'width' => 550,
                'height' => 450,
                'left' => 360,
                'top' => 200
            ],
            'systeminfo' => [
                'width' => 600,
                'height' => 400,
                'left' => 300,
                'top' => 150
            ]
        ];
        
        return $defaults[$windowType] ?? $defaults['browser'];
    }
    
    /**
     * Проверяет, что окно видимо на экране
     */
    public static function ensureWindowVisible($x, $y, $width, $height, $screenWidth = 1920, $screenHeight = 1080) {
        if ($x < 0) $x = 0;
        if ($y < 0) $y = 0;
        
        if ($x + $width > $screenWidth) {
            $x = max(0, $screenWidth - $width);
        }
        
        if ($y + $height > $screenHeight) {
            $y = max(0, $screenHeight - $height);
        }
        
        return [
            'left' => $x,
            'top' => $y
        ];
    }
}

// API Endpoints для вспомогательных функций
if (isset($_GET['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    $action = $_GET['action'];
    
    switch ($action) {
        case 'validate_url':
            $url = $_GET['url'] ?? '';
            echo json_encode([
                'valid_url' => BrowserHelper::validateURL($url),
                'info' => BrowserHelper::getURLInfo($url)
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'get_home_page':
            echo json_encode([
                'html' => BrowserHelper::getHomePage()
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'window_defaults':
            $type = $_GET['type'] ?? 'browser';
            echo json_encode([
                'defaults' => WindowManager::getWindowDefaults($type)
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'python_player_available':
            $pyPlayer = new PyMTOSPlayerAPI();
            echo json_encode([
                'available' => $pyPlayer->isPythonAvailable()
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'error' => 'Неизвестное действие'
            ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}
?>
