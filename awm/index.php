<?php
/**
 * AWM - Aslanix Desktop Manager
 * Современный Desktop Environment для MTOS
 */
session_start();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AWM - Aslanix Desktop Manager</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', 'Roboto', 'Arial', sans-serif;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);
            color: #e0e0e0;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
        }
        
        .desktop {
            width: 100%;
            height: calc(100% - 50px);
            position: relative;
            overflow: hidden;
            background: 
                radial-gradient(circle at 20% 50%, rgba(0, 255, 0, 0.03) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(0, 255, 0, 0.03) 0%, transparent 50%),
                #0a0a0a;
        }
        
        .desktop-icons {
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .desktop-icon {
            width: 80px;
            text-align: center;
            cursor: pointer;
            padding: 12px 8px;
            user-select: none;
            border-radius: 8px;
            transition: all 0.2s;
            color: #e0e0e0;
        }
        
        .desktop-icon:hover {
            background: rgba(0, 255, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .desktop-icon.active {
            background: rgba(0, 255, 0, 0.15);
        }
        
        .icon-box {
            width: 64px;
            height: 64px;
            margin: 0 auto 8px;
            background: linear-gradient(135deg, rgba(0, 255, 0, 0.1) 0%, rgba(0, 255, 0, 0.05) 100%);
            border: 1px solid rgba(0, 255, 0, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: #00ff00;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .icon-label {
            font-size: 11px;
            color: #e0e0e0;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
        }
        
        .taskbar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 50px;
            background: rgba(20, 20, 20, 0.95);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(0, 255, 0, 0.2);
            display: flex;
            align-items: center;
            padding: 0 15px;
            z-index: 1000;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.5);
        }
        
        .taskbar-start {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            background: rgba(0, 255, 0, 0.1);
            border: 1px solid rgba(0, 255, 0, 0.2);
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            color: #00ff00;
            font-weight: 500;
        }
        
        .taskbar-start:hover {
            background: rgba(0, 255, 0, 0.15);
        }
        
        .taskbar-items {
            display: flex;
            gap: 8px;
            margin-left: 15px;
            flex: 1;
        }
        
        .taskbar-item {
            padding: 8px 16px;
            cursor: pointer;
            background: rgba(40, 40, 40, 0.6);
            border: 1px solid rgba(60, 60, 60, 0.5);
            border-radius: 6px;
            color: #e0e0e0;
            font-size: 12px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .taskbar-item:hover {
            background: rgba(60, 60, 60, 0.8);
            border-color: rgba(0, 255, 0, 0.3);
        }
        
        .taskbar-item.active {
            background: rgba(0, 255, 0, 0.15);
            border-color: rgba(0, 255, 0, 0.4);
            color: #00ff00;
        }
        
        .taskbar-item-icon {
            width: 16px;
            height: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }
        
        .window {
            position: absolute;
            background: rgba(20, 20, 20, 0.98);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(0, 255, 0, 0.2);
            display: none;
            flex-direction: column;
            min-width: 500px;
            min-height: 350px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .window.active {
            display: flex;
            z-index: 100;
        }
        
        .window-header {
            background: rgba(30, 30, 30, 0.9);
            border-bottom: 1px solid rgba(0, 255, 0, 0.2);
            padding: 10px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: move;
            user-select: none;
        }
        
        .window-title {
            font-size: 13px;
            color: #e0e0e0;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .window-title-icon {
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }
        
        .window-controls {
            display: flex;
            gap: 6px;
        }
        
        .window-control {
            width: 28px;
            height: 28px;
            border: 1px solid rgba(60, 60, 60, 0.5);
            background: rgba(40, 40, 40, 0.6);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: #e0e0e0;
            border-radius: 4px;
            transition: all 0.2s;
        }
        
        .window-control:hover {
            background: rgba(60, 60, 60, 0.8);
            border-color: rgba(0, 255, 0, 0.3);
        }
        
        .window-control.close:hover {
            background: rgba(255, 0, 0, 0.3);
            border-color: rgba(255, 0, 0, 0.5);
        }
        
        .window-body {
            flex: 1;
            padding: 15px;
            overflow: auto;
            background: #0a0a0a;
        }
        
        .terminal-window {
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            font-size: 13px;
        }
        
        .terminal-output {
            color: #e0e0e0;
            white-space: pre-wrap;
            word-wrap: break-word;
            font-family: inherit;
            min-height: 250px;
            line-height: 1.5;
        }
        
        .terminal-input-line {
            display: flex;
            align-items: center;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(0, 255, 0, 0.1);
        }
        
        .terminal-prompt {
            color: #00ff00;
            margin-right: 8px;
            font-family: inherit;
            font-weight: 500;
        }
        
        .terminal-input {
            background: transparent;
            border: none;
            color: #e0e0e0;
            font-family: inherit;
            font-size: inherit;
            outline: none;
            flex: 1;
        }
        
        .file-manager {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .file-toolbar {
            display: flex;
            gap: 8px;
            padding: 10px;
            background: rgba(20, 20, 20, 0.8);
            border-bottom: 1px solid rgba(0, 255, 0, 0.1);
            border-radius: 6px 6px 0 0;
        }
        
        .file-toolbar button {
            padding: 6px 12px;
            background: rgba(40, 40, 40, 0.8);
            border: 1px solid rgba(60, 60, 60, 0.5);
            border-radius: 4px;
            color: #e0e0e0;
            cursor: pointer;
            font-family: inherit;
            font-size: 11px;
            transition: all 0.2s;
        }
        
        .file-toolbar button:hover {
            background: rgba(0, 255, 0, 0.1);
            border-color: rgba(0, 255, 0, 0.3);
        }
        
        .file-path {
            padding: 8px 12px;
            background: rgba(20, 20, 20, 0.6);
            border-bottom: 1px solid rgba(0, 255, 0, 0.1);
            font-size: 11px;
            color: #00ff00;
            font-family: 'Consolas', monospace;
        }
        
        .file-list {
            flex: 1;
            overflow-y: auto;
            padding: 5px;
        }
        
        .file-item {
            padding: 8px 12px;
            cursor: pointer;
            border-radius: 4px;
            display: flex;
            align-items: center;
            font-size: 12px;
            margin-bottom: 2px;
            transition: all 0.2s;
        }
        
        .file-item:hover {
            background: rgba(0, 255, 0, 0.1);
        }
        
        .file-item.dir {
            color: #00ff00;
        }
        
        .file-item.file {
            color: #e0e0e0;
        }
        
        .file-item-icon {
            margin-right: 10px;
            width: 20px;
            text-align: center;
            font-size: 16px;
        }
        
        .system-info {
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            font-size: 11px;
            line-height: 1.6;
            color: #00ff00;
        }
        
        .system-info pre {
            margin: 0;
            font-family: inherit;
            white-space: pre-wrap;
        }
        
        /* Скроллбар */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(20, 20, 20, 0.5);
        }
        
        ::-webkit-scrollbar-thumb {
            background: rgba(0, 255, 0, 0.3);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 255, 0, 0.5);
        }
    </style>
</head>
<body>
    <div class="desktop" id="desktop">
        <div class="desktop-icons">
            <div class="desktop-icon" onclick="openTerminal()" id="iconTerminal">
                <div class="icon-box">&gt;_</div>
                <div class="icon-label">Терминал</div>
            </div>
            
            <div class="desktop-icon" onclick="openFileManager()" id="iconFiles">
                <div class="icon-box">📁</div>
                <div class="icon-label">Файлы</div>
            </div>
            
            <div class="desktop-icon" onclick="openBrowser()" id="iconBrowser">
                <div class="icon-box">🌐</div>
                <div class="icon-label">Браузер</div>
            </div>
            
            <div class="desktop-icon" onclick="openSystemInfo()" id="iconSystem">
                <div class="icon-box">ℹ</div>
                <div class="icon-label">Система</div>
            </div>
            
            <div class="desktop-icon" onclick="openMusicPlayer()" id="iconMusic">
                <div class="icon-box">🎵</div>
                <div class="icon-label">Музыка</div>
            </div>
        </div>
    </div>
    
    <!-- Панель задач -->
    <div class="taskbar" id="taskbar">
        <div class="taskbar-start" onclick="toggleStartMenu()">
            <span>AWM</span>
        </div>
        <div class="taskbar-items" id="taskbarItems">
            <!-- Элементы задач будут добавлены динамически -->
        </div>
    </div>
    
    <!-- Окно браузера -->
    <div class="window" id="browserWindow">
        <div class="window-header" onmousedown="startDrag(event, 'browserWindow')">
            <div class="window-title">
                <span class="window-title-icon">🌐</span>
                <span>AWM Browser</span>
            </div>
            <div class="window-controls">
                <div class="window-control" onclick="minimizeWindow('browserWindow')" title="Свернуть">_</div>
                <div class="window-control close" onclick="closeWindow('browserWindow')" title="Закрыть">×</div>
            </div>
        </div>
        <div class="window-body" style="padding: 0; overflow: hidden;">
            <iframe src="browser.php" style="width: 100%; height: 100%; border: none;"></iframe>
        </div>
    </div>

    <!-- Окно музыкального плеера -->
    <div class="window" id="musicPlayerWindow">
        <div class="window-header" onmousedown="startDrag(event, 'musicPlayerWindow')">
            <div class="window-title">
                <span class="window-title-icon">🎵</span>
                <span>Музыкальный плеер</span>
            </div>
            <div class="window-controls">
                <div class="window-control" onclick="minimizeWindow('musicPlayerWindow')" title="Свернуть">_</div>
                <div class="window-control close" onclick="closeWindow('musicPlayerWindow')" title="Закрыть">×</div>
            </div>
        </div>
        <div class="window-body" style="padding: 0;">
            <iframe src="music_player.php" style="width: 100%; height: 100%; border: none; background: transparent;"></iframe>
        </div>
    </div>
    
    <!-- Окно терминала -->
    <div class="window terminal-window" id="terminalWindow">
        <div class="window-header" onmousedown="startDrag(event, 'terminalWindow')">
            <div class="window-title">
                <span class="window-title-icon">&gt;_</span>
                <span>Терминал MTOS</span>
            </div>
            <div class="window-controls">
                <div class="window-control" onclick="minimizeWindow('terminalWindow')" title="Свернуть">_</div>
                <div class="window-control close" onclick="closeWindow('terminalWindow')" title="Закрыть">×</div>
            </div>
        </div>
        <div class="window-body">
            <div id="terminalOutput" class="terminal-output"></div>
            <div class="terminal-input-line">
                <span class="terminal-prompt" id="terminalPrompt">user@mtos:~$ </span>
                <input type="text" class="terminal-input" id="terminalInput" autocomplete="off">
            </div>
        </div>
    </div>
    
    <!-- Окно файлового менеджера -->
    <div class="window" id="fileManagerWindow">
        <div class="window-header" onmousedown="startDrag(event, 'fileManagerWindow')">
            <div class="window-title">
                <span class="window-title-icon">📁</span>
                <span>Файловый менеджер</span>
            </div>
            <div class="window-controls">
                <div class="window-control" onclick="minimizeWindow('fileManagerWindow')" title="Свернуть">_</div>
                <div class="window-control close" onclick="closeWindow('fileManagerWindow')" title="Закрыть">×</div>
            </div>
        </div>
        <div class="window-body file-manager">
            <div class="file-toolbar">
                <button onclick="fileManagerUp()">↑ Назад</button>
                <button onclick="fileManagerRefresh()">↻ Обновить</button>
                <button onclick="fileManagerHome()">🏠 Домой</button>
            </div>
            <div class="file-path" id="filePath">/home/user</div>
            <div class="file-list" id="fileList"></div>
        </div>
    </div>
    
    <!-- Окно информации о системе -->
    <div class="window" id="systemInfoWindow">
        <div class="window-header" onmousedown="startDrag(event, 'systemInfoWindow')">
            <div class="window-title">
                <span class="window-title-icon">ℹ</span>
                <span>Информация о системе</span>
            </div>
            <div class="window-controls">
                <div class="window-control" onclick="minimizeWindow('systemInfoWindow')" title="Свернуть">_</div>
                <div class="window-control close" onclick="closeWindow('systemInfoWindow')" title="Закрыть">×</div>
            </div>
        </div>
        <div class="window-body system-info">
            <div id="systemInfoContent"></div>
        </div>
    </div>
    
    <script>
        let activeWindows = [];
        let dragData = { active: false, window: null, offsetX: 0, offsetY: 0 };
        let currentPath = '/home/user';
        let windowZIndex = 100;
        
        // Инициализация
        loadFileList();
        updatePrompt();
        loadSystemInfo();
        
        // Обработка ввода в терминале
        document.getElementById('terminalInput').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                executeCommand(this.value);
                this.value = '';
            }
        });
        
        // Функции для работы с окнами
        function openTerminal() {
            const window = document.getElementById('terminalWindow');
            window.classList.add('active');
            window.style.left = '120px';
            window.style.top = '80px';
            window.style.width = '750px';
            window.style.height = '500px';
            window.style.zIndex = ++windowZIndex;
            if (!activeWindows.includes('terminalWindow')) {
                activeWindows.push('terminalWindow');
            }
            updateTaskbar();
            updateDesktopIcons();
            document.getElementById('terminalInput').focus();
        }
        
        function openFileManager() {
            const window = document.getElementById('fileManagerWindow');
            window.classList.add('active');
            window.style.left = '200px';
            window.style.top = '120px';
            window.style.width = '650px';
            window.style.height = '480px';
            window.style.zIndex = ++windowZIndex;
            if (!activeWindows.includes('fileManagerWindow')) {
                activeWindows.push('fileManagerWindow');
            }
            updateTaskbar();
            updateDesktopIcons();
            loadFileList();
        }
        
        function openSystemInfo() {
            const window = document.getElementById('systemInfoWindow');
            window.classList.add('active');
            window.style.left = '280px';
            window.style.top = '160px';
            window.style.width = '600px';
            window.style.height = '450px';
            window.style.zIndex = ++windowZIndex;
            if (!activeWindows.includes('systemInfoWindow')) {
                activeWindows.push('systemInfoWindow');
            }
            updateTaskbar();
            updateDesktopIcons();
            loadSystemInfo();
        }
        
        function openBrowser() {
            const window = document.getElementById('browserWindow');
            window.classList.add('active');
            window.style.left = '50px';
            window.style.top = '50px';
            window.style.width = '900px';
            window.style.height = '600px';
            window.style.zIndex = ++windowZIndex;
            if (!activeWindows.includes('browserWindow')) {
                activeWindows.push('browserWindow');
            }
            updateTaskbar();
            updateDesktopIcons();
        }
        
        function openMusicPlayer() {
            const window = document.getElementById('musicPlayerWindow');
            window.classList.add('active');
            window.style.left = '360px';
            window.style.top = '200px';
            window.style.width = '550px';
            window.style.height = '450px';
            window.style.zIndex = ++windowZIndex;
            if (!activeWindows.includes('musicPlayerWindow')) {
                activeWindows.push('musicPlayerWindow');
            }
            updateTaskbar();
            updateDesktopIcons();
        }
        
        function closeWindow(windowId) {
            const window = document.getElementById(windowId);
            window.classList.remove('active');
            activeWindows = activeWindows.filter(id => id !== windowId);
            updateTaskbar();
            updateDesktopIcons();
        }
        
        function minimizeWindow(windowId) {
            closeWindow(windowId);
        }
        
        function startDrag(e, windowId) {
            dragData.active = true;
            dragData.window = windowId;
            const window = document.getElementById(windowId);
            const rect = window.getBoundingClientRect();
            dragData.offsetX = e.clientX - rect.left;
            dragData.offsetY = e.clientY - rect.top;
            window.style.zIndex = ++windowZIndex;
        }
        
        document.addEventListener('mousemove', function(e) {
            if (dragData.active) {
                const window = document.getElementById(dragData.window);
                window.style.left = (e.clientX - dragData.offsetX) + 'px';
                window.style.top = (e.clientY - dragData.offsetY) + 'px';
            }
        });
        
        document.addEventListener('mouseup', function() {
            dragData.active = false;
        });
        
        function updateTaskbar() {
            const taskbarItems = document.getElementById('taskbarItems');
            taskbarItems.innerHTML = '';
            
            const windows = {
                'terminalWindow': { name: 'Терминал', icon: '&gt;_' },
                'fileManagerWindow': { name: 'Файлы', icon: '📁' },
                'systemInfoWindow': { name: 'Система', icon: 'ℹ' },
                'musicPlayerWindow': { name: 'Музыка', icon: '🎵' }
            };
            
            activeWindows.forEach(windowId => {
                const win = windows[windowId];
                if (win) {
                    const item = document.createElement('div');
                    item.className = 'taskbar-item active';
                    item.innerHTML = `<span class="taskbar-item-icon">${win.icon}</span><span>${win.name}</span>`;
                    item.onclick = () => {
                        const window = document.getElementById(windowId);
                        window.style.zIndex = ++windowZIndex;
                    };
                    taskbarItems.appendChild(item);
                }
            });
        }
        
        function updateDesktopIcons() {
            document.getElementById('iconTerminal').classList.toggle('active', activeWindows.includes('terminalWindow'));
            document.getElementById('iconFiles').classList.toggle('active', activeWindows.includes('fileManagerWindow'));
            document.getElementById('iconSystem').classList.toggle('active', activeWindows.includes('systemInfoWindow'));
            document.getElementById('iconMusic').classList.toggle('active', activeWindows.includes('musicPlayerWindow'));
        }
        
        function toggleStartMenu() {
            // Можно добавить меню пуск в будущем
        }
        
        // Функции для работы с терминалом
        function updatePrompt() {
            fetch('../api.php?action=getPrompt')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('terminalPrompt').textContent = data.promptText || 'user@mtos:~$ ';
                });
        }
        
        function executeCommand(command) {
            if (!command.trim()) return;
            
            const output = document.getElementById('terminalOutput');
            const prompt = document.getElementById('terminalPrompt').textContent;
            output.textContent += prompt + command + '\n';
            
            const formData = new FormData();
            formData.append('command', command);
            
            fetch('../api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.output) {
                        // Удаляем HTML теги для текстового вывода
                        const div = document.createElement('div');
                        div.innerHTML = data.output;
                        const text = div.textContent || div.innerText || data.output;
                        output.textContent += text + '\n';
                    }
                    updatePrompt();
                } else {
                    output.textContent += 'Ошибка: ' + (data.error || 'Неизвестная ошибка') + '\n';
                }
                output.scrollTop = output.scrollHeight;
            })
            .catch(error => {
                output.textContent += 'Ошибка: ' + error.message + '\n';
                output.scrollTop = output.scrollHeight;
            });
        }
        
        // Функции для работы с файлами
        function fileManagerUp() {
            const parts = currentPath.split('/').filter(p => p);
            if (parts.length > 0) {
                parts.pop();
                currentPath = '/' + parts.join('/');
                if (currentPath === '') currentPath = '/';
                loadFileList();
            }
        }
        
        function fileManagerRefresh() {
            loadFileList();
        }
        
        function fileManagerHome() {
            currentPath = '/home/user';
            loadFileList();
        }
        
        function loadFileList() {
            const formData = new FormData();
            formData.append('command', 'cd ' + currentPath);
            
            fetch('../api.php', {
                method: 'POST',
                body: formData
            })
            .then(() => {
                fetch('../api.php?action=listFiles')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const fileList = document.getElementById('fileList');
                            const filePath = document.getElementById('filePath');
                            filePath.textContent = currentPath;
                            fileList.innerHTML = '';
                            
                            // Добавляем родительский каталог
                            if (currentPath !== '/') {
                                const parentItem = document.createElement('div');
                                parentItem.className = 'file-item dir';
                                parentItem.innerHTML = '<span class="file-item-icon">📁</span>..';
                                parentItem.onclick = () => fileManagerUp();
                                fileList.appendChild(parentItem);
                            }
                            
                            data.files.forEach(file => {
                                const item = document.createElement('div');
                                item.className = 'file-item ' + (file.type === 'dir' ? 'dir' : 'file');
                                const icon = file.type === 'dir' ? '📁' : '📄';
                                item.innerHTML = '<span class="file-item-icon">' + icon + '</span>' + file.name;
                                if (file.type === 'dir') {
                                    item.onclick = () => {
                                        if (currentPath === '/') {
                                            currentPath = '/' + file.name;
                                        } else {
                                            currentPath = currentPath + '/' + file.name;
                                        }
                                        loadFileList();
                                    };
                                } else {
                                    item.onclick = () => {
                                        const terminalInput = document.getElementById('terminalInput');
                                        terminalInput.value = 'cat ' + file.path;
                                        executeCommand(terminalInput.value);
                                        terminalInput.value = '';
                                        openTerminal();
                                    };
                                }
                                fileList.appendChild(item);
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Ошибка загрузки файлов:', error);
                    });
            });
        }
        
        // Функции для информации о системе
        function loadSystemInfo() {
            fetch('../api.php', {
                method: 'POST',
                body: (() => {
                    const formData = new FormData();
                    formData.append('command', 'info');
                    return formData;
                })()
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.output) {
                    const content = document.getElementById('systemInfoContent');
                    content.innerHTML = '<pre>' + data.output.replace(/<[^>]*>/g, '') + '</pre>';
                }
            })
            .catch(error => {
                console.error('Ошибка загрузки информации о системе:', error);
            });
        }
    </script>
</body>
</html>
