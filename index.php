<?php
/**
 * MTOS Web Interface
 * Веб-интерфейс для MTOS CLI
 */
session_start();

// Проверяем, нужно ли показать экран загрузки
$showBoot = !isset($_SESSION['mtos_booted']) && !isset($_GET['skip_boot']);
if ($showBoot) {
    $_SESSION['mtos_booted'] = true;
    header('Location: boot.php');
    exit;
}

// Инициализируем сессию для хранения файловой системы
if (!isset($_SESSION['mtos_filesystem'])) {
    require_once __DIR__ . '/mtos.php';
    $mtos = new MTOS();
    $_SESSION['mtos_filesystem'] = $mtos->getFileSystem();
    $_SESSION['mtos_current_dir'] = '/home/user';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MTOS - MT Operating System</title>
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
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        
        .terminal-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 0;
            overflow: hidden;
        }
        
        .terminal-body {
            flex: 1;
            background: #000000;
            padding: 15px;
            overflow-y: auto;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .terminal-line {
            margin-bottom: 2px;
            word-wrap: break-word;
            white-space: pre-wrap;
        }
        
        .terminal-prompt {
            color: #4ec9b0;
        }
        
        .terminal-output {
            color: #d4d4d4;
        }
        
        .terminal-error {
            color: #f48771;
        }
        
        .terminal-input-line {
            display: flex;
            align-items: center;
            margin-top: 5px;
        }
        
        .terminal-input {
            flex: 1;
            background: transparent;
            border: none;
            color: #d4d4d4;
            font-family: inherit;
            font-size: inherit;
            outline: none;
            caret-color: #4ec9b0;
        }
        
        .terminal-cursor {
            display: inline-block;
            width: 8px;
            height: 16px;
            background: #4ec9b0;
            animation: blink 1s infinite;
        }
        
        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0; }
        }
        
        .iframe-container {
            margin: 10px 0;
            border: none;
            border-radius: 0;
            background: #000000;
            padding: 0;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        }
        
        .iframe-header {
            background: #2d2d30;
            color: #cccccc;
            padding: 5px 10px;
            font-size: 11px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #3e3e42;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        }
        
        .iframe-wrapper {
            background: #000000;
            border: none;
            border-radius: 0;
            overflow: hidden;
            box-shadow: none;
            position: relative;
        }
        
        .iframe-wrapper iframe {
            display: block;
            border: none;
            width: 100%;
            background: #000000;
        }
        
        
        .close-iframe {
            background: #3e3e42;
            border: none;
            color: #cccccc;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 11px;
        }
        
        .close-iframe:hover {
            background: #4e4e52;
        }
        
        /* Стили для вывода ls */
        .ls-output {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .ls-item {
            padding: 2px 5px;
        }
        
        .ls-dir {
            color: #4ec9b0;
        }
        
        .ls-file {
            color: #d4d4d4;
        }
        
        /* Стили для grep */
        mark {
            background: #ffff00;
            color: #000000;
            padding: 2px 4px;
            border-radius: 2px;
        }
        
        /* Скроллбар */
        .terminal-body::-webkit-scrollbar {
            width: 10px;
        }
        
        .terminal-body::-webkit-scrollbar-track {
            background: #1e1e1e;
        }
        
        .terminal-body::-webkit-scrollbar-thumb {
            background: #3e3e42;
            border-radius: 5px;
        }
        
        .terminal-body::-webkit-scrollbar-thumb:hover {
            background: #4e4e52;
        }
        
        /* Бегущая строка для ticker */
        .ticker-line {
            overflow: hidden;
            white-space: nowrap;
            color: #00ff00;
            text-shadow: 0 0 10px #00ff00, 0 0 20px #00ff00;
            animation: ticker-scroll 15s linear infinite;
            border: none;
            outline: none;
            background: transparent;
        }
        
        @keyframes ticker-scroll {
            0% {
                transform: translateX(100%);
            }
            100% {
                transform: translateX(-100%);
            }
        }
        
        /* Просмотрщик изображений */
        .image-viewer {
            margin: 10px 0;
            padding: 8px;
            border: none;
            background: #1e1e1e;
            display: inline-block;
        }
        
        .image-viewer-title {
            font-size: 11px;
            color: #cccccc;
            margin-bottom: 4px;
        }
        
        .image-viewer img {
            max-width: 256px;
            max-height: 256px;
            image-rendering: pixelated;
            display: block;
        }
    </style>
</head>
<body>
    <div class="terminal-container">
        <div class="terminal-body" id="terminalBody">
            <div class="terminal-line terminal-output" id="infoMessage">
                <span id="infoText"></span>
            </div>
        </div>
        <div class="terminal-input-line">
            <span class="terminal-prompt" id="prompt">user@mtos:~$ </span>
            <input type="text" class="terminal-input" id="terminalInput" autocomplete="off" autofocus>
        </div>
    </div>
    
    <script>
        const terminalBody = document.getElementById('terminalBody');
        const terminalInput = document.getElementById('terminalInput');
        const prompt = document.getElementById('prompt');
        let commandHistory = [];
        let historyIndex = -1;
        let activeIframes = [];
        
        // Функции для работы с localStorage
        function saveDataToLocalStorage(data) {
            try {
                localStorage.setItem('mtos_data', JSON.stringify(data));
            } catch (e) {
                console.error('Ошибка сохранения в localStorage:', e);
            }
        }
        
        function loadDataFromLocalStorage() {
            try {
                const data = localStorage.getItem('mtos_data');
                if (data) {
                    return JSON.parse(data);
                }
            } catch (e) {
                console.error('Ошибка загрузки из localStorage:', e);
            }
            return null;
        }
        
        // Загружаем данные из localStorage при загрузке страницы
        function loadDataOnStart() {
            const localData = loadDataFromLocalStorage();
            if (localData) {
                // Отправляем данные на сервер
                fetch('api.php?action=loadData', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(localData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Данные загружены из localStorage');
                    }
                })
                .catch(error => {
                    console.error('Ошибка загрузки данных:', error);
                });
            } else {
                // Если нет данных в localStorage, загружаем с сервера
                fetch('api.php?action=loadData')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.data) {
                            saveDataToLocalStorage(data.data);
                        }
                    })
                    .catch(error => {
                        console.error('Ошибка загрузки данных:', error);
                    });
            }
        }
        
        // Загружаем историю команд из localStorage
        try {
            const savedHistory = localStorage.getItem('mtos_command_history');
            if (savedHistory) {
                commandHistory = JSON.parse(savedHistory);
            }
        } catch (e) {
            console.error('Ошибка загрузки истории:', e);
        }
        
        // Обновляем prompt при загрузке
        updatePrompt();
        
        // Загружаем данные при загрузке страницы
        loadDataOnStart();
        
        // Загружаем информацию из info.json
        loadInfo();
        
        terminalInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                executeCommand(terminalInput.value);
                terminalInput.value = '';
                historyIndex = -1;
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (commandHistory.length > 0) {
                    if (historyIndex === -1) {
                        historyIndex = commandHistory.length - 1;
                    } else if (historyIndex > 0) {
                        historyIndex--;
                    }
                    terminalInput.value = commandHistory[historyIndex] || '';
                }
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (historyIndex >= 0) {
                    historyIndex++;
                    if (historyIndex >= commandHistory.length) {
                        historyIndex = -1;
                        terminalInput.value = '';
                    } else {
                        terminalInput.value = commandHistory[historyIndex] || '';
                    }
                }
            }
        });
        
        function updatePrompt() {
            fetch('api.php?action=getPrompt')
                .then(response => response.json())
                .then(data => {
                    prompt.innerHTML = data.prompt;
                });
        }
        
        function loadInfo() {
            fetch('api.php?action=getInfo')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.info) {
                        const infoText = document.getElementById('infoText');
                        if (infoText) {
                            infoText.textContent = '[INFO] ' + data.info;
                        }
                    }
                })
                .catch(error => {
                    console.error('Ошибка загрузки информации:', error);
                });
        }
        
        function executeCommand(command) {
            if (!command.trim()) return;
            
            // Добавляем команду в историю
            commandHistory.push(command);
            if (commandHistory.length > 100) {
                commandHistory.shift();
            }
            
            // Сохраняем историю команд в localStorage
            try {
                localStorage.setItem('mtos_command_history', JSON.stringify(commandHistory));
            } catch (e) {
                console.error('Ошибка сохранения истории:', e);
            }
            
            // Показываем команду (используем innerHTML для сохранения форматирования)
            const promptText = prompt.textContent || prompt.innerText || 'user@mtos:~$ ';
            addOutputLine(`<span class="terminal-prompt">${promptText}</span>${escapeHtml(command)}`, 'terminal-line');
            
            // Отправляем команду на сервер
            const formData = new FormData();
            formData.append('command', command);
            
            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                // Проверяем, что ответ действительно JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    return response.text().then(text => {
                        throw new Error('Сервер вернул не JSON. Ответ: ' + text.substring(0, 200));
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Сохраняем данные в localStorage, если они есть
                    if (data.data) {
                        saveDataToLocalStorage(data.data);
                    }
                    
                    if (data.clear) {
                        // Очистка терминала
                        clearTerminal();
                    } else if (data.type === 'iframe') {
                        // Создаем iframe для mtav (локальный контент)
                        createIframe(data.content, data.width, data.height, data.title, false);
                    } else if (data.type === 'iframe_url') {
                        // Создаем iframe для внешнего URL
                        createIframe(data.url, data.width, data.height, data.title, true);
                    } else if (data.type === 'close_iframe') {
                        // Закрываем все iframe
                        closeAllIframes();
                    } else if (data.type === 'inline_editor') {
                        // Открываем встроенный редактор в терминале
                        openInlineEditor(data.file, data.content);
                    } else if (data.type === 'open_editor') {
                        // Открываем отдельный редактор файла
                        window.open(data.url, '_blank', 'width=1200,height=800');
                        addOutputLine('Редактор открыт в новом окне: ' + data.file, 'terminal-output');
                    } else if (data.type === 'open_game') {
                        // Открываем игру в iframe без заголовка
                        let gameUrl = './games/' + data.game + '.html';
                        if (data.text) {
                            gameUrl += '?text=' + encodeURIComponent(data.text);
                        }
                        createIframe(gameUrl, '800', '600', data.game, true, false, data.game);
                        if (data.output) {
                            addOutputLine(data.output, 'terminal-output');
                        }
                    } else if (data.type === 'close_game') {
                        // Закрываем игру
                        if (closeCommandIframe(data.game)) {
                            addOutputLine(data.output || 'Приложение закрыто.', 'terminal-output');
                        } else {
                            addOutputLine('Приложение не запущено.', 'terminal-error');
                        }
                    } else if (data.type === 'open_app') {
                        // Открываем приложение (cowsay, fortune, banner) в iframe без заголовка
                        createIframe(data.content, '800', '600', data.app, false, false, data.app);
                        if (data.output) {
                            addOutputLine(data.output, 'terminal-output');
                        }
                    } else if (data.type === 'close_app') {
                        // Закрываем приложение
                        if (closeCommandIframe(data.app)) {
                            addOutputLine(data.output || 'Приложение закрыто.', 'terminal-output');
                        } else {
                            addOutputLine('Приложение не запущено.', 'terminal-error');
                        }
                    } else if (data.type === 'redirect') {
                        // Перенаправление на другую страницу
                        if (data.output) {
                            addOutputLine(data.output, 'terminal-output');
                        }
                        setTimeout(() => {
                            window.location.href = data.url;
                        }, 500);
                    } else if (data.type === 'music_player') {
                        // Текстовый музыкальный плеер для CLI
                        if (data.output) {
                            addOutputLine(data.output, 'terminal-output');
                        }
                        // Если есть URL, создаем iframe с графическим плеером
                        if (data.url) {
                            let musicUrl = './awm/music_player.php?url=' + encodeURIComponent(data.url);
                            createIframe(musicUrl, '600', '400', 'Музыкальный плеер', true, false, 'music');
                        }
                    } else {
                        // Обычный вывод
                        if (data.output) {
                            addOutputLine(data.output, data.error ? 'terminal-error' : 'terminal-output');
                        }
                    }
                    updatePrompt();
                } else {
                    addOutputLine(data.error || 'Ошибка выполнения команды', 'terminal-error');
                }
                scrollToBottom();
            })
            .catch(error => {
                addOutputLine('Ошибка: ' + error.message, 'terminal-error');
                console.error('Ошибка API:', error);
                scrollToBottom();
            });
        }
        
        // Храним соответствие команд и iframe ID
        let commandIframes = {};
        
        function createIframe(content, width, height, title, isUrl = false, showHeader = true, commandName = null) {
            const container = document.createElement('div');
            container.className = 'iframe-container';
            container.id = 'iframe-' + Date.now();
            
            const wrapper = document.createElement('div');
            wrapper.className = 'iframe-wrapper';
            wrapper.style.width = '100%';
            wrapper.style.height = height + 'px';
            wrapper.style.maxWidth = width + 'px';
            wrapper.style.margin = '0 auto';
            
            if (showHeader) {
                const header = document.createElement('div');
                header.className = 'iframe-header';
                header.innerHTML = `
                    <span>${title || 'MTOS Application Viewer'}</span>
                    <button class="close-iframe" onclick="closeIframe('${container.id}')">Закрыть</button>
                `;
                container.appendChild(header);
            }
            
            const iframe = document.createElement('iframe');
            iframe.style.width = '100%';
            iframe.style.height = '100%';
            iframe.style.border = 'none';
            iframe.style.background = '#000000';
            
            if (isUrl) {
                iframe.src = content;
            } else {
                iframe.srcdoc = content;
            }
            
            wrapper.appendChild(iframe);
            container.appendChild(wrapper);
            
            terminalBody.appendChild(container);
            activeIframes.push(container.id);
            
            // Сохраняем соответствие команды и iframe
            if (commandName) {
                commandIframes[commandName] = container.id;
            }
            
            scrollToBottom();
        }
        
        function closeCommandIframe(commandName) {
            if (commandIframes[commandName]) {
                closeIframe(commandIframes[commandName]);
                delete commandIframes[commandName];
                return true;
            }
            return false;
        }
        
        function closeIframe(id) {
            const container = document.getElementById(id);
            if (container) {
                container.remove();
                activeIframes = activeIframes.filter(fid => fid !== id);
            }
        }
        
        function closeAllIframes() {
            activeIframes.forEach(id => {
                const container = document.getElementById(id);
                if (container) {
                    container.remove();
                }
            });
            activeIframes = [];
            addOutputLine('Все iframe закрыты.', 'terminal-output');
        }
        
        function openEditor(file, content) {
            // Создаем модальное окно редактора
            const editorModal = document.createElement('div');
            editorModal.className = 'editor-modal';
            editorModal.id = 'editorModal';
            editorModal.innerHTML = `
                <div class="editor-content">
                    <div class="editor-header">
                        <span>Редактор: ${file}</span>
                        <button class="close-editor" onclick="closeEditor()">×</button>
                    </div>
                    <textarea id="editorTextarea" class="editor-textarea">${escapeHtml(content)}</textarea>
                    <div class="editor-footer">
                        <button class="save-editor" onclick="saveEditor('${file}')">Сохранить</button>
                        <button class="close-editor-btn" onclick="closeEditor()">Отмена</button>
                    </div>
                </div>
            `;
            document.body.appendChild(editorModal);
        }
        
        function closeEditor() {
            const editorModal = document.getElementById('editorModal');
            if (editorModal) {
                editorModal.remove();
            }
        }
        
        function saveEditor(file) {
            const textarea = document.getElementById('editorTextarea');
            const content = textarea.value;
            
            const formData = new FormData();
            formData.append('file', file);
            formData.append('content', content);
            
            fetch('api.php?action=saveFile', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addOutputLine('Файл ' + file + ' сохранен.', 'terminal-output');
                    closeEditor();
                    scrollToBottom();
                } else {
                    alert('Ошибка сохранения: ' + (data.error || 'Неизвестная ошибка'));
                }
            })
            .catch(error => {
                alert('Ошибка: ' + error.message);
            });
        }
        
        function addOutputLine(content, className = 'terminal-output') {
            const line = document.createElement('div');
            line.className = 'terminal-line ' + className;
            line.innerHTML = content;
            terminalBody.appendChild(line);
        }
        
        function clearTerminal() {
            // Очищаем весь терминал, включая iframe
            terminalBody.innerHTML = '';
            activeIframes = [];
            
            // Добавляем приветственное сообщение обратно
            const welcome = document.createElement('div');
            welcome.className = 'terminal-line terminal-output';
            welcome.id = 'infoMessage';
            welcome.innerHTML = '<span id="infoText"></span>';
            terminalBody.appendChild(welcome);
            loadInfo();
        }
        
        function scrollToBottom() {
            terminalBody.scrollTop = terminalBody.scrollHeight;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Встроенный редактор
        let inlineEditor = null;
        let editorMode = 'normal'; // normal, insert, command
        let editorContent = [];
        let editorCursor = { x: 0, y: 0 };
        let editorFile = '';
        let editorModified = false;
        
        function openInlineEditor(file, content) {
            editorFile = file;
            editorContent = content.split('\n');
            editorCursor = { x: 0, y: 0 };
            editorMode = 'normal';
            editorModified = false;
            inlineEditor = true;
            
            // Скрываем input
            terminalInput.style.display = 'none';
            document.querySelector('.terminal-input-line').style.display = 'none';
            
            // Создаем редактор
            const editorDiv = document.createElement('div');
            editorDiv.id = 'inlineEditor';
            editorDiv.className = 'inline-editor';
            editorDiv.innerHTML = `
                <div class="editor-status-bar">
                    <span>Редактор: ${escapeHtml(file)}</span>
                    <span id="editorMode">NORMAL</span>
                    <span id="editorStatus">[Новый файл]</span>
                </div>
                <div class="editor-content" id="editorContent"></div>
                <div class="editor-command-line" id="editorCommandLine" style="display: none;">
                    <span>:</span><input type="text" id="editorCommand" class="editor-command-input">
                </div>
            `;
            terminalBody.appendChild(editorDiv);
            
            renderEditor();
            focusEditor();
        }
        
        function renderEditor() {
            const editorContentDiv = document.getElementById('editorContent');
            if (!editorContentDiv) return;
            
            let html = '';
            const maxLines = Math.min(editorContent.length, 20);
            const startLine = Math.max(0, editorCursor.y - 10);
            
            for (let i = startLine; i < startLine + maxLines && i < editorContent.length; i++) {
                const line = editorContent[i] || '';
                const lineNum = (i + 1).toString().padStart(4, ' ');
                const isCurrentLine = i === editorCursor.y;
                
                if (isCurrentLine) {
                    const before = escapeHtml(line.substring(0, editorCursor.x));
                    const at = editorCursor.x < line.length ? escapeHtml(line[editorCursor.x]) : ' ';
                    const after = escapeHtml(line.substring(editorCursor.x + 1));
                    html += `<div class="editor-line current-line">
                        <span class="line-number">${lineNum}</span>
                        <span class="line-content">${before}<span class="cursor">${at}</span>${after}</span>
                    </div>`;
                } else {
                    html += `<div class="editor-line">
                        <span class="line-number">${lineNum}</span>
                        <span class="line-content">${escapeHtml(line)}</span>
                    </div>`;
                }
            }
            
            editorContentDiv.innerHTML = html;
            updateEditorStatus();
        }
        
        function updateEditorStatus() {
            const statusEl = document.getElementById('editorStatus');
            const modeEl = document.getElementById('editorMode');
            if (statusEl) {
                statusEl.textContent = editorModified ? '[Изменен]' : '[Не изменен]';
            }
            if (modeEl) {
                modeEl.textContent = editorMode.toUpperCase();
            }
        }
        
        function focusEditor() {
            const editorDiv = document.getElementById('inlineEditor');
            if (editorDiv) {
                editorDiv.focus();
            }
        }
        
        function closeInlineEditor() {
            if (inlineEditor && editorModified) {
                if (!confirm('У вас есть несохраненные изменения. Закрыть без сохранения?')) {
                    return;
                }
            }
            
            const editorDiv = document.getElementById('inlineEditor');
            if (editorDiv) {
                editorDiv.remove();
            }
            
            inlineEditor = null;
            terminalInput.style.display = 'block';
            document.querySelector('.terminal-input-line').style.display = 'flex';
            terminalInput.focus();
        }
        
        function saveEditorFile() {
            const content = editorContent.join('\n');
            const formData = new FormData();
            formData.append('file', editorFile);
            formData.append('content', content);
            
            fetch('api.php?action=saveFile', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    editorModified = false;
                    updateEditorStatus();
                    addOutputLine('Файл ' + editorFile + ' сохранен.', 'terminal-output');
                } else {
                    alert('Ошибка сохранения: ' + (data.error || 'Неизвестная ошибка'));
                }
            })
            .catch(error => {
                alert('Ошибка: ' + error.message);
            });
        }
        
        function showSettings(settings) {
            let output = 'Текущие настройки:<br>';
            for (const [key, value] of Object.entries(settings)) {
                output += `  ${key}: ${value}<br>`;
            }
            output += '<br>Используйте: config set [параметр] [значение] для изменения';
            addOutputLine(output, 'terminal-output');
        }
        
        // Обработка клавиш в редакторе
        document.addEventListener('keydown', function(e) {
            if (!inlineEditor) return;
            
            e.preventDefault();
            
            if (editorMode === 'command') {
                const cmdInput = document.getElementById('editorCommand');
                if (e.key === 'Enter') {
                    const cmd = cmdInput.value.trim();
                    if (cmd === 'w' || cmd === 'write') {
                        saveEditorFile();
                    } else if (cmd === 'q' || cmd === 'quit') {
                        closeInlineEditor();
                    } else if (cmd.startsWith('wq')) {
                        saveEditorFile();
                        setTimeout(() => closeInlineEditor(), 100);
                    }
                    document.getElementById('editorCommandLine').style.display = 'none';
                    editorMode = 'normal';
                    updateEditorStatus();
                } else if (e.key === 'Escape') {
                    document.getElementById('editorCommandLine').style.display = 'none';
                    editorMode = 'normal';
                    updateEditorStatus();
                }
                return;
            }
            
            if (e.key === 'Escape') {
                editorMode = 'normal';
                updateEditorStatus();
            } else if (e.key === ':') {
                editorMode = 'command';
                document.getElementById('editorCommandLine').style.display = 'flex';
                document.getElementById('editorCommand').focus();
                updateEditorStatus();
            } else if ((e.ctrlKey || e.metaKey) && e.key === 'o') {
                e.preventDefault();
                saveEditorFile();
            } else if ((e.ctrlKey || e.metaKey) && e.key === 'x') {
                e.preventDefault();
                closeInlineEditor();
            } else if (e.key === 'i' && editorMode === 'normal') {
                editorMode = 'insert';
                updateEditorStatus();
            } else if (editorMode === 'insert') {
                if (e.key === 'ArrowUp') {
                    if (editorCursor.y > 0) {
                        editorCursor.y--;
                        editorCursor.x = Math.min(editorCursor.x, editorContent[editorCursor.y].length);
                    }
                } else if (e.key === 'ArrowDown') {
                    if (editorCursor.y < editorContent.length - 1) {
                        editorCursor.y++;
                        editorCursor.x = Math.min(editorCursor.x, editorContent[editorCursor.y].length);
                    }
                } else if (e.key === 'ArrowLeft') {
                    if (editorCursor.x > 0) {
                        editorCursor.x--;
                    }
                } else if (e.key === 'ArrowRight') {
                    if (editorCursor.x < editorContent[editorCursor.y].length) {
                        editorCursor.x++;
                    }
                } else if (e.key === 'Backspace') {
                    if (editorCursor.x > 0) {
                        const line = editorContent[editorCursor.y];
                        editorContent[editorCursor.y] = line.substring(0, editorCursor.x - 1) + line.substring(editorCursor.x);
                        editorCursor.x--;
                        editorModified = true;
                    } else if (editorCursor.y > 0) {
                        const prevLine = editorContent[editorCursor.y - 1];
                        const currentLine = editorContent[editorCursor.y];
                        editorContent[editorCursor.y - 1] = prevLine + currentLine;
                        editorContent.splice(editorCursor.y, 1);
                        editorCursor.y--;
                        editorCursor.x = prevLine.length;
                        editorModified = true;
                    }
                } else if (e.key === 'Enter') {
                    const line = editorContent[editorCursor.y];
                    const before = line.substring(0, editorCursor.x);
                    const after = line.substring(editorCursor.x);
                    editorContent[editorCursor.y] = before;
                    editorContent.splice(editorCursor.y + 1, 0, after);
                    editorCursor.y++;
                    editorCursor.x = 0;
                    editorModified = true;
                } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey) {
                    const line = editorContent[editorCursor.y] || '';
                    editorContent[editorCursor.y] = line.substring(0, editorCursor.x) + e.key + line.substring(editorCursor.x);
                    editorCursor.x++;
                    editorModified = true;
                }
                renderEditor();
            } else if (editorMode === 'normal') {
                if (e.key === 'ArrowUp' && editorCursor.y > 0) {
                    editorCursor.y--;
                    editorCursor.x = Math.min(editorCursor.x, editorContent[editorCursor.y].length);
                    renderEditor();
                } else if (e.key === 'ArrowDown' && editorCursor.y < editorContent.length - 1) {
                    editorCursor.y++;
                    editorCursor.x = Math.min(editorCursor.x, editorContent[editorCursor.y].length);
                    renderEditor();
                } else if (e.key === 'ArrowLeft' && editorCursor.x > 0) {
                    editorCursor.x--;
                    renderEditor();
                } else if (e.key === 'ArrowRight' && editorCursor.x < (editorContent[editorCursor.y] || '').length) {
                    editorCursor.x++;
                    renderEditor();
                }
            }
        });
        
        // Автофокус на input
        terminalInput.focus();
        
        // Обработка клика для фокуса
        terminalBody.addEventListener('click', () => {
            if (!inlineEditor) {
                terminalInput.focus();
            }
        });
    </script>
</body>
</html>
