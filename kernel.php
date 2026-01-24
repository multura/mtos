<?php
/**
 * MTOS Kernel Simulation
 * Симуляция ядра Linux с /proc, /sys, /dev
 */

class MTOSKernel {
    private $bootTime;
    private $processes;
    private $memory;
    private $cpu;
    private $network;
    private $devices;
    
    public function __construct() {
        $this->bootTime = time();
        $this->processes = [];
        $this->memory = [
            'total' => 8192 * 1024 * 1024, // 8GB
            'used' => 2048 * 1024 * 1024,  // 2GB
            'free' => 6144 * 1024 * 1024   // 6GB
        ];
        $this->cpu = [
            'model' => 'MTOS Virtual CPU',
            'cores' => 4,
            'frequency' => '2.4 GHz',
            'usage' => 15.5
        ];
        $this->network = [
            'interfaces' => [
                'eth0' => [
                    'ip' => '192.168.1.100',
                    'netmask' => '255.255.255.0',
                    'status' => 'up',
                    'rx_bytes' => 1024 * 1024 * 500,
                    'tx_bytes' => 1024 * 1024 * 200
                ],
                'lo' => [
                    'ip' => '127.0.0.1',
                    'netmask' => '255.0.0.0',
                    'status' => 'up',
                    'rx_bytes' => 1024 * 50,
                    'tx_bytes' => 1024 * 50
                ]
            ]
        ];
        $this->devices = [
            '/dev/null' => ['type' => 'char', 'major' => 1, 'minor' => 3],
            '/dev/zero' => ['type' => 'char', 'major' => 1, 'minor' => 5],
            '/dev/random' => ['type' => 'char', 'major' => 1, 'minor' => 8],
            '/dev/urandom' => ['type' => 'char', 'major' => 1, 'minor' => 9],
            '/dev/tty' => ['type' => 'char', 'major' => 5, 'minor' => 0],
            '/dev/console' => ['type' => 'char', 'major' => 5, 'minor' => 1],
            '/dev/sda' => ['type' => 'block', 'major' => 8, 'minor' => 0],
            '/dev/sda1' => ['type' => 'block', 'major' => 8, 'minor' => 1]
        ];
        
        // Инициализируем процессы
        $this->initProcesses();
    }
    
    private function initProcesses() {
        $this->processes = [
            1 => ['name' => 'init', 'user' => 'root', 'state' => 'S', 'cpu' => 0.1, 'mem' => 1024],
            2 => ['name' => 'kthreadd', 'user' => 'root', 'state' => 'S', 'cpu' => 0.0, 'mem' => 0],
            3 => ['name' => 'ksoftirqd/0', 'user' => 'root', 'state' => 'S', 'cpu' => 0.0, 'mem' => 0],
            10 => ['name' => 'systemd', 'user' => 'root', 'state' => 'S', 'cpu' => 0.5, 'mem' => 2048],
            100 => ['name' => 'sshd', 'user' => 'root', 'state' => 'S', 'cpu' => 0.2, 'mem' => 1536],
            101 => ['name' => 'vncserver', 'user' => 'root', 'state' => 'S', 'cpu' => 0.3, 'mem' => 3072]
        ];
    }
    
    public function getProcFile($path) {
        $parts = explode('/', trim($path, '/'));
        
        if (empty($parts[0])) {
            // /proc - список процессов
            return $this->getProcList();
        }
        
        if (is_numeric($parts[0])) {
            // /proc/[pid] - информация о процессе
            $pid = (int)$parts[0];
            return $this->getProcessInfo($pid, $parts[1] ?? null);
        }
        
        switch ($parts[0]) {
            case 'version':
                return $this->getVersion();
            case 'cpuinfo':
                return $this->getCpuInfo();
            case 'meminfo':
                return $this->getMemInfo();
            case 'uptime':
                return $this->getUptime();
            case 'loadavg':
                return $this->getLoadAvg();
            case 'stat':
                return $this->getStat();
            case 'net':
                return $this->getNetInfo();
            case 'devices':
                return $this->getDevices();
            default:
                return null;
        }
    }
    
    public function getSysFile($path) {
        $parts = explode('/', trim($path, '/'));
        
        if (empty($parts[0])) {
            return $this->getSysList();
        }
        
        switch ($parts[0]) {
            case 'kernel':
                return $this->getSysKernel($parts[1] ?? null);
            case 'devices':
                return $this->getSysDevices();
            case 'class':
                return $this->getSysClass($parts[1] ?? null);
            default:
                return null;
        }
    }
    
    public function getDevFile($path) {
        $device = basename($path);
        if (isset($this->devices[$path])) {
            $dev = $this->devices[$path];
            return sprintf("%s %d,%d", $dev['type'] === 'char' ? 'c' : 'b', $dev['major'], $dev['minor']);
        }
        return null;
    }
    
    private function getProcList() {
        $output = "PID\tNAME\tUSER\tSTATE\tCPU\tMEM\n";
        foreach ($this->processes as $pid => $proc) {
            $output .= sprintf("%d\t%s\t%s\t%s\t%.1f%%\t%d KB\n",
                $pid, $proc['name'], $proc['user'], $proc['state'],
                $proc['cpu'], $proc['mem']
            );
        }
        return $output;
    }
    
    private function getProcessInfo($pid, $file = null) {
        if (!isset($this->processes[$pid])) {
            return null;
        }
        
        $proc = $this->processes[$pid];
        
        if ($file === null) {
            // Общая информация о процессе
            return sprintf("PID: %d\nName: %s\nUser: %s\nState: %s\nCPU: %.1f%%\nMemory: %d KB\n",
                $pid, $proc['name'], $proc['user'], $proc['state'], $proc['cpu'], $proc['mem']
            );
        }
        
        switch ($file) {
            case 'status':
                return sprintf("Name:\t%s\nState:\t%s\nPid:\t%d\nUid:\t0\nVmSize:\t%d kB\n",
                    $proc['name'], $proc['state'], $pid, $proc['mem']
                );
            case 'cmdline':
                return $proc['name'] . "\0";
            default:
                return null;
        }
    }
    
    private function getVersion() {
        return "MTOS version 2.0.0 (kernel@mtos.local) (gcc version 9.4.0) #1 SMP " . date('D M d H:i:s Y') . "\n";
    }
    
    private function getCpuInfo() {
        $output = "processor\t: 0\n";
        $output .= "vendor_id\t: MTOS\n";
        $output .= "model name\t: " . $this->cpu['model'] . "\n";
        $output .= "cpu MHz\t\t: 2400.000\n";
        $output .= "cache size\t: 8192 KB\n";
        $output .= "cpu cores\t: " . $this->cpu['cores'] . "\n";
        return $output;
    }
    
    private function getMemInfo() {
        $total = $this->memory['total'] / 1024;
        $used = $this->memory['used'] / 1024;
        $free = $this->memory['free'] / 1024;
        
        return sprintf("MemTotal:       %d kB\nMemFree:        %d kB\nMemAvailable:   %d kB\nMemUsed:        %d kB\n",
            $total, $free, $free, $used
        );
    }
    
    private function getUptime() {
        $uptime = time() - $this->bootTime;
        $idle = $uptime * 0.8;
        return sprintf("%.2f %.2f\n", $uptime, $idle);
    }
    
    private function getLoadAvg() {
        return sprintf("%.2f %.2f %.2f 1/%d %d\n",
            0.15, 0.20, 0.25, count($this->processes), time()
        );
    }
    
    private function getStat() {
        $totalCpu = 0;
        foreach ($this->processes as $proc) {
            $totalCpu += $proc['cpu'];
        }
        
        return sprintf("cpu  %d %d %d %d %d %d %d %d %d %d\n",
            (int)($totalCpu * 100), 0, 0, 0, 0, 0, 0, 0, 0, 0
        );
    }
    
    private function getNetInfo() {
        $output = "Inter-|   Receive                                                |  Transmit\n";
        $output .= " face |bytes    packets errs drop fifo frame compressed multicast|bytes    packets errs drop fifo colls carrier compressed\n";
        
        foreach ($this->network['interfaces'] as $name => $iface) {
            $rxBytes = $iface['rx_bytes'];
            $txBytes = $iface['tx_bytes'];
            $output .= sprintf("  %s: %8d %8d    0    0    0     0          0         0 %8d %8d    0    0    0     0       0          0\n",
                $name, $rxBytes, $rxBytes / 1500, $txBytes, $txBytes / 1500
            );
        }
        
        return $output;
    }
    
    private function getDevices() {
        $output = "Character devices:\n";
        $output .= "  1 mem\n";
        $output .= "  4 /dev/vc/0\n";
        $output .= "  5 /dev/tty\n";
        $output .= "  8 /dev/random\n";
        $output .= "\nBlock devices:\n";
        $output .= "  8 sd\n";
        return $output;
    }
    
    private function getSysList() {
        return "kernel/\ndevices/\nclass/\n";
    }
    
    private function getSysKernel($file) {
        if ($file === null) {
            return "hostname\nversion\nosrelease\n";
        }
        
        switch ($file) {
            case 'hostname':
                return "mtos\n";
            case 'version':
                return "2.0.0\n";
            case 'osrelease':
                return "2.0.0-MTOS\n";
            default:
                return null;
        }
    }
    
    private function getSysDevices() {
        return "system/\nvirtual/\n";
    }
    
    private function getSysClass($class) {
        if ($class === null) {
            return "net/\nblock/\n";
        }
        
        return "devices/\n";
    }
    
    public function getBootTime() {
        return $this->bootTime;
    }
    
    public function getMemory() {
        return $this->memory;
    }
    
    public function getCpu() {
        return $this->cpu;
    }
    
    public function getNetwork() {
        return $this->network;
    }
}

