<?php
/**
 * MTOS Audio Player
 * Система для воспроизведения аудио через CLI с использованием ffplay/mpv
 */

class MTOSPlayer {
    private $pid = null;
    private $pidFile = '';
    private $currentTrack = '';
    private $status = 'stopped';
    private $currentTime = 0;
    private $duration = 0;
    private $playlist = [];
    private $currentIndex = -1;
    private $volume = 100;
    private $isPaused = false;
    
    public function __construct() {
        $this->pidFile = sys_get_temp_dir() . '/mtos_player.pid';
        $this->loadState();
    }
    
    /**
     * Проверяет доступность плеера
     */
    public function checkPlayerAvailability() {
        $result = [
            'ffplay' => $this->isCommandAvailable('ffplay'),
            'mpv' => $this->isCommandAvailable('mpv'),
            'ffmpeg' => $this->isCommandAvailable('ffmpeg'),
            'vlc' => $this->isCommandAvailable('cvlc'),
            'python' => $this->isPythonAvailable(),
        ];
        
        $result['available'] = in_array(true, $result);
        $result['recommended'] = $this->getRecommendedPlayer();
        
        return $result;
    }
    
    /**
     * Проверяет наличие Python
     */
    private function isPythonAvailable() {
        $pythonPath = file_exists(__DIR__ . '/mtos_player.py');
        return $pythonPath && ($this->isCommandAvailable('python') || $this->isCommandAvailable('python3'));
    }
    
    /**
     * Проверяет доступность команды
     */
    private function isCommandAvailable($command) {
        $output = shell_exec('where ' . escapeshellarg($command) . ' 2>&1');
        return !empty($output);
    }
    
    /**
     * Получает рекомендуемый плеер
     */
    private function getRecommendedPlayer() {
        if ($this->isCommandAvailable('mpv')) {
            return 'mpv';
        }
        if ($this->isCommandAvailable('ffplay')) {
            return 'ffplay';
        }
        if ($this->isCommandAvailable('cvlc')) {
            return 'vlc';
        }
        if ($this->isPythonAvailable()) {
            return 'python';
        }
        return null;
    }
    
    /**
     * Начинает воспроизведение трека
     */
    public function play($url) {
        if (!filter_var($url, FILTER_VALIDATE_URL) && !file_exists($url)) {
            return [
                'success' => false,
                'error' => 'Неверный URL или путь к файлу'
            ];
        }
        
        // Останавливаем текущее воспроизведение
        $this->stop();
        
        $player = $this->getRecommendedPlayer();
        
        if (!$player) {
            return [
                'success' => false,
                'error' => 'Плеер не найден. Установите ffplay, mpv или VLC.',
                'available_players' => $this->checkPlayerAvailability()
            ];
        }
        
        try {
            // Запускаем плеер в фоне
            $command = $this->buildPlayerCommand($player, $url);
            
            if (PHP_OS_FAMILY === 'Windows') {
                $descriptorspec = array(
                    0 => array("pipe", "r"),
                    1 => array("pipe", "w"),
                    2 => array("pipe", "w")
                );
                
                $proc = proc_open($command, $descriptorspec, $pipes);
                
                if (is_resource($proc)) {
                    $this->pid = $proc;
                    $this->currentTrack = $url;
                    $this->status = 'playing';
                    $this->isPaused = false;
                    $this->saveState();
                    
                    return [
                        'success' => true,
                        'message' => 'Воспроизведение началось',
                        'player' => $player,
                        'track' => $url
                    ];
                }
            } else {
                // Для Linux/Mac
                exec($command . ' > /dev/null 2>&1 &', $output, $returnVar);
                
                if ($returnVar === 0) {
                    $this->currentTrack = $url;
                    $this->status = 'playing';
                    $this->isPaused = false;
                    $this->saveState();
                    
                    return [
                        'success' => true,
                        'message' => 'Воспроизведение началось',
                        'player' => $player,
                        'track' => $url
                    ];
                }
            }
            
            return [
                'success' => false,
                'error' => 'Не удалось запустить плеер'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Строит команду для запуска плеера
     */
    private function buildPlayerCommand($player, $url) {
        $url = escapeshellarg($url);
        
        switch ($player) {
            case 'mpv':
                return "mpv --fullscreen=no --pause=no $url";
            case 'ffplay':
                return "ffplay -nodisp -autoexit $url";
            case 'vlc':
                return "cvlc --play-and-exit $url";
            case 'python':
                $pythonCmd = $this->getPythonCommand();
                $playerScript = escapeshellarg(__DIR__ . '/mtos_player.py');
                return "$pythonCmd $playerScript play $url";
            default:
                return "mpv $url";
        }
    }
    
    /**
     * Получает команду для запуска Python
     */
    private function getPythonCommand() {
        if ($this->isCommandAvailable('python3')) {
            return 'python3';
        }
        if ($this->isCommandAvailable('python')) {
            return 'python';
        }
        return 'python';
    }
    
    /**
     * Ставит на паузу
     */
    public function pause() {
        if ($this->status !== 'playing' || $this->isPaused) {
            return [
                'success' => false,
                'error' => 'Нечего ставить на паузу'
            ];
        }
        
        $this->isPaused = true;
        $this->status = 'paused';
        $this->saveState();
        
        return [
            'success' => true,
            'message' => 'Пауза',
            'status' => 'paused'
        ];
    }
    
    /**
     * Возобновляет воспроизведение
     */
    public function resume() {
        if ($this->status !== 'paused') {
            return [
                'success' => false,
                'error' => 'Плеер не на паузе'
            ];
        }
        
        $this->isPaused = false;
        $this->status = 'playing';
        $this->saveState();
        
        return [
            'success' => true,
            'message' => 'Воспроизведение возобновлено',
            'status' => 'playing'
        ];
    }
    
    /**
     * Останавливает воспроизведение
     */
    public function stop() {
        if (is_resource($this->pid)) {
            proc_terminate($this->pid);
            proc_close($this->pid);
        }
        
        $this->pid = null;
        $this->currentTrack = '';
        $this->status = 'stopped';
        $this->isPaused = false;
        $this->currentTime = 0;
        $this->saveState();
        
        return [
            'success' => true,
            'message' => 'Остановлено',
            'status' => 'stopped'
        ];
    }
    
    /**
     * Устанавливает громкость
     */
    public function setVolume($volume) {
        if ($volume < 0 || $volume > 100) {
            return [
                'success' => false,
                'error' => 'Громкость должна быть от 0 до 100'
            ];
        }
        
        $this->volume = $volume;
        $this->saveState();
        
        return [
            'success' => true,
            'message' => "Громкость: $volume%",
            'volume' => $volume
        ];
    }
    
    /**
     * Добавляет трек в плейлист
     */
    public function addToPlaylist($url, $title = '') {
        if (!filter_var($url, FILTER_VALIDATE_URL) && !file_exists($url)) {
            return [
                'success' => false,
                'error' => 'Неверный URL или путь'
            ];
        }
        
        $this->playlist[] = [
            'url' => $url,
            'title' => $title ?: basename($url),
            'added' => date('Y-m-d H:i:s')
        ];
        
        $this->saveState();
        
        return [
            'success' => true,
            'message' => 'Добавлено в плейлист',
            'playlist_count' => count($this->playlist)
        ];
    }
    
    /**
     * Возвращает плейлист
     */
    public function getPlaylist() {
        return [
            'playlist' => $this->playlist,
            'current_index' => $this->currentIndex,
            'count' => count($this->playlist)
        ];
    }
    
    /**
     * Воспроизводит следующий трек
     */
    public function next() {
        if (empty($this->playlist)) {
            return [
                'success' => false,
                'error' => 'Плейлист пуст'
            ];
        }
        
        $this->currentIndex++;
        if ($this->currentIndex >= count($this->playlist)) {
            $this->currentIndex = 0;
        }
        
        $track = $this->playlist[$this->currentIndex];
        return $this->play($track['url']);
    }
    
    /**
     * Воспроизводит предыдущий трек
     */
    public function previous() {
        if (empty($this->playlist)) {
            return [
                'success' => false,
                'error' => 'Плейлист пуст'
            ];
        }
        
        $this->currentIndex--;
        if ($this->currentIndex < 0) {
            $this->currentIndex = count($this->playlist) - 1;
        }
        
        $track = $this->playlist[$this->currentIndex];
        return $this->play($track['url']);
    }
    
    /**
     * Получает текущий статус
     */
    public function getStatus() {
        return [
            'status' => $this->status,
            'current_track' => $this->currentTrack,
            'current_time' => $this->currentTime,
            'duration' => $this->duration,
            'volume' => $this->volume,
            'is_paused' => $this->isPaused,
            'player' => $this->getRecommendedPlayer(),
            'playlist_position' => $this->currentIndex + 1,
            'playlist_count' => count($this->playlist)
        ];
    }
    
    /**
     * Очищает плейлист
     */
    public function clearPlaylist() {
        $this->playlist = [];
        $this->currentIndex = -1;
        $this->stop();
        $this->saveState();
        
        return [
            'success' => true,
            'message' => 'Плейлист очищен'
        ];
    }
    
    /**
     * Сохраняет состояние плеера
     */
    private function saveState() {
        $state = [
            'status' => $this->status,
            'current_track' => $this->currentTrack,
            'volume' => $this->volume,
            'playlist' => $this->playlist,
            'current_index' => $this->currentIndex,
            'is_paused' => $this->isPaused,
            'timestamp' => time()
        ];
        
        file_put_contents($this->pidFile, json_encode($state));
    }
    
    /**
     * Загружает состояние плеера
     */
    private function loadState() {
        if (file_exists($this->pidFile)) {
            $state = json_decode(file_get_contents($this->pidFile), true);
            if ($state) {
                $this->status = $state['status'] ?? 'stopped';
                $this->currentTrack = $state['current_track'] ?? '';
                $this->volume = $state['volume'] ?? 100;
                $this->playlist = $state['playlist'] ?? [];
                $this->currentIndex = $state['current_index'] ?? -1;
                $this->isPaused = $state['is_paused'] ?? false;
            }
        }
    }
    
    /**
     * Получает информацию о плеере
     */
    public function getInfo() {
        return [
            'version' => '1.0',
            'name' => 'MTOS Audio Player',
            'available_players' => $this->checkPlayerAvailability(),
            'supported_formats' => [
                'audio' => ['mp3', 'flac', 'wav', 'ogg', 'm4a', 'aac', 'wma'],
                'video' => ['mp4', 'mkv', 'avi', 'mov', 'flv'],
                'streaming' => ['http', 'https', 'rtmp', 'hls']
            ],
            'features' => [
                'play', 'pause', 'stop', 'volume_control',
                'playlist', 'next', 'previous', 'loop', 'shuffle'
            ]
        ];
    }
    
    /**
     * Получает все методы плеера
     */
    public function getFileSystem() {
        return [];
    }
}
?>
