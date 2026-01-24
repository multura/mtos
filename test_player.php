#!/usr/bin/env php
<?php
/**
 * MTOS CLI Player Test
 * Простой тест для проверки функциональности плеера
 */

require_once __DIR__ . '/mtos_player.php';

echo "═══════════════════════════════════════════════════════════\n";
echo "   MTOS Audio Player - Тестирование\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// Создаем экземпляр плеера
$player = new MTOSPlayer();

// Тест 1: Проверка доступности плееров
echo "📋 Тест 1: Проверка доступных плееров\n";
echo "───────────────────────────────────────────────────────────\n";
$availability = $player->checkPlayerAvailability();
echo "✓ ffplay:     " . ($availability['ffplay'] ? "✓ Установлен" : "✗ Не установлен") . "\n";
echo "✓ mpv:        " . ($availability['mpv'] ? "✓ Установлен" : "✗ Не установлен") . "\n";
echo "✓ ffmpeg:     " . ($availability['ffmpeg'] ? "✓ Установлен" : "✗ Не установлен") . "\n";
echo "✓ VLC (cvlc): " . ($availability['vlc'] ? "✓ Установлен" : "✗ Не установлен") . "\n";
echo "\nПлееры доступны: " . ($availability['available'] ? "ДА" : "НЕТ") . "\n";
if (!empty($availability['recommended'])) {
    echo "Рекомендуемый: " . $availability['recommended'] . "\n";
}
echo "\n";

// Тест 2: Информация о плеере
echo "📋 Тест 2: Информация о плеере\n";
echo "───────────────────────────────────────────────────────────\n";
$info = $player->getInfo();
echo "Название: " . $info['name'] . "\n";
echo "Версия: " . $info['version'] . "\n";
echo "Поддерживаемые форматы:\n";
foreach ($info['supported_formats'] as $category => $formats) {
    echo "  $category: " . implode(", ", $formats) . "\n";
}
echo "\n";

// Тест 3: Операции с плейлистом
echo "📋 Тест 3: Работа с плейлистом\n";
echo "───────────────────────────────────────────────────────────\n";

$urls = [
    'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3' => 'Sound Helix 1',
    'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3' => 'Sound Helix 2',
    'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3' => 'Sound Helix 3',
];

foreach ($urls as $url => $title) {
    $result = $player->addToPlaylist($url, $title);
    echo ($result['success'] ? "✓" : "✗") . " " . $result['message'] . "\n";
}

$playlist = $player->getPlaylist();
echo "\nПлейлист (" . $playlist['count'] . " треков):\n";
foreach ($playlist['playlist'] as $idx => $track) {
    echo "  " . ($idx + 1) . ". " . $track['title'] . "\n";
}
echo "\n";

// Тест 4: Статус плеера
echo "📋 Тест 4: Статус плеера\n";
echo "───────────────────────────────────────────────────────────\n";
$status = $player->getStatus();
echo "Статус: " . $status['status'] . "\n";
echo "Громкость: " . $status['volume'] . "%\n";
echo "Текущий трек: " . (!empty($status['current_track']) ? basename($status['current_track']) : "Не загружен") . "\n";
echo "\n";

// Тест 5: Управление громкостью
echo "📋 Тест 5: Управление громкостью\n";
echo "───────────────────────────────────────────────────────────\n";
$volumes = [50, 75, 100, 25];
foreach ($volumes as $vol) {
    $result = $player->setVolume($vol);
    echo ($result['success'] ? "✓" : "✗") . " " . $result['message'] . "\n";
}
echo "\n";

echo "═══════════════════════════════════════════════════════════\n";
echo "   ✅ Все тесты завершены!\n";
echo "═══════════════════════════════════════════════════════════\n";

// Тестовые примеры команд
echo "\nПримеры команд для использования:\n";
echo "───────────────────────────────────────────────────────────\n";
echo "  music info                        - Информация о плеере\n";
echo "  music play https://example.com/song.mp3 - Воспроизведение\n";
echo "  music pause                       - Пауза\n";
echo "  music resume                      - Возобновление\n";
echo "  music volume 80                   - Установить громкость\n";
echo "  music add https://example.com/song.mp3 - Добавить в плейлист\n";
echo "  music playlist                    - Показать плейлист\n";
echo "  music next                        - Следующий трек\n";
echo "  music status                      - Статус плеера\n";
echo "  music help                        - Справка\n";
echo "\n";
?>
