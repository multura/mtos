<?php
/**
 * MTOS API
 * Обработка команд через веб-интерфейс
 */

// Включаем буферизацию вывода для предотвращения случайного вывода перед JSON
ob_start();

// Отключаем вывод ошибок на экран (будем возвращать в JSON)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Устанавливаем заголовок для JSON
header('Content-Type: application/json; charset=utf-8');

// Очищаем буфер перед началом работы
ob_clean();

session_start();

// Подавляем возможные предупреждения при подключении файлов
try {
    require_once __DIR__ . '/mtos.php';
    require_once __DIR__ . '/mtac.php';
    require_once __DIR__ . '/mtav.php';
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Ошибка загрузки модулей: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

// Функции для работы с cookies
function loadFromCookies() {
    $data = [];
    
    // Загружаем данные из cookies
    if (isset($_COOKIE['mtos_data'])) {
        $cookieData = json_decode($_COOKIE['mtos_data'], true);
        if ($cookieData !== null) {
            $data = $cookieData;
        }
    }
    
    return $data;
}

function saveToCookies($data) {
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    // Cookies имеют ограничение 4KB, поэтому используем сжатие и разбиение
    // Для больших данных используем localStorage на клиенте
    if (strlen($json) < 4000) {
        setcookie('mtos_data', $json, time() + (365 * 24 * 60 * 60), '/'); // 1 год
    }
}

// Инициализация файловой системы в сессии
if (!isset($_SESSION['mtos_filesystem'])) {
    // Пытаемся загрузить из cookies
    $cookieData = loadFromCookies();
    
    if (!empty($cookieData) && isset($cookieData['filesystem'])) {
        $_SESSION['mtos_filesystem'] = $cookieData['filesystem'];
        $_SESSION['mtos_current_dir'] = $cookieData['current_dir'] ?? '/home/user';
        $_SESSION['mtos_settings'] = $cookieData['settings'] ?? [
            'theme' => 'dark',
            'font_size' => 14,
            'prompt_color' => '#4ec9b0'
        ];
        $_SESSION['mtos_users'] = $cookieData['users'] ?? [
            'user' => [
                'password' => '',
                'home' => '/home/user',
                'created' => date('Y-m-d H:i:s')
            ]
        ];
        $_SESSION['mtos_current_user'] = $cookieData['current_user'] ?? 'user';
    } else {
        // Инициализация по умолчанию
        $mtos = new MTOS();
        $_SESSION['mtos_filesystem'] = $mtos->getFileSystem();
        $_SESSION['mtos_current_dir'] = '/home/user';
        
        // Создаем info.json если его нет
        if (!isset($_SESSION['mtos_filesystem']['/home/user/info.json'])) {
            $_SESSION['mtos_filesystem']['/home/user/info.json'] = [
                'type' => 'file',
                'content' => json_encode(['info' => 'Добро пожаловать в MTOS! Это информационное сообщение можно редактировать через info.json.'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'created' => date('Y-m-d H:i:s')
            ];
        }
        
        // Инициализация настроек
        if (!isset($_SESSION['mtos_settings'])) {
            $_SESSION['mtos_settings'] = [
                'theme' => 'dark',
                'font_size' => 14,
                'prompt_color' => '#4ec9b0'
            ];
        }
        
        // Инициализация пользователей
        if (!isset($_SESSION['mtos_users'])) {
            $_SESSION['mtos_users'] = [
                'user' => [
                    'password' => '', // Пустой пароль по умолчанию
                    'home' => '/home/user',
                    'created' => date('Y-m-d H:i:s')
                ]
            ];
        }
        
        // Текущий пользователь
        if (!isset($_SESSION['mtos_current_user'])) {
            $_SESSION['mtos_current_user'] = 'user';
        }
        
        // Сохраняем в cookies
        saveToCookies([
            'filesystem' => $_SESSION['mtos_filesystem'],
            'current_dir' => $_SESSION['mtos_current_dir'],
            'settings' => $_SESSION['mtos_settings'],
            'users' => $_SESSION['mtos_users'],
            'current_user' => $_SESSION['mtos_current_user']
        ]);
    }
}

class MTOSWebAPI {
    private $fileSystem;
    private $currentDir;
    private $settings;
    private $users;
    private $currentUser;
    
    public function __construct() {
        $this->fileSystem = &$_SESSION['mtos_filesystem'];
        $this->currentDir = &$_SESSION['mtos_current_dir'];
        $this->settings = &$_SESSION['mtos_settings'];
        $this->users = &$_SESSION['mtos_users'];
        $this->currentUser = &$_SESSION['mtos_current_user'];
    }
    
    private function saveData() {
        // Сохраняем все данные в cookies
        $data = [
            'filesystem' => $this->fileSystem,
            'current_dir' => $this->currentDir,
            'settings' => $this->settings,
            'users' => $this->users,
            'current_user' => $this->currentUser
        ];
        saveToCookies($data);
        
        // Также возвращаем данные для сохранения в localStorage на клиенте
        return $data;
    }
    
    public function handleRequest() {
        try {
            $action = $_GET['action'] ?? null;
            
            if ($action === 'getPrompt') {
                $this->getPrompt();
            } elseif ($action === 'getInfo') {
                $this->getInfo();
            } elseif ($action === 'saveFile') {
                $this->saveFile();
            } elseif ($action === 'getSettings') {
                $this->getSettings();
            } elseif ($action === 'saveSettings') {
                $this->saveSettings();
            } elseif ($action === 'getUsers') {
                $this->getUsers();
            } elseif ($action === 'createUser') {
                $this->createUser();
            } elseif ($action === 'switchUser') {
                $this->switchUser();
            } elseif ($action === 'loadData') {
                $this->loadData();
            } elseif ($action === 'saveData') {
                $this->saveDataToClient();
            } elseif ($action === 'listFiles') {
                $this->listFiles();
            } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->executeCommand();
            } else {
                ob_clean();
                echo json_encode(['success' => false, 'error' => 'Неверный запрос'], JSON_UNESCAPED_UNICODE);
            }
        } catch (Exception $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Ошибка: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (Error $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Критическая ошибка: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
    
    private function getInfo() {
        ob_clean();
        $infoPath = '/home/user/info.json';
        if (isset($this->fileSystem[$infoPath])) {
            $infoContent = json_decode($this->fileSystem[$infoPath]['content'], true);
            $info = $infoContent['info'] ?? 'Информация не найдена.';
            echo json_encode(['success' => true, 'info' => $info], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['success' => true, 'info' => ''], JSON_UNESCAPED_UNICODE);
        }
    }
    
    private function saveFile() {
        ob_clean();
        $file = $_POST['file'] ?? '';
        $content = $_POST['content'] ?? '';
        
        if (empty($file)) {
            echo json_encode(['success' => false, 'error' => 'Не указан файл'], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        $path = $this->normalizePath($file);
        
        if (!isset($this->fileSystem[$path])) {
            $this->fileSystem[$path] = [
                'type' => 'file',
                'content' => '',
                'created' => date('Y-m-d H:i:s')
            ];
        }
        
        $this->fileSystem[$path]['content'] = $content;
        $this->fileSystem[$path]['modified'] = date('Y-m-d H:i:s');
        
        // Сохраняем данные
        $savedData = $this->saveData();
        
        echo json_encode(['success' => true, 'message' => 'Файл сохранен', 'data' => $savedData], JSON_UNESCAPED_UNICODE);
    }
    
    private function loadData() {
        ob_clean();
        // Загружаем данные из POST (от клиента из localStorage)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            
            if ($data !== null && isset($data['filesystem'])) {
                $_SESSION['mtos_filesystem'] = $data['filesystem'];
                $_SESSION['mtos_current_dir'] = $data['current_dir'] ?? '/home/user';
                $_SESSION['mtos_settings'] = $data['settings'] ?? [];
                $_SESSION['mtos_users'] = $data['users'] ?? [];
                $_SESSION['mtos_current_user'] = $data['current_user'] ?? 'user';
                
                // Обновляем ссылки
                $this->fileSystem = &$_SESSION['mtos_filesystem'];
                $this->currentDir = &$_SESSION['mtos_current_dir'];
                $this->settings = &$_SESSION['mtos_settings'];
                $this->users = &$_SESSION['mtos_users'];
                $this->currentUser = &$_SESSION['mtos_current_user'];
                
                // Сохраняем в cookies
                saveToCookies($data);
                
                echo json_encode(['success' => true, 'message' => 'Данные загружены'], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['success' => false, 'error' => 'Неверный формат данных'], JSON_UNESCAPED_UNICODE);
            }
        } else {
            // Возвращаем текущие данные
            $data = [
                'filesystem' => $this->fileSystem,
                'current_dir' => $this->currentDir,
                'settings' => $this->settings,
                'users' => $this->users,
                'current_user' => $this->currentUser
            ];
            echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        }
    }
    
    private function saveDataToClient() {
        ob_clean();
        $savedData = $this->saveData();
        echo json_encode(['success' => true, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
    }
    
    private function listFiles() {
        ob_clean();
        $files = [];
        
        foreach ($this->fileSystem as $path => $file) {
            $dir = dirname($path);
            if ($dir === $this->currentDir || ($this->currentDir === '/' && substr_count($path, '/') === 1)) {
                $files[] = [
                    'name' => basename($path),
                    'type' => $file['type'],
                    'path' => $path
                ];
            }
        }
        
        usort($files, function($a, $b) {
            if ($a['type'] !== $b['type']) {
                return $a['type'] === 'dir' ? -1 : 1;
            }
            return strcmp($a['name'], $b['name']);
        });
        
        echo json_encode(['success' => true, 'files' => $files], JSON_UNESCAPED_UNICODE);
    }
    
    private function getPrompt() {
        ob_clean();
        // Заменяем домашний каталог текущего пользователя на ~
        $homeDir = '/home/' . $this->currentUser;
        $dir = str_replace($homeDir, '~', $this->currentDir);
        if ($dir === $this->currentDir) {
            // Если не заменилось, пробуем стандартный путь
            $dir = str_replace('/home/user', '~', $this->currentDir);
        }
        
        $promptColor = $this->settings['prompt_color'] ?? '#4ec9b0';
        // Возвращаем prompt без HTML для текстового отображения
        $promptText = $this->currentUser . "@mtos:" . $dir . "$ ";
        $promptHtml = $this->currentUser . "@mtos:<span style='color: " . $promptColor . ";'>" . htmlspecialchars($dir) . "</span>$ ";
        echo json_encode([
            'prompt' => $promptHtml,
            'promptText' => $promptText
        ], JSON_UNESCAPED_UNICODE);
    }
    
    private function executeCommand() {
        try {
            $command = $_POST['command'] ?? '';
            
            if (empty($command)) {
                ob_clean();
                echo json_encode(['success' => false, 'error' => 'Пустая команда'], JSON_UNESCAPED_UNICODE);
                return;
            }
            
            $parts = preg_split('/\s+/', $command, -1, PREG_SPLIT_NO_EMPTY);
            $cmd = strtolower($parts[0]);
            $args = array_slice($parts, 1);
            
            $response = null;
            $shouldSave = false;
            
            switch ($cmd) {
                case 'ls':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('ls')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandLs($args);
                        echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'cd':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('cd')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandCd($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'pwd':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('pwd')], JSON_UNESCAPED_UNICODE);
                    } else {
                        echo json_encode(['success' => true, 'output' => $this->currentDir], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'cat':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('cat')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandCat($args);
                        echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'echo':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('echo')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = htmlspecialchars(implode(' ', $args));
                        echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'mkdir':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('mkdir')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandMkdir($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'rm':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('rm')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandRm($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'touch':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('touch')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandTouch($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'clear':
                case 'cls':
                    ob_clean();
                    echo json_encode(['success' => true, 'output' => 'CLEAR_TERMINAL', 'clear' => true], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'help':
                    ob_clean();
                    $output = $this->commandHelp();
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'mtac':
                    ob_clean();
                    $this->commandMtac($args);
                    break;
                    
                case 'nano':
                    ob_clean();
                    $this->commandNano($args);
                    break;
                    
                case 'iframe':
                    ob_clean();
                    $this->commandIframe($args);
                    break;
                    
                case 'calc':
                case 'calculator':
                    ob_clean();
                    $output = $this->commandCalc($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'date':
                    ob_clean();
                    $output = $this->commandDate($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'whoami':
                    ob_clean();
                    echo json_encode(['success' => true, 'output' => $this->currentUser], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'find':
                    ob_clean();
                    $output = $this->commandFind($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'grep':
                    ob_clean();
                    $output = $this->commandGrep($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'curl':
                    ob_clean();
                    $output = $this->commandCurl($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'wget':
                    ob_clean();
                    $output = $this->commandWget($args);
                    $savedData = $this->saveData();
                    echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'ping':
                    ob_clean();
                    $output = $this->commandPing($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'ps':
                    ob_clean();
                    $output = $this->commandPs($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'top':
                    ob_clean();
                    $output = $this->commandTop($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'df':
                    ob_clean();
                    $output = $this->commandDf($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'du':
                    ob_clean();
                    $output = $this->commandDu($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'wc':
                    ob_clean();
                    $output = $this->commandWc($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'head':
                    ob_clean();
                    $output = $this->commandHead($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'tail':
                    ob_clean();
                    $output = $this->commandTail($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'sort':
                    ob_clean();
                    $output = $this->commandSort($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'uniq':
                    ob_clean();
                    $output = $this->commandUniq($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'useradd':
                case 'adduser':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('useradd')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandUseradd($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'su':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('su')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandSu($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'config':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('config')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandConfig($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'cmatrix':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--exit' || $args[0] === '--close')) {
                        echo json_encode(['success' => true, 'type' => 'close_game', 'game' => 'cmatrix', 'output' => 'cmatrix закрыт.'], JSON_UNESCAPED_UNICODE);
                    } else {
                        echo json_encode(['success' => true, 'type' => 'open_game', 'game' => 'cmatrix', 'output' => 'Запуск cmatrix...'], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'cowsay':
                    ob_clean();
                    $output = $this->commandCowsay($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'fortune':
                    ob_clean();
                    $output = $this->commandFortune($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'banner':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--exit' || $args[0] === '--close')) {
                        echo json_encode(['success' => true, 'type' => 'close_app', 'app' => 'banner', 'output' => 'banner закрыт.'], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandBanner($args);
                        $htmlContent = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Banner</title><style>body{background:#000;color:#00ff00;font-family:monospace;padding:20px;font-size:24px;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;}</style></head><body><div>' . $output . '</div></body></html>';
                        echo json_encode(['success' => true, 'type' => 'open_app', 'app' => 'banner', 'content' => $htmlContent, 'output' => 'Запуск banner...'], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'snake':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--exit' || $args[0] === '--close')) {
                        echo json_encode(['success' => true, 'type' => 'close_game', 'game' => 'snake', 'output' => 'Snake закрыт.'], JSON_UNESCAPED_UNICODE);
                    } else {
                        echo json_encode(['success' => true, 'type' => 'open_game', 'game' => 'snake', 'output' => 'Запуск Snake...'], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'tetris':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--exit' || $args[0] === '--close')) {
                        echo json_encode(['success' => true, 'type' => 'close_game', 'game' => 'tetris', 'output' => 'Tetris закрыт.'], JSON_UNESCAPED_UNICODE);
                    } else {
                        echo json_encode(['success' => true, 'type' => 'open_game', 'game' => 'tetris', 'output' => 'Запуск Tetris...'], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case '2048':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--exit' || $args[0] === '--close')) {
                        echo json_encode(['success' => true, 'type' => 'close_game', 'game' => '2048', 'output' => '2048 закрыт.'], JSON_UNESCAPED_UNICODE);
                    } else {
                        echo json_encode(['success' => true, 'type' => 'open_game', 'game' => '2048', 'output' => 'Запуск 2048...'], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'tictactoe':
                case 'tic-tac-toe':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--exit' || $args[0] === '--close')) {
                        echo json_encode(['success' => true, 'type' => 'close_game', 'game' => 'tictactoe', 'output' => 'Tic-Tac-Toe закрыт.'], JSON_UNESCAPED_UNICODE);
                    } else {
                        echo json_encode(['success' => true, 'type' => 'open_game', 'game' => 'tictactoe', 'output' => 'Запуск Tic-Tac-Toe...'], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'ticker':
                case 'marquee':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--exit' || $args[0] === '--close')) {
                        echo json_encode(['success' => true, 'type' => 'close_game', 'game' => 'ticker', 'output' => 'Ticker закрыт.'], JSON_UNESCAPED_UNICODE);
                    } else {
                        $text = empty($args) ? 'MTOS - MT Operating System' : implode(' ', $args);
                        echo json_encode(['success' => true, 'type' => 'open_game', 'game' => 'ticker', 'text' => $text, 'output' => 'Запуск бегущей строки...'], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'exit':
                case 'quit':
                    ob_clean();
                    echo json_encode(['success' => true, 'output' => 'Для выхода закройте вкладку браузера.'], JSON_UNESCAPED_UNICODE);
                    break;
                    
                default:
                    ob_clean();
                    echo json_encode(['success' => false, 'error' => "mtos: команда '$cmd' не найдена."], JSON_UNESCAPED_UNICODE);
            }
        } catch (Exception $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Ошибка выполнения: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (Error $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Критическая ошибка: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
    
    private function normalizePath($path) {
        if ($path === '' || $path === '~') {
            return '/home/user';
        }
        
        if ($path[0] === '~') {
            $path = '/home/user' . substr($path, 1);
        }
        
        if ($path[0] !== '/') {
            $path = $this->currentDir . '/' . $path;
        }
        
        $path = str_replace('//', '/', $path);
        $path = preg_replace('#/\./#', '/', $path);
        
        $parts = explode('/', $path);
        $result = [];
        foreach ($parts as $part) {
            if ($part === '..') {
                array_pop($result);
            } elseif ($part !== '' && $part !== '.') {
                $result[] = $part;
            }
        }
        
        return '/' . implode('/', $result);
    }
    
    private function commandLs($args) {
        $path = $this->currentDir;
        $showAll = false;
        
        foreach ($args as $arg) {
            if ($arg === '-a' || $arg === '--all') {
                $showAll = true;
            } elseif ($arg[0] !== '-') {
                $path = $this->normalizePath($arg);
            }
        }
        
        if (!isset($this->fileSystem[$path]) || $this->fileSystem[$path]['type'] !== 'dir') {
            return '<span class="terminal-error">ls: невозможно получить доступ к \'' . htmlspecialchars($path) . '\': Нет такого файла или каталога</span>';
        }
        
        $items = [];
        foreach ($this->fileSystem as $filePath => $file) {
            if (dirname($filePath) === $path || ($path === '/' && strpos($filePath, '/') === 0 && substr_count($filePath, '/') === 1)) {
                $name = basename($filePath);
                if ($showAll || $name[0] !== '.') {
                    $items[] = [
                        'name' => $name,
                        'type' => $file['type'],
                        'path' => $filePath
                    ];
                }
            }
        }
        
        if (empty($items)) {
            return '';
        }
        
        usort($items, function($a, $b) {
            if ($a['type'] !== $b['type']) {
                return $a['type'] === 'dir' ? -1 : 1;
            }
            return strcmp($a['name'], $b['name']);
        });
        
        $output = '<div class="ls-output">';
        foreach ($items as $item) {
            $class = $item['type'] === 'dir' ? 'ls-dir' : 'ls-file';
            $output .= '<span class="ls-item ' . $class . '">' . htmlspecialchars($item['name']) . '</span>';
        }
        $output .= '</div>';
        
        return $output;
    }
    
    private function commandCd($args) {
        if (empty($args)) {
            $this->currentDir = '/home/user';
            return '';
        }
        
        $path = $this->normalizePath($args[0]);
        
        if (!isset($this->fileSystem[$path])) {
            return '<span class="terminal-error">cd: ' . htmlspecialchars($path) . ': Нет такого файла или каталога</span>';
        }
        
        if ($this->fileSystem[$path]['type'] !== 'dir') {
            return '<span class="terminal-error">cd: ' . htmlspecialchars($path) . ': Не является каталогом</span>';
        }
        
        $this->currentDir = $path;
        return '';
    }
    
    private function commandCat($args) {
        if (empty($args)) {
            return '<span class="terminal-error">cat: недостаточно аргументов</span>';
        }
        
        $output = '';
        foreach ($args as $arg) {
            $path = $this->normalizePath($arg);
            
            if (!isset($this->fileSystem[$path])) {
                $output .= '<span class="terminal-error">cat: ' . htmlspecialchars($path) . ': Нет такого файла или каталога</span><br>';
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                $output .= '<span class="terminal-error">cat: ' . htmlspecialchars($path) . ': Это каталог</span><br>';
                continue;
            }
            
            $content = htmlspecialchars($this->fileSystem[$path]['content']);
            $output .= $content . '<br>';
        }
        
        return $output;
    }
    
    private function commandMkdir($args) {
        if (empty($args)) {
            return '<span class="terminal-error">mkdir: недостаточно аргументов</span>';
        }
        
        $errors = [];
        foreach ($args as $arg) {
            $path = $this->normalizePath($arg);
            
            if (isset($this->fileSystem[$path])) {
                $errors[] = 'mkdir: невозможно создать каталог \'' . htmlspecialchars($path) . '\': Файл существует';
                continue;
            }
            
            $this->fileSystem[$path] = [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s')
            ];
        }
        
        if (!empty($errors)) {
            return '<span class="terminal-error">' . implode('<br>', $errors) . '</span>';
        }
        
        return '';
    }
    
    private function commandRm($args) {
        if (empty($args)) {
            return '<span class="terminal-error">rm: недостаточно аргументов</span>';
        }
        
        $recursive = in_array('-r', $args) || in_array('-rf', $args) || in_array('-R', $args);
        $errors = [];
        
        foreach ($args as $arg) {
            if ($arg[0] === '-') {
                continue;
            }
            
            $path = $this->normalizePath($arg);
            
            if (!isset($this->fileSystem[$path])) {
                $errors[] = 'rm: невозможно удалить \'' . htmlspecialchars($path) . '\': Нет такого файла или каталога';
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir' && !$recursive) {
                $errors[] = 'rm: невозможно удалить \'' . htmlspecialchars($path) . '\': Это каталог';
                continue;
            }
            
            unset($this->fileSystem[$path]);
            
            if ($recursive) {
                foreach ($this->fileSystem as $filePath => $file) {
                    if (strpos($filePath, $path . '/') === 0) {
                        unset($this->fileSystem[$filePath]);
                    }
                }
            }
        }
        
        if (!empty($errors)) {
            return '<span class="terminal-error">' . implode('<br>', $errors) . '</span>';
        }
        
        return '';
    }
    
    private function commandTouch($args) {
        if (empty($args)) {
            return '<span class="terminal-error">touch: недостаточно аргументов</span>';
        }
        
        foreach ($args as $arg) {
            $path = $this->normalizePath($arg);
            
            if (!isset($this->fileSystem[$path])) {
                $this->fileSystem[$path] = [
                    'type' => 'file',
                    'content' => '',
                    'created' => date('Y-m-d H:i:s')
                ];
            } else {
                $this->fileSystem[$path]['modified'] = date('Y-m-d H:i:s');
            }
        }
        
        return '';
    }
    
    private function commandHelp() {
        return 'Доступные команды:<br>' .
               '&nbsp;&nbsp;ls [путь] [-a]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- список файлов и каталогов<br>' .
               '&nbsp;&nbsp;cd [путь]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- изменить текущий каталог<br>' .
               '&nbsp;&nbsp;pwd&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- показать текущий каталог<br>' .
               '&nbsp;&nbsp;cat [файл...]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- вывести содержимое файла<br>' .
               '&nbsp;&nbsp;echo [текст...]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- вывести текст<br>' .
               '&nbsp;&nbsp;mkdir [каталог...]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- создать каталог<br>' .
               '&nbsp;&nbsp;rm [-r] [файл...]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- удалить файл или каталог<br>' .
               '&nbsp;&nbsp;touch [файл...]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- создать пустой файл<br>' .
               '&nbsp;&nbsp;clear / cls&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- очистить экран<br>' .
               '&nbsp;&nbsp;mtac [файл] [разрешение]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- редактор/просмотр приложений<br>' .
               '&nbsp;&nbsp;nano [файл]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- CLI редактор файлов<br>' .
               '&nbsp;&nbsp;calc [выражение]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- калькулятор<br>' .
               '&nbsp;&nbsp;date&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- показать дату и время<br>' .
               '&nbsp;&nbsp;whoami&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- показать имя пользователя<br>' .
               '&nbsp;&nbsp;history&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- показать историю команд<br>' .
               '&nbsp;&nbsp;find [путь] [имя]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- найти файлы<br>' .
               '&nbsp;&nbsp;grep [текст] [файл...]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- поиск текста в файлах<br>' .
               '&nbsp;&nbsp;iframe [url] [разрешение]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- просмотр сайта в iframe<br>' .
               '&nbsp;&nbsp;useradd [имя] [пароль]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- создать пользователя<br>' .
               '&nbsp;&nbsp;su [имя] [пароль]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- переключить пользователя<br>' .
               '&nbsp;&nbsp;config [set] [параметр] [значение]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- настройки<br>' .
               '&nbsp;&nbsp;cmatrix&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- анимация матрицы<br>' .
               '&nbsp;&nbsp;cowsay [текст...]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- корова говорит<br>' .
               '&nbsp;&nbsp;fortune&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- случайная цитата<br>' .
               '&nbsp;&nbsp;banner [текст...]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- большой текст<br>' .
               '&nbsp;&nbsp;snake&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- игра Змейка<br>' .
               '&nbsp;&nbsp;tetris&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- игра Тетрис<br>' .
               '&nbsp;&nbsp;2048&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- игра 2048<br>' .
                '&nbsp;&nbsp;tictactoe / tic-tac-toe&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- крестики-нолики<br>' .
                '&nbsp;&nbsp;ticker / marquee [текст...]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- бегущая строка<br>' .
                '&nbsp;&nbsp;ping [host]&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- проверить доступность хоста<br>' .
                '&nbsp;&nbsp;help&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- показать эту справку<br>' .
                '&nbsp;&nbsp;exit / quit&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;- выйти из MTOS<br><br>' .
                'Используйте [команда] --help для справки по конкретной команде';
    }
    
    private function commandMtac($args) {
        // Проверка на help
        if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
            echo json_encode([
                'success' => true,
                'output' => 'mtac - Редактор и просмотрщик приложений<br><br>' .
                           'Использование:<br>' .
                           '  mtac [файл]                    - создать/открыть файл в CLI редакторе приложений<br>' .
                           '  mtac [файл] [ширина]x[высота]  - просмотреть приложение в iframe<br>' .
                           '  mtac --help                    - показать эту справку<br><br>' .
                           'Примеры:<br>' .
                           '  mtac app.html                  - открыть app.html в редакторе<br>' .
                           '  mtac app.html 800x600          - просмотреть app.html в iframe 800x600'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        if (empty($args)) {
            echo json_encode([
                'success' => false,
                'error' => 'mtac: недостаточно аргументов<br>Использование: mtac [файл] [ширина]x[высота]<br>Используйте: mtac --help для справки'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        $path = $this->normalizePath($args[0]);
        
        // Если указано разрешение - просмотр
        if (isset($args[1]) && preg_match('/(\d+)x(\d+)/', $args[1])) {
            $resolution = $args[1];
            
            if (!isset($this->fileSystem[$path])) {
                echo json_encode([
                    'success' => false,
                    'error' => 'mtac: ' . htmlspecialchars($path) . ': Нет такого файла или каталога'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }
            
            // Парсим разрешение
            if (preg_match('/(\d+)x(\d+)/', $resolution, $matches)) {
                $width = (int)$matches[1];
                $height = (int)$matches[2];
            } else {
                $width = 800;
                $height = 600;
            }
            
            $content = $this->fileSystem[$path]['content'];
            $title = basename($path) . ' (' . $width . '×' . $height . ')';
            
            // Возвращаем данные для создания iframe
            echo json_encode([
                'success' => true,
                'type' => 'iframe',
                'content' => $content,
                'width' => $width,
                'height' => $height,
                'title' => $title
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }
        
        // Иначе - открываем редактор приложений в iframe
        if (!isset($this->fileSystem[$path])) {
            // Создаем файл с шаблоном
            $this->fileSystem[$path] = [
                'type' => 'file',
                'content' => $this->getDefaultAppTemplate(),
                'created' => date('Y-m-d H:i:s')
            ];
        }
        
        // Открываем редактор приложений в iframe
        $editorUrl = 'mtac_editor.php?file=' . urlencode($path);
        $title = 'MTAC Editor - ' . basename($path);
        
        echo json_encode([
            'success' => true,
            'type' => 'iframe_url',
            'url' => $editorUrl,
            'width' => 1200,
            'height' => 800,
            'title' => $title
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    
    private function getDefaultAppTemplate() {
        return <<<'HTML'
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MTOS Application</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #ffffff;
            color: #000000;
        }
        
        h1 {
            margin: 0 0 10px 0;
        }
        
        p {
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <h1>MTOS Application</h1>
    <p>Добро пожаловать в MTOS!</p>
    <p>Это ваше первое приложение.</p>
    <script>
        console.log('MTOS Application loaded');
    </script>
</body>
</html>
HTML;
    }
    
    // Команда mtav удалена - функциональность объединена с mtac
    private function commandMtav_OLD($args) {
        if (empty($args)) {
            echo json_encode([
                'success' => false,
                'error' => 'mtav: недостаточно аргументов<br>Использование:<br>  mtav [файл.html] [ширина]x[высота] - просмотр файла<br>  mtav edit [файл] - редактировать файл<br>  mtav close - закрыть все iframe'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        $subcommand = strtolower($args[0]);
        
        if ($subcommand === 'close') {
            // Закрытие всех iframe
            echo json_encode([
                'success' => true,
                'type' => 'close_iframe'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        if ($subcommand === 'edit') {
            // Редактирование файла
            if (count($args) < 2) {
                echo json_encode([
                    'success' => false,
                    'error' => 'mtav edit: недостаточно аргументов<br>Использование: mtav edit [файл]'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }
            
            $path = $this->normalizePath($args[1]);
            
            if (!isset($this->fileSystem[$path])) {
                // Создаем новый файл
                $this->fileSystem[$path] = [
                    'type' => 'file',
                    'content' => '',
                    'created' => date('Y-m-d H:i:s')
                ];
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                echo json_encode([
                    'success' => false,
                    'error' => 'mtav edit: ' . htmlspecialchars($path) . ': Это каталог'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }
            
            // Открываем отдельный редактор
            echo json_encode([
                'success' => true,
                'type' => 'open_editor',
                'file' => $path,
                'url' => 'editor.php?file=' . urlencode($path)
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }
        
        // Просмотр файла (старое поведение)
        $path = $this->normalizePath($args[0]);
        $resolution = isset($args[1]) ? $args[1] : '800x600';
        
        if (!isset($this->fileSystem[$path])) {
            echo json_encode([
                'success' => false,
                'error' => 'mtav: ' . htmlspecialchars($path) . ': Нет такого файла или каталога'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        // Парсим разрешение
        if (preg_match('/(\d+)x(\d+)/', $resolution, $matches)) {
            $width = (int)$matches[1];
            $height = (int)$matches[2];
        } else {
            $width = 800;
            $height = 600;
        }
        
        $content = $this->fileSystem[$path]['content'];
        $title = basename($path) . ' (' . $width . '×' . $height . ')';
        
        // Возвращаем данные для создания iframe
        echo json_encode([
            'success' => true,
            'type' => 'iframe',
            'content' => $content,
            'width' => $width,
            'height' => $height,
            'title' => $title
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    
    private function commandIframe($args) {
        if (empty($args)) {
            echo json_encode([
                'success' => false,
                'error' => 'iframe: недостаточно аргументов<br>Использование: iframe [url] [ширина]x[высота]<br>Пример: iframe https://example.com 1920x1080'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        $url = $args[0];
        $resolution = isset($args[1]) ? $args[1] : '1920x1080';
        
        // Парсим разрешение
        if (preg_match('/(\d+)x(\d+)/', $resolution, $matches)) {
            $width = (int)$matches[1];
            $height = (int)$matches[2];
        } else {
            $width = 1920;
            $height = 1080;
        }
        
        // Проверяем, что это валидный URL
        if (!filter_var($url, FILTER_VALIDATE_URL) && !preg_match('/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $url)) {
            // Если не полный URL, добавляем https://
            if (!preg_match('/^https?:\/\//', $url)) {
                $url = 'https://' . $url;
            }
        }
        
        $title = 'Сайт: ' . $url . ' (' . $width . '×' . $height . ')';
        
        // Возвращаем данные для создания iframe с внешним URL
        echo json_encode([
            'success' => true,
            'type' => 'iframe_url',
            'url' => $url,
            'width' => $width,
            'height' => $height,
            'title' => $title
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    
    private function getCommandHelp($command) {
        $helps = [
            'ls' => 'ls - список файлов и каталогов<br><br>' .
                    'Использование: ls [путь] [-a]<br>' .
                    '  путь  - путь к каталогу (по умолчанию текущий)<br>' .
                    '  -a    - показать все файлы, включая скрытые<br><br>' .
                    'Примеры:<br>' .
                    '  ls<br>' .
                    '  ls Documents<br>' .
                    '  ls -a',
            
            'cd' => 'cd - изменить текущий каталог<br><br>' .
                    'Использование: cd [путь]<br>' .
                    '  путь  - путь к каталогу (по умолчанию ~)<br><br>' .
                    'Примеры:<br>' .
                    '  cd<br>' .
                    '  cd Documents<br>' .
                    '  cd ..',
            
            'pwd' => 'pwd - показать текущий каталог<br><br>' .
                    'Использование: pwd<br><br>' .
                    'Пример:<br>' .
                    '  pwd',
            
            'cat' => 'cat - вывести содержимое файла<br><br>' .
                     'Использование: cat [файл...]<br>' .
                     '  файл  - путь к файлу<br><br>' .
                     'Примеры:<br>' .
                     '  cat file.txt<br>' .
                     '  cat file1.txt file2.txt',
            
            'echo' => 'echo - вывести текст<br><br>' .
                      'Использование: echo [текст...]<br>' .
                      '  текст - текст для вывода<br><br>' .
                      'Примеры:<br>' .
                      '  echo Hello World<br>' .
                      '  echo "Hello World"',
            
            'mkdir' => 'mkdir - создать каталог<br><br>' .
                       'Использование: mkdir [каталог...]<br>' .
                       '  каталог - путь к создаваемому каталогу<br><br>' .
                       'Примеры:<br>' .
                       '  mkdir newdir<br>' .
                       '  mkdir dir1 dir2',
            
            'rm' => 'rm - удалить файл или каталог<br><br>' .
                    'Использование: rm [-r] [файл...]<br>' .
                    '  -r    - рекурсивное удаление (для каталогов)<br>' .
                    '  файл  - путь к файлу или каталогу<br><br>' .
                    'Примеры:<br>' .
                    '  rm file.txt<br>' .
                    '  rm -r directory',
            
            'touch' => 'touch - создать пустой файл<br><br>' .
                       'Использование: touch [файл...]<br>' .
                       '  файл  - путь к создаваемому файлу<br><br>' .
                       'Примеры:<br>' .
                       '  touch file.txt<br>' .
                       '  touch file1.txt file2.txt',
            
            'date' => 'date - показать текущую дату и время<br><br>' .
                      'Использование: date<br><br>' .
                      'Пример:<br>' .
                      '  date',
            
            'whoami' => 'whoami - показать имя текущего пользователя<br><br>' .
                        'Использование: whoami<br><br>' .
                        'Пример:<br>' .
                        '  whoami',
            
            'history' => 'history - показать историю команд<br><br>' .
                         'Использование: history<br><br>' .
                         'Пример:<br>' .
                         '  history',
            
            'find' => 'find - найти файлы и каталоги<br><br>' .
                      'Использование: find [путь] [имя]<br>' .
                      '  путь  - путь для поиска (по умолчанию текущий каталог)<br>' .
                      '  имя   - имя файла или каталога для поиска<br><br>' .
                      'Примеры:<br>' .
                      '  find app.html<br>' .
                      '  find Documents test.txt',
            
            'grep' => 'grep - поиск текста в файлах<br><br>' .
                      'Использование: grep [текст] [файл...]<br>' .
                      '  текст - текст для поиска<br>' .
                      '  файл  - файл для поиска<br><br>' .
                      'Примеры:<br>' .
                      '  grep "hello" file.txt<br>' .
                      '  grep test file1.txt file2.txt',
            
            'useradd' => 'useradd - создать нового пользователя<br><br>' .
                        'Использование: useradd [имя] [пароль]<br>' .
                        '  имя     - имя пользователя<br>' .
                        '  пароль  - пароль пользователя (опционально)<br><br>' .
                        'Примеры:<br>' .
                        '  useradd john<br>' .
                        '  useradd john secret123',
            
            'su' => 'su - переключиться на другого пользователя<br><br>' .
                    'Использование: su [имя] [пароль]<br>' .
                    '  имя     - имя пользователя<br>' .
                    '  пароль  - пароль пользователя<br><br>' .
                    'Примеры:<br>' .
                    '  su john<br>' .
                    '  su john secret123',
            
            'cmatrix' => 'cmatrix - анимация матрицы (как в фильме)<br><br>' .
                        'Использование: cmatrix<br><br>' .
                        'Пример:<br>' .
                        '  cmatrix',
            
            'cowsay' => 'cowsay - корова говорит текст<br><br>' .
                       'Использование: cowsay [текст...]<br>' .
                       '  текст  - текст для вывода<br><br>' .
                       'Примеры:<br>' .
                       '  cowsay Hello World<br>' .
                       '  cowsay "MTOS is awesome!"',
            
            'fortune' => 'fortune - показать случайную цитату<br><br>' .
                        'Использование: fortune<br><br>' .
                        'Пример:<br>' .
                        '  fortune',
            
            'banner' => 'banner - создать большой текст<br><br>' .
                       'Использование: banner [текст...]<br>' .
                       '  текст  - текст для баннера<br><br>' .
                       'Примеры:<br>' .
                       '  banner MTOS<br>' .
                       '  banner "Hello World"',
            
            'snake' => 'snake - игра Змейка<br><br>' .
                      'Использование: snake<br><br>' .
                      'Пример:<br>' .
                      '  snake<br><br>' .
                      'Управление: стрелки на клавиатуре',
            
            'tetris' => 'tetris - игра Тетрис<br><br>' .
                       'Использование: tetris<br><br>' .
                       'Пример:<br>' .
                       '  tetris<br><br>' .
                       'Управление: стрелки на клавиатуре',
            
            '2048' => '2048 - игра 2048<br><br>' .
                     'Использование: 2048<br><br>' .
                     'Пример:<br>' .
                     '  2048<br><br>' .
                     'Управление: стрелки на клавиатуре',
            
            'tictactoe' => 'tictactoe - игра Крестики-нолики<br><br>' .
                          'Использование: tictactoe<br><br>' .
                          'Пример:<br>' .
                          '  tictactoe<br><br>' .
                          'Управление: клик по клетке',
            
             'tic-tac-toe' => 'tic-tac-toe - игра Крестики-нолики<br><br>' .
                             'Использование: tic-tac-toe<br><br>' .
                             'Пример:<br>' .
                             '  tic-tac-toe<br><br>' .
                             'Управление: клик по клетке',
             
             'config' => 'config - управление настройками<br><br>' .
                         'Использование:<br>' .
                         '  config                    - показать текущие настройки<br>' .
                         '  config set [параметр] [значение] - установить параметр<br><br>' .
                         'Параметры:<br>' .
                         '  theme         - тема (dark/light)<br>' .
                         '  font_size     - размер шрифта<br>' .
                         '  prompt_color  - цвет prompt<br><br>' .
                         'Примеры:<br>' .
                         '  config<br>' .
                         '  config set font_size 16<br>' .
                         '  config set prompt_color #ff0000',
             
             'ping' => 'ping - проверить доступность хоста<br><br>' .
                      'Использование: ping [host] [количество]<br>' .
                      '  host      - адрес хоста для проверки<br>' .
                      '  количество - количество пакетов (по умолчанию 4)<br><br>' .
                      'Примеры:<br>' .
                      '  ping google.com<br>' .
                      '  ping 8.8.8.8 10',
             
             'ticker' => 'ticker - бегущая строка<br><br>' .
                        'Использование: ticker [текст...]<br>' .
                        '  текст  - текст для бегущей строки<br><br>' .
                        'Примеры:<br>' .
                        '  ticker MTOS - MT Operating System<br>' .
                        '  ticker "Hello World!"',
             
             'marquee' => 'marquee - бегущая строка (синоним ticker)<br><br>' .
                         'Использование: marquee [текст...]<br>' .
                         '  текст  - текст для бегущей строки<br><br>' .
                         'Примеры:<br>' .
                         '  marquee MTOS - MT Operating System<br>' .
                         '  marquee "Hello World!"'
         ];
         
         return $helps[$command] ?? 'Справка для команды "' . $command . '" не найдена.';
     }
    
    private function commandCalc($args) {
        if (empty($args)) {
            return '<span class="terminal-error">calc: недостаточно аргументов<br>Использование: calc [выражение]<br>Пример: calc 2+2*3</span>';
        }
        
        $expression = implode(' ', $args);
        
        // Удаляем все кроме цифр, операторов и скобок
        $expression = preg_replace('/[^0-9+\-*\/\(\)\.\s]/', '', $expression);
        
        if (empty($expression)) {
            return '<span class="terminal-error">calc: неверное выражение</span>';
        }
        
        try {
            // Безопасное вычисление выражения
            $result = @eval("return $expression;");
            
            if ($result === false || $result === null) {
                return '<span class="terminal-error">calc: ошибка вычисления</span>';
            }
            
            return htmlspecialchars($expression) . ' = <span style="color: #4ec9b0;">' . htmlspecialchars($result) . '</span>';
        } catch (Exception $e) {
            return '<span class="terminal-error">calc: ошибка: ' . htmlspecialchars($e->getMessage()) . '</span>';
        }
    }
    
    private function commandDate($args) {
        $format = isset($args[0]) && $args[0] !== '--help' ? $args[0] : 'Y-m-d H:i:s';
        return date($format);
    }
    
    private function commandCurl($args) {
        if (empty($args)) {
            return '<span class="terminal-error">curl: недостаточно аргументов<br>Использование: curl [url]</span>';
        }
        
        $url = $args[0];
        
        // Добавляем протокол если отсутствует
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = 'https://' . $url;
        }
        
        // Используем file_get_contents для простого запроса
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 10,
                'user_agent' => 'MTOS-Curl/1.0'
            ]
        ]);
        
        $startTime = microtime(true);
        $content = @file_get_contents($url, false, $context);
        $endTime = microtime(true);
        $duration = round(($endTime - $startTime) * 1000, 2);
        
        if ($content === false) {
            return '<span class="terminal-error">curl: ошибка при запросе к ' . htmlspecialchars($url) . '</span>';
        }
        
        $size = strlen($content);
        $sizeFormatted = $size < 1024 ? $size . ' B' : ($size < 1048576 ? round($size / 1024, 2) . ' KB' : round($size / 1048576, 2) . ' MB');
        
        return '<div class="curl-output">' .
               '<strong>Запрос:</strong> ' . htmlspecialchars($url) . '<br>' .
               '<strong>Размер:</strong> ' . $sizeFormatted . '<br>' .
               '<strong>Время:</strong> ' . $duration . ' ms<br>' .
               '<strong>Ответ:</strong><br>' .
               '<pre style="background: #252526; padding: 10px; border-radius: 5px; overflow-x: auto; max-height: 300px;">' . 
               htmlspecialchars(substr($content, 0, 5000)) . 
               ($size > 5000 ? '... (обрезано)' : '') . 
               '</pre></div>';
    }
    
    private function commandWget($args) {
        if (empty($args)) {
            return '<span class="terminal-error">wget: недостаточно аргументов<br>Использование: wget [url] [файл]</span>';
        }
        
        $url = $args[0];
        $filename = isset($args[1]) ? $args[1] : (basename(parse_url($url, PHP_URL_PATH)) ?: 'downloaded_file');
        
        // Добавляем протокол если отсутствует
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = 'https://' . $url;
        }
        
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 30,
                'user_agent' => 'MTOS-Wget/1.0'
            ]
        ]);
        
        $content = @file_get_contents($url, false, $context);
        
        if ($content === false) {
            return '<span class="terminal-error">wget: ошибка при загрузке ' . htmlspecialchars($url) . '</span>';
        }
        
        $path = $this->normalizePath($filename);
        $this->fileSystem[$path] = [
            'type' => 'file',
            'content' => $content,
            'created' => date('Y-m-d H:i:s')
        ];
        
        $size = strlen($content);
        $sizeFormatted = $size < 1024 ? $size . ' B' : ($size < 1048576 ? round($size / 1024, 2) . ' KB' : round($size / 1048576, 2) . ' MB');
        
        return 'Файл сохранен: ' . htmlspecialchars($path) . ' (' . $sizeFormatted . ')';
    }
    
    private function commandPing($args) {
        if (empty($args)) {
            return '<span class="terminal-error">ping: недостаточно аргументов<br>Использование: ping [host]</span>';
        }
        
        $host = $args[0];
        $count = isset($args[1]) ? (int)$args[1] : 4;
        
        // Симуляция ping
        $output = 'PING ' . htmlspecialchars($host) . ' (' . htmlspecialchars($host) . ') 56(84) bytes of data.<br>';
        
        $totalTime = 0;
        for ($i = 0; $i < $count; $i++) {
            $time = rand(10, 50) / 10; // Симулируем время отклика
            $totalTime += $time;
            $output .= '64 bytes from ' . htmlspecialchars($host) . ': icmp_seq=' . ($i + 1) . ' time=' . number_format($time, 2) . ' ms<br>';
            usleep(100000); // Небольшая задержка для реалистичности
        }
        
        $avgTime = $totalTime / $count;
        $output .= '<br>--- ' . htmlspecialchars($host) . ' ping statistics ---<br>';
        $output .= $count . ' packets transmitted, ' . $count . ' received, 0% packet loss<br>';
        $output .= 'rtt min/avg/max = ' . number_format($totalTime / $count * 0.8, 2) . '/' . number_format($avgTime, 2) . '/' . number_format($totalTime / $count * 1.2, 2) . ' ms';
        
        return $output;
    }
    
    private function commandPs($args) {
        $processes = [
            ['PID' => 1, 'TTY' => '?', 'TIME' => '00:00:01', 'CMD' => 'init'],
            ['PID' => 123, 'TTY' => 'pts/0', 'TIME' => '00:00:05', 'CMD' => 'bash'],
            ['PID' => 456, 'TTY' => 'pts/0', 'TIME' => '00:00:02', 'CMD' => 'nano'],
            ['PID' => 789, 'TTY' => '?', 'TIME' => '00:00:10', 'CMD' => 'php'],
        ];
        
        $output = '<pre style="font-family: monospace;">';
        $output .= str_pad('PID', 8) . str_pad('TTY', 10) . str_pad('TIME', 12) . 'CMD<br>';
        $output .= str_repeat('-', 50) . '<br>';
        
        foreach ($processes as $proc) {
            $output .= str_pad($proc['PID'], 8) . str_pad($proc['TTY'], 10) . str_pad($proc['TIME'], 12) . $proc['CMD'] . '<br>';
        }
        
        $output .= '</pre>';
        return $output;
    }
    
    private function commandTop($args) {
        $output = '<pre style="font-family: monospace; background: #252526; padding: 10px; border-radius: 5px;">';
        $output .= 'top - ' . date('H:i:s') . ' up 1 day,  2:30,  1 user,  load average: 0.15, 0.12, 0.10<br>';
        $output .= 'Tasks: 45 total,   1 running,  44 sleeping,   0 stopped,   0 zombie<br>';
        $output .= '%Cpu(s):  2.5 us,  1.2 sy,  0.0 ni, 96.3 id,  0.0 wa,  0.0 hi,  0.0 si,  0.0 st<br>';
        $output .= 'MiB Mem :   8192.0 total,   2048.0 free,   3072.0 used,   3072.0 buff/cache<br>';
        $output .= 'MiB Swap:   4096.0 total,   4096.0 free,      0.0 used.   5120.0 avail Mem<br><br>';
        $output .= str_pad('PID', 8) . str_pad('USER', 12) . str_pad('%CPU', 8) . str_pad('%MEM', 8) . 'COMMAND<br>';
        $output .= str_repeat('-', 60) . '<br>';
        $output .= str_pad('123', 8) . str_pad($this->currentUser, 12) . str_pad('5.2', 8) . str_pad('2.1', 8) . 'bash<br>';
        $output .= str_pad('456', 8) . str_pad($this->currentUser, 12) . str_pad('3.1', 8) . str_pad('1.5', 8) . 'nano<br>';
        $output .= str_pad('789', 8) . str_pad($this->currentUser, 12) . str_pad('1.2', 8) . str_pad('0.8', 8) . 'php<br>';
        $output .= '</pre>';
        return $output;
    }
    
    private function commandDf($args) {
        $output = '<pre style="font-family: monospace;">';
        $output .= 'Filesystem     1K-blocks    Used Available Use% Mounted on<br>';
        $output .= str_repeat('-', 60) . '<br>';
        $output .= '/dev/sda1       10485760  5242880   5242880  50% /<br>';
        $output .= '/dev/sda2        5242880  1048576   4194304  20% /home<br>';
        $output .= '</pre>';
        return $output;
    }
    
    private function commandDu($args) {
        $path = !empty($args) ? $this->normalizePath($args[0]) : $this->currentDir;
        
        if (!isset($this->fileSystem[$path]) || $this->fileSystem[$path]['type'] !== 'dir') {
            return '<span class="terminal-error">du: ' . htmlspecialchars($path) . ': Нет такого каталога</span>';
        }
        
        $totalSize = 0;
        foreach ($this->fileSystem as $filePath => $file) {
            if (strpos($filePath, $path . '/') === 0 || $filePath === $path) {
                if ($file['type'] === 'file') {
                    $totalSize += strlen($file['content']);
                }
            }
        }
        
        $sizeFormatted = $totalSize < 1024 ? $totalSize . ' B' : 
                        ($totalSize < 1048576 ? round($totalSize / 1024, 2) . ' KB' : 
                        round($totalSize / 1048576, 2) . ' MB');
        
        return $sizeFormatted . "\t" . htmlspecialchars($path);
    }
    
    private function commandWc($args) {
        if (empty($args)) {
            return '<span class="terminal-error">wc: недостаточно аргументов<br>Использование: wc [файл...]</span>';
        }
        
        $output = '';
        foreach ($args as $file) {
            $path = $this->normalizePath($file);
            
            if (!isset($this->fileSystem[$path])) {
                $output .= '<span class="terminal-error">wc: ' . htmlspecialchars($path) . ': Нет такого файла</span><br>';
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                $output .= '<span class="terminal-error">wc: ' . htmlspecialchars($path) . ': Это каталог</span><br>';
                continue;
            }
            
            $content = $this->fileSystem[$path]['content'];
            $lines = substr_count($content, "\n") + (empty($content) ? 0 : 1);
            $words = str_word_count($content);
            $bytes = strlen($content);
            
            $output .= str_pad($lines, 8) . str_pad($words, 8) . str_pad($bytes, 8) . ' ' . htmlspecialchars($path) . '<br>';
        }
        
        return $output;
    }
    
    private function commandHead($args) {
        if (empty($args)) {
            return '<span class="terminal-error">head: недостаточно аргументов<br>Использование: head [-n число] [файл...]</span>';
        }
        
        $lines = 10;
        $files = [];
        
        foreach ($args as $arg) {
            if ($arg === '-n' && isset($args[array_search($arg, $args) + 1])) {
                $lines = (int)$args[array_search($arg, $args) + 1];
            } elseif ($arg !== '-n' && !is_numeric($arg) || (is_numeric($arg) && $arg != $lines)) {
                $files[] = $arg;
            }
        }
        
        if (empty($files)) {
            return '<span class="terminal-error">head: файл не указан</span>';
        }
        
        $output = '';
        foreach ($files as $file) {
            $path = $this->normalizePath($file);
            
            if (!isset($this->fileSystem[$path])) {
                $output .= '<span class="terminal-error">head: ' . htmlspecialchars($path) . ': Нет такого файла</span><br>';
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                $output .= '<span class="terminal-error">head: ' . htmlspecialchars($path) . ': Это каталог</span><br>';
                continue;
            }
            
            $content = $this->fileSystem[$path]['content'];
            $contentLines = explode("\n", $content);
            $headLines = array_slice($contentLines, 0, $lines);
            
            $output .= '<strong>==> ' . htmlspecialchars($path) . ' <==</strong><br>';
            $output .= '<pre>' . htmlspecialchars(implode("\n", $headLines)) . '</pre>';
        }
        
        return $output;
    }
    
    private function commandTail($args) {
        if (empty($args)) {
            return '<span class="terminal-error">tail: недостаточно аргументов<br>Использование: tail [-n число] [файл...]</span>';
        }
        
        $lines = 10;
        $files = [];
        
        foreach ($args as $arg) {
            if ($arg === '-n' && isset($args[array_search($arg, $args) + 1])) {
                $lines = (int)$args[array_search($arg, $args) + 1];
            } elseif ($arg !== '-n' && !is_numeric($arg) || (is_numeric($arg) && $arg != $lines)) {
                $files[] = $arg;
            }
        }
        
        if (empty($files)) {
            return '<span class="terminal-error">tail: файл не указан</span>';
        }
        
        $output = '';
        foreach ($files as $file) {
            $path = $this->normalizePath($file);
            
            if (!isset($this->fileSystem[$path])) {
                $output .= '<span class="terminal-error">tail: ' . htmlspecialchars($path) . ': Нет такого файла</span><br>';
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                $output .= '<span class="terminal-error">tail: ' . htmlspecialchars($path) . ': Это каталог</span><br>';
                continue;
            }
            
            $content = $this->fileSystem[$path]['content'];
            $contentLines = explode("\n", $content);
            $tailLines = array_slice($contentLines, -$lines);
            
            $output .= '<strong>==> ' . htmlspecialchars($path) . ' <==</strong><br>';
            $output .= '<pre>' . htmlspecialchars(implode("\n", $tailLines)) . '</pre>';
        }
        
        return $output;
    }
    
    private function commandSort($args) {
        if (empty($args)) {
            return '<span class="terminal-error">sort: недостаточно аргументов<br>Использование: sort [файл...]</span>';
        }
        
        $output = '';
        foreach ($args as $file) {
            $path = $this->normalizePath($file);
            
            if (!isset($this->fileSystem[$path])) {
                $output .= '<span class="terminal-error">sort: ' . htmlspecialchars($path) . ': Нет такого файла</span><br>';
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                $output .= '<span class="terminal-error">sort: ' . htmlspecialchars($path) . ': Это каталог</span><br>';
                continue;
            }
            
            $content = $this->fileSystem[$path]['content'];
            $lines = explode("\n", $content);
            sort($lines);
            
            $output .= '<pre>' . htmlspecialchars(implode("\n", $lines)) . '</pre>';
        }
        
        return $output;
    }
    
    private function commandUniq($args) {
        if (empty($args)) {
            return '<span class="terminal-error">uniq: недостаточно аргументов<br>Использование: uniq [файл...]</span>';
        }
        
        $output = '';
        foreach ($args as $file) {
            $path = $this->normalizePath($file);
            
            if (!isset($this->fileSystem[$path])) {
                $output .= '<span class="terminal-error">uniq: ' . htmlspecialchars($path) . ': Нет такого файла</span><br>';
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                $output .= '<span class="terminal-error">uniq: ' . htmlspecialchars($path) . ': Это каталог</span><br>';
                continue;
            }
            
            $content = $this->fileSystem[$path]['content'];
            $lines = explode("\n", $content);
            $uniqueLines = [];
            $prevLine = null;
            
            foreach ($lines as $line) {
                if ($line !== $prevLine) {
                    $uniqueLines[] = $line;
                }
                $prevLine = $line;
            }
            
            $output .= '<pre>' . htmlspecialchars(implode("\n", $uniqueLines)) . '</pre>';
        }
        
        return $output;
    }
    
    private function commandFind($args) {
        if (empty($args)) {
            return '<span class="terminal-error">find: недостаточно аргументов<br>Использование: find [путь] [имя]</span>';
        }
        
        $searchPath = $this->currentDir;
        $searchName = '';
        
        if (count($args) === 1) {
            $searchName = $args[0];
        } else {
            $searchPath = $this->normalizePath($args[0]);
            $searchName = $args[1];
        }
        
        if (!isset($this->fileSystem[$searchPath]) || $this->fileSystem[$searchPath]['type'] !== 'dir') {
            return '<span class="terminal-error">find: ' . htmlspecialchars($searchPath) . ': Нет такого каталога</span>';
        }
        
        $results = [];
        $searchPattern = '/' . preg_quote($searchName, '/') . '/i';
        
        foreach ($this->fileSystem as $filePath => $file) {
            if (strpos($filePath, $searchPath . '/') === 0 || $filePath === $searchPath) {
                $fileName = basename($filePath);
                if (preg_match($searchPattern, $fileName)) {
                    $results[] = [
                        'path' => $filePath,
                        'name' => $fileName,
                        'type' => $file['type']
                    ];
                }
            }
        }
        
        if (empty($results)) {
            return 'Ничего не найдено.';
        }
        
        $output = '<div class="ls-output">';
        foreach ($results as $result) {
            $class = $result['type'] === 'dir' ? 'ls-dir' : 'ls-file';
            $output .= '<span class="ls-item ' . $class . '">' . htmlspecialchars($result['path']) . '</span>';
        }
        $output .= '</div>';
        
        return $output;
    }
    
    private function commandGrep($args) {
        if (count($args) < 2) {
            return '<span class="terminal-error">grep: недостаточно аргументов<br>Использование: grep [текст] [файл...]</span>';
        }
        
        $searchText = $args[0];
        $files = array_slice($args, 1);
        
        $results = [];
        
        foreach ($files as $file) {
            $path = $this->normalizePath($file);
            
            if (!isset($this->fileSystem[$path])) {
                $results[] = '<span class="terminal-error">grep: ' . htmlspecialchars($path) . ': Нет такого файла</span>';
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                $results[] = '<span class="terminal-error">grep: ' . htmlspecialchars($path) . ': Это каталог</span>';
                continue;
            }
            
            $content = $this->fileSystem[$path]['content'];
            $lines = explode("\n", $content);
            $found = false;
            
            foreach ($lines as $lineNum => $line) {
                if (stripos($line, $searchText) !== false) {
                    if (!$found) {
                        $results[] = '<strong>' . htmlspecialchars($path) . ':</strong>';
                        $found = true;
                    }
                    $highlighted = preg_replace('/(' . preg_quote($searchText, '/') . ')/i', '<mark>$1</mark>', htmlspecialchars($line));
                    $results[] = ($lineNum + 1) . ': ' . $highlighted;
                }
            }
        }
        
        if (empty($results)) {
            return 'Ничего не найдено.';
        }
        
        return implode('<br>', $results);
    }
    
    private function commandUseradd($args) {
        if (empty($args)) {
            return '<span class="terminal-error">useradd: недостаточно аргументов<br>Использование: useradd [имя] [пароль]</span>';
        }
        
        $username = $args[0];
        $password = isset($args[1]) ? $args[1] : '';
        
        if (isset($this->users[$username])) {
            return '<span class="terminal-error">useradd: пользователь \'' . htmlspecialchars($username) . '\' уже существует</span>';
        }
        
        // Создаем домашний каталог
        $homeDir = '/home/' . $username;
        $this->fileSystem[$homeDir] = [
            'type' => 'dir',
            'content' => [],
            'created' => date('Y-m-d H:i:s')
        ];
        
        // Создаем пользователя
        $this->users[$username] = [
            'password' => $password,
            'home' => $homeDir,
            'created' => date('Y-m-d H:i:s')
        ];
        
        return 'Пользователь \'' . htmlspecialchars($username) . '\' успешно создан.';
    }
    
    private function commandSu($args) {
        if (empty($args)) {
            return '<span class="terminal-error">su: недостаточно аргументов<br>Использование: su [имя_пользователя] [пароль]</span>';
        }
        
        $username = $args[0];
        $password = isset($args[1]) ? $args[1] : '';
        
        if (!isset($this->users[$username])) {
            return '<span class="terminal-error">su: пользователь \'' . htmlspecialchars($username) . '\' не существует</span>';
        }
        
        // Проверка пароля
        $userPassword = $this->users[$username]['password'];
        if (!empty($userPassword) && $password !== $userPassword) {
            return '<span class="terminal-error">su: неверный пароль</span>';
        }
        
        $this->currentUser = $username;
        $this->currentDir = $this->users[$username]['home'];
        
        return 'Переключено на пользователя: ' . htmlspecialchars($username);
    }
    
    private function commandConfig($args) {
        if (empty($args)) {
            // Показать текущие настройки
            $output = 'Текущие настройки:<br>';
            foreach ($this->settings as $key => $value) {
                $output .= '&nbsp;&nbsp;' . htmlspecialchars($key) . ': ' . htmlspecialchars($value) . '<br>';
            }
            return $output;
        }
        
        if ($args[0] === 'set' && count($args) >= 3) {
            $param = $args[1];
            $value = $args[2];
            
            if (in_array($param, ['theme', 'font_size', 'prompt_color'])) {
                if ($param === 'font_size') {
                    $value = (int)$value;
                    if ($value < 8 || $value > 48) {
                        return '<span class="terminal-error">config: недопустимое значение font_size (допустимо 8-48)</span>';
                    }
                }
                
                $this->settings[$param] = $value;
                return 'Параметр ' . htmlspecialchars($param) . ' установлен в ' . htmlspecialchars($value);
            } else {
                return '<span class="terminal-error">config: неизвестный параметр \'' . htmlspecialchars($param) . '\'</span>';
            }
        }
        
        return '<span class="terminal-error">config: неверное использование<br>Использование: config [set] [параметр] [значение]</span>';
    }
    
    private function commandCowsay($args) {
        $text = empty($args) ? 'Hello from MTOS!' : implode(' ', $args);
        $text = htmlspecialchars($text);
        $len = mb_strlen($text);
        
        $output = ' ' . str_repeat('_', $len + 2) . "\n";
        $output .= '< ' . $text . ' >' . "\n";
        $output .= ' ' . str_repeat('-', $len + 2) . "\n";
        $output .= '        \\   ^__^' . "\n";
        $output .= '         \\  (oo)\\_______' . "\n";
        $output .= '            (__)\\       )\\/\\' . "\n";
        $output .= '                ||----w |' . "\n";
        $output .= '                ||     ||';
        
        return '<pre style="font-family: monospace; white-space: pre;">' . $output . '</pre>';
    }
    
    private function commandFortune($args) {
        $fortunes = [
            'Сегодня отличный день для изучения MTOS!',
            'Код пишется один раз, но читается тысячи раз.',
            'Лучший способ предсказать будущее — создать его.',
            'Ошибки — это не ошибки, это возможности для обучения.',
            'Простота — это высшая форма изысканности.',
            'Программирование — это искусство решения проблем.',
            'MTOS — это не просто ОС, это образ жизни!',
            'Каждая команда — это шаг к мастерству.',
            'В коде нет места для сомнений.',
            'Отладка кода — это как детективное расследование.'
        ];
        
        $fortune = $fortunes[array_rand($fortunes)];
        return '<div style="font-style: italic; color: #4ec9b0;">' . htmlspecialchars($fortune) . '</div>';
    }
    
    private function commandBanner($args) {
        if (empty($args)) {
            return '<span class="terminal-error">banner: недостаточно аргументов<br>Использование: banner [текст]</span>';
        }
        
        $text = strtoupper(implode(' ', $args));
        $text = htmlspecialchars($text);
        
        // Возвращаем простой большой текст
        return $text;
    }
}

try {
    $api = new MTOSWebAPI();
    $api->handleRequest();
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Ошибка инициализации: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Error $e) {
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Критическая ошибка: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Неожиданная ошибка: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

// Завершаем буферизацию
if (ob_get_level() > 0) {
    ob_end_flush();
}
