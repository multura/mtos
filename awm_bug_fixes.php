<?php
/**
 * AWM Bug Fixes & Improvements
 * Исправления и улучшения для AWM Desktop Manager
 */

/**
 * Известные баги и их решения
 */
class AWMBugFixes {
    /**
     * БАГ #1: Окна застревают когда перемещаются за границы экрана
     * РЕШЕНИЕ: Добавляем границы для позиционирования
     */
    public static function fixWindowBoundaries($x, $y, $width, $height) {
        $screenWidth = 1920;
        $screenHeight = 1080;
        
        // Минимум 0, максимум ширина экрана
        $x = max(0, min($x, $screenWidth - $width));
        $y = max(0, min($y, $screenHeight - $height));
        
        return [
            'left' => $x,
            'top' => $y,
            'width' => $width,
            'height' => $height
        ];
    }
    
    /**
     * БАГ #2: Z-index конфликты между окнами
     * РЕШЕНИЕ: Правильное управление z-index слоями
     */
    public static function fixZIndexManagement() {
        return <<<JAVASCRIPT
        <script>
        // Исправление Z-index проблем
        let windowZIndexBase = 100;
        let maxZIndex = windowZIndexBase;
        
        function bringToFront(windowElement) {
            windowElement.style.zIndex = ++maxZIndex;
        }
        
        function registerWindowElement(id) {
            const element = document.getElementById(id);
            if (element) {
                element.addEventListener('mousedown', function() {
                    bringToFront(element);
                });
            }
        }
        
        // Регистрируем все окна при загрузке
        document.addEventListener('DOMContentLoaded', function() {
            ['browserWindow', 'terminalWindow', 'musicPlayerWindow', 
             'fileManagerWindow', 'systemInfoWindow'].forEach(id => {
                registerWindowElement(id);
            });
        });
        </script>
        JAVASCRIPT;
    }
    
    /**
     * БАГ #3: Drag & drop окон работает неправильно
     * РЕШЕНИЕ: Улучшенная функция перемещения окна
     */
    public static function fixWindowDragging() {
        return <<<JAVASCRIPT
        <script>
        class WindowDragger {
            constructor() {
                this.draggedWindow = null;
                this.offset = { x: 0, y: 0 };
            }
            
            startDrag(event, windowElement) {
                if (event.button !== 0) return; // Только левая кнопка мыши
                
                this.draggedWindow = windowElement;
                const rect = windowElement.getBoundingClientRect();
                
                this.offset.x = event.clientX - rect.left;
                this.offset.y = event.clientY - rect.top;
                
                windowElement.style.cursor = 'move';
                document.addEventListener('mousemove', this.onDrag.bind(this));
                document.addEventListener('mouseup', this.endDrag.bind(this));
            }
            
            onDrag(event) {
                if (!this.draggedWindow) return;
                
                let x = event.clientX - this.offset.x;
                let y = event.clientY - this.offset.y;
                
                // Границы экрана
                const maxX = window.innerWidth - this.draggedWindow.offsetWidth;
                const maxY = window.innerHeight - this.draggedWindow.offsetHeight;
                
                x = Math.max(0, Math.min(x, maxX));
                y = Math.max(0, Math.min(y, maxY));
                
                this.draggedWindow.style.left = x + 'px';
                this.draggedWindow.style.top = y + 'px';
            }
            
            endDrag() {
                if (this.draggedWindow) {
                    this.draggedWindow.style.cursor = 'auto';
                }
                this.draggedWindow = null;
                document.removeEventListener('mousemove', this.onDrag);
                document.removeEventListener('mouseup', this.endDrag);
            }
        }
        
        // Инициализируем при загрузке
        document.addEventListener('DOMContentLoaded', function() {
            const dragger = new WindowDragger();
            
            // Находим все заголовки окон
            const windowTitles = document.querySelectorAll('.window-title');
            windowTitles.forEach(title => {
                const windowElement = title.closest('.window, [class*="Window"]');
                if (windowElement) {
                    title.addEventListener('mousedown', function(e) {
                        dragger.startDrag(e, windowElement);
                    });
                }
            });
        });
        </script>
        JAVASCRIPT;
    }
    
    /**
     * БАГ #4: Кнопки минимизации/закрытия не работают
     * РЕШЕНИЕ: Добавляем обработчики событий
     */
    public static function fixWindowButtons() {
        return <<<JAVASCRIPT
        <script>
        class WindowController {
            minimizeWindow(windowId) {
                const window = document.getElementById(windowId);
                if (!window) return;
                
                window.style.display = 'none';
                // Добавляем в taskbar или создаем уведомление
                this.updateTaskbar(windowId, 'minimized');
            }
            
            maximizeWindow(windowId) {
                const window = document.getElementById(windowId);
                if (!window) return;
                
                if (window.dataset.maximized === 'true') {
                    // Восстанавливаем
                    window.style.width = window.dataset.originalWidth;
                    window.style.height = window.dataset.originalHeight;
                    window.style.left = window.dataset.originalLeft;
                    window.style.top = window.dataset.originalTop;
                    window.dataset.maximized = 'false';
                } else {
                    // Сохраняем оригинальные значения
                    window.dataset.originalWidth = window.style.width;
                    window.dataset.originalHeight = window.style.height;
                    window.dataset.originalLeft = window.style.left;
                    window.dataset.originalTop = window.style.top;
                    
                    // Максимизируем
                    window.style.width = '100%';
                    window.style.height = '100%';
                    window.style.left = '0';
                    window.style.top = '0';
                    window.dataset.maximized = 'true';
                }
            }
            
            closeWindow(windowId) {
                const window = document.getElementById(windowId);
                if (!window) return;
                
                // Плавное скрытие
                window.style.transition = 'opacity 0.3s';
                window.style.opacity = '0';
                
                setTimeout(() => {
                    window.style.display = 'none';
                    window.style.opacity = '1';
                    window.style.transition = 'none';
                }, 300);
                
                // Обновляем taskbar
                this.updateTaskbar(windowId, 'closed');
            }
            
            updateTaskbar(windowId, status) {
                // Обновляем иконку в taskbar
                const taskbarIcon = document.querySelector(`[data-window-id="${windowId}"]`);
                if (taskbarIcon) {
                    taskbarIcon.classList.toggle('minimized', status === 'minimized');
                    taskbarIcon.classList.toggle('closed', status === 'closed');
                }
            }
            
            restoreWindow(windowId) {
                const window = document.getElementById(windowId);
                if (!window) return;
                
                window.style.display = 'block';
                window.style.opacity = '1';
                this.updateTaskbar(windowId, 'open');
            }
        }
        
        // Глобальная переменная контроллера
        window.AWMWindowController = new WindowController();
        
        // Инициализируем кнопки
        document.addEventListener('DOMContentLoaded', function() {
            // Кнопки минимизации
            document.querySelectorAll('[data-action="minimize"]').forEach(btn => {
                btn.addEventListener('click', function() {
                    const windowId = this.closest('.window, [class*="Window"]')?.id;
                    if (windowId) window.AWMWindowController.minimizeWindow(windowId);
                });
            });
            
            // Кнопки максимизации
            document.querySelectorAll('[data-action="maximize"]').forEach(btn => {
                btn.addEventListener('click', function() {
                    const windowId = this.closest('.window, [class*="Window"]')?.id;
                    if (windowId) window.AWMWindowController.maximizeWindow(windowId);
                });
            });
            
            // Кнопки закрытия
            document.querySelectorAll('[data-action="close"]').forEach(btn => {
                btn.addEventListener('click', function() {
                    const windowId = this.closest('.window, [class*="Window"]')?.id;
                    if (windowId) window.AWMWindowController.closeWindow(windowId);
                });
            });
        });
        </script>
        JAVASCRIPT;
    }
    
    /**
     * БАГ #5: iframe контент не загружается в некоторых окнах
     * РЕШЕНИЕ: Улучшенная загрузка iframe с обработкой ошибок
     */
    public static function fixIframeLoading() {
        return <<<JAVASCRIPT
        <script>
        class IframeLoader {
            loadIframe(iframeId, src) {
                const iframe = document.getElementById(iframeId);
                if (!iframe) return;
                
                // Добавляем индикатор загрузки
                this.showLoadingIndicator(iframeId);
                
                iframe.addEventListener('load', () => {
                    this.hideLoadingIndicator(iframeId);
                }, { once: true });
                
                iframe.addEventListener('error', () => {
                    this.hideLoadingIndicator(iframeId);
                    this.showError(iframeId, 'Ошибка загрузки содержимого');
                }, { once: true });
                
                // Установить таймаут
                setTimeout(() => {
                    if (iframe.src !== src) {
                        iframe.src = src;
                    }
                }, 100);
            }
            
            showLoadingIndicator(iframeId) {
                const container = document.getElementById(iframeId)?.parentElement;
                if (!container) return;
                
                const loader = document.createElement('div');
                loader.className = 'iframe-loader';
                loader.innerHTML = '<div class="spinner"></div>';
                container.appendChild(loader);
            }
            
            hideLoadingIndicator(iframeId) {
                const container = document.getElementById(iframeId)?.parentElement;
                if (!container) return;
                
                const loader = container.querySelector('.iframe-loader');
                if (loader) loader.remove();
            }
            
            showError(iframeId, message) {
                const container = document.getElementById(iframeId)?.parentElement;
                if (!container) return;
                
                const error = document.createElement('div');
                error.className = 'iframe-error';
                error.textContent = message;
                container.appendChild(error);
            }
        }
        
        window.AWMIframeLoader = new IframeLoader();
        </script>
        JAVASCRIPT;
    }
    
    /**
     * БАГ #6: Taskbar не обновляется при открытии/закрытии окон
     * РЕШЕНИЕ: Добавляем наблюдателя за изменениями
     */
    public static function fixTaskbarUpdates() {
        return <<<JAVASCRIPT
        <script>
        class TaskbarObserver {
            constructor() {
                this.observer = new MutationObserver(this.onWindowsChange.bind(this));
                this.observerOptions = {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['style', 'class']
                };
            }
            
            start(targetElement) {
                const container = targetElement || document.body;
                this.observer.observe(container, this.observerOptions);
            }
            
            onWindowsChange(mutations) {
                // Обновляем иконки в taskbar при изменении окон
                this.updateTaskbarIcons();
            }
            
            updateTaskbarIcons() {
                const taskbar = document.querySelector('.taskbar');
                if (!taskbar) return;
                
                // Обновляем видимость каждой иконки
                taskbar.querySelectorAll('[data-window-id]').forEach(icon => {
                    const windowId = icon.getAttribute('data-window-id');
                    const window = document.getElementById(windowId);
                    
                    if (window) {
                        const isVisible = window.style.display !== 'none';
                        icon.classList.toggle('active', isVisible);
                    }
                });
            }
            
            stop() {
                this.observer.disconnect();
            }
        }
        
        // Запускаем наблюдение при загрузке
        document.addEventListener('DOMContentLoaded', function() {
            const observer = new TaskbarObserver();
            observer.start();
        });
        </script>
        JAVASCRIPT;
    }
    
    /**
     * CSS стили для исправления проблем
     */
    public static function getFixedCSS() {
        return <<<CSS
        <style>
        /* Исправление позиционирования окон */
        .window, [class*="Window"] {
            position: fixed;
            box-sizing: border-box;
            min-width: 300px;
            min-height: 200px;
        }
        
        /* Индикатор загрузки iframe */
        .iframe-loader {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1000;
        }
        
        .iframe-loader .spinner {
            border: 4px solid rgba(0, 255, 0, 0.1);
            border-radius: 50%;
            border-top: 4px solid #00ff00;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Сообщение об ошибке iframe */
        .iframe-error {
            color: #ff4444;
            padding: 20px;
            text-align: center;
            font-weight: bold;
        }
        
        /* Улучшенный taskbar */
        .taskbar {
            display: flex;
            gap: 10px;
            padding: 10px;
            background: rgba(20, 20, 20, 0.95);
            border-top: 1px solid rgba(0, 255, 0, 0.2);
        }
        
        .taskbar [data-window-id] {
            cursor: pointer;
            padding: 8px 15px;
            background: rgba(0, 255, 0, 0.1);
            border: 1px solid rgba(0, 255, 0, 0.2);
            border-radius: 4px;
            color: #00ff00;
            transition: all 0.2s;
        }
        
        .taskbar [data-window-id]:hover {
            background: rgba(0, 255, 0, 0.2);
        }
        
        .taskbar [data-window-id].active {
            background: rgba(0, 255, 0, 0.3);
            border-color: rgba(0, 255, 0, 0.4);
        }
        
        .taskbar [data-window-id].minimized::before {
            content: '📦 ';
        }
        
        /* Плавные переходы для окон */
        .window, [class*="Window"] {
            transition: opacity 0.3s ease;
        }
        </style>
        CSS;
    }
}

// Выводим все исправления
if (php_sapi_name() === 'cli') {
    echo "AWM Bug Fixes - Все исправления готовы\n";
    echo "Применяйте их в awm/index.php или используйте через include\n";
} else {
    // Для веб-вывода
    header('Content-Type: text/html; charset=utf-8');
    echo "<pre>";
    echo "=== AWM Bug Fixes ===\n\n";
    echo "1. Window Boundaries Fix\n";
    echo "2. Z-Index Management Fix\n";
    echo "3. Window Dragging Fix\n";
    echo "4. Window Buttons Fix\n";
    echo "5. Iframe Loading Fix\n";
    echo "6. Taskbar Updates Fix\n";
    echo "\nВсе исправления находятся в методах класса AWMBugFixes\n";
    echo "</pre>";
}
?>
