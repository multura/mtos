<?php
// Начинаем буферизацию вывода
ob_start();
session_start();

// Получаем имя файла из параметра
$file = $_GET['file'] ?? '';

if (empty($file)) {
    ob_clean();
    die('Файл не указан');
}

// Инициализация файловой системы если нужно
if (!isset($_SESSION['mtos_filesystem'])) {
    die('Файловая система не инициализирована');
}

$fileSystem = &$_SESSION['mtos_filesystem'];
$currentDir = $_SESSION['mtos_current_dir'] ?? '/home/user';
$path = $file;

// Нормализуем путь (используем ту же логику, что и в api.php)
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
    
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('#/+#', '/', $path);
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

$path = normalizePath($path, $currentDir);

// Получаем содержимое файла
$content = '';
if (isset($fileSystem[$path])) {
    $content = $fileSystem[$path]['content'];
} else {
    // Создаем новый файл с шаблоном
    $fileSystem[$path] = [
        'type' => 'file',
        'content' => getDefaultAppTemplate(),
        'created' => date('Y-m-d H:i:s')
    ];
    $content = $fileSystem[$path]['content'];
}

function getDefaultAppTemplate() {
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
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MTAC Editor - <?php echo htmlspecialchars(basename($path)); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            background: #1e1e1e;
            color: #d4d4d4;
            overflow: hidden;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .editor-header {
            background: #2d2d30;
            padding: 10px 15px;
            border-bottom: 1px solid #3e3e42;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }
        
        .editor-title {
            color: #cccccc;
            font-size: 14px;
            font-weight: bold;
        }
        
        .editor-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 6px 12px;
            background: #0e639c;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            font-family: inherit;
        }
        
        .btn:hover {
            background: #1177bb;
        }
        
        .btn-success {
            background: #0e7c0e;
        }
        
        .btn-success:hover {
            background: #0f9d0f;
        }
        
        .editor-container {
            flex: 1;
            display: flex;
            overflow: hidden;
        }
        
        .editor-sidebar {
            width: 200px;
            background: #252526;
            border-right: 1px solid #3e3e42;
            padding: 10px;
            overflow-y: auto;
            flex-shrink: 0;
        }
        
        .editor-sidebar h3 {
            font-size: 12px;
            color: #858585;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .editor-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .editor-tabs {
            background: #2d2d30;
            border-bottom: 1px solid #3e3e42;
            display: flex;
            flex-shrink: 0;
        }
        
        .editor-tab {
            padding: 8px 15px;
            background: #2d2d30;
            color: #858585;
            border: none;
            border-right: 1px solid #3e3e42;
            cursor: pointer;
            font-size: 12px;
            font-family: inherit;
        }
        
        .editor-tab.active {
            background: #1e1e1e;
            color: #cccccc;
        }
        
        .editor-content {
            flex: 1;
            display: flex;
            overflow: hidden;
        }
        
        .editor-textarea {
            flex: 1;
            background: #1e1e1e;
            color: #d4d4d4;
            border: none;
            padding: 10px;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.6;
            resize: none;
            outline: none;
            overflow-y: auto;
            overflow-x: auto;
            white-space: pre;
            tab-size: 4;
        }
        
        .editor-textarea::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        
        .editor-textarea::-webkit-scrollbar-track {
            background: #1e1e1e;
        }
        
        .editor-textarea::-webkit-scrollbar-thumb {
            background: #3e3e42;
            border-radius: 5px;
        }
        
        .editor-textarea::-webkit-scrollbar-thumb:hover {
            background: #4e4e52;
        }
        
        .editor-status {
            background: #007acc;
            padding: 5px 15px;
            font-size: 12px;
            color: white;
            flex-shrink: 0;
        }
        
        .status-saved {
            background: #0e7c0e;
        }
        
        .status-error {
            background: #a1260d;
        }
    </style>
</head>
<body>
    <div class="editor-header">
        <div class="editor-title">MTAC Editor - <?php echo htmlspecialchars(basename($path)); ?></div>
        <div class="editor-actions">
            <button class="btn btn-success" onclick="saveFile()">Сохранить (Ctrl+S)</button>
            <button class="btn" onclick="closeEditor()">Закрыть</button>
        </div>
    </div>
    
    <div class="editor-container">
        <div class="editor-sidebar">
            <h3>Файл</h3>
            <div style="color: #cccccc; font-size: 12px; word-break: break-all;">
                <?php echo htmlspecialchars($path); ?>
            </div>
        </div>
        
        <div class="editor-main">
            <div class="editor-tabs">
                <button class="editor-tab active"><?php echo htmlspecialchars(basename($path)); ?></button>
            </div>
            
            <div class="editor-content">
                <textarea class="editor-textarea" id="editorTextarea" spellcheck="false"><?php echo htmlspecialchars($content); ?></textarea>
            </div>
        </div>
    </div>
    
    <div class="editor-status" id="statusBar">Готов</div>
    
    <script>
        const editorTextarea = document.getElementById('editorTextarea');
        const statusBar = document.getElementById('statusBar');
        const filePath = <?php echo json_encode($path, JSON_UNESCAPED_UNICODE); ?>;
        let isModified = false;
        
        // Отслеживание изменений
        editorTextarea.addEventListener('input', function() {
            isModified = true;
            updateStatus('Изменен', '');
        });
        
        // Сохранение файла
        function saveFile() {
            const content = editorTextarea.value;
            
            const formData = new FormData();
            formData.append('file', filePath);
            formData.append('content', content);
            
            updateStatus('Сохранение...', '');
            
            fetch('api.php?action=saveFile', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    isModified = false;
                    updateStatus('Сохранено', 'status-saved');
                    setTimeout(() => {
                        updateStatus('Готов', 'status-saved');
                    }, 2000);
                } else {
                    updateStatus('Ошибка сохранения: ' + (data.error || 'Неизвестная ошибка'), 'status-error');
                }
            })
            .catch(error => {
                updateStatus('Ошибка: ' + error.message, 'status-error');
            });
        }
        
        // Обновление статуса
        function updateStatus(message, className) {
            statusBar.textContent = message;
            statusBar.className = 'editor-status ' + className;
        }
        
        // Закрытие редактора
        function closeEditor() {
            if (isModified) {
                if (!confirm('У вас есть несохраненные изменения. Закрыть без сохранения?')) {
                    return;
                }
            }
            window.parent.postMessage({ type: 'close_iframe', source: 'mtac_editor' }, '*');
        }
        
        // Горячие клавиши
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveFile();
            }
        });
        
        // Предупреждение при закрытии с несохраненными изменениями
        window.addEventListener('beforeunload', function(e) {
            if (isModified) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        
        // Инициализация
        editorTextarea.focus();
    </script>
</body>
</html>

