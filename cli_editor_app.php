<?php
/**
 * CLI Editor for Applications (HTML/CSS/JS)
 * Веб-версия CLI редактора для приложений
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
    <title>MTAC CLI Editor - <?php echo htmlspecialchars($fileName); ?></title>
    <link rel="stylesheet" href="cli_editor_app.css">
</head>
<body>
    <div class="cli-editor-container">
        <div class="cli-header">
            <div class="cli-title">MTAC CLI Editor - <?php echo htmlspecialchars($fileName); ?></div>
            <div class="cli-actions">
                <button class="btn btn-save" onclick="saveFile()">Сохранить (Ctrl+S)</button>
                <button class="btn btn-exit" onclick="exitEditor()">Выход (Ctrl+X)</button>
            </div>
        </div>
        <div class="cli-body">
            <div class="cli-line-numbers" id="lineNumbers"></div>
            <textarea id="editor" class="cli-editor" spellcheck="false"><?php echo htmlspecialchars($content); ?></textarea>
        </div>
        <div class="cli-footer">
            <div class="cli-status">
                <span id="status">Готов</span>
                <span>Строк: <span id="lineCount">0</span></span>
                <span>Символов: <span id="charCount">0</span></span>
            </div>
        </div>
    </div>
    <script src="cli_editor_app.js"></script>
    <script>
        initEditor('<?php echo htmlspecialchars($path); ?>');
    </script>
</body>
</html>
