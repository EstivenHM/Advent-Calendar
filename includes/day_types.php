<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Definición centralizada de los tipos de regalo disponibles para cada día.
 */
function day_content_types(): array
{
    return [
        'photo' => [
            'label'       => 'Foto con recuerdo',
            'short_label' => 'Foto',
            'icon'        => '📷',
            'hint'        => 'Una foto especial acompañada de un mensaje bonito.',
        ],
        'voucher' => [
            'label'       => 'Vale por ticket',
            'short_label' => 'Vale',
            'icon'        => '🎟️',
            'hint'        => 'Un cupón/ticket canjeable (cena, masaje, peli, etc.).',
        ],
        'song' => [
            'label'       => 'Dedicatoria de canción',
            'short_label' => 'Canción',
            'icon'        => '🎵',
            'hint'        => 'Dedica una canción con botón directo para abrir el link.',
        ],
        'five_things' => [
            'label'       => '5 cosas que me enamoran de ti',
            'short_label' => '5 cosas',
            'icon'        => '💝',
            'hint'        => 'Lista especial de 5 razones por las que te enamora.',
        ],
        'riddle' => [
            'label'       => 'Adivinanza',
            'short_label' => 'Adivinanza',
            'icon'        => '🧩',
            'hint'        => 'Una adivinanza con 1 respuesta correcta y 2 falsas.',
        ],
        'surprise' => [
            'label'       => 'Vale por una sorpresa',
            'short_label' => 'Sorpresa',
            'icon'        => '🎁',
            'hint'        => 'Un vale misterioso para reclamar una sorpresa especial.',
        ],
        'video' => [
            'label'       => 'Minivideo (30 seg) con texto',
            'short_label' => 'Video',
            'icon'        => '🎬',
            'hint'        => 'Un video corto (hasta ~30s) con un mensaje debajo.',
        ],
        'letter' => [
            'label'       => 'Carta (ideal para el último día)',
            'short_label' => 'Carta',
            'icon'        => '💌',
            'hint'        => 'Una carta emotiva con saludo, cuerpo largo y firma.',
        ],
    ];
}

function normalize_content_type(?string $type): string
{
    $type = trim((string)$type);
    $all = day_content_types();
    return isset($all[$type]) ? $type : 'photo';
}

function day_type_meta(?string $type): array
{
    $key = normalize_content_type($type);
    $all = day_content_types();
    return $all[$key] + ['key' => $key];
}

function decode_content_data(?string $raw): array
{
    if ($raw === null || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Indica si un día ya tiene algún contenido configurado.
 */
function day_has_content(array $row): bool
{
    if (trim((string)($row['title'] ?? '')) !== '') {
        return true;
    }
    if (trim((string)($row['description'] ?? '')) !== '') {
        return true;
    }
    if (!empty($row['image_path']) || !empty($row['video_path'])) {
        return true;
    }

    $data = decode_content_data($row['content_data'] ?? null);
    foreach ($data as $val) {
        if (is_string($val) && trim($val) !== '') {
            return true;
        }
        if (is_array($val)) {
            foreach ($val as $item) {
                if (is_string($item) && trim($item) !== '') {
                    return true;
                }
            }
        }
    }

    return false;
}

/**
 * Construye el payload público enviado al abrir un día en api/open.php.
 */
function build_day_open_payload(array $day): array
{
    $dayNum = (int)$day['day_number'];
    $type = normalize_content_type($day['content_type'] ?? 'photo');
    $meta = day_type_meta($type);
    $data = decode_content_data($day['content_data'] ?? null);

    if (!day_has_content($day)) {
        return [
            'day'          => $dayNum,
            'content_type' => 'photo',
            'type_icon'    => '🎁',
            'type_label'   => 'Sorpresa',
            'title'        => 'Sorpresa en preparación 🎁',
            'description'  => 'Este regalito todavía se está envolviendo con mucho cariño. Vuelve pronto ❤️',
            'image_url'    => null,
            'video_url'    => null,
            'content_data' => new stdClass(),
        ];
    }

    $defaultTitle = match ($type) {
        'five_things' => '5 cosas que me enamoran de ti',
        'voucher'     => 'Vale especial para ti',
        'surprise'    => 'Vale por una sorpresa',
        'song'        => 'Una canción para ti',
        'riddle'      => 'Adivinanza del día',
        'video'       => 'Un video para ti',
        'letter'      => 'Una carta para ti',
        default       => 'Día ' . $dayNum,
    };

    $cleanData = [];
    if ($type === 'voucher') {
        $cleanData = [
            'voucher_valid' => trim((string)($data['voucher_valid'] ?? '')),
            'voucher_code'  => trim((string)($data['voucher_code'] ?? '')),
        ];
    } elseif ($type === 'song') {
        $cleanData = [
            'song_artist'    => trim((string)($data['song_artist'] ?? '')),
            'song_url'       => trim((string)($data['song_url'] ?? '')),
            'song_btn_label' => trim((string)($data['song_btn_label'] ?? '')) ?: 'Escuchar canción 🎧',
        ];
    } elseif ($type === 'five_things') {
        $items = [];
        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $it) {
                $t = trim((string)$it);
                if ($t !== '') {
                    $items[] = $t;
                }
            }
        }
        $cleanData = ['items' => array_slice($items, 0, 5)];
    } elseif ($type === 'riddle') {
        $cleanData = [
            'riddle_correct'     => trim((string)($data['riddle_correct'] ?? '')),
            'riddle_wrong_1'     => trim((string)($data['riddle_wrong_1'] ?? '')),
            'riddle_wrong_2'     => trim((string)($data['riddle_wrong_2'] ?? '')),
            'riddle_success_msg' => trim((string)($data['riddle_success_msg'] ?? '')),
        ];
    } elseif ($type === 'surprise') {
        $cleanData = [
            'surprise_badge' => trim((string)($data['surprise_badge'] ?? '')) ?: 'SORPRESA ESPECIAL',
            'surprise_hint'  => trim((string)($data['surprise_hint'] ?? '')),
        ];
    } elseif ($type === 'letter') {
        $cleanData = [
            'letter_greeting'  => trim((string)($data['letter_greeting'] ?? '')),
            'letter_signature' => trim((string)($data['letter_signature'] ?? '')),
        ];
    }

    return [
        'day'          => $dayNum,
        'content_type' => $type,
        'type_icon'    => $meta['icon'],
        'type_label'   => $meta['short_label'],
        'title'        => trim((string)($day['title'] ?? '')) !== '' ? (string)$day['title'] : $defaultTitle,
        'description'  => (string)($day['description'] ?? ''),
        'image_url'    => !empty($day['image_path']) ? base_url((string)$day['image_path']) : null,
        'video_url'    => !empty($day['video_path']) ? base_url((string)$day['video_path']) : null,
        'content_data' => $cleanData ?: new stdClass(),
    ];
}
