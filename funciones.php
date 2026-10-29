<?php
declare(strict_types=1);

/* Utilidades compartidas por el backend (observaciones.php y equipo.php) */

date_default_timezone_set('America/Tijuana');

const ARCHIVO_COMENTARIOS = __DIR__ . '/comentarios.json';

function e(string $t): string
{
    return htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
}

function contiene(string $texto, string $buscar): bool
{
    return function_exists('mb_stripos')
        ? mb_stripos($texto, $buscar) !== false
        : stripos($texto, $buscar) !== false;
}

function leer_comentarios(): array
{
    if (!is_file(ARCHIVO_COMENTARIOS)) {
        return [];
    }
    $j = json_decode((string) file_get_contents(ARCHIVO_COMENTARIOS), true);
    return is_array($j) ? $j : [];
}

function guardar_comentario(array $nuevo): bool
{
    $fp = @fopen(ARCHIVO_COMENTARIOS, 'c+');
    if (!$fp) {
        return false;
    }
    flock($fp, LOCK_EX);
    $actual = json_decode((string) stream_get_contents($fp), true);
    if (!is_array($actual)) {
        $actual = [];
    }
    array_unshift($actual, $nuevo);
    $actual = array_slice($actual, 0, 100);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($actual, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

/* ---------- Álbum fotográfico ---------- */
const ARCHIVO_ALBUM = __DIR__ . '/album.json';
const CARPETA_FOTOS = __DIR__ . '/fotos';

function leer_album(): array
{
    if (!is_file(ARCHIVO_ALBUM)) {
        return [];
    }
    $j = json_decode((string) file_get_contents(ARCHIVO_ALBUM), true);
    return is_array($j) ? $j : [];
}

function guardar_foto(array $nueva): bool
{
    $fp = @fopen(ARCHIVO_ALBUM, 'c+');
    if (!$fp) {
        return false;
    }
    flock($fp, LOCK_EX);
    $actual = json_decode((string) stream_get_contents($fp), true);
    if (!is_array($actual)) {
        $actual = [];
    }
    array_unshift($actual, $nueva);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($actual, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}