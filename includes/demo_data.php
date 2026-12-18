<?php
declare(strict_types=1);

require_once __DIR__ . '/day_types.php';

/**
 * Datos curados de demostración para portafolio (100% aislados, sin tocar la BD).
 * Muestra los 8 tipos de regalo interactivos.
 */
function demo_days_catalog(): array
{
    $samplePhotoSvg = 'data:image/svg+xml;utf8,' . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 520">'
        . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0%" stop-color="#3f0a12"/><stop offset="55%" stop-color="#8b1d24"/><stop offset="100%" stop-color="#d49e35"/>'
        . '</linearGradient></defs>'
        . '<rect width="800" height="520" fill="url(#g)"/>'
        . '<circle cx="650" cy="110" r="68" fill="#f7d98c" opacity="0.22"/>'
        . '<circle cx="140" cy="400" r="95" fill="#fff" opacity="0.08"/>'
        . '<text x="400" y="215" text-anchor="middle" font-size="92">🎄✨❤️</text>'
        . '<text x="400" y="305" text-anchor="middle" fill="#fff8ec" font-family="Georgia,serif" font-size="38" font-weight="bold">Nuestro Recuerdo Favorito</text>'
        . '<text x="400" y="352" text-anchor="middle" fill="#f7d98c" font-family="Georgia,serif" font-style="italic" font-size="22">Ejemplo de foto personalizada en modo Demo</text>'
        . '</svg>'
    );

    $days = [
        1 => [
            'content_type' => 'photo',
            'title'        => 'El comienzo de nuestra cuenta regresiva ❤️',
            'description'  => 'Cada día de diciembre tiene un detallito pensado solo para ti. Toca la foto para verla en pantalla grande y disfruta esta sorpresa.',
            'image_url'    => $samplePhotoSvg,
        ],
        2 => [
            'content_type' => 'voucher',
            'title'        => 'Vale por una cena romántica 🍝',
            'description'  => 'Tú eliges el restaurante, la hora y el postre. Yo me encargo de absolutamente todo.',
            'content_data' => [
                'voucher_valid' => 'Válido cualquier noche · Sin fecha de caducidad',
                'voucher_code'  => 'AMOR-02',
            ],
        ],
        3 => [
            'content_type' => 'song',
            'title'        => 'Perfect',
            'description'  => 'Cada vez que escucho esta canción pienso en nosotros y en lo afortunado que soy de tenerte a mi lado.',
            'content_data' => [
                'song_artist'    => 'Ed Sheeran',
                'song_url'       => 'https://open.spotify.com/track/0tgVpDi06FyKpA1z0VMD4v',
                'song_btn_label' => 'Escuchar en Spotify 🎧',
            ],
        ],
        4 => [
            'content_type' => 'five_things',
            'title'        => '5 cosas que me enamoran de ti 💝',
            'description'  => 'Solo 5 de las mil razones por las que te elijo todos los días:',
            'content_data' => [
                'items' => [
                    'Tu risa contagiosa cuando algo te hace demasiada gracia.',
                    'La forma tan bonita en la que cuidas a las personas que amas.',
                    'Cómo conviertes cualquier plan sencillo en mi momento favorito.',
                    'Tu mirada cuando hablas de algo que te apasiona.',
                    'La paz que siento cada vez que me abrazas.',
                ],
            ],
        ],
        5 => [
            'content_type' => 'riddle',
            'title'        => 'Adivinanza del día 🧩',
            'description'  => '¿Qué es eso que entre más compartimos juntos, más grande se hace y nunca se acaba?',
            'content_data' => [
                'riddle_correct'     => 'Nuestro amor ❤️',
                'riddle_wrong_1'     => 'Una caja de chocolates 🍫',
                'riddle_wrong_2'     => 'El café de la mañana ☕',
                'riddle_success_msg' => '¡Te ganaste un abrazo gigante y un beso extra hoy!',
            ],
        ],
        6 => [
            'content_type' => 'surprise',
            'title'        => '¡Vale por una sorpresa secreta! 🎁',
            'description'  => 'Hoy te espera un detalle especial fuera de la pantalla. Guarda este vale y reclama tu sorpresa.',
            'content_data' => [
                'surprise_badge' => 'SORPRESA ESPECIAL',
                'surprise_hint'  => 'Pista secreta: revisa el bolsillo de tu abrigo favorito hoy a las 8:00 PM ✨',
            ],
        ],
        7 => [
            'content_type' => 'video',
            'title'        => 'Minivideo de 30 seg con dedicatoria 🎬',
            'description'  => 'En tu calendario real puedes subir un minivideo grabado desde tu celular (MP4/WebM/MOV) y aparecerá justo aquí arriba con este mensaje romántico debajo.',
            'video_url'    => null,
        ],
        8 => [
            'content_type' => 'voucher',
            'title'        => 'Vale por noche de películas y mantita 🎬',
            'description'  => 'Tú escoges la película (aunque ya la hayamos visto 5 veces) y yo preparo las palomitas.',
            'content_data' => [
                'voucher_valid' => 'Incluye palomitas, chocolate caliente y cero celulares',
                'voucher_code'  => 'PELI-08',
            ],
        ],
        9 => [
            'content_type' => 'song',
            'title'        => 'Lover',
            'description'  => 'Para bailarla despacio en la sala con las luces de Navidad encendidas.',
            'content_data' => [
                'song_artist'    => 'Taylor Swift',
                'song_url'       => 'https://open.spotify.com/track/1dGr1c8CrMLDpV6mPbImSI',
                'song_btn_label' => 'Abrir canción 🎵',
            ],
        ],
        10 => [
            'content_type' => 'riddle',
            'title'        => 'Mini reto navideño ❄️',
            'description'  => '¿Cuál es mi lugar favorito en todo el mundo?',
            'content_data' => [
                'riddle_correct'     => 'Cualquier lugar donde estés tú ✨',
                'riddle_wrong_1'     => 'Un hotel 5 estrellas en París',
                'riddle_wrong_2'     => 'Una montaña nevada',
                'riddle_success_msg' => '¡Exacto! Contigo cualquier rincón es hogar.',
            ],
        ],
        11 => [
            'content_type' => 'voucher',
            'title'        => 'Vale por un masaje relajante 💆‍♀️',
            'description'  => '30 minutos de masaje de espalda y hombros con música tranquila.',
            'content_data' => [
                'voucher_valid' => 'Canjeable en cualquier momento del mes',
                'voucher_code'  => 'RELAX-11',
            ],
        ],
        12 => [
            'content_type' => 'five_things',
            'title'        => '5 planes que quiero vivir contigo ✨',
            'description'  => 'Nuestra lista de sueños pendientes:',
            'content_data' => [
                'items' => [
                    'Ver un atardecer juntos frente al mar.',
                    'Cocinar desde cero nuestra cena favorita entre risas.',
                    'Hacer un viaje improvisado de fin de semana.',
                    'Tomarnos una foto en cada estación del año.',
                    'Celebrar muchísimas Navidades más de la mano.',
                ],
            ],
        ],
        13 => [
            'content_type' => 'surprise',
            'title'        => 'Vale por tu postre favorito 🍰',
            'description'  => 'Hoy el antojo corre por mi cuenta.',
            'content_data' => [
                'surprise_badge' => 'ANTOJO OFICIAL',
                'surprise_hint'  => 'Solo dime cuál se te antoja hoy y voy por él 🧁',
            ],
        ],
        14 => [
            'content_type' => 'photo',
            'title'        => 'Un pequeño recordatorio 📸',
            'description'  => 'Gracias por hacer este año tan luminoso. Cada foto contigo es un tesoro que guardo para siempre.',
            'image_url'    => $samplePhotoSvg,
        ],
        15 => [
            'content_type' => 'voucher',
            'title'        => 'Vale por desayuno en la cama ☕',
            'description'  => 'Café recién hecho, algo dulce y cero prisas para levantarse.',
            'content_data' => [
                'voucher_valid' => 'Ideal para un domingo sin despertador',
                'voucher_code'  => 'BRUNCH-15',
            ],
        ],
        16 => [
            'content_type' => 'song',
            'title'        => 'All of Me',
            'description'  => 'Porque amo cada detalle de quien eres.',
            'content_data' => [
                'song_artist'    => 'John Legend',
                'song_url'       => 'https://open.spotify.com/track/3U4isOIWM3VvDubwSI3y7a',
                'song_btn_label' => 'Escuchar dedicatoria 🎧',
            ],
        ],
        17 => [
            'content_type' => 'riddle',
            'title'        => 'Adivinanza exprés 🎄',
            'description'  => '¿Qué regalo no cuesta dinero pero vale más que todo el oro del mundo?',
            'content_data' => [
                'riddle_correct'     => 'El tiempo de calidad juntos ⏳❤️',
                'riddle_wrong_1'     => 'Un árbol gigante',
                'riddle_wrong_2'     => 'Un boleto de lotería',
                'riddle_success_msg' => '¡Sí! Mi mejor regalo siempre es tu tiempo.',
            ],
        ],
        18 => [
            'content_type' => 'surprise',
            'title'        => 'Sorpresa de media tarde ✨',
            'description'  => 'Prepárate para un paseo bonito al caer la tarde.',
            'content_data' => [
                'surprise_badge' => 'CITA SECRETA',
                'surprise_hint'  => 'Lleva tu chamarra más calientita 🧣',
            ],
        ],
        19 => [
            'content_type' => 'voucher',
            'title'        => 'Vale por un "Sí a todo" por 1 día 👑',
            'description'  => 'Hoy tú mandas: música en el coche, comida y plan del día.',
            'content_data' => [
                'voucher_valid' => 'Válido por 24 horas completas',
                'voucher_code'  => 'VIP-19',
            ],
        ],
        20 => [
            'content_type' => 'five_things',
            'title'        => '5 momentos tuyos que nunca olvido 💫',
            'description'  => 'Recuerdos que me sacan una sonrisa al instante:',
            'content_data' => [
                'items' => [
                    'La primera vez que nos reímos hasta llorar.',
                    'Nuestras pláticas interminables de madrugada.',
                    'Tu cara de emoción cuando recibes una sorpresa.',
                    'Cada vez que me tomas de la mano sin avisar.',
                    'El brillo en tus ojos en las fechas especiales.',
                ],
            ],
        ],
        21 => [
            'content_type' => 'song',
            'title'        => 'A Thousand Years',
            'description'  => 'Te volvería a elegir mil veces más.',
            'content_data' => [
                'song_artist'    => 'Christina Perri',
                'song_url'       => 'https://open.spotify.com/track/6lanRly6I3eJCjhLp1z2dY',
                'song_btn_label' => 'Reproducir canción 🎶',
            ],
        ],
        22 => [
            'content_type' => 'voucher',
            'title'        => 'Vale por una escapada de fin de semana 🚗',
            'description'  => 'Prepara tu maleta pequeña: nos vamos a desconectar juntos.',
            'content_data' => [
                'voucher_valid' => 'Fecha a elegir juntos',
                'voucher_code'  => 'VIAJE-22',
            ],
        ],
        23 => [
            'content_type' => 'surprise',
            'title'        => 'La antesala del Gran Día 🌟',
            'description'  => 'Mañana abrimos el regalo dorado #24. Gracias por llegar hasta aquí conmigo.',
            'content_data' => [
                'surprise_badge' => 'CASI ES NAVIDAD',
                'surprise_hint'  => 'Prepara un cafecito mañana para leer tu carta del Día 24 💌',
            ],
        ],
        24 => [
            'content_type' => 'letter',
            'title'        => 'Para ti, en este Gran Día ✨',
            'description'  => "Llegamos al último regalito de este calendario, pero en realidad es solo una excusa más para recordarte lo inmensamente especial que eres para mí.\n\nGracias por cada risa compartida, por tu paciencia, por tu cariño y por hacer que los días normales se sientan extraordinarios. Quise prepararte estos 24 pequeños detalles para que nunca olvides cuánto te admiro y cuánto te quiero.\n\nOjalá esta Navidad sea solo una de muchísimas más que celebremos juntos. ¡Feliz Navidad, mi amor!",
            'content_data' => [
                'letter_greeting'  => 'Mi amor,',
                'letter_signature' => 'Con todo mi cariño, siempre tuyo ❤️',
            ],
        ],
    ];

    return $days;
}

function demo_day_payload(int $dayNum): array
{
    $catalog = demo_days_catalog();
    $entry = $catalog[$dayNum] ?? [
        'content_type' => 'photo',
        'title'        => 'Día ' . $dayNum,
        'description'  => 'Sorpresa de demostración.',
    ];
    $type = normalize_content_type($entry['content_type'] ?? 'photo');
    $meta = day_type_meta($type);

    return [
        'day'          => $dayNum,
        'content_type' => $type,
        'type_icon'    => $meta['icon'],
        'type_label'   => $meta['short_label'],
        'title'        => (string)($entry['title'] ?? ('Día ' . $dayNum)),
        'description'  => (string)($entry['description'] ?? ''),
        'image_url'    => $entry['image_url'] ?? null,
        'video_url'    => $entry['video_url'] ?? null,
        'content_data' => !empty($entry['content_data']) ? $entry['content_data'] : new stdClass(),
    ];
}
