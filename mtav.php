<?php
/**
 * MTAV - MT Application Viewer
 * Просмотрщик приложений в iframe с указанием разрешения
 */

class MTAV {
    private $fileSystem;
    private $filePath;
    private $resolution;
    private $width;
    private $height;
    
    public function __construct(&$fileSystem, $filePath, $resolution = '800x600') {
        $this->fileSystem = &$fileSystem;
        $this->filePath = $filePath;
        $this->resolution = $resolution;
        
        // Парсим разрешение
        if (preg_match('/(\d+)x(\d+)/', $resolution, $matches)) {
            $this->width = (int)$matches[1];
            $this->height = (int)$matches[2];
        } else {
            $this->width = 800;
            $this->height = 600;
        }
    }
    
    public function run() {
        if (!isset($this->fileSystem[$this->filePath])) {
            echo "mtav: файл не найден\n";
            return;
        }
        
        $content = $this->fileSystem[$this->filePath]['content'];
        
        // Создаем временный файл для просмотра
        $tempFile = sys_get_temp_dir() . '/mtav_' . md5($this->filePath) . '.html';
        file_put_contents($tempFile, $content);
        
        // Генерируем HTML страницу с iframe
        $viewerHtml = $this->generateViewerHtml($tempFile);
        
        // Сохраняем страницу просмотра
        $viewerFile = sys_get_temp_dir() . '/mtav_viewer_' . time() . '.html';
        file_put_contents($viewerFile, $viewerHtml);
        
        // Открываем в браузере
        $this->openInBrowser($viewerFile);
        
        echo "Приложение открыто в браузере.\n";
        echo "Разрешение: {$this->width}x{$this->height}\n";
        echo "Файл просмотра: $viewerFile\n";
        echo "Нажмите Enter для закрытия...\n";
        fgets(STDIN);
        
        // Удаляем временные файлы
        @unlink($tempFile);
        @unlink($viewerFile);
    }
    
    private function generateViewerHtml($appFile) {
        // Для Windows используем правильный формат file:// URL
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $appUrl = 'file:///' . str_replace('\\', '/', str_replace(':', '', $appFile));
        } else {
            $appUrl = 'file://' . $appFile;
        }
        
        return <<<HTML
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MTAV - MT Application Viewer</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
        }
        
        .viewer-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            margin-top: 20px;
        }
        
        .viewer-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .viewer-title {
            font-size: 18px;
            font-weight: bold;
        }
        
        .viewer-info {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .iframe-wrapper {
            position: relative;
            background: #f0f0f0;
            border: 2px solid #ddd;
            border-top: none;
        }
        
        .iframe-wrapper iframe {
            display: block;
            border: none;
            background: white;
        }
        
        .controls {
            margin-top: 20px;
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 8px;
            color: white;
            text-align: center;
        }
        
        .resolution-info {
            font-size: 14px;
            margin-top: 10px;
        }
        
        .btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            margin: 0 5px;
            transition: all 0.3s;
        }
        
        .btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .resolution-selector {
            margin-top: 10px;
        }
        
        .resolution-selector select {
            padding: 5px 10px;
            border-radius: 5px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .resolution-selector option {
            background: #2a5298;
            color: white;
        }
    </style>
</head>
<body>
    <h1 style="color: white; margin-bottom: 10px;">MTAV - MT Application Viewer</h1>
    
    <div class="viewer-container">
        <div class="viewer-header">
            <div class="viewer-title">MTOS Application</div>
            <div class="viewer-info">Разрешение: {$this->width} × {$this->height}</div>
        </div>
        <div class="iframe-wrapper">
            <iframe 
                id="appFrame" 
                src="{$appUrl}" 
                width="{$this->width}" 
                height="{$this->height}"
                style="width: {$this->width}px; height: {$this->height}px;">
            </iframe>
        </div>
    </div>
    
    <div class="controls">
        <div class="resolution-selector">
            <label for="resolution" style="margin-right: 10px;">Изменить разрешение:</label>
            <select id="resolution" onchange="changeResolution(this.value)">
                <option value="{$this->width}x{$this->height}" selected>Текущее ({$this->width}×{$this->height})</option>
                <option value="320x568">iPhone SE (320×568)</option>
                <option value="375x667">iPhone 8 (375×667)</option>
                <option value="414x896">iPhone 11 Pro Max (414×896)</option>
                <option value="768x1024">iPad (768×1024)</option>
                <option value="1024x768">iPad Landscape (1024×768)</option>
                <option value="800x600">Desktop Small (800×600)</option>
                <option value="1024x768">Desktop Medium (1024×768)</option>
                <option value="1920x1080">Full HD (1920×1080)</option>
            </select>
        </div>
        <div class="resolution-info">
            Используйте выпадающий список для изменения разрешения просмотра
        </div>
    </div>
    
    <script>
        function changeResolution(resolution) {
            const [width, height] = resolution.split('x').map(Number);
            const iframe = document.getElementById('appFrame');
            const wrapper = iframe.parentElement;
            
            iframe.width = width;
            iframe.height = height;
            iframe.style.width = width + 'px';
            iframe.style.height = height + 'px';
            
            // Обновляем информацию о разрешении
            document.querySelector('.viewer-info').textContent = 'Разрешение: ' + width + ' × ' + height;
        }
        
        // Обработка ошибок загрузки iframe
        window.addEventListener('load', function() {
            const iframe = document.getElementById('appFrame');
            iframe.addEventListener('load', function() {
                try {
                    // Проверяем доступность содержимого
                    iframe.contentWindow.document;
                } catch (e) {
                    console.warn('Не удалось получить доступ к содержимому iframe (возможна проблема CORS)');
                }
            });
        });
    </script>
</body>
</html>
HTML;
    }
    
    private function openInBrowser($file) {
        $file = str_replace('/', DIRECTORY_SEPARATOR, $file);
        
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            exec("start \"\" \"$file\"");
        } elseif (PHP_OS === 'Darwin') {
            exec("open \"$file\"");
        } else {
            exec("xdg-open \"$file\"");
        }
    }
}
