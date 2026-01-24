#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Windows-optimized MTOS Player
Оптимизированный плеер для Windows с поддержкой фоновых процессов
"""

import json
import subprocess
import os
import sys
import platform
import time
import signal
import threading
from pathlib import Path

class WindowsMTOSPlayer:
    """Плеер для Windows с поддержкой различных системных плеев"""
    
    def __init__(self):
        self.process = None
        self.playlist = []
        self.current_index = 0
        self.state_file = Path.home() / '.mtos_player_state.json'
        self.is_playing = False
        self.is_paused = False
        self.volume = 100
        self.available_players = self.detect_players()
        self.current_player = self.get_best_player()
        self.load_state()
    
    def detect_players(self):
        """Детектирует доступные системные плеи"""
        players = {}
        
        # Проверяем mpv
        if self._command_exists('mpv'):
            players['mpv'] = self._get_player_path('mpv')
        
        # Проверяем ffplay
        if self._command_exists('ffplay'):
            players['ffplay'] = self._get_player_path('ffplay')
        
        # Проверяем VLC
        if self._command_exists('vlc') or self._command_exists('cvlc'):
            players['vlc'] = self._get_player_path('vlc')
        
        # Проверяем Windows Media Player (Windows only)
        if platform.system() == 'Windows':
            if self._file_exists('C:\\Program Files\\Windows Media Player\\wmplayer.exe'):
                players['wmp'] = 'C:\\Program Files\\Windows Media Player\\wmplayer.exe'
            if self._file_exists('C:\\Program Files (x86)\\Windows Media Player\\wmplayer.exe'):
                players['wmp'] = 'C:\\Program Files (x86)\\Windows Media Player\\wmplayer.exe'
        
        return players
    
    def _command_exists(self, cmd):
        """Проверяет наличие команды в PATH"""
        try:
            if platform.system() == 'Windows':
                result = subprocess.run(['where', cmd], 
                                      capture_output=True, 
                                      timeout=2)
            else:
                result = subprocess.run(['which', cmd], 
                                      capture_output=True, 
                                      timeout=2)
            return result.returncode == 0
        except Exception:
            return False
    
    def _get_player_path(self, cmd):
        """Получает полный путь к плеею"""
        try:
            if platform.system() == 'Windows':
                result = subprocess.run(['where', cmd], 
                                      capture_output=True, 
                                      text=True, 
                                      timeout=2)
            else:
                result = subprocess.run(['which', cmd], 
                                      capture_output=True, 
                                      text=True, 
                                      timeout=2)
            return result.stdout.strip().split('\n')[0] if result.stdout else cmd
        except Exception:
            return cmd
    
    def _file_exists(self, path):
        """Проверяет наличие файла"""
        try:
            return os.path.isfile(path)
        except Exception:
            return False
    
    def get_best_player(self):
        """Выбирает лучший доступный плеей"""
        priority = ['mpv', 'ffplay', 'vlc', 'wmp']
        for player in priority:
            if player in self.available_players:
                return player
        return None
    
    def play(self, url):
        """Воспроизводит URL"""
        try:
            if not self.current_player:
                return json.dumps({
                    'success': False,
                    'error': 'Нет доступных плеев'
                }, ensure_ascii=False)
            
            self.stop()  # Останавливаем текущее воспроизведение
            
            if self.current_player == 'mpv':
                cmd = [self.available_players['mpv'], 
                       '--keep-open=yes',
                       '--volume=100',
                       url]
            elif self.current_player == 'ffplay':
                cmd = [self.available_players['ffplay'], 
                       '-nodisp',
                       url]
            elif self.current_player == 'vlc':
                cmd = [self.available_players['vlc'],
                       '-I', 'dummy',
                       '--play-and-exit',
                       url]
            elif self.current_player == 'wmp':
                cmd = [self.available_players['wmp'],
                       '/play', url]
            else:
                return json.dumps({
                    'success': False,
                    'error': f'Неизвестный плеей: {self.current_player}'
                }, ensure_ascii=False)
            
            # Windows: CREATE_NEW_PROCESS_GROUP для отделения процесса
            if platform.system() == 'Windows':
                creationflags = subprocess.CREATE_NEW_PROCESS_GROUP | subprocess.CREATE_NO_WINDOW
                self.process = subprocess.Popen(
                    cmd,
                    stdout=subprocess.DEVNULL,
                    stderr=subprocess.DEVNULL,
                    creationflags=creationflags
                )
            else:
                # Linux/Mac: запускаем в фоне
                self.process = subprocess.Popen(
                    cmd,
                    stdout=subprocess.DEVNULL,
                    stderr=subprocess.DEVNULL,
                    preexec_fn=os.setsid
                )
            
            self.is_playing = True
            self.is_paused = False
            self.save_state()
            
            return json.dumps({
                'success': True,
                'message': f'Воспроизведение: {url}',
                'player': self.current_player,
                'url': url
            }, ensure_ascii=False)
        
        except Exception as e:
            return json.dumps({
                'success': False,
                'error': str(e)
            }, ensure_ascii=False)
    
    def pause(self):
        """Пауза (для совместимости, в фоновом плее это stop)"""
        return self.stop()
    
    def resume(self):
        """Продолжить воспроизведение"""
        if self.is_paused and self.playlist and self.current_index < len(self.playlist):
            return self.play(self.playlist[self.current_index])
        
        return json.dumps({
            'success': False,
            'error': 'Нет приостановленного трека'
        }, ensure_ascii=False)
    
    def stop(self):
        """Останавливает воспроизведение"""
        try:
            if self.process and self.process.poll() is None:
                if platform.system() == 'Windows':
                    # Windows: используем taskkill для отделенного процесса
                    try:
                        os.killpg(os.getpgid(self.process.pid), signal.SIGTERM)
                    except:
                        self.process.terminate()
                else:
                    # Linux/Mac
                    os.killpg(os.getpgid(self.process.pid), signal.SIGTERM)
                
                self.process.wait(timeout=2)
            
            self.is_playing = False
            self.is_paused = False
            self.save_state()
            
            return json.dumps({
                'success': True,
                'message': 'Воспроизведение остановлено'
            }, ensure_ascii=False)
        
        except Exception as e:
            return json.dumps({
                'success': False,
                'error': str(e)
            }, ensure_ascii=False)
    
    def set_volume(self, volume):
        """Устанавливает громкость"""
        try:
            volume = max(0, min(100, int(volume)))
            self.volume = volume
            self.save_state()
            
            return json.dumps({
                'success': True,
                'message': f'Громкость: {volume}%',
                'volume': volume
            }, ensure_ascii=False)
        
        except Exception as e:
            return json.dumps({
                'success': False,
                'error': str(e)
            }, ensure_ascii=False)
    
    def add_to_playlist(self, url):
        """Добавляет трек в плейлист"""
        try:
            self.playlist.append(url)
            self.save_state()
            
            return json.dumps({
                'success': True,
                'message': f'Трек добавлен в плейлист',
                'total_tracks': len(self.playlist)
            }, ensure_ascii=False)
        
        except Exception as e:
            return json.dumps({
                'success': False,
                'error': str(e)
            }, ensure_ascii=False)
    
    def next(self):
        """Следующий трек"""
        try:
            if self.current_index + 1 < len(self.playlist):
                self.current_index += 1
                return self.play(self.playlist[self.current_index])
            
            return json.dumps({
                'success': False,
                'error': 'Нет следующего трека'
            }, ensure_ascii=False)
        
        except Exception as e:
            return json.dumps({
                'success': False,
                'error': str(e)
            }, ensure_ascii=False)
    
    def prev(self):
        """Предыдущий трек"""
        try:
            if self.current_index - 1 >= 0:
                self.current_index -= 1
                return self.play(self.playlist[self.current_index])
            
            return json.dumps({
                'success': False,
                'error': 'Нет предыдущего трека'
            }, ensure_ascii=False)
        
        except Exception as e:
            return json.dumps({
                'success': False,
                'error': str(e)
            }, ensure_ascii=False)
    
    def get_status(self):
        """Получает статус плеера"""
        try:
            is_running = self.process and self.process.poll() is None
            
            return json.dumps({
                'success': True,
                'playing': is_running,
                'paused': self.is_paused,
                'volume': self.volume,
                'current_player': self.current_player,
                'playlist_length': len(self.playlist),
                'current_index': self.current_index
            }, ensure_ascii=False)
        
        except Exception as e:
            return json.dumps({
                'success': False,
                'error': str(e)
            }, ensure_ascii=False)
    
    def get_info(self):
        """Получает информацию о плеере"""
        try:
            available_list = list(self.available_players.keys())
            
            return json.dumps({
                'success': True,
                'current_player': self.current_player,
                'available_players': available_list,
                'playlist_size': len(self.playlist),
                'platform': platform.system(),
                'python_version': platform.python_version(),
                'playing': self.is_playing and (self.process and self.process.poll() is None)
            }, ensure_ascii=False)
        
        except Exception as e:
            return json.dumps({
                'success': False,
                'error': str(e)
            }, ensure_ascii=False)
    
    def save_state(self):
        """Сохраняет состояние плеера"""
        try:
            state = {
                'volume': self.volume,
                'playlist': self.playlist,
                'current_index': self.current_index,
                'timestamp': time.time()
            }
            
            with open(self.state_file, 'w', encoding='utf-8') as f:
                json.dump(state, f, ensure_ascii=False, indent=2)
        
        except Exception:
            pass
    
    def load_state(self):
        """Загружает сохраненное состояние"""
        try:
            if self.state_file.exists():
                with open(self.state_file, 'r', encoding='utf-8') as f:
                    state = json.load(f)
                    self.volume = state.get('volume', 100)
                    self.playlist = state.get('playlist', [])
                    self.current_index = state.get('current_index', 0)
        
        except Exception:
            pass
    
    def clear_playlist(self):
        """Очищает плейлист"""
        self.playlist = []
        self.current_index = 0
        self.save_state()
        
        return json.dumps({
            'success': True,
            'message': 'Плейлист очищен'
        }, ensure_ascii=False)


def main():
    """Главная функция"""
    player = WindowsMTOSPlayer()
    
    if len(sys.argv) < 2:
        print(json.dumps({
            'success': False,
            'error': 'Использование: mtos_player.py <command> [args]'
        }, ensure_ascii=False))
        sys.exit(1)
    
    command = sys.argv[1]
    
    try:
        if command == 'play' and len(sys.argv) > 2:
            print(player.play(sys.argv[2]))
        elif command == 'pause':
            print(player.pause())
        elif command == 'resume':
            print(player.resume())
        elif command == 'stop':
            print(player.stop())
        elif command == 'volume' and len(sys.argv) > 2:
            print(player.set_volume(sys.argv[2]))
        elif command == 'add' and len(sys.argv) > 2:
            print(player.add_to_playlist(sys.argv[2]))
        elif command == 'next':
            print(player.next())
        elif command == 'prev':
            print(player.prev())
        elif command == 'clear':
            print(player.clear_playlist())
        elif command == 'status':
            print(player.get_status())
        elif command == 'info':
            print(player.get_info())
        else:
            print(json.dumps({
                'success': False,
                'error': f'Неизвестная команда: {command}'
            }, ensure_ascii=False))
    
    except Exception as e:
        print(json.dumps({
            'success': False,
            'error': str(e)
        }, ensure_ascii=False))


if __name__ == '__main__':
    main()
