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
    require_once __DIR__ . '/kernel.php';
    require_once __DIR__ . '/mtos_player.php';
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
            'current_user' => $_SESSION['mtos_current_user'],
            'host' => $_SESSION['mtos_host'] ?? 'mtos'
        ]);
    }
}

// Инициализация хоста и SSH-стека
if (!isset($_SESSION['mtos_host'])) {
    $_SESSION['mtos_host'] = 'mtos';
}
if (!isset($_SESSION['mtos_ssh_stack']) || !is_array($_SESSION['mtos_ssh_stack'])) {
    $_SESSION['mtos_ssh_stack'] = [];
}

class MTOSWebAPI {
    private $fileSystem;
    private $currentDir;
    private $settings;
    private $users;
    private $currentUser;
    private $host;
    private $sshStack;
    private $kernel;
    private $inodeCounter;
    
    public function __construct() {
        $this->fileSystem = &$_SESSION['mtos_filesystem'];
        $this->currentDir = &$_SESSION['mtos_current_dir'];
        $this->settings = &$_SESSION['mtos_settings'];
        $this->users = &$_SESSION['mtos_users'];
        $this->currentUser = &$_SESSION['mtos_current_user'];
        $this->host = &$_SESSION['mtos_host'];
        $this->sshStack = &$_SESSION['mtos_ssh_stack'];
        
        // Инициализируем ядро
        if (!isset($_SESSION['mtos_kernel'])) {
            $_SESSION['mtos_kernel'] = serialize(new MTOSKernel());
        }
        $this->kernel = unserialize($_SESSION['mtos_kernel']);
        
        // Инициализируем счетчик inode
        if (!isset($_SESSION['mtos_inode_counter'])) {
            $_SESSION['mtos_inode_counter'] = 1000; // Начинаем с 1000, чтобы не пересекаться с системными
        }
        $this->inodeCounter = &$_SESSION['mtos_inode_counter'];
    }
    
    private function saveData() {
        // Сохраняем все данные в cookies
        $data = [
            'filesystem' => $this->fileSystem,
            'current_dir' => $this->currentDir,
            'settings' => $this->settings,
            'users' => $this->users,
            'current_user' => $this->currentUser,
            'host' => $this->host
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
        $host = $this->host ?: 'mtos';
        // Возвращаем prompt без HTML для текстового отображения
        $promptText = $this->currentUser . "@" . $host . ":" . $dir . "$ ";
        $promptHtml = $this->currentUser . "@" . $host . ":<span style='color: " . $promptColor . ";'>" . htmlspecialchars($dir) . "</span>$ ";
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
                    
                case 'uptime':
                    ob_clean();
                    $output = $this->commandUptime($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'neofetch':
                    ob_clean();
                    $output = $this->commandNeofetch($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'info':
                    ob_clean();
                    $output = $this->commandInfo($args);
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
                    
                case 'ssh':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('ssh')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandSsh($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'chmod':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('chmod')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandChmod($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'chown':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('chown')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandChown($args);
                        $savedData = $this->saveData();
                        echo json_encode(['success' => true, 'output' => $output, 'data' => $savedData], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'stat':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('stat')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandStat($args);
                        echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'novnc':
                case 'vnc':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('novnc')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $this->commandNoVNC($args);
                        // commandNoVNC уже выводит JSON, поэтому просто выходим
                        return;
                    }
                    break;
                    
                case 'awm':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('awm')], JSON_UNESCAPED_UNICODE);
                    } else {
                        echo json_encode([
                            'success' => true,
                            'type' => 'redirect',
                            'url' => 'awm/index.php',
                            'output' => 'Переход в AWM (Aslanix Desktop Manager)...'
                        ], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'music':
                case 'player':
                case 'mp3':
                    ob_clean();
                    if (!empty($args) && ($args[0] === '--help' || $args[0] === '-h')) {
                        echo json_encode(['success' => true, 'output' => $this->getCommandHelp('music')], JSON_UNESCAPED_UNICODE);
                    } else {
                        $output = $this->commandMusic($args);
                        echo json_encode($output, JSON_UNESCAPED_UNICODE);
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
                    $output = $this->commandTicker($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'imgview':
                case 'imageview':
                    ob_clean();
                    $output = $this->commandImgView($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
                    break;
                    
                case 'imgascii':
                    ob_clean();
                    $output = $this->commandImgAscii($args);
                    echo json_encode(['success' => true, 'output' => $output], JSON_UNESCAPED_UNICODE);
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
    
    private function getFileContent($path) {
        // Проверяем виртуальные файловые системы
        if (strpos($path, '/proc/') === 0) {
            return $this->kernel->getProcFile($path);
        } elseif (strpos($path, '/sys/') === 0) {
            return $this->kernel->getSysFile($path);
        } elseif (strpos($path, '/dev/') === 0) {
            return $this->kernel->getDevFile($path);
        }
        
        // Обычные файлы
        if (isset($this->fileSystem[$path])) {
            return $this->fileSystem[$path]['content'] ?? '';
        }
        
        return null;
    }
    
    private function getFileInfo($path) {
        // Для виртуальных файловых систем
        if (strpos($path, '/proc/') === 0 || strpos($path, '/sys/') === 0 || strpos($path, '/dev/') === 0) {
            return [
                'type' => 'file',
                'virtual' => true,
                'permissions' => '444',
                'owner' => 'root',
                'group' => 'root',
                'inode' => 0,
                'size' => 0
            ];
        }
        
        if (isset($this->fileSystem[$path])) {
            $file = $this->fileSystem[$path];
            return [
                'type' => $file['type'],
                'permissions' => $file['permissions'] ?? '644',
                'owner' => $file['owner'] ?? $this->currentUser,
                'group' => $file['group'] ?? $this->currentUser,
                'inode' => $file['inode'] ?? 0,
                'size' => $file['size'] ?? ($file['type'] === 'dir' ? 4096 : strlen($file['content'] ?? '')),
                'created' => $file['created'] ?? date('Y-m-d H:i:s'),
                'modified' => $file['modified'] ?? ($file['created'] ?? date('Y-m-d H:i:s'))
            ];
        }
        
        return null;
    }
    
    private function commandLs($args) {
        $path = $this->currentDir;
        $showAll = false;
        $longFormat = false;
        
        foreach ($args as $arg) {
            if ($arg === '-a' || $arg === '--all') {
                $showAll = true;
            } elseif ($arg === '-l' || $arg === '--long') {
                $longFormat = true;
            } elseif ($arg === '-la' || $arg === '-al') {
                $showAll = true;
                $longFormat = true;
            } elseif ($arg[0] !== '-') {
                $path = $this->normalizePath($arg);
            }
        }
        
        // Проверяем виртуальные файловые системы
        if ($path === '/proc' || $path === '/sys' || $path === '/dev') {
            // Для виртуальных ФС возвращаем список
            $items = [];
            if ($path === '/proc') {
                $items = ['version', 'cpuinfo', 'meminfo', 'uptime', 'loadavg', 'stat', 'net', 'devices'];
            } elseif ($path === '/sys') {
                $items = ['kernel', 'devices', 'class'];
            } elseif ($path === '/dev') {
                $items = ['null', 'zero', 'random', 'urandom', 'tty', 'console', 'sda', 'sda1'];
            }
            
            if ($longFormat) {
                $output = '<pre style="font-family: monospace;">';
                foreach ($items as $item) {
                    $output .= sprintf("dr-xr-xr-x  2 root root 4096 %s %s\n",
                        date('M d'), date('H:i'), $item
                    );
                }
                $output .= '</pre>';
                return $output;
            } else {
                $output = '<div class="ls-output">';
                foreach ($items as $item) {
                    $output .= '<span class="ls-item ls-dir">' . htmlspecialchars($item) . '</span>';
                }
                $output .= '</div>';
                return $output;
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
                    $info = $this->getFileInfo($filePath);
                    $items[] = [
                        'name' => $name,
                        'type' => $file['type'],
                        'path' => $filePath,
                        'info' => $info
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
        
        if ($longFormat) {
            $output = '<pre style="font-family: monospace;">';
            foreach ($items as $item) {
                $info = $item['info'];
                $perms = $this->formatPermissions($info['permissions'] ?? '644', $item['type']);
                $owner = $info['owner'] ?? 'user';
                $group = $info['group'] ?? 'user';
                $size = $info['size'] ?? 0;
                $date = isset($info['modified']) ? date('M d H:i', strtotime($info['modified'])) : date('M d H:i');
                $typeChar = $item['type'] === 'dir' ? 'd' : '-';
                $name = $item['name'];
                if ($item['type'] === 'dir') {
                    $name .= '/';
                }
                $output .= sprintf("%s%s %-8s %-8s %8d %s %s\n",
                    $typeChar, $perms, $owner, $group, $size, $date, $name
                );
            }
            $output .= '</pre>';
            return $output;
        } else {
            $output = '<div class="ls-output">';
            foreach ($items as $item) {
                $class = $item['type'] === 'dir' ? 'ls-dir' : 'ls-file';
                $output .= '<span class="ls-item ' . $class . '">' . htmlspecialchars($item['name']) . '</span>';
            }
            $output .= '</div>';
            return $output;
        }
    }
    
    private function formatPermissions($perms, $type) {
        $perms = str_pad($perms, 3, '0', STR_PAD_LEFT);
        $result = '';
        for ($i = 0; $i < 3; $i++) {
            $digit = (int)$perms[$i];
            $result .= ($digit & 4) ? 'r' : '-';
            $result .= ($digit & 2) ? 'w' : '-';
            $result .= ($digit & 1) ? 'x' : '-';
        }
        return $result;
    }
    
    private function commandCd($args) {
        if (empty($args)) {
            $this->currentDir = '/home/user';
            return '';
        }
        
        $path = $this->normalizePath($args[0]);
        
        // Поддержка виртуальных файловых систем
        if ($path === '/proc' || $path === '/sys' || $path === '/dev') {
            $this->currentDir = $path;
            return '';
        }
        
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
            
            // Проверяем виртуальные файловые системы
            $content = $this->getFileContent($path);
            if ($content !== null) {
                $output .= '<pre style="font-family: monospace; white-space: pre-wrap;">' . htmlspecialchars($content) . '</pre>';
                continue;
            }
            
            if (!isset($this->fileSystem[$path])) {
                $output .= '<span class="terminal-error">cat: ' . htmlspecialchars($path) . ': Нет такого файла или каталога</span><br>';
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                $output .= '<span class="terminal-error">cat: ' . htmlspecialchars($path) . ': Это каталог</span><br>';
                continue;
            }
            
            $content = htmlspecialchars($this->fileSystem[$path]['content'] ?? '');
            $output .= '<pre style="font-family: monospace; white-space: pre-wrap;">' . $content . '</pre>';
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
        return '<pre style="font-family: monospace; line-height: 1.4; white-space: pre-wrap;">' .
               '<strong>Доступные команды MTOS v2.0:</strong><br><br>' .
               '<strong>Файловая система:</strong><br>' .
               '  ls [путь] [-a] [-l]          - список файлов и каталогов<br>' .
               '  cd [путь]                    - изменить текущий каталог<br>' .
               '  pwd                          - показать текущий каталог<br>' .
               '  cat [файл...]                - вывести содержимое файла<br>' .
               '  mkdir [каталог...]           - создать каталог<br>' .
               '  rm [-r] [файл...]            - удалить файл или каталог<br>' .
               '  touch [файл...]              - создать пустой файл<br>' .
               '  chmod [права] [файл...]      - изменить права доступа<br>' .
               '  chown [user][:group] [файл]  - изменить владельца<br>' .
               '  stat [файл...]               - информация о файле<br>' .
               '  find [путь] [имя]            - найти файлы<br>' .
               '  grep [текст] [файл...]       - поиск текста в файлах<br><br>' .
               '<strong>Редакторы:</strong><br>' .
               '  nano [файл]                  - CLI редактор файлов<br>' .
               '  mtac [файл] [разрешение]     - редактор/просмотр приложений<br><br>' .
               '<strong>Система:</strong><br>' .
               '  whoami                       - показать имя пользователя<br>' .
               '  date                         - показать дату и время<br>' .
               '  uptime                       - время работы системы<br>' .
               '  info                         - информация о системе (fastfetch)<br>' .
               '  neofetch                     - информация о системе (neofetch)<br>' .
               '  awm                          - запустить графическую оболочку<br>' .
               '  ps                           - список процессов<br>' .
               '  top                          - монитор процессов<br>' .
               '  df                           - использование дисков<br>' .
               '  du [путь]                    - размер каталога<br><br>' .
               '<strong>Сеть:</strong><br>' .
               '  ping [host] [количество]     - проверить доступность хоста<br>' .
               '  curl [url]                   - HTTP запрос<br>' .
               '  wget [url] [файл]            - скачать файл<br>' .
               '  ssh [host] / ssh exit        - виртуальный SSH<br>' .
               '  novnc [host] [port]          - подключение к VNC<br><br>' .
               '<strong>Пользователи:</strong><br>' .
               '  useradd [имя] [пароль]       - создать пользователя<br>' .
               '  su [имя] [пароль]            - переключить пользователя<br><br>' .
               '<strong>Настройки:</strong><br>' .
               '  config [set] [параметр] [значение] - настройки<br><br>' .
               '<strong>Развлечения:</strong><br>' .
               '  cmatrix                      - анимация матрицы<br>' .
               '  cowsay [текст...]            - корова говорит<br>' .
               '  fortune                      - случайная цитата<br>' .
               '  banner [текст...]            - большой текст<br>' .
               '  ticker / marquee [текст...]  - бегущая строка<br><br>' .
               '<strong>Игры:</strong><br>' .
               '  snake                        - игра Змейка<br>' .
               '  tetris                       - игра Тетрис<br>' .
               '  2048                         - игра 2048<br>' .
               '  tictactoe / tic-tac-toe      - крестики-нолики<br><br>' .
               '<strong>Медиа:</strong><br>' .
               '  imgview [url]                - просмотр изображения<br>' .
               '  imgascii [url]                - ASCII версия изображения<br>' .
               '  music [url]                  - музыкальный плеер<br><br>' .
               '<strong>Утилиты:</strong><br>' .
               '  calc [выражение]             - калькулятор<br>' .
               '  echo [текст...]              - вывести текст<br>' .
               '  wc [файл]                    - подсчет строк/слов<br>' .
               '  head [файл]                  - первые строки<br>' .
               '  tail [файл]                  - последние строки<br>' .
               '  sort [файл]                  - сортировка<br>' .
               '  uniq [файл]                  - уникальные строки<br>' .
               '  history                      - история команд<br>' .
               '  clear / cls                  - очистить экран<br>' .
               '  iframe [url] [разрешение]    - просмотр сайта в iframe<br>' .
               '  help                         - показать эту справку<br>' .
               '  exit / quit                  - выйти из MTOS<br><br>' .
               'Используйте [команда] --help для справки по конкретной команде' .
               '</pre>';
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
                    'Использование: ls [путь] [-a] [-l]<br>' .
                    '  путь  - путь к каталогу (по умолчанию текущий)<br>' .
                    '  -a    - показать все файлы, включая скрытые<br>' .
                    '  -l    - длинный формат (с правами, владельцем, размером)<br><br>' .
                    'Примеры:<br>' .
                    '  ls<br>' .
                    '  ls Documents<br>' .
                    '  ls -a<br>' .
                    '  ls -l<br>' .
                    '  ls -la',
            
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
            
            'ssh' => 'ssh - подключиться к удалённому (виртуальному) хосту внутри MTOS<br><br>' .
                     'Использование:<br>' .
                     '  ssh [host]           - открыть SSH-сессию на хост<br>' .
                     '  ssh exit             - выйти из текущей SSH-сессии<br>' .
                     '  ssh logout           - то же, что ssh exit<br>' .
                     '  ssh --help           - показать эту справку<br><br>' .
                     'Примеры:<br>' .
                     '  ssh dev-server<br>' .
                     '  ssh test-host<br>' .
                     '  ssh exit',
            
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
                        '  marquee "Hello World!"',
            
            'imgview' => 'imgview - просмотр изображения по URL<br><br>' .
                         'Использование: imgview [url]<br>' .
                         '  url  - ссылка на изображение (jpg, png, gif и т.п.)<br><br>' .
                         'Примеры:<br>' .
                         '  imgview https://example.com/image.jpg<br>' .
                         '  imgview cdn.example.com/pic.png',
            
            'imgascii' => 'imgascii - вывод изображения в виде ASCII-арта<br><br>' .
                          'Использование: imgascii [url]<br>' .
                          '  url  - ссылка на изображение (jpg, png, gif и т.п.)<br><br>' .
                          'Примеры:<br>' .
                          '  imgascii https://example.com/image.jpg<br>' .
                          '  imgascii cdn.example.com/pic.png',
            
            'chmod' => 'chmod - изменить права доступа к файлу<br><br>' .
                      'Использование: chmod [права] [файл...]<br>' .
                      '  права  - права доступа в формате 755, 644 и т.д.<br>' .
                      '  файл   - путь к файлу или каталогу<br><br>' .
                      'Примеры:<br>' .
                      '  chmod 755 file.txt<br>' .
                      '  chmod 644 file1.txt file2.txt',
            
            'chown' => 'chown - изменить владельца файла<br><br>' .
                      'Использование: chown [пользователь][:группа] [файл...]<br>' .
                      '  пользователь - имя пользователя<br>' .
                      '  группа       - имя группы (опционально)<br>' .
                      '  файл         - путь к файлу или каталогу<br><br>' .
                      'Примеры:<br>' .
                      '  chown user file.txt<br>' .
                      '  chown user:user file.txt',
            
            'stat' => 'stat - показать информацию о файле<br><br>' .
                     'Использование: stat [файл...]<br>' .
                     '  файл  - путь к файлу или каталогу<br><br>' .
                     'Примеры:<br>' .
                     '  stat file.txt<br>' .
                     '  stat /proc/version',
            
            'novnc' => 'novnc - подключиться к VNC серверу через noVNC<br><br>' .
                      'Использование: novnc [host] [port]<br>' .
                      '  host  - адрес VNC сервера (по умолчанию localhost)<br>' .
                      '  port  - порт VNC сервера (по умолчанию 5900)<br><br>' .
                      'Примеры:<br>' .
                      '  novnc<br>' .
                      '  novnc example.com 5901',
            
            'awm' => 'awm - запустить Aslanix Desktop Manager<br><br>' .
                    'Использование: awm<br><br>' .
                    'Пример:<br>' .
                    '  awm<br><br>' .
                    'Команда перенаправляет в графическую оболочку AWM.',
            
            'info' => 'info - информация о системе (fastfetch style)<br><br>' .
                     'Использование: info<br><br>' .
                     'Пример:<br>' .
                     '  info<br><br>' .
                     'Компактный вывод информации о системе в стиле fastfetch.',
            
            'neofetch' => 'neofetch - информация о системе (neofetch style)<br><br>' .
                         'Использование: neofetch<br><br>' .
                         'Пример:<br>' .
                         '  neofetch<br><br>' .
                         'Подробный вывод информации о системе в стиле neofetch.',
            
            'music' => 'music - аудиоплеер с поддержкой системных плееров<br><br>' .
                      'Использование: music [субкоманда] [аргументы]<br><br>' .
                      'Субкоманды:<br>' .
                      '  play &lt;url&gt;       - воспроизвести аудиофайл<br>' .
                      '  pause              - пауза<br>' .
                      '  resume             - возобновить<br>' .
                      '  stop               - остановить<br>' .
                      '  volume &lt;0-100&gt;   - установить громкость<br>' .
                      '  add &lt;url&gt;        - добавить в плейлист<br>' .
                      '  playlist           - показать плейлист<br>' .
                      '  next               - следующий трек<br>' .
                      '  prev               - предыдущий трек<br>' .
                      '  clear              - очистить плейлист<br>' .
                      '  status             - статус плеера<br>' .
                      '  info               - информация о плеере<br>' .
                      '  help               - справка<br><br>' .
                      'Примеры:<br>' .
                      '  music play https://example.com/song.mp3<br>' .
                      '  music pause<br>' .
                      '  music volume 80<br>' .
                      '  music info<br><br>' .
                      'Поддерживаемые плееры: mpv, ffplay, VLC (cvlc)<br>' .
                      'Используйте "music info" для проверки доступных плееров.'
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
    
    private function commandSsh($args) {
        // ssh exit / ssh logout — вернуть предыдущий контекст
        if (!empty($args) && in_array($args[0], ['exit', 'logout'])) {
            if (empty($this->sshStack)) {
                return '<span class="terminal-error">ssh: нет активной SSH-сессии</span>';
            }
            
            $ctx = array_pop($this->sshStack);
            
            // Восстанавливаем контекст
            $this->host = $ctx['host'];
            $this->fileSystem = $ctx['filesystem'];
            $this->currentDir = $ctx['current_dir'];
            $this->settings = $ctx['settings'];
            $this->users = $ctx['users'];
            $this->currentUser = $ctx['current_user'];
            
            // Синхронизируем сессии
            $_SESSION['mtos_host'] = $this->host;
            $_SESSION['mtos_filesystem'] = $this->fileSystem;
            $_SESSION['mtos_current_dir'] = $this->currentDir;
            $_SESSION['mtos_settings'] = $this->settings;
            $_SESSION['mtos_users'] = $this->users;
            $_SESSION['mtos_current_user'] = $this->currentUser;
            $_SESSION['mtos_ssh_stack'] = $this->sshStack;
            
            return 'SSH-сессия завершена. Возврат к хосту ' . htmlspecialchars($this->host) . '.';
        }
        
        if (empty($args)) {
            return '<span class="terminal-error">ssh: недостаточно аргументов<br>Использование: ssh [host]</span>';
        }
        
        $host = trim($args[0]);
        if ($host === '') {
            return '<span class="terminal-error">ssh: некорректное имя хоста</span>';
        }
        
        // Сохраняем текущий контекст в стек
        $this->sshStack[] = [
            'host' => $this->host,
            'filesystem' => $this->fileSystem,
            'current_dir' => $this->currentDir,
            'settings' => $this->settings,
            'users' => $this->users,
            'current_user' => $this->currentUser
        ];
        
        // Инициализируем "удалённый" хост как новое окружение MTOS
        $mtos = new MTOS();
        $newFs = $mtos->getFileSystem();
        $newDir = '/home/user';
        
        // Базовый пользовательский набор
        $newUsers = [
            'user' => [
                'password' => '',
                'home' => '/home/user',
                'created' => date('Y-m-d H:i:s')
            ]
        ];
        
        $newSettings = $this->settings; // наследуем оформление
        
        $this->host = $host;
        $this->fileSystem = $newFs;
        $this->currentDir = $newDir;
        $this->users = $newUsers;
        $this->currentUser = 'user';
        $this->settings = $newSettings;
        
        // Синхронизируем сессии
        $_SESSION['mtos_host'] = $this->host;
        $_SESSION['mtos_filesystem'] = $this->fileSystem;
        $_SESSION['mtos_current_dir'] = $this->currentDir;
        $_SESSION['mtos_settings'] = $this->settings;
        $_SESSION['mtos_users'] = $this->users;
        $_SESSION['mtos_current_user'] = $this->currentUser;
        $_SESSION['mtos_ssh_stack'] = $this->sshStack;
        
        return 'Подключение по SSH к ' . htmlspecialchars($host) . ' установлено. Пользователь: user.';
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
    
    private function commandTicker($args) {
        $text = empty($args) ? 'MTOS - MT Operating System' : implode(' ', $args);
        $text = htmlspecialchars($text);
        
        // Выводим бегущую строку прямо в терминал (CSS-анимация в index.php)
        return '<div class="ticker-line">' . $text . '</div>';
    }
    
    private function commandImgView($args) {
        if (empty($args)) {
            return '<span class="terminal-error">imgview: недостаточно аргументов<br>Использование: imgview [url]</span>';
        }
        
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor') || !function_exists('imagecopyresampled')) {
            return '<span class="terminal-error">imgview: функция недоступна (нет поддержки GD на сервере)</span>';
        }
        
        $url = $args[0];
        
        // Добавляем протокол если отсутствует
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = 'https://' . $url;
        }
        
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 15,
                'user_agent' => 'MTOS-ImgView/1.0'
            ]
        ]);
        
        $content = @file_get_contents($url, false, $context);
        
        if ($content === false) {
            return '<span class="terminal-error">imgview: не удалось загрузить изображение по адресу ' . htmlspecialchars($url) . '</span>';
        }
        
        $src = @imagecreatefromstring($content);
        if ($src === false) {
            return '<span class="terminal-error">imgview: не удалось распознать изображение</span>';
        }
        
        $width = imagesx($src);
        $height = imagesy($src);
        
        if ($width <= 0 || $height <= 0) {
            imagedestroy($src);
            return '<span class="terminal-error">imgview: некорректные размеры изображения</span>';
        }
        
        // Обязательное сжатие до макс. 256x256
        $maxSize = 256;
        if ($width > $height) {
            $newWidth = $maxSize;
            $newHeight = (int)round($height * ($maxSize / $width));
        } else {
            $newHeight = $maxSize;
            $newWidth = (int)round($width * ($maxSize / $height));
        }
        
        $dst = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        ob_start();
        imagepng($dst);
        $imageData = ob_get_clean();
        
        imagedestroy($src);
        imagedestroy($dst);
        
        $base64 = base64_encode($imageData);
        
        return '<div class="image-viewer">' .
               '<img src="data:image/png;base64,' . $base64 . '" alt="image">' .
               '</div>';
    }
    
    private function commandImgAscii($args) {
        if (empty($args)) {
            return '<span class="terminal-error">imgascii: недостаточно аргументов<br>Использование: imgascii [url]</span>';
        }
        
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor') || !function_exists('imagecopyresampled')) {
            return '<span class="terminal-error">imgascii: функция недоступна (нет поддержки GD на сервере)</span>';
        }
        
        $url = $args[0];
        
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = 'https://' . $url;
        }
        
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 15,
                'user_agent' => 'MTOS-ImgAscii/1.0'
            ]
        ]);
        
        $content = @file_get_contents($url, false, $context);
        
        if ($content === false) {
            return '<span class="terminal-error">imgascii: не удалось загрузить изображение по адресу ' . htmlspecialchars($url) . '</span>';
        }
        
        $src = @imagecreatefromstring($content);
        if ($src === false) {
            return '<span class="terminal-error">imgascii: не удалось распознать изображение</span>';
        }
        
        $width = imagesx($src);
        $height = imagesy($src);
        
        if ($width <= 0 || $height <= 0) {
            imagedestroy($src);
            return '<span class="terminal-error">imgascii: некорректные размеры изображения</span>';
        }
        
        // Размер ASCII-картинки
        $maxWidth = 80;
        $aspectRatio = $height / $width;
        $newWidth = $maxWidth;
        $newHeight = (int)round($maxWidth * $aspectRatio * 0.5); // 0.5 для учета высоты символа
        
        if ($newHeight < 1) {
            $newHeight = 1;
        }
        
        $dst = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        imagedestroy($src);
        
        $chars = "@%#*+=-:. "; // от темного к светлому
        $charLen = strlen($chars) - 1;
        
        $lines = [];
        for ($y = 0; $y < $newHeight; $y++) {
            $line = '';
            for ($x = 0; $x < $newWidth; $x++) {
                $rgb = imagecolorat($dst, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                
                $gray = (int)(0.2126 * $r + 0.7152 * $g + 0.0722 * $b);
                $idx = (int)round($gray / 255 * $charLen);
                if ($idx < 0) $idx = 0;
                if ($idx > $charLen) $idx = $charLen;
                
                $line .= $chars[$idx];
            }
            $lines[] = rtrim($line);
        }
        
        imagedestroy($dst);
        
        $ascii = implode("\n", $lines);
        
        return '<pre class="image-ascii" style="font-family: monospace; line-height: 1; font-size: 8px;">' .
               htmlspecialchars($ascii) .
               '</pre>';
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
    
    private function commandChmod($args) {
        if (count($args) < 2) {
            return '<span class="terminal-error">chmod: недостаточно аргументов<br>Использование: chmod [права] [файл...]<br>Пример: chmod 755 file.txt</span>';
        }
        
        $perms = $args[0];
        $files = array_slice($args, 1);
        
        // Проверяем формат прав (например, 755, 644)
        if (!preg_match('/^[0-7]{3}$/', $perms)) {
            return '<span class="terminal-error">chmod: неверный формат прав доступа. Используйте формат: 755, 644 и т.д.</span>';
        }
        
        $output = '';
        foreach ($files as $file) {
            $path = $this->normalizePath($file);
            
            // Нельзя изменять права на виртуальных файловых системах
            if (strpos($path, '/proc/') === 0 || strpos($path, '/sys/') === 0 || strpos($path, '/dev/') === 0) {
                $output .= '<span class="terminal-error">chmod: невозможно изменить права на ' . htmlspecialchars($path) . ': Виртуальная файловая система</span><br>';
                continue;
            }
            
            if (!isset($this->fileSystem[$path])) {
                $output .= '<span class="terminal-error">chmod: ' . htmlspecialchars($path) . ': Нет такого файла или каталога</span><br>';
                continue;
            }
            
            $this->fileSystem[$path]['permissions'] = $perms;
            $this->fileSystem[$path]['modified'] = date('Y-m-d H:i:s');
        }
        
        if (empty($output)) {
            return 'Права доступа изменены.';
        }
        
        return $output;
    }
    
    private function commandChown($args) {
        if (count($args) < 2) {
            return '<span class="terminal-error">chown: недостаточно аргументов<br>Использование: chown [пользователь][:группа] [файл...]<br>Пример: chown user:user file.txt</span>';
        }
        
        $ownerSpec = $args[0];
        $files = array_slice($args, 1);
        
        // Парсим owner:group
        $parts = explode(':', $ownerSpec);
        $owner = $parts[0];
        $group = $parts[1] ?? $owner;
        
        // Проверяем существование пользователя
        if (!isset($this->users[$owner])) {
            return '<span class="terminal-error">chown: пользователь \'' . htmlspecialchars($owner) . '\' не существует</span>';
        }
        
        $output = '';
        foreach ($files as $file) {
            $path = $this->normalizePath($file);
            
            // Нельзя изменять владельца на виртуальных файловых системах
            if (strpos($path, '/proc/') === 0 || strpos($path, '/sys/') === 0 || strpos($path, '/dev/') === 0) {
                $output .= '<span class="terminal-error">chown: невозможно изменить владельца ' . htmlspecialchars($path) . ': Виртуальная файловая система</span><br>';
                continue;
            }
            
            if (!isset($this->fileSystem[$path])) {
                $output .= '<span class="terminal-error">chown: ' . htmlspecialchars($path) . ': Нет такого файла или каталога</span><br>';
                continue;
            }
            
            $this->fileSystem[$path]['owner'] = $owner;
            $this->fileSystem[$path]['group'] = $group;
            $this->fileSystem[$path]['modified'] = date('Y-m-d H:i:s');
        }
        
        if (empty($output)) {
            return 'Владелец изменен.';
        }
        
        return $output;
    }
    
    private function commandStat($args) {
        if (empty($args)) {
            return '<span class="terminal-error">stat: недостаточно аргументов<br>Использование: stat [файл...]</span>';
        }
        
        $output = '';
        foreach ($args as $arg) {
            $path = $this->normalizePath($arg);
            $info = $this->getFileInfo($path);
            
            if ($info === null) {
                $output .= '<span class="terminal-error">stat: ' . htmlspecialchars($path) . ': Нет такого файла или каталога</span><br><br>';
                continue;
            }
            
            $perms = $this->formatPermissions($info['permissions'], $info['type']);
            $typeChar = $info['type'] === 'dir' ? 'd' : '-';
            
            $output .= '<pre style="font-family: monospace;">';
            $output .= '  Файл: ' . htmlspecialchars($path) . "\n";
            $output .= '  Размер: ' . $info['size'] . " байт\n";
            $output .= '  Блоков: ' . ceil($info['size'] / 512) . "\n";
            $output .= '  Тип: ' . ($info['type'] === 'dir' ? 'каталог' : 'обычный файл') . "\n";
            $output .= '  Устройство: ' . $info['inode'] . "\n";
            $output .= '  Inode: ' . $info['inode'] . "\n";
            $output .= '  Права: ' . $typeChar . $perms . ' (' . $info['permissions'] . ")\n";
            $output .= '  Владелец: ' . $info['owner'] . ':' . $info['group'] . "\n";
            $output .= '  Создан: ' . ($info['created'] ?? 'N/A') . "\n";
            $output .= '  Изменен: ' . ($info['modified'] ?? 'N/A') . "\n";
            $output .= '</pre><br>';
        }
        
        return $output;
    }
    
    private function commandNoVNC($args) {
        // noVNC - открываем iframe с noVNC клиентом
        // В реальной реализации здесь будет подключение к VNC серверу
        // Для демонстрации создаем простой интерфейс
        
        $host = $args[0] ?? 'localhost';
        $port = $args[1] ?? '5900';
        
        // Используем публичный noVNC сервис или локальный
        $vncUrl = "https://novnc.com/noVNC/vnc.html?host=" . urlencode($host) . "&port=" . urlencode($port) . "&autoconnect=true";
        
        // Возвращаем специальный тип для открытия noVNC iframe
        ob_clean();
        echo json_encode([
            'success' => true,
            'type' => 'iframe_url',
            'url' => $vncUrl,
            'width' => '1024',
            'height' => '768',
            'title' => 'noVNC - ' . $host . ':' . $port
        ], JSON_UNESCAPED_UNICODE);
        return '';
    }
    
    private function commandUptime($args) {
        if (!isset($this->kernel)) {
            return '<span class="terminal-error">uptime: ядро не инициализировано</span>';
        }
        
        $bootTime = $this->kernel->getBootTime();
        $uptimeSeconds = time() - $bootTime;
        
        $days = floor($uptimeSeconds / 86400);
        $hours = floor(($uptimeSeconds % 86400) / 3600);
        $minutes = floor(($uptimeSeconds % 3600) / 60);
        
        $uptimeFormatted = '';
        if ($days > 0) {
            $uptimeFormatted .= $days . ' дн. ';
        }
        if ($hours > 0 || $days > 0) {
            $uptimeFormatted .= $hours . ' ч. ';
        }
        $uptimeFormatted .= $minutes . ' мин.';
        
        $loadAvg = $this->kernel->getProcFile('/proc/loadavg');
        $loadParts = explode(' ', trim($loadAvg));
        
        return '<pre style="font-family: monospace;">' .
               ' ' . date('H:i:s') . ' up ' . $uptimeFormatted . ', ' .
               count($this->users) . ' user, ' .
               'load average: ' . ($loadParts[0] ?? '0.00') . ', ' . ($loadParts[1] ?? '0.00') . ', ' . ($loadParts[2] ?? '0.00') .
               '</pre>';
    }
    
    private function commandNeofetch($args) {
        if (!isset($this->kernel)) {
            return '<span class="terminal-error">neofetch: ядро не инициализировано</span>';
        }
        
        $cpu = $this->kernel->getCpu();
        $memory = $this->kernel->getMemory();
        $network = $this->kernel->getNetwork();
        $bootTime = $this->kernel->getBootTime();
        $uptimeSeconds = time() - $bootTime;
        $days = floor($uptimeSeconds / 86400);
        $hours = floor(($uptimeSeconds % 86400) / 3600);
        $minutes = floor(($uptimeSeconds % 3600) / 60);
        $uptimeFormatted = sprintf('%dд %dч %dм', $days, $hours, $minutes);
        
        $totalMem = round($memory['total'] / 1024 / 1024 / 1024, 2);
        $usedMem = round($memory['used'] / 1024 / 1024 / 1024, 2);
        $freeMem = round($memory['free'] / 1024 / 1024 / 1024, 2);
        $memPercent = round(($memory['used'] / $memory['total']) * 100, 1);
        
        $hostname = $this->host ?: 'mtos';
        $os = 'MTOS';
        $kernel = '2.0.0-MTOS';
        $shell = 'MTOS CLI';
        $de = 'AWM';
        
        $output = '<pre style="font-family: monospace; line-height: 1.2; color: #00ff00;">';
        $output .= '<span style="color: #00ff00;">' . $this->currentUser . '</span>@<span style="color: #00ff00;">' . $hostname . '</span><br>';
        $output .= str_repeat('-', 50) . '<br>';
        $output .= '<span style="color: #00ff00;">OS:</span> ' . $os . '<br>';
        $output .= '<span style="color: #00ff00;">Host:</span> ' . $hostname . '<br>';
        $output .= '<span style="color: #00ff00;">Kernel:</span> ' . $kernel . '<br>';
        $output .= '<span style="color: #00ff00;">Uptime:</span> ' . $uptimeFormatted . '<br>';
        $output .= '<span style="color: #00ff00;">Shell:</span> ' . $shell . '<br>';
        $output .= '<span style="color: #00ff00;">DE:</span> ' . $de . '<br>';
        $output .= '<span style="color: #00ff00;">CPU:</span> ' . $cpu['model'] . ' (' . $cpu['cores'] . ' cores)<br>';
        $output .= '<span style="color: #00ff00;">Memory:</span> ' . $usedMem . 'GiB / ' . $totalMem . 'GiB (' . $memPercent . '%)<br>';
        $output .= '<span style="color: #00ff00;">Network:</span> ';
        $first = true;
        foreach ($network['interfaces'] as $name => $iface) {
            if (!$first) $output .= ', ';
            $output .= $name . ' (' . $iface['ip'] . ')';
            $first = false;
        }
        $output .= '<br>';
        $output .= '</pre>';
        
        return $output;
    }
    
    private function commandInfo($args) {
        // Fastfetch style - компактный и быстрый вывод
        if (!isset($this->kernel)) {
            return '<span class="terminal-error">info: ядро не инициализировано</span>';
        }
        
        $cpu = $this->kernel->getCpu();
        $memory = $this->kernel->getMemory();
        $network = $this->kernel->getNetwork();
        $bootTime = $this->kernel->getBootTime();
        $uptimeSeconds = time() - $bootTime;
        $days = floor($uptimeSeconds / 86400);
        $hours = floor(($uptimeSeconds % 86400) / 3600);
        $minutes = floor(($uptimeSeconds % 3600) / 60);
        $uptimeFormatted = sprintf('%dд %dч %dм', $days, $hours, $minutes);
        
        $totalMem = round($memory['total'] / 1024 / 1024 / 1024, 1);
        $usedMem = round($memory['used'] / 1024 / 1024 / 1024, 1);
        $memPercent = round(($memory['used'] / $memory['total']) * 100, 0);
        
        $hostname = $this->host ?: 'mtos';
        
        // ASCII логотип MTOS из logo.svg (улучшенная версия)
        $logo = "    __  __ _____  ____   \n" .
                "   |  \\/  |_   _|/ ___|  \n" .
                "   | |\\/| | | |  \\___ \\  \n" .
                "   | |  | | | |   ___) | \n" .
                "   |_|  |_| |_|  |____/  \n";
        
        // Fastfetch style - компактный вывод с логотипом (две колонки)
        $output = '<pre style="font-family: monospace; line-height: 1.2; color: #00ff00; white-space: pre;">';
        $output .= '<span style="color: #0065D9;">' . htmlspecialchars($logo) . '</span>';
        $output .= '<span style="color: #00ff00; font-weight: bold;">' . strtoupper($this->currentUser) . '@' . strtoupper($hostname) . '</span><br>';
        $output .= str_repeat('─', 40) . '<br>';
        $output .= '<span style="color: #00ff00;">OS</span>:      MTOS<br>';
        $output .= '<span style="color: #00ff00;">Host</span>:    ' . $hostname . '<br>';
        $output .= '<span style="color: #00ff00;">Kernel</span>:  2.0.0-MTOS<br>';
        $output .= '<span style="color: #00ff00;">Uptime</span>:  ' . $uptimeFormatted . '<br>';
        $output .= '<span style="color: #00ff00;">Shell</span>:   MTOS CLI<br>';
        $output .= '<span style="color: #00ff00;">DE</span>:     AWM<br>';
        $output .= '<span style="color: #00ff00;">CPU</span>:     ' . $cpu['model'] . ' (' . $cpu['cores'] . ')<br>';
        $output .= '<span style="color: #00ff00;">Memory</span>:  ' . $usedMem . 'GiB / ' . $totalMem . 'GiB (' . $memPercent . '%)<br>';
        $output .= '<span style="color: #00ff00;">Network</span>: ';
        $first = true;
        foreach ($network['interfaces'] as $name => $iface) {
            if (!$first) $output .= ', ';
            $output .= $name . ':' . $iface['ip'];
            $first = false;
        }
        $output .= '<br>';
        $output .= '</pre>';
        
        return $output;
    }
    
    private function commandMusic($args) {
        $player = new MTOSPlayer();
        
        // Проверяем, нужно ли закрыть плеер
        if (!empty($args) && ($args[0] === '--exit' || $args[0] === '--close')) {
            $player->stop();
            return [
                'success' => true,
                'type' => 'close_app',
                'app' => 'music',
                'output' => 'Музыкальный плеер закрыт.'
            ];
        }
        
        // Обработка подкоманд
        if (!empty($args)) {
            $subcommand = strtolower($args[0]);
            $subargs = array_slice($args, 1);
            
            switch ($subcommand) {
                case 'play':
                    if (!empty($subargs)) {
                        $result = $player->play($subargs[0]);
                        return [
                            'success' => $result['success'],
                            'output' => $result['success'] ? 
                                "▶ Воспроизведение: " . basename($subargs[0]) . "\n" .
                                "Плеер: " . ($result['player'] ?? 'неизвестен') :
                                "❌ Ошибка: " . $result['error']
                        ];
                    }
                    return ['success' => false, 'output' => 'Необходимо указать URL'];
                    
                case 'pause':
                    $result = $player->pause();
                    return ['success' => $result['success'], 'output' => '⏸ ' . $result['message']];
                    
                case 'resume':
                    $result = $player->resume();
                    return ['success' => $result['success'], 'output' => '▶ ' . $result['message']];
                    
                case 'stop':
                    $result = $player->stop();
                    return ['success' => $result['success'], 'output' => '⏹ ' . $result['message']];
                    
                case 'volume':
                    if (!empty($subargs)) {
                        $volume = intval($subargs[0]);
                        $result = $player->setVolume($volume);
                        return ['success' => $result['success'], 'output' => '🔊 ' . $result['message']];
                    }
                    return ['success' => false, 'output' => 'Укажите громкость (0-100)'];
                    
                case 'add':
                    if (!empty($subargs)) {
                        $result = $player->addToPlaylist($subargs[0], $subargs[1] ?? '');
                        return ['success' => $result['success'], 'output' => '➕ ' . $result['message']];
                    }
                    return ['success' => false, 'output' => 'Необходимо указать URL'];
                    
                case 'playlist':
                    $data = $player->getPlaylist();
                    $output = "📋 Плейлист (" . $data['count'] . " треков):\n";
                    foreach ($data['playlist'] as $idx => $track) {
                        $current = $idx === $data['current_index'] ? "► " : "  ";
                        $output .= $current . ($idx + 1) . ". " . $track['title'] . "\n";
                    }
                    return ['success' => true, 'output' => $output];
                    
                case 'next':
                    $result = $player->next();
                    return ['success' => $result['success'], 'output' => '⏭ ' . $result['message']];
                    
                case 'prev':
                case 'previous':
                    $result = $player->previous();
                    return ['success' => $result['success'], 'output' => '⏮ ' . $result['message']];
                    
                case 'clear':
                    $result = $player->clearPlaylist();
                    return ['success' => $result['success'], 'output' => '🗑 ' . $result['message']];
                    
                case 'status':
                    $status = $player->getStatus();
                    $output = "🎵 Статус плеера:\n";
                    $output .= "Статус: " . $status['status'] . "\n";
                    $output .= "Громкость: " . $status['volume'] . "%\n";
                    if (!empty($status['current_track'])) {
                        $output .= "Трек: " . basename($status['current_track']) . "\n";
                        if (!empty($status['playlist_count'])) {
                            $output .= "Позиция: " . $status['playlist_position'] . "/" . $status['playlist_count'] . "\n";
                        }
                    }
                    return ['success' => true, 'output' => $output];
                    
                case 'info':
                    $info = $player->getInfo();
                    $output = "ℹ️  Информация о плеере:\n";
                    $output .= "Имя: " . $info['name'] . "\n";
                    $output .= "Версия: " . $info['version'] . "\n\n";
                    
                    $output .= "Доступные плееры:\n";
                    foreach ($info['available_players'] as $name => $avail) {
                        if ($name !== 'available' && $name !== 'recommended') {
                            $status = $avail ? "✓" : "✗";
                            $output .= "  [$status] $name\n";
                        }
                    }
                    
                    if (!empty($info['available_players']['recommended'])) {
                        $output .= "\nРекомендуемый: " . $info['available_players']['recommended'] . "\n";
                    } else {
                        $output .= "\n⚠️  Системные плееры не найдены!\n";
                        $output .= "Установите: ffmpeg, mpv или VLC\n";
                    }
                    
                    return ['success' => $info['available_players']['available'], 'output' => $output];
                    
                case 'help':
                    $help = "🎵 Команды музыкального плеера:\n";
                    $help .= "  music play <url>      - Воспроизвести трек\n";
                    $help .= "  music pause           - Пауза\n";
                    $help .= "  music resume          - Возобновить\n";
                    $help .= "  music stop            - Остановить\n";
                    $help .= "  music volume <0-100>  - Установить громкость\n";
                    $help .= "  music add <url>       - Добавить в плейлист\n";
                    $help .= "  music playlist        - Показать плейлист\n";
                    $help .= "  music next            - Следующий трек\n";
                    $help .= "  music prev            - Предыдущий трек\n";
                    $help .= "  music clear           - Очистить плейлист\n";
                    $help .= "  music status          - Статус плеера\n";
                    $help .= "  music info            - Информация о плеере\n";
                    $help .= "  music --exit          - Закрыть плеер\n";
                    return ['success' => true, 'output' => $help];
                    
                default:
                    // Если не команда, то это URL
                    $result = $player->play($args[0]);
                    return [
                        'success' => $result['success'],
                        'output' => $result['success'] ? 
                            "▶ Воспроизведение: " . basename($args[0]) . "\n" .
                            "Плеер: " . ($result['player'] ?? 'неизвестен') :
                            "❌ Ошибка: " . $result['error']
                    ];
            }
        }
        
        // Если нет аргументов, показываем справку
        if (empty($args)) {
            $help = "🎵 MTOS Audio Player (CLI)\n\n";
            $help .= "Использование: music <subcommand> [args]\n\n";
            $help .= "Подкоманды:\n";
            $help .= "  play <url>      - Воспроизвести аудио\n";
            $help .= "  pause           - Пауза\n";
            $help .= "  resume          - Возобновить воспроизведение\n";
            $help .= "  stop            - Остановить\n";
            $help .= "  volume <0-100>  - Установить громкость\n";
            $help .= "  playlist        - Показать плейлист\n";
            $help .= "  status          - Статус плеера\n";
            $help .= "  info            - Информация о плеере\n";
            $help .= "  help            - Эта справка\n\n";
            $help .= "Примеры:\n";
            $help .= "  music play https://example.com/song.mp3\n";
            $help .= "  music volume 80\n";
            $help .= "  music info\n";
            
            return [
                'success' => true,
                'output' => $help
            ];
        }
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
