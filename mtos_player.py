#!/usr/bin/env python3
"""
MTOS Audio Player - Python версия
Работает на Windows, Linux, macOS
"""

import os
import sys
import json
import subprocess
import platform
from pathlib import Path
from typing import Dict, List, Optional
import tempfile

class PyMTOSPlayer:
    def __init__(self):
        self.pid_file = os.path.join(tempfile.gettempdir(), 'mtos_player.pid')
        self.current_track = ''
        self.status = 'stopped'
        self.volume = 100
        self.playlist = []
        self.current_index = -1
        self.is_paused = False
        self.process = None
        self.load_state()
    
    def detect_players(self) -> Dict[str, bool]:
        """Обнаружить доступные плееры"""
        players = {}
        
        for player in ['mpv', 'ffplay', 'cvlc', 'ffmpeg']:
            try:
                if platform.system() == 'Windows':
                    result = subprocess.run(
                        f'where {player}',
                        shell=True,
                        capture_output=True,
                        text=True,
                        timeout=2
                    )
                else:
                    result = subprocess.run(
                        f'which {player}',
                        shell=True,
                        capture_output=True,
                        text=True,
                        timeout=2
                    )
                players[player] = bool(result.stdout.strip())
            except:
                players[player] = False
        
        return players
    
    def get_recommended_player(self) -> Optional[str]:
        """Получить рекомендуемый плеер"""
        players = self.detect_players()
        
        if players.get('mpv'):
            return 'mpv'
        if players.get('ffplay'):
            return 'ffplay'
        if players.get('cvlc'):
            return 'vlc'
        if players.get('ffmpeg'):
            return 'ffmpeg'
        
        return None
    
    def build_command(self, player: str, url: str) -> str:
        """Построить команду плеера"""
        url = f'"{url}"'
        
        if player == 'mpv':
            return f'mpv --fullscreen=no --pause=no {url}'
        elif player == 'ffplay':
            return f'ffplay -nodisp -autoexit {url}'
        elif player == 'vlc' or player == 'cvlc':
            return f'cvlc --play-and-exit {url}'
        elif player == 'ffmpeg':
            return f'ffmpeg -i {url}'
        
        return None
    
    def play(self, url: str) -> Dict:
        """Воспроизвести файл"""
        if not url:
            return {'success': False, 'error': 'URL не указан'}
        
        # Останавливаем текущее воспроизведение
        self.stop()
        
        player = self.get_recommended_player()
        if not player:
            return {
                'success': False,
                'error': 'Плеер не найден. Установите mpv, ffmpeg или VLC.'
            }
        
        try:
            command = self.build_command(player, url)
            if not command:
                return {'success': False, 'error': 'Не удалось построить команду'}
            
            # Запускаем плеер в фоне
            if platform.system() == 'Windows':
                # Windows: используем CREATE_NEW_PROCESS_GROUP
                self.process = subprocess.Popen(
                    command,
                    shell=True,
                    stdout=subprocess.DEVNULL,
                    stderr=subprocess.DEVNULL,
                    creationflags=subprocess.CREATE_NEW_PROCESS_GROUP
                )
            else:
                # Linux/macOS
                self.process = subprocess.Popen(
                    f'{command} &',
                    shell=True,
                    stdout=subprocess.DEVNULL,
                    stderr=subprocess.DEVNULL
                )
            
            self.current_track = url
            self.status = 'playing'
            self.is_paused = False
            self.save_state()
            
            return {
                'success': True,
                'message': f'Воспроизведение: {Path(url).name}',
                'player': player
            }
        except Exception as e:
            return {'success': False, 'error': str(e)}
    
    def pause(self) -> Dict:
        """Пауза"""
        if self.status != 'playing' or self.is_paused:
            return {'success': False, 'error': 'Нечего ставить на паузу'}
        
        self.is_paused = True
        self.status = 'paused'
        self.save_state()
        
        return {'success': True, 'message': 'Пауза'}
    
    def resume(self) -> Dict:
        """Возобновить"""
        if self.status != 'paused':
            return {'success': False, 'error': 'Плеер не на паузе'}
        
        self.is_paused = False
        self.status = 'playing'
        self.save_state()
        
        return {'success': True, 'message': 'Воспроизведение возобновлено'}
    
    def stop(self) -> Dict:
        """Остановить"""
        if self.process:
            try:
                if platform.system() == 'Windows':
                    subprocess.run(f'taskkill /PID {self.process.pid} /F', shell=True)
                else:
                    os.kill(self.process.pid, 9)
            except:
                pass
        
        self.process = None
        self.current_track = ''
        self.status = 'stopped'
        self.is_paused = False
        self.save_state()
        
        return {'success': True, 'message': 'Остановлено'}
    
    def set_volume(self, volume: int) -> Dict:
        """Установить громкость"""
        if volume < 0 or volume > 100:
            return {'success': False, 'error': 'Громкость должна быть 0-100'}
        
        self.volume = volume
        self.save_state()
        
        return {'success': True, 'message': f'Громкость: {volume}%'}
    
    def add_to_playlist(self, url: str, title: str = '') -> Dict:
        """Добавить в плейлист"""
        if not url:
            return {'success': False, 'error': 'URL не указан'}
        
        self.playlist.append({
            'url': url,
            'title': title or Path(url).name,
            'added': self._get_timestamp()
        })
        
        self.save_state()
        
        return {
            'success': True,
            'message': 'Добавлено в плейлист',
            'count': len(self.playlist)
        }
    
    def get_playlist(self) -> Dict:
        """Получить плейлист"""
        return {
            'playlist': self.playlist,
            'current_index': self.current_index,
            'count': len(self.playlist)
        }
    
    def next(self) -> Dict:
        """Следующий трек"""
        if not self.playlist:
            return {'success': False, 'error': 'Плейлист пуст'}
        
        self.current_index = (self.current_index + 1) % len(self.playlist)
        track = self.playlist[self.current_index]
        
        return self.play(track['url'])
    
    def previous(self) -> Dict:
        """Предыдущий трек"""
        if not self.playlist:
            return {'success': False, 'error': 'Плейлист пуст'}
        
        self.current_index = (self.current_index - 1) % len(self.playlist)
        track = self.playlist[self.current_index]
        
        return self.play(track['url'])
    
    def clear_playlist(self) -> Dict:
        """Очистить плейлист"""
        self.playlist = []
        self.current_index = -1
        self.stop()
        self.save_state()
        
        return {'success': True, 'message': 'Плейлист очищен'}
    
    def get_status(self) -> Dict:
        """Получить статус"""
        return {
            'status': self.status,
            'current_track': Path(self.current_track).name if self.current_track else '',
            'volume': self.volume,
            'is_paused': self.is_paused,
            'playlist_position': self.current_index + 1 if self.current_index >= 0 else 0,
            'playlist_count': len(self.playlist)
        }
    
    def get_info(self) -> Dict:
        """Получить информацию"""
        players = self.detect_players()
        
        return {
            'version': '1.0',
            'name': 'MTOS Audio Player (Python)',
            'available_players': players,
            'recommended': self.get_recommended_player(),
            'python_version': platform.python_version(),
            'platform': platform.system()
        }
    
    def save_state(self):
        """Сохранить состояние"""
        state = {
            'status': self.status,
            'current_track': self.current_track,
            'volume': self.volume,
            'playlist': self.playlist,
            'current_index': self.current_index,
            'is_paused': self.is_paused,
            'timestamp': self._get_timestamp()
        }
        
        try:
            with open(self.pid_file, 'w', encoding='utf-8') as f:
                json.dump(state, f, ensure_ascii=False, indent=2)
        except:
            pass
    
    def load_state(self):
        """Загрузить состояние"""
        if os.path.exists(self.pid_file):
            try:
                with open(self.pid_file, 'r', encoding='utf-8') as f:
                    state = json.load(f)
                    self.status = state.get('status', 'stopped')
                    self.current_track = state.get('current_track', '')
                    self.volume = state.get('volume', 100)
                    self.playlist = state.get('playlist', [])
                    self.current_index = state.get('current_index', -1)
                    self.is_paused = state.get('is_paused', False)
            except:
                pass
    
    def _get_timestamp(self) -> str:
        """Получить текущую дату/время"""
        from datetime import datetime
        return datetime.now().strftime('%Y-%m-%d %H:%M:%S')


def main():
    """Основная функция для CLI использования"""
    import argparse
    
    parser = argparse.ArgumentParser(description='MTOS Audio Player')
    subparsers = parser.add_subparsers(dest='command', help='Команда')
    
    subparsers.add_parser('play', help='Воспроизвести').add_argument('url')
    subparsers.add_parser('pause', help='Пауза')
    subparsers.add_parser('resume', help='Возобновить')
    subparsers.add_parser('stop', help='Остановить')
    
    volume_parser = subparsers.add_parser('volume', help='Громкость')
    volume_parser.add_argument('level', type=int)
    
    add_parser = subparsers.add_parser('add', help='Добавить в плейлист')
    add_parser.add_argument('url')
    add_parser.add_argument('title', nargs='?', default='')
    
    subparsers.add_parser('playlist', help='Плейлист')
    subparsers.add_parser('next', help='Следующий')
    subparsers.add_parser('prev', help='Предыдущий')
    subparsers.add_parser('clear', help='Очистить плейлист')
    subparsers.add_parser('status', help='Статус')
    subparsers.add_parser('info', help='Информация')
    
    args = parser.parse_args()
    
    player = PyMTOSPlayer()
    
    if args.command == 'play':
        result = player.play(args.url)
    elif args.command == 'pause':
        result = player.pause()
    elif args.command == 'resume':
        result = player.resume()
    elif args.command == 'stop':
        result = player.stop()
    elif args.command == 'volume':
        result = player.set_volume(args.level)
    elif args.command == 'add':
        result = player.add_to_playlist(args.url, args.title)
    elif args.command == 'playlist':
        result = player.get_playlist()
    elif args.command == 'next':
        result = player.next()
    elif args.command == 'prev':
        result = player.previous()
    elif args.command == 'clear':
        result = player.clear_playlist()
    elif args.command == 'status':
        result = player.get_status()
    elif args.command == 'info':
        result = player.get_info()
    else:
        parser.print_help()
        return
    
    print(json.dumps(result, ensure_ascii=False, indent=2))


if __name__ == '__main__':
    main()
