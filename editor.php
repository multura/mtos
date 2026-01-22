<?php
/**
 * MTOS File Editor
 * Отдельный файловый редактор
 */
session_start();

require_once __DIR__ . '/api.php';

// Получаем файл для редактирования
$file = $_GET['file'] ?? '';

if (empty($file)) {
    die('Файл не указан');
}

// Инициализируем API для доступа к файловой системе
if (!isset($_SESSION['mtos_filesystem'])) {
    require_once __DIR__ . '/mtos.php';
    $mtos = new MTOS();
    $_SESSION['mtos_filesystem'] = $mtos->getFileSystem();
    $_SESSION['mtos_current_dir'] = '/home/user';
}

$fileSystem = &$_SESSION['mtos_filesystem'];
$currentDir = &$_SESSION['mtos_current_dir'];

// Нормализуем путь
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

$path = normalizePath($file, $currentDir);

// Получаем содержимое файла
$content = '';
$fileName = basename($path);

if (isset($fileSystem[$path])) {
    if ($fileSystem[$path]['type'] === 'dir') {
        die('Нельзя редактировать каталог');
    }
    $content = $fileSystem[$path]['content'];
} else {
    // Создаем новый файл
    $fileSystem[$path] = [
        'type' => 'file',
        'content' => '',
        'created' => date('Y-m-d H:i:s')
    ];
}

// Обработка сохранения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $newContent = $_POST['content'] ?? '';
    $fileSystem[$path]['content'] = $newContent;
    $fileSystem[$path]['modified'] = date('Y-m-d H:i:s');
    
    // Возвращаем JSON ответ
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'message' => 'Файл сохранен']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MTOS Editor - <?php echo htmlspecialchars($fileName); ?></title>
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
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .editor-header {
            background: #2d2d30;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #3e3e42;
            flex-shrink: 0;
        }
        
        .editor-header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .editor-title {
            color: #cccccc;
            font-weight: bold;
            font-size: 16px;
        }
        
        .editor-path {
            color: #858585;
            font-size: 12px;
        }
        
        .editor-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
            font-family: inherit;
            transition: background 0.2s;
        }
        
        .btn-primary {
            background: #0e639c;
            color: white;
        }
        
        .btn-primary:hover {
            background: #1177bb;
        }
        
        .btn-secondary {
            background: #3e3e42;
            color: #cccccc;
        }
        
        .btn-secondary:hover {
            background: #4e4e52;
        }
        
        .editor-body {
            flex: 1;
            display: flex;
            overflow: hidden;
        }
        
        .editor-textarea {
            flex: 1;
            background: #1e1e1e;
            color: #d4d4d4;
            border: none;
            padding: 20px;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.6;
            resize: none;
            outline: none;
            white-space: pre;
            overflow-wrap: normal;
            overflow-x: auto;
            tab-size: 4;
        }
        
        .editor-status {
            background: #2d2d30;
            padding: 8px 20px;
            border-top: 1px solid #3e3e42;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #858585;
            flex-shrink: 0;
        }
        
        .status-left {
            display: flex;
            gap: 20px;
        }
        
        .status-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .save-indicator {
            color: #4ec9b0;
        }
        
        .save-indicator.saved {
            color: #4ec9b0;
        }
        
        .save-indicator.unsaved {
            color: #f48771;
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #0e639c;
            color: white;
            padding: 15px 20px;
            border-radius: 5px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            z-index: 1000;
            display: none;
        }
        
        .notification.show {
            display: block;
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <div class="editor-header">
        <div class="editor-header-left">
            <div class="editor-title"><?php echo htmlspecialchars($fileName); ?></div>
            <div class="editor-path"><?php echo htmlspecialchars($path); ?></div>
        </div>
        <div class="editor-actions">
            <button class="btn btn-primary" onclick="saveFile()">Сохранить (Ctrl+S)</button>
            <button class="btn btn-secondary" onclick="closeEditor()">Закрыть</button>
        </div>
    </div>
    
    <div class="editor-body">
        <textarea id="editorTextarea" class="editor-textarea" spellcheck="false"><?php echo htmlspecialchars($content); ?></textarea>
    </div>
    
    <div class="editor-status">
        <div class="status-left">
            <div class="status-item">
                <span class="save-indicator saved" id="saveIndicator">●</span>
                <span id="saveStatus">Сохранено</span>
            </div>
            <div class="status-item">
                <span>Строк: <span id="lineCount">0</span></span>
            </div>
            <div class="status-item">
                <span>Символов: <span id="charCount">0</span></span>
            </div>
        </div>
        <div class="status-right">
            <span>MTOS Editor v1.0</span>
        </div>
    </div>
    
    <div class="notification" id="notification"></div>
    
    <script>
        const textarea = document.getElementById('editorTextarea');
        const saveIndicator = document.getElementById('saveIndicator');
        const saveStatus = document.getElementById('saveStatus');
        const lineCount = document.getElementById('lineCount');
        const charCount = document.getElementById('charCount');
        const notification = document.getElementById('notification');
        let isModified = false;
        let originalContent = textarea.value;
        
        // Обновление статистики
        function updateStats() {
            const content = textarea.value;
            const lines = content.split('\n').length;
            const chars = content.length;
            
            lineCount.textContent = lines;
            charCount.textContent = chars;
            
            // Проверка изменений
            if (content !== originalContent) {
                if (!isModified) {
                    isModified = true;
                    saveIndicator.classList.remove('saved');
                    saveIndicator.classList.add('unsaved');
                    saveStatus.textContent = 'Не сохранено';
                }
            } else {
                if (isModified) {
                    isModified = false;
                    saveIndicator.classList.remove('unsaved');
                    saveIndicator.classList.add('saved');
                    saveStatus.textContent = 'Сохранено';
                }
            }
        }
        
        // Сохранение файла
        function saveFile() {
            const content = textarea.value;
            const formData = new FormData();
            formData.append('save', '1');
            formData.append('content', content);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    originalContent = content;
                    isModified = false;
                    updateStats();
                    showNotification('Файл успешно сохранен', 'success');
                } else {
                    showNotification('Ошибка сохранения: ' + (data.error || 'Неизвестная ошибка'), 'error');
                }
            })
            .catch(error => {
                showNotification('Ошибка: ' + error.message, 'error');
            });
        }
        
        // Закрытие редактора
        function closeEditor() {
            if (isModified) {
                if (confirm('У вас есть несохраненные изменения. Закрыть без сохранения?')) {
                    window.close();
                }
            } else {
                window.close();
            }
        }
        
        // Показ уведомления
        function showNotification(message, type = 'success') {
            notification.textContent = message;
            notification.className = 'notification show';
            if (type === 'error') {
                notification.style.background = '#f48771';
            } else {
                notification.style.background = '#0e639c';
            }
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }
        
        // Горячие клавиши
        textarea.addEventListener('keydown', function(e) {
            // Ctrl+S для сохранения
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveFile();
            }
            
            // Ctrl+Z для отмены (стандартное поведение)
            // Esc для закрытия
            if (e.key === 'Escape') {
                closeEditor();
            }
        });
        
        // Отслеживание изменений
        textarea.addEventListener('input', updateStats);
        
        // Предупреждение при закрытии с несохраненными изменениями
        window.addEventListener('beforeunload', function(e) {
            if (isModified) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        
        // Фокус на textarea при загрузке
        textarea.focus();
        
        // Инициализация статистики
        updateStats();
        
        // Автосохранение каждые 30 секунд (опционально)
        // setInterval(() => {
        //     if (isModified) {
        //         saveFile();
        //     }
        // }, 30000);
    </script>
</body>
</html>
