<?php
/**
 * AWM Browser
 * Полноценный встроенный браузер для AWM
 */
session_start();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AWM Browser</title>
    <link rel="stylesheet" href="https://khang-nd.github.io/7.css/7.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            height: 100%;
            overflow: hidden;
            background: #0a0a0a;
            color: #e0e0e0;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        #browser-container {
            display: flex;
            flex-direction: column;
            height: 100%;
            width: 100%;
        }

        .browser-toolbar {
            background: rgba(20, 20, 20, 0.95);
            border-bottom: 1px solid rgba(0, 255, 0, 0.2);
            padding: 10px 15px;
            display: flex;
            gap: 10px;
            align-items: center;
            min-height: 50px;
        }

        .browser-button {
            background: rgba(0, 255, 0, 0.1);
            border: 1px solid rgba(0, 255, 0, 0.2);
            color: #00ff00;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s;
        }

        .browser-button:hover {
            background: rgba(0, 255, 0, 0.2);
            border-color: rgba(0, 255, 0, 0.4);
        }

        .browser-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .address-bar {
            flex: 1;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .address-input {
            flex: 1;
            background: rgba(40, 40, 40, 0.8);
            border: 1px solid rgba(60, 60, 60, 0.5);
            color: #e0e0e0;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 13px;
            font-family: 'Courier New', monospace;
            outline: none;
            transition: all 0.2s;
        }

        .address-input:focus {
            border-color: rgba(0, 255, 0, 0.4);
            background: rgba(50, 50, 50, 0.9);
        }

        .browser-tabs {
            display: flex;
            background: rgba(15, 15, 15, 0.9);
            border-bottom: 1px solid rgba(0, 255, 0, 0.1);
            overflow-x: auto;
            gap: 5px;
            padding: 5px;
        }

        .browser-tab {
            background: rgba(30, 30, 30, 0.8);
            border: 1px solid rgba(0, 255, 0, 0.1);
            color: #999;
            padding: 8px 15px;
            border-radius: 4px 4px 0 0;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s;
            position: relative;
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .browser-tab:hover {
            background: rgba(40, 40, 40, 0.9);
            color: #ccc;
        }

        .browser-tab.active {
            background: rgba(50, 50, 50, 0.95);
            border-color: rgba(0, 255, 0, 0.3);
            color: #00ff00;
        }

        .tab-close {
            font-size: 12px;
            cursor: pointer;
            opacity: 0.7;
            transition: all 0.2s;
        }

        .tab-close:hover {
            opacity: 1;
        }

        .content {
            flex: 1;
            position: relative;
            overflow: hidden;
        }

        .browser-frame {
            width: 100%;
            height: 100%;
            border: none;
            background: #fff;
        }

        .browser-frame.loading {
            opacity: 0.5;
        }

        .loading-indicator {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            display: none;
            z-index: 1000;
        }

        .loading-indicator.show {
            display: block;
        }

        .spinner {
            border: 3px solid rgba(0, 255, 0, 0.2);
            border-top: 3px solid #00ff00;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .status-bar {
            background: rgba(20, 20, 20, 0.95);
            border-top: 1px solid rgba(0, 255, 0, 0.2);
            padding: 5px 15px;
            font-size: 12px;
            color: #888;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 25px;
        }

        .status-left {
            flex: 1;
        }

        .status-right {
            display: flex;
            gap: 20px;
        }

        .ssl-indicator {
            display: flex;
            gap: 5px;
            align-items: center;
        }

        .ssl-indicator.secure {
            color: #00ff00;
        }

        .ssl-indicator.insecure {
            color: #ff6b6b;
        }

        .context-menu {
            display: none;
            position: fixed;
            background: rgba(20, 20, 20, 0.95);
            border: 1px solid rgba(0, 255, 0, 0.2);
            border-radius: 4px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.5);
            z-index: 10000;
            min-width: 180px;
        }

        .context-menu.show {
            display: block;
        }

        .context-menu-item {
            padding: 8px 15px;
            cursor: pointer;
            color: #e0e0e0;
            border-bottom: 1px solid rgba(0, 255, 0, 0.1);
            transition: all 0.2s;
        }

        .context-menu-item:last-child {
            border-bottom: none;
        }

        .context-menu-item:hover {
            background: rgba(0, 255, 0, 0.1);
            color: #00ff00;
        }

        .error-page {
            display: none;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100%;
            color: #e0e0e0;
            text-align: center;
        }

        .error-page.show {
            display: flex;
        }

        .error-code {
            font-size: 48px;
            color: #ff6b6b;
            margin-bottom: 10px;
        }

        .error-message {
            font-size: 20px;
            margin-bottom: 20px;
        }

        .error-details {
            color: #888;
            font-size: 12px;
            max-width: 400px;
        }

        .hotkeys-hint {
            position: fixed;
            bottom: 10px;
            right: 10px;
            background: rgba(20, 20, 20, 0.9);
            border: 1px solid rgba(0, 255, 0, 0.2);
            border-radius: 4px;
            padding: 10px 15px;
            font-size: 11px;
            color: #888;
            z-index: 100;
            display: none;
            max-width: 200px;
        }

        .hotkeys-hint.show {
            display: block;
        }
    </style>
</head>
<body>
    <div id="browser-container">
        <!-- Toolbar -->
        <div class="browser-toolbar">
            <button class="browser-button" id="btn-back" title="Назад (Alt+←)">◀</button>
            <button class="browser-button" id="btn-forward" title="Вперед (Alt+→)">▶</button>
            <button class="browser-button" id="btn-refresh" title="Обновить (F5)">⟳</button>
            <button class="browser-button" id="btn-home" title="Домашняя страница">🏠</button>
            <button class="browser-button" id="btn-dev" title="Инструменты разработчика">⚙</button>
            
            <div class="address-bar">
                <input type="text" class="address-input" id="address-input" placeholder="Введите URL...">
                <button class="browser-button" id="btn-go">GO</button>
            </div>
            
            <button class="browser-button" id="btn-add-tab" title="Новая вкладка">+</button>
            <button class="browser-button" id="btn-hotkeys" title="Справка">?</button>
        </div>

        <!-- Tabs -->
        <div class="browser-tabs" id="tabs-container"></div>

        <!-- Content -->
        <div class="content">
            <div class="loading-indicator" id="loading-indicator">
                <div class="spinner"></div>
                <div>Загрузка...</div>
            </div>
            <div class="error-page" id="error-page">
                <div class="error-code" id="error-code">404</div>
                <div class="error-message" id="error-message">Страница не найдена</div>
                <div class="error-details" id="error-details">Проверьте URL и попробуйте снова</div>
            </div>
            <iframe class="browser-frame" id="main-frame"></iframe>
        </div>

        <!-- Status bar -->
        <div class="status-bar">
            <div class="status-left">
                <span id="status-text">Готово</span>
            </div>
            <div class="status-right">
                <div class="ssl-indicator" id="ssl-indicator">
                    <span>HTTPS</span>
                </div>
                <div id="zoom-level">100%</div>
            </div>
        </div>
    </div>

    <!-- Context menu -->
    <div class="context-menu" id="context-menu">
        <div class="context-menu-item" data-action="back">Назад</div>
        <div class="context-menu-item" data-action="forward">Вперед</div>
        <div class="context-menu-item" data-action="reload">Обновить</div>
        <div class="context-menu-item" data-action="copy-url">Скопировать URL</div>
    </div>

    <!-- Hotkeys hint -->
    <div class="hotkeys-hint" id="hotkeys-hint">
        <strong>Горячие клавиши:</strong>
        <div>F5 - Обновить</div>
        <div>Ctrl+T - Новая вкладка</div>
        <div>Ctrl+W - Закрыть вкладку</div>
        <div>Ctrl+L - Адресная строка</div>
        <div>Alt+← / → - Назад/Вперед</div>
        <div>Ctrl+Plus - Увеличить</div>
        <div>Ctrl+Minus - Уменьшить</div>
    </div>

    <script>
        class AWMBrowser {
            constructor() {
                this.tabs = [];
                this.activeTab = 0;
                this.zoomLevel = 100;
                
                // Создаем первую вкладку
                this.addTab();
                
                this.initEventListeners();
            }
            
            initEventListeners() {
                // Buttons
                document.getElementById('btn-back').addEventListener('click', () => this.goBack());
                document.getElementById('btn-forward').addEventListener('click', () => this.goForward());
                document.getElementById('btn-refresh').addEventListener('click', () => this.refresh());
                document.getElementById('btn-home').addEventListener('click', () => this.goHome());
                document.getElementById('btn-add-tab').addEventListener('click', () => this.addTab());
                document.getElementById('btn-go').addEventListener('click', () => this.navigate());
                document.getElementById('btn-dev').addEventListener('click', () => this.toggleDevTools());
                document.getElementById('btn-hotkeys').addEventListener('click', () => this.toggleHotkeys());
                
                // Address bar
                const addressInput = document.getElementById('address-input');
                addressInput.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') {
                        this.navigate();
                    }
                });
                
                addressInput.addEventListener('focus', () => {
                    addressInput.select();
                });
                
                // Keyboard shortcuts
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'F5') {
                        e.preventDefault();
                        this.refresh();
                    }
                    
                    if (e.ctrlKey || e.metaKey) {
                        if (e.key === 't') {
                            e.preventDefault();
                            this.addTab();
                        }
                        if (e.key === 'w') {
                            e.preventDefault();
                            this.closeTab(this.activeTab);
                        }
                        if (e.key === 'l') {
                            e.preventDefault();
                            document.getElementById('address-input').focus();
                        }
                        if (e.key === '+' || e.key === '=') {
                            e.preventDefault();
                            this.zoomIn();
                        }
                        if (e.key === '-') {
                            e.preventDefault();
                            this.zoomOut();
                        }
                    }
                    
                    if (e.altKey) {
                        if (e.key === 'ArrowLeft') {
                            e.preventDefault();
                            this.goBack();
                        }
                        if (e.key === 'ArrowRight') {
                            e.preventDefault();
                            this.goForward();
                        }
                    }
                });
                
                // Context menu
                document.addEventListener('contextmenu', (e) => {
                    e.preventDefault();
                    this.showContextMenu(e.clientX, e.clientY);
                });
                
                document.addEventListener('click', () => {
                    document.getElementById('context-menu').classList.remove('show');
                });
            }
            
            addTab() {
                const tab = {
                    id: Date.now(),
                    title: 'Новая вкладка',
                    url: 'about:blank',
                    history: [],
                    historyIndex: -1
                };
                
                this.tabs.push(tab);
                this.activeTab = this.tabs.length - 1;
                this.renderTabs();
                this.loadURL('about:blank');
            }
            
            closeTab(index) {
                if (this.tabs.length === 1) return;
                
                this.tabs.splice(index, 1);
                
                if (this.activeTab >= this.tabs.length) {
                    this.activeTab = this.tabs.length - 1;
                }
                
                this.renderTabs();
                this.updateContent();
            }
            
            renderTabs() {
                const container = document.getElementById('tabs-container');
                container.innerHTML = '';
                
                this.tabs.forEach((tab, index) => {
                    const tabEl = document.createElement('div');
                    tabEl.className = `browser-tab ${index === this.activeTab ? 'active' : ''}`;
                    
                    const title = document.createElement('span');
                    title.textContent = tab.title || 'Новая вкладка';
                    
                    const closeBtn = document.createElement('span');
                    closeBtn.className = 'tab-close';
                    closeBtn.textContent = '×';
                    closeBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        this.closeTab(index);
                    });
                    
                    tabEl.appendChild(title);
                    tabEl.appendChild(closeBtn);
                    
                    tabEl.addEventListener('click', () => {
                        this.activeTab = index;
                        this.renderTabs();
                        this.updateContent();
                    });
                    
                    container.appendChild(tabEl);
                });
            }
            
            updateContent() {
                if (this.tabs.length === 0) return;
                
                const tab = this.tabs[this.activeTab];
                document.getElementById('address-input').value = tab.url;
            }
            
            navigate() {
                let url = document.getElementById('address-input').value.trim();
                
                if (!url) return;
                
                if (!url.startsWith('http://') && !url.startsWith('https://') && !url.startsWith('about:')) {
                    if (url === 'localhost' || url.includes('localhost')) {
                        url = 'http://' + url;
                    } else {
                        url = 'https://' + url;
                    }
                }
                
                this.loadURL(url);
            }
            
            loadURL(url) {
                const tab = this.tabs[this.activeTab];
                
                // Add to history
                if (tab.historyIndex < tab.history.length - 1) {
                    tab.history = tab.history.slice(0, tab.historyIndex + 1);
                }
                tab.history.push(url);
                tab.historyIndex = tab.history.length - 1;
                
                tab.url = url;
                this.updateContent();
                this.updateFrame();
                this.updateTitle();
                this.updateButtons();
            }
            
            updateFrame() {
                const frame = document.getElementById('main-frame');
                const tab = this.tabs[this.activeTab];
                
                if (tab.url === 'about:blank') {
                    frame.style.display = 'none';
                    this.showStartPage();
                } else {
                    frame.style.display = 'block';
                    frame.src = tab.url;
                }
            }
            
            showStartPage() {
                const frame = document.getElementById('main-frame');
                const html = `
                    <html>
                    <head>
                        <style>
                            body { background: #0a0a0a; color: #e0e0e0; font-family: Arial; padding: 40px; }
                            h1 { color: #00ff00; }
                            .shortcuts { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; }
                            .shortcut { background: rgba(0, 255, 0, 0.1); padding: 15px; border-radius: 4px; cursor: pointer; }
                            .shortcut:hover { background: rgba(0, 255, 0, 0.2); }
                        </style>
                    </head>
                    <body>
                        <h1>🌐 AWM Browser</h1>
                        <p>Добро пожаловать в встроенный браузер AWM!</p>
                        <div class="shortcuts">
                            <div class="shortcut" onclick="window.top.location='https://google.com'">Google</div>
                            <div class="shortcut" onclick="window.top.location='https://github.com'">GitHub</div>
                            <div class="shortcut" onclick="window.top.location='https://stackoverflow.com'">StackOverflow</div>
                            <div class="shortcut" onclick="window.top.location='https://wikipedia.org'">Wikipedia</div>
                        </div>
                    </body>
                    </html>
                `;
                
                frame.srcdoc = html;
            }
            
            goBack() {
                const tab = this.tabs[this.activeTab];
                if (tab.historyIndex > 0) {
                    tab.historyIndex--;
                    this.updateContent();
                    this.updateFrame();
                    this.updateButtons();
                }
            }
            
            goForward() {
                const tab = this.tabs[this.activeTab];
                if (tab.historyIndex < tab.history.length - 1) {
                    tab.historyIndex++;
                    this.updateContent();
                    this.updateFrame();
                    this.updateButtons();
                }
            }
            
            refresh() {
                const frame = document.getElementById('main-frame');
                frame.src = frame.src;
                document.getElementById('status-text').textContent = 'Загрузка...';
                
                setTimeout(() => {
                    document.getElementById('status-text').textContent = 'Готово';
                }, 2000);
            }
            
            goHome() {
                this.loadURL('about:blank');
            }
            
            updateTitle() {
                const tab = this.tabs[this.activeTab];
                const title = new URL(tab.url, 'http://localhost').hostname || 'Новая вкладка';
                tab.title = title;
                this.renderTabs();
            }
            
            updateButtons() {
                const tab = this.tabs[this.activeTab];
                document.getElementById('btn-back').disabled = tab.historyIndex <= 0;
                document.getElementById('btn-forward').disabled = tab.historyIndex >= tab.history.length - 1;
            }
            
            toggleDevTools() {
                alert('Инструменты разработчика откроют в консоли браузера (F12)');
                window.open('', '_blank').document.write('DevTools - используйте F12 в браузере');
            }
            
            toggleHotkeys() {
                document.getElementById('hotkeys-hint').classList.toggle('show');
            }
            
            zoomIn() {
                this.zoomLevel += 10;
                this.applyZoom();
            }
            
            zoomOut() {
                if (this.zoomLevel > 50) {
                    this.zoomLevel -= 10;
                    this.applyZoom();
                }
            }
            
            applyZoom() {
                document.getElementById('zoom-level').textContent = this.zoomLevel + '%';
                document.getElementById('main-frame').style.transform = `scale(${this.zoomLevel / 100})`;
                document.getElementById('main-frame').style.transformOrigin = '0 0';
            }
            
            showContextMenu(x, y) {
                const menu = document.getElementById('context-menu');
                menu.style.left = x + 'px';
                menu.style.top = y + 'px';
                menu.classList.add('show');
                
                menu.querySelectorAll('.context-menu-item').forEach(item => {
                    item.onclick = () => {
                        const action = item.dataset.action;
                        this.handleContextAction(action);
                        menu.classList.remove('show');
                    };
                });
            }
            
            handleContextAction(action) {
                switch(action) {
                    case 'back':
                        this.goBack();
                        break;
                    case 'forward':
                        this.goForward();
                        break;
                    case 'reload':
                        this.refresh();
                        break;
                    case 'copy-url':
                        const url = this.tabs[this.activeTab].url;
                        navigator.clipboard.writeText(url);
                        document.getElementById('status-text').textContent = 'URL скопирован';
                        setTimeout(() => {
                            document.getElementById('status-text').textContent = 'Готово';
                        }, 1500);
                        break;
                }
            }
        }
        
        // Initialize
        const browser = new AWMBrowser();
        
        // Load default homepage
        setTimeout(() => {
            browser.goHome();
        }, 100);
    </script>
</body>
</html>
