<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function calendar_timezone(): DateTimeZone
{
    $tzName = get_setting('timezone', 'America/Mexico_City');
    try {
        return new DateTimeZone($tzName);
    } catch (Throwable) {
        return new DateTimeZone('America/Mexico_City');
    }
}

/**
 * Devuelve la fecha de hoy (00:00:00) en la zona horaria configurada en el servidor.
 */
function today_in_tz(): DateTimeImmutable
{
    $tz = calendar_timezone();
    $now = new DateTimeImmutable('now', $tz);
    return $now->setTime(0, 0, 0);
}

/**
 * Devuelve la fecha en que se desbloquea el día N (1..24).
 */
function unlock_date_for_day(int $dayNumber): DateTimeImmutable
{
    $tz = calendar_timezone();
    $startStr = get_setting('start_date', '2026-12-01');
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $startStr, $tz);
    if ($start === false) {
        $start = new DateTimeImmutable('2026-12-01 00:00:00', $tz);
    }
    $offset = max(0, $dayNumber - 1);
    return $start->modify('+' . $offset . ' days');
}

/**
 * Indica cuántos días faltan para que se desbloquee el día N (0 si ya está disponible).
 */
function days_until_unlock(int $dayNumber): int
{
    $today = today_in_tz();
    $unlock = unlock_date_for_day($dayNumber);
    if ($today >= $unlock) {
        return 0;
    }
    $diff = $today->diff($unlock);
    return (int)$diff->days;
}

/**
 * Determina en el servidor si el día N está desbloqueado hoy.
 */
function is_unlocked(int $dayNumber): bool
{
    if ($dayNumber < 1 || $dayNumber > 24) {
        return false;
    }
    $today = today_in_tz();
    $unlock = unlock_date_for_day($dayNumber);
    $allowCatchUp = get_setting('allow_catch_up', '1') === '1';

    if ($allowCatchUp) {
        return $today >= $unlock;
    }
    return $today == $unlock;
}
