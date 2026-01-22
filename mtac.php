<?php
/**
 * MTAC - MT Application Creator
 * Редактор для создания HTML/CSS/JS приложений (аналог nano)
 */

class MTAC {
    private $fileSystem;
    private $filePath;
    private $content;
    private $cursorX = 0;
    private $cursorY = 0;
    private $offsetY = 0;
    private $mode = 'edit'; // edit, command
    private $command = '';
    private $modified = false;
    
    public function __construct(&$fileSystem, $filePath) {
        $this->fileSystem = &$fileSystem;
        $this->filePath = $filePath;
        $this->content = isset($fileSystem[$filePath]['content']) 
            ? explode("\n", $fileSystem[$filePath]['content']) 
            : [''];
    }
    
    public function run() {
        $this->setupTerminal();
        $this->drawScreen();
        
        while (true) {
            $key = $this->readKey();
            
            if ($key === '') {
                usleep(10000); // Небольшая задержка для снижения нагрузки на CPU
                continue;
            }
            
            if ($this->mode === 'command') {
                $this->handleCommandMode($key);
            } else {
                $this->handleEditMode($key);
            }
            
            $this->drawScreen();
        }
    }
    
    private function setupTerminal() {
        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            system('stty -icanon -echo');
        }
    }
    
    private function readKey() {
        // Для Windows используем другой подход
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // В Windows используем stream_select для неблокирующего чтения
            $read = [STDIN];
            $write = null;
            $except = null;
            
            if (stream_select($read, $write, $except, 0, 10000) > 0) {
                $char = fread(STDIN, 1);
                if ($char === false || $char === '') {
                    return '';
                }
                
                // Проверяем специальные клавиши Windows
                if (ord($char) === 224) {
                    $char2 = fread(STDIN, 1);
                    if ($char2 !== false) {
                        switch (ord($char2)) {
                            case 72: return "\033[A"; // Вверх
                            case 80: return "\033[B"; // Вниз
                            case 75: return "\033[D"; // Влево
                            case 77: return "\033[C"; // Вправо
                        }
                    }
                }
                
                return $char;
            }
            return '';
        } else {
            // Unix/Linux
            $handle = fopen("php://stdin", "r");
            stream_set_blocking($handle, false);
            
            $char = fread($handle, 1);
            if ($char === false || $char === '') {
                fclose($handle);
                return '';
            }
            
            // Проверяем специальные клавиши
            if ($char === "\033") {
                $char .= fread($handle, 2);
            }
            
            fclose($handle);
            return $char;
        }
    }
    
    private function handleEditMode($key) {
        $lines = &$this->content;
        $currentLine = &$lines[$this->cursorY + $this->offsetY];
        
        switch ($key) {
            case "\033[A": // Стрелка вверх
                if ($this->cursorY > 0) {
                    $this->cursorY--;
                } elseif ($this->offsetY > 0) {
                    $this->offsetY--;
                }
                $this->cursorX = min($this->cursorX, strlen($currentLine));
                break;
                
            case "\033[B": // Стрелка вниз
                if ($this->cursorY + $this->offsetY < count($lines) - 1) {
                    if ($this->cursorY < $this->getTerminalHeight() - 4) {
                        $this->cursorY++;
                    } else {
                        $this->offsetY++;
                    }
                }
                $this->cursorX = min($this->cursorX, strlen($currentLine));
                break;
                
            case "\033[C": // Стрелка вправо
                if ($this->cursorX < strlen($currentLine)) {
                    $this->cursorX++;
                }
                break;
                
            case "\033[D": // Стрелка влево
                if ($this->cursorX > 0) {
                    $this->cursorX--;
                }
                break;
                
            case "\x08": // Backspace
            case "\x7F": // Delete (в некоторых системах)
                if ($this->cursorX > 0) {
                    $currentLine = substr_replace($currentLine, '', $this->cursorX - 1, 1);
                    $this->cursorX--;
                    $this->modified = true;
                } elseif ($this->cursorY + $this->offsetY > 0) {
                    // Объединяем с предыдущей строкой
                    $prevLine = $lines[$this->cursorY + $this->offsetY - 1];
                    $this->cursorX = strlen($prevLine);
                    $lines[$this->cursorY + $this->offsetY - 1] = $prevLine . $currentLine;
                    array_splice($lines, $this->cursorY + $this->offsetY, 1);
                    if ($this->cursorY > 0) {
                        $this->cursorY--;
                    } else {
                        $this->offsetY--;
                    }
                    $this->modified = true;
                }
                break;
                
            case "\n": // Enter
                $before = substr($currentLine, 0, $this->cursorX);
                $after = substr($currentLine, $this->cursorX);
                $lines[$this->cursorY + $this->offsetY] = $before;
                array_splice($lines, $this->cursorY + $this->offsetY + 1, 0, $after);
                $this->cursorY++;
                $this->cursorX = 0;
                $this->modified = true;
                break;
                
            case "\x03": // Ctrl+C
                if ($this->modified) {
                    echo "\nФайл изменен. Выйти без сохранения? (y/n): ";
                    $answer = trim(fgets(STDIN));
                    if (strtolower($answer) === 'y') {
                        $this->restoreTerminal();
                        return;
                    }
                } else {
                    $this->restoreTerminal();
                    return;
                }
                break;
                
            case "\x1F": // Ctrl+O (сохранить)
                $this->saveFile();
                break;
                
            case "\x18": // Ctrl+X (выход)
                if ($this->modified) {
                    echo "\nФайл изменен. Выйти без сохранения? (y/n): ";
                    $answer = trim(fgets(STDIN));
                    if (strtolower($answer) === 'y') {
                        $this->restoreTerminal();
                        exit(0);
                    }
                } else {
                    $this->restoreTerminal();
                    exit(0);
                }
                break;
                
            default:
                if (ctype_print($key) || $key === "\t") {
                    $currentLine = substr_replace($currentLine, $key, $this->cursorX, 0);
                    $this->cursorX++;
                    $this->modified = true;
                }
                break;
        }
    }
    
    private function handleCommandMode($key) {
        switch ($key) {
            case "\n": // Enter
                $this->executeCommand();
                break;
                
            case "\x08": // Backspace
            case "\x7F":
                if (strlen($this->command) > 0) {
                    $this->command = substr($this->command, 0, -1);
                }
                break;
                
            case "\x1B": // Escape
                $this->mode = 'edit';
                $this->command = '';
                break;
                
            default:
                if (ctype_print($key)) {
                    $this->command .= $key;
                }
                break;
        }
    }
    
    private function executeCommand() {
        $cmd = trim($this->command);
        
        if ($cmd === 'save' || $cmd === 'write') {
            $this->saveFile();
        } elseif ($cmd === 'exit' || $cmd === 'quit') {
            if ($this->modified) {
                echo "\nФайл изменен. Выйти без сохранения? (y/n): ";
                $answer = trim(fgets(STDIN));
                if (strtolower($answer) === 'y') {
                    $this->restoreTerminal();
                    exit(0);
                }
            } else {
                $this->restoreTerminal();
                exit(0);
            }
        }
        
        $this->mode = 'edit';
        $this->command = '';
    }
    
    private function saveFile() {
        $content = implode("\n", $this->content);
        $this->fileSystem[$this->filePath]['content'] = $content;
        $this->fileSystem[$this->filePath]['modified'] = date('Y-m-d H:i:s');
        $this->modified = false;
        $this->mode = 'edit';
        $this->command = '';
    }
    
    private function drawScreen() {
        $this->clearScreen();
        
        $height = $this->getTerminalHeight();
        $width = $this->getTerminalWidth();
        
        // Заголовок
        echo "\033[1;37;44m";
        echo str_pad(" MTAC - MT Application Creator ", $width, " ", STR_PAD_BOTH);
        echo "\033[0m\n";
        
        // Содержимое файла
        $visibleLines = min($height - 4, count($this->content) - $this->offsetY);
        
        for ($i = 0; $i < $visibleLines; $i++) {
            $lineNum = $i + $this->offsetY;
            if ($lineNum < count($this->content)) {
                $line = $this->content[$lineNum];
                $displayLine = substr($line, 0, $width - 1);
                
                if ($i === $this->cursorY) {
                    // Текущая строка с курсором
                    $before = substr($displayLine, 0, $this->cursorX);
                    $at = $this->cursorX < strlen($displayLine) ? $displayLine[$this->cursorX] : ' ';
                    $after = substr($displayLine, $this->cursorX + 1);
                    echo $before . "\033[7m" . $at . "\033[0m" . $after;
                } else {
                    echo $displayLine;
                }
            }
            echo "\n";
        }
        
        // Статусная строка
        echo "\033[1;37;44m";
        $status = $this->modified ? '[Изменен]' : '[Не изменен]';
        $info = " Файл: " . basename($this->filePath) . " | Строка: " . ($this->cursorY + $this->offsetY + 1) . " | {$status} ";
        echo str_pad($info, $width, " ", STR_PAD_RIGHT);
        echo "\033[0m\n";
        
        // Командная строка
        if ($this->mode === 'command') {
            echo "\033[1;33m^X Выход | ^O Сохранить | ^C Отмена\033[0m\n";
            echo "Команда: " . $this->command . "_";
        } else {
            echo "\033[1;33m^X Выход | ^O Сохранить | ^C Отмена\033[0m";
        }
        
        // Позиционируем курсор
        echo "\033[" . ($this->cursorY + 2) . ";" . ($this->cursorX + 1) . "H";
    }
    
    private function clearScreen() {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            system('cls');
        } else {
            echo "\033[2J\033[H";
        }
    }
    
    private function getTerminalHeight() {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            return 25; // По умолчанию для Windows
        }
        $lines = exec('tput lines');
        return $lines ? (int)$lines : 25;
    }
    
    private function getTerminalWidth() {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            return 80; // По умолчанию для Windows
        }
        $cols = exec('tput cols');
        return $cols ? (int)$cols : 80;
    }
    
    private function restoreTerminal() {
        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            system('stty icanon echo');
        }
        $this->clearScreen();
        echo "\n";
    }
    
    public function getFileSystem() {
        return $this->fileSystem;
    }
}
