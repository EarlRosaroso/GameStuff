@props(['appid'])

{{ [570 => 'Dota 2', 730 => 'Counter-Strike 2'][$appid] ?? 'Unknown game' }}
