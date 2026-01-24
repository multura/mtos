<?php
/**
 * MTOS Player Enhanced
 * Улучшенная версия плеера с полной поддержкой Python
 */

class MTOSPlayerEnhanced {
    private $pythonScript = 'mtos_player_win.py';
    private $pythonCmd = '';
    private $systemPlayer = null;
    
    public function __construct() {
        $this->detectPythonAndPlayer();
    }
    
    /**
     * Детектирует Python и системный плеей
     */
    private function detectPythonAndPlayer() {
        // Проверяем Python
        if ($this->checkCommand('python3')) {
            $this->pythonCmd = 'python3';
        } elseif ($this->checkCommand('python')) {
            $this->pythonCmd = 'python';
        }
        
        // Проверяем системные плеи
        if ($this->checkCommand('mpv')) {
            $this->systemPlayer = 'mpv';
        } elseif ($this->checkCommand('ffplay')) {
            $this->systemPlayer = 'ffplay';
        } elseif ($this->checkCommand('vlc') || $this->checkCommand('cvlc')) {
            $this->systemPlayer = 'vlc';
        }
    }
    
    /**
     * Проверяет наличие команды
     */
    private function checkCommand($cmd) {
        if (PHP_OS_FAMILY === 'Windows') {
            $result = @shell_exec("where $cmd 2>&1");
        } else {
            $result = @shell_exec("which $cmd 2>&1");
        }
        return !empty($result);
    }
    
    /**
     * Проверяет доступность плеера
     */
    public function isPlayerAvailable() {
        return !empty($this->systemPlayer) || !empty($this->pythonCmd);
    }
    
    /**
     * Проверяет доступность Python плеера
     */
    public function isPythonPlayerAvailable() {
        return !empty($this->pythonCmd) && file_exists($this->pythonScript);
    }
    
    /**
     * Выполняет команду плеера
     */
    public function executeCommand($command, $args = []) {
        if ($this->isPythonPlayerAvailable()) {
            return $this->executePythonCommand($command, $args);
        } elseif (!empty($this->systemPlayer)) {
            return $this->executeSystemCommand($command, $args);
        } else {
            return [
                'success' => false,
                'message' => 'Нет доступных плеев',
                'error' => 'Установите Python или системный плеей (mpv, ffplay, vlc)'
            ];
        }
    }
    
    /**
     * Выполняет Python команду
     */
    private function executePythonCommand($command, $args = []) {
        try {
            $scriptPath = escapeshellarg(realpath($this->pythonScript));
            $cmd = "{$this->pythonCmd} {$scriptPath} {$command}";
            
            foreach ($args as $arg) {
                $cmd .= ' ' . escapeshellarg($arg);
            }
            
            // Выполняем команду
            $output = shell_exec($cmd . ' 2>&1');
            
            if ($output) {
                // Пытаемся распарсить JSON
                $result = json_decode($output, true);
                if (is_array($result)) {
                    return $result;
                }
            }
            
            return [
                'success' => false,
                'message' => 'Ошибка выполнения команды',
                'output' => $output
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Исключение: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Выполняет системную команду (фиксированный набор)
     */
    private function executeSystemCommand($command, $args = []) {
        // Для системного плеера используем простые команды
        switch ($command) {
            case 'info':
                return [
                    'success' => true,
                    'message' => 'Информация о плеере',
                    'player' => $this->systemPlayer,
                    'python_available' => $this->isPythonPlayerAvailable()
                ];
            
            case 'status':
                return [
                    'success' => true,
                    'message' => 'Системный плеей работает',
                    'player' => $this->systemPlayer
                ];
            
            default:
                return [
                    'success' => false,
                    'message' => 'Системный плеей не поддерживает эту команду',
                    'tip' => 'Установите Python 3 для полной функциональности'
                ];
        }
    }
    
    /**
     * Воспроизводит URL
     */
    public function play($url) {
        return $this->executeCommand('play', [$url]);
    }
    
    /**
     * Пауза
     */
    public function pause() {
        return $this->executeCommand('pause');
    }
    
    /**
     * Возобновление
     */
    public function resume() {
        return $this->executeCommand('resume');
    }
    
    /**
     * Остановка
     */
    public function stop() {
        return $this->executeCommand('stop');
    }
    
    /**
     * Установка громкости
     */
    public function setVolume($volume) {
        return $this->executeCommand('volume', [$volume]);
    }
    
    /**
     * Добавление в плейлист
     */
    public function addToPlaylist($url) {
        return $this->executeCommand('add', [$url]);
    }
    
    /**
     * Следующий трек
     */
    public function next() {
        return $this->executeCommand('next');
    }
    
    /**
     * Предыдущий трек
     */
    public function prev() {
        return $this->executeCommand('prev');
    }
    
    /**
     * Очистка плейлиста
     */
    public function clearPlaylist() {
        return $this->executeCommand('clear');
    }
    
    /**
     * Получение статуса
     */
    public function getStatus() {
        return $this->executeCommand('status');
    }
    
    /**
     * Получение информации
     */
    public function getInfo() {
        return $this->executeCommand('info');
    }
    
    /**
     * Получает информацию для UI
     */
    public function getUIInfo() {
        return [
            'player_available' => $this->isPlayerAvailable(),
            'python_available' => $this->isPythonPlayerAvailable(),
            'system_player' => $this->systemPlayer,
            'python_cmd' => !empty($this->pythonCmd) ? $this->pythonCmd : null,
            'type' => $this->isPythonPlayerAvailable() ? 'python' : ($this->systemPlayer ? 'system' : 'none')
        ];
    }
}
?>
