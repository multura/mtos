<?php
/**
 * CLI Editor for Files (nano)
 * Веб-версия CLI редактора для файлов
 */
session_start();

require_once __DIR__ . '/api.php';

$file = $_GET['file'] ?? '';
$action = $_POST['action'] ?? '';

if (empty($file) && $action !== 'save') {
    die('Файл не указан');
}

// Инициализация файловой системы
if (!isset($_SESSION['mtos_filesystem'])) {
    require_once __DIR__ . '/mtos.php';
    $mtos = new MTOS();
    $_SESSION['mtos_filesystem'] = $mtos->getFileSystem();
    $_SESSION['mtos_current_dir'] = '/home/user';
}

$fileSystem = &$_SESSION['mtos_filesystem'];

// Нормализация пути
function normalizePath($path, $currentDir) {
    if ($path === '' || $path === '~') {
        return '/home/user';
    }
    if ($path[0] === '~') {
        $path = '/home/user' . substr($path, 1);
    }
    if ($path[0] !== '/') {
        $path = $currentDir . '/' . $path;
    }
    $path = str_replace('//', '/', $path);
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

$currentDir = $_SESSION['mtos_current_dir'] ?? '/home/user';
$path = normalizePath($file, $currentDir);

// Сохранение файла
if ($action === 'save') {
    header('Content-Type: application/json; charset=utf-8');
    $filePath = $_POST['file'] ?? '';
    $content = $_POST['content'] ?? '';
    
    if (empty($filePath)) {
        echo json_encode(['success' => false, 'error' => 'Файл не указан']);
        exit;
    }
    
    $savePath = normalizePath($filePath, $currentDir);
    
    if (!isset($fileSystem[$savePath])) {
        $fileSystem[$savePath] = [
            'type' => 'file',
            'content' => '',
            'created' => date('Y-m-d H:i:s')
        ];
    }
    
    $fileSystem[$savePath]['content'] = $content;
    $fileSystem[$savePath]['modified'] = date('Y-m-d H:i:s');
    
    echo json_encode(['success' => true, 'message' => 'Файл сохранен']);
    exit;
}

// Получение содержимого
$content = '';
$fileName = basename($path);

if (isset($fileSystem[$path])) {
    if ($fileSystem[$path]['type'] === 'dir') {
        die('Нельзя редактировать каталог');
    }
    $content = $fileSystem[$path]['content'];
} else {
    $fileSystem[$path] = [
        'type' => 'file',
        'content' => '',
        'created' => date('Y-m-d H:i:s')
    ];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NANO - <?php echo htmlspecialchars($fileName); ?></title>
    <link rel="stylesheet" href="cli_editor_file.css">
</head>
<body>
    <div class="nano-container">
        <div class="nano-header">
            <div class="nano-title">GNU nano - <?php echo htmlspecialchars($fileName); ?></div>
        </div>
        <div class="nano-body">
            <textarea id="editor" class="nano-editor" spellcheck="false"><?php echo htmlspecialchars($content); ?></textarea>
        </div>
        <div class="nano-footer">
            <div class="nano-help">
                <span>^O</span> Сохранить
                <span>^X</span> Выход
                <span>^G</span> Справка
            </div>
            <div class="nano-status" id="status">Готов</div>
        </div>
    </div>
    <script src="cli_editor_file.js"></script>
    <script>
        initNano('<?php echo htmlspecialchars($path); ?>');
    </script>
</body>
</html>
