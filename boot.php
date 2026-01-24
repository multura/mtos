<?php
/**
 * MTOS Boot Screen (systemd style)
 * Экран загрузки в стиле systemd
 */
session_start();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MTOS - Загрузка</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            background: #000000;
            color: #00ff00;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: flex-start;
            padding: 10px;
            font-size: 13px;
            line-height: 1.4;
        }
        
        .boot-line {
            display: flex;
            align-items: center;
            margin-bottom: 1px;
            white-space: nowrap;
        }
        
        .boot-status {
            color: #00ff00;
            margin-right: 8px;
            min-width: 50px;
            text-align: right;
            font-weight: bold;
        }
        
        .boot-status.ok {
            color: #00ff00;
        }
        
        .boot-status.starting {
            color: #ffff00;
        }
        
        .boot-status.failed {
            color: #ff0000;
        }
        
        .boot-service-name {
            color: #cccccc;
            flex: 1;
        }
        
        .boot-time {
            color: #888888;
            margin-left: 10px;
            font-size: 11px;
        }
        
        .boot-header {
            margin-bottom: 20px;
            color: #00ff00;
            font-weight: bold;
        }
        
        .boot-footer {
            margin-top: 20px;
            color: #888888;
            font-size: 11px;
        }
        
        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0; }
        }
        
        .cursor {
            display: inline-block;
            width: 8px;
            height: 14px;
            background: #00ff00;
            animation: blink 1s infinite;
            margin-left: 2px;
        }
    </style>
</head>
<body>
    <div id="bootContainer"></div>
    <span class="cursor"></span>
    
    <script>
        const services = [
            { name: 'systemd-remount-fs.service', time: '45ms', delay: 50 },
            { name: 'systemd-sysctl.service', time: '12ms', delay: 100 },
            { name: 'systemd-modules-load.service', time: '23ms', delay: 150 },
            { name: 'systemd-tmpfiles-setup.service', time: '34ms', delay: 200 },
            { name: 'systemd-sysusers.service', time: '15ms', delay: 250 },
            { name: 'systemd-random-seed.service', time: '78ms', delay: 300 },
            { name: 'systemd-udevd.service', time: '123ms', delay: 400 },
            { name: 'systemd-journald.service', time: '89ms', delay: 500 },
            { name: 'systemd-networkd.service', time: '156ms', delay: 600 },
            { name: 'systemd-resolved.service', time: '67ms', delay: 700 },
            { name: 'systemd-logind.service', time: '45ms', delay: 800 },
            { name: 'sshd.service', time: '234ms', delay: 900 },
            { name: 'vncserver.service', time: '189ms', delay: 1000 },
            { name: 'systemd-user-sessions.service', time: '34ms', delay: 1100 },
            { name: 'getty@tty1.service', time: '12ms', delay: 1200 }
        ];
        
        const bootContainer = document.getElementById('bootContainer');
        let completedServices = 0;
        
        // Добавляем заголовок
        const header = document.createElement('div');
        header.className = 'boot-header';
        header.textContent = '[  OK  ] Started MTOS Boot Sequence.';
        bootContainer.appendChild(header);
        
        services.forEach((service, index) => {
            setTimeout(() => {
                const line = document.createElement('div');
                line.className = 'boot-line';
                
                const status = document.createElement('span');
                status.className = 'boot-status starting';
                status.textContent = '[....]';
                
                const name = document.createElement('span');
                name.className = 'boot-service-name';
                name.textContent = 'Starting ' + service.name + '...';
                
                const time = document.createElement('span');
                time.className = 'boot-time';
                time.textContent = service.time;
                
                line.appendChild(status);
                line.appendChild(name);
                line.appendChild(time);
                bootContainer.appendChild(line);
                
                // Обновляем статус через небольшую задержку
                setTimeout(() => {
                    status.className = 'boot-status ok';
                    status.textContent = '[ OK ]';
                    name.textContent = 'Started ' + service.name + '.';
                    completedServices++;
                    
                    if (completedServices === services.length) {
                        setTimeout(() => {
                            const footer = document.createElement('div');
                            footer.className = 'boot-footer';
                            footer.textContent = '\n[  OK  ] Reached target Multi-User System.\n[  OK  ] Started MTOS Login Service.';
                            bootContainer.appendChild(footer);
                            
                            setTimeout(() => {
                                window.location.href = 'index.php';
                            }, 1000);
                        }, 300);
                    }
                }, 200 + Math.random() * 300);
            }, service.delay);
        });
    </script>
</body>
</html>
