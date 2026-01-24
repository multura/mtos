<?php
/**
 * MTOS - MT Operating System Simulator
 * CLI интерфейс с базовыми bash командами
 */

require_once __DIR__ . '/mtac.php';
require_once __DIR__ . '/mtav.php';

class MTOS {
    private $currentDir = '/home/user';
    private $fileSystem = [];
    private $history = [];
    private $historyIndex = -1;
    
    public function __construct() {
        $this->initializeFileSystem();
    }
    
    private function initializeFileSystem() {
        // Создаем базовую структуру файловой системы с правами доступа и inode
        $inodeCounter = 1;
        
        $this->fileSystem = [
            '/' => [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
                'permissions' => '755',
                'owner' => 'root',
                'group' => 'root',
                'inode' => $inodeCounter++,
                'size' => 4096
            ],
            '/proc' => [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
                'permissions' => '555',
                'owner' => 'root',
                'group' => 'root',
                'inode' => $inodeCounter++,
                'size' => 0,
                'virtual' => true // Виртуальная файловая система
            ],
            '/sys' => [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
                'permissions' => '555',
                'owner' => 'root',
                'group' => 'root',
                'inode' => $inodeCounter++,
                'size' => 0,
                'virtual' => true
            ],
            '/dev' => [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
                'permissions' => '755',
                'owner' => 'root',
                'group' => 'root',
                'inode' => $inodeCounter++,
                'size' => 4096,
                'virtual' => true
            ],
            '/home' => [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
                'permissions' => '755',
                'owner' => 'root',
                'group' => 'root',
                'inode' => $inodeCounter++,
                'size' => 4096
            ],
            '/home/user' => [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
                'permissions' => '755',
                'owner' => 'user',
                'group' => 'user',
                'inode' => $inodeCounter++,
                'size' => 4096
            ],
            '/home/user/Documents' => [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
                'permissions' => '755',
                'owner' => 'user',
                'group' => 'user',
                'inode' => $inodeCounter++,
                'size' => 4096
            ],
            '/home/user/Applications' => [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
                'permissions' => '755',
                'owner' => 'user',
                'group' => 'user',
                'inode' => $inodeCounter++,
                'size' => 4096
            ],
            '/home/user/.mtosrc' => [
                'type' => 'file',
                'content' => '# MTOS Configuration File',
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
                'permissions' => '644',
                'owner' => 'user',
                'group' => 'user',
                'inode' => $inodeCounter++,
                'size' => strlen('# MTOS Configuration File')
            ]
        ];
    }
    
    public function run() {
        $this->printWelcome();
        
        while (true) {
            $this->printPrompt();
            $input = $this->readInput();
            
            if (trim($input) === '') {
                continue;
            }
            
            $this->history[] = $input;
            $this->historyIndex = count($this->history) - 1;
            
            $this->processCommand($input);
        }
    }
    
    private function printWelcome() {
        echo "\n";
        echo "╔════════════════════════════════════════════════╗\n";
        echo "║     MTOS - Mata Thomas Operating System        ║\n";
        echo "║     Version 1.0                                ║\n";
        echo "╚════════════════════════════════════════════════╝\n";
        echo "\n";
        echo "Добро пожаловать в MTOS!\n";
        echo "Введите 'help' для списка команд.\n";
        echo "Введите 'exit' для выхода.\n\n";
    }
    
    private function printPrompt() {
        $user = 'user';
        $host = 'mtos';
        $dir = str_replace('/home/user', '~', $this->currentDir);
        echo "\033[32m{$user}@{$host}\033[0m:\033[34m{$dir}\033[0m$ ";
    }
    
    private function readInput() {
        $handle = fopen("php://stdin", "r");
        $line = fgets($handle);
        fclose($handle);
        return trim($line);
    }
    
    private function processCommand($input) {
        $parts = preg_split('/\s+/', $input, -1, PREG_SPLIT_NO_EMPTY);
        $command = strtolower($parts[0]);
        $args = array_slice($parts, 1);
        
        switch ($command) {
            case 'ls':
                $this->commandLs($args);
                break;
            case 'cd':
                $this->commandCd($args);
                break;
            case 'pwd':
                $this->commandPwd();
                break;
            case 'cat':
                $this->commandCat($args);
                break;
            case 'echo':
                $this->commandEcho($args);
                break;
            case 'mkdir':
                $this->commandMkdir($args);
                break;
            case 'rm':
                $this->commandRm($args);
                break;
            case 'touch':
                $this->commandTouch($args);
                break;
            case 'clear':
            case 'cls':
                $this->commandClear();
                break;
            case 'help':
                $this->commandHelp();
                break;
            case 'exit':
            case 'quit':
                echo "До свидания!\n";
                exit(0);
            case 'mtac':
                $this->commandMtac($args);
                break;
            case 'mtav':
                $this->commandMtav($args);
                break;
            default:
                echo "mtos: команда '$command' не найдена. Введите 'help' для справки.\n";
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
        
        // Убираем двойные слеши и нормализуем путь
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
            echo "ls: невозможно получить доступ к '$path': Нет такого файла или каталога\n";
            return;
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
            return;
        }
        
        usort($items, function($a, $b) {
            if ($a['type'] !== $b['type']) {
                return $a['type'] === 'dir' ? -1 : 1;
            }
            return strcmp($a['name'], $b['name']);
        });
        
        foreach ($items as $item) {
            $color = $item['type'] === 'dir' ? "\033[34m" : "\033[0m";
            $reset = "\033[0m";
            echo $color . $item['name'] . $reset . "  ";
        }
        echo "\n";
    }
    
    private function commandCd($args) {
        if (empty($args)) {
            $this->currentDir = '/home/user';
            return;
        }
        
        $path = $this->normalizePath($args[0]);
        
        if (!isset($this->fileSystem[$path])) {
            echo "cd: $path: Нет такого файла или каталога\n";
            return;
        }
        
        if ($this->fileSystem[$path]['type'] !== 'dir') {
            echo "cd: $path: Не является каталогом\n";
            return;
        }
        
        $this->currentDir = $path;
    }
    
    private function commandPwd() {
        echo $this->currentDir . "\n";
    }
    
    private function commandCat($args) {
        if (empty($args)) {
            echo "cat: недостаточно аргументов\n";
            return;
        }
        
        foreach ($args as $arg) {
            $path = $this->normalizePath($arg);
            
            if (!isset($this->fileSystem[$path])) {
                echo "cat: $path: Нет такого файла или каталога\n";
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir') {
                echo "cat: $path: Это каталог\n";
                continue;
            }
            
            echo $this->fileSystem[$path]['content'] . "\n";
        }
    }
    
    private function commandEcho($args) {
        echo implode(' ', $args) . "\n";
    }
    
    private function commandMkdir($args) {
        if (empty($args)) {
            echo "mkdir: недостаточно аргументов\n";
            return;
        }
        
        foreach ($args as $arg) {
            $path = $this->normalizePath($arg);
            
            if (isset($this->fileSystem[$path])) {
                echo "mkdir: невозможно создать каталог '$path': Файл существует\n";
                continue;
            }
            
            $this->fileSystem[$path] = [
                'type' => 'dir',
                'content' => [],
                'created' => date('Y-m-d H:i:s')
            ];
        }
    }
    
    private function commandRm($args) {
        if (empty($args)) {
            echo "rm: недостаточно аргументов\n";
            return;
        }
        
        $recursive = in_array('-r', $args) || in_array('-rf', $args) || in_array('-R', $args);
        
        foreach ($args as $arg) {
            if ($arg[0] === '-') {
                continue;
            }
            
            $path = $this->normalizePath($arg);
            
            if (!isset($this->fileSystem[$path])) {
                echo "rm: невозможно удалить '$path': Нет такого файла или каталога\n";
                continue;
            }
            
            if ($this->fileSystem[$path]['type'] === 'dir' && !$recursive) {
                echo "rm: невозможно удалить '$path': Это каталог\n";
                continue;
            }
            
            // Удаляем файл или каталог
            unset($this->fileSystem[$path]);
            
            // Если это каталог, удаляем все вложенные элементы
            if ($recursive) {
                foreach ($this->fileSystem as $filePath => $file) {
                    if (strpos($filePath, $path . '/') === 0) {
                        unset($this->fileSystem[$filePath]);
                    }
                }
            }
        }
    }
    
    private function commandTouch($args) {
        if (empty($args)) {
            echo "touch: недостаточно аргументов\n";
            return;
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
                // Обновляем время модификации (в реальной системе)
                $this->fileSystem[$path]['modified'] = date('Y-m-d H:i:s');
            }
        }
    }
    
    private function commandClear() {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            system('cls');
        } else {
            system('clear');
        }
    }
    
    private function commandHelp() {
        echo "Доступные команды:\n";
        echo "  ls [путь] [-a]          - список файлов и каталогов\n";
        echo "  cd [путь]               - изменить текущий каталог\n";
        echo "  pwd                     - показать текущий каталог\n";
        echo "  cat [файл...]           - вывести содержимое файла\n";
        echo "  echo [текст...]         - вывести текст\n";
        echo "  mkdir [каталог...]      - создать каталог\n";
        echo "  rm [-r] [файл...]       - удалить файл или каталог\n";
        echo "  touch [файл...]          - создать пустой файл\n";
        echo "  clear / cls             - очистить экран\n";
        echo "  mtac [файл]             - редактор приложений (аналог nano)\n";
        echo "  mtav [файл] [разрешение] - просмотр приложения в iframe\n";
        echo "  help                    - показать эту справку\n";
        echo "  exit / quit             - выйти из MTOS\n";
    }
    
    private function commandMtac($args) {
        if (empty($args)) {
            echo "mtac: недостаточно аргументов\n";
            echo "Использование: mtac [файл.html]\n";
            return;
        }
        
        $path = $this->normalizePath($args[0]);
        
        // Если файл не существует, создаем его
        if (!isset($this->fileSystem[$path])) {
            $this->fileSystem[$path] = [
                'type' => 'file',
                'content' => $this->getDefaultAppTemplate(),
                'created' => date('Y-m-d H:i:s')
            ];
        }
        
        // Запускаем редактор
        $editor = new MTAC($this->fileSystem, $path);
        $editor->run();
        
        // Обновляем файловую систему после редактирования
        $this->fileSystem = $editor->getFileSystem();
    }
    
    private function commandMtav($args) {
        if (empty($args)) {
            echo "mtav: недостаточно аргументов\n";
            echo "Использование: mtav [файл.html] [ширина]x[высота]\n";
            echo "Пример: mtav app.html 800x600\n";
            return;
        }
        
        $path = $this->normalizePath($args[0]);
        $resolution = isset($args[1]) ? $args[1] : '800x600';
        
        if (!isset($this->fileSystem[$path])) {
            echo "mtav: $path: Нет такого файла или каталога\n";
            return;
        }
        
        $viewer = new MTAV($this->fileSystem, $path, $resolution);
        $viewer->run();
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.1);
            padding: 30px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        h1 {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Добро пожаловать в MTOS!</h1>
        <p>Это ваше первое приложение.</p>
    </div>
    <script>
        console.log('MTOS Application loaded!');
    </script>
</body>
</html>
HTML;
    }
    
    public function getFileSystem() {
        return $this->fileSystem;
    }
    
    public function setFileSystem($fileSystem) {
        $this->fileSystem = $fileSystem;
    }
}

// Запуск MTOS
if (php_sapi_name() === 'cli') {
    $mtos = new MTOS();
    $mtos->run();
} else {
    echo "MTOS может быть запущен только из командной строки.\n";
}
