<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public static function metodo(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function esPost(): bool
    {
        return self::metodo() === 'POST';
    }

    public static function esHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
    }

    public static function ip(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    /** Texto de un campo POST, sin espacios a los lados. */
    public static function post(string $clave, string $porDefecto = ''): string
    {
        $v = $_POST[$clave] ?? $porDefecto;
        return is_string($v) ? trim($v) : $porDefecto;
    }

    public static function get(string $clave, string $porDefecto = ''): string
    {
        $v = $_GET[$clave] ?? $porDefecto;
        return is_string($v) ? trim($v) : $porDefecto;
    }

    /** Ruta pedida (sin la carpeta base ni la cadena de consulta), por ejemplo «ejercicios/editar/7B-NUM-ENT-E001». */
    public static function ruta(): string
    {
        $url = $_GET['url'] ?? '';
        if (!is_string($url)) {
            return '';
        }
        $url = trim(rawurldecode($url), '/');
        return preg_match('#^[A-Za-z0-9_\-/.]*$#', $url) ? $url : '';
    }
}
