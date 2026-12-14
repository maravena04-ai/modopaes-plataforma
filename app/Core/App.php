<?php
declare(strict_types=1);

namespace App\Core;

/** Arranque: configuración, cabeceras de seguridad, sesión segura y enrutamiento. */
final class App
{
    private static array $config = [];

    public static function config(string $clave = '', $porDefecto = null)
    {
        if ($clave === '') {
            return self::$config;
        }
        $valor = self::$config;
        foreach (explode('.', $clave) as $parte) {
            if (!is_array($valor) || !array_key_exists($parte, $valor)) {
                return $porDefecto;
            }
            $valor = $valor[$parte];
        }
        return $valor;
    }

    public static function iniciar(string $raiz): void
    {
        $archivo = $raiz . '/config/config.php';
        if (!is_file($archivo)) {
            http_response_code(500);
            exit('Falta config/config.php. Copia config/config.example.php y completa los datos de la base de datos.');
        }
        self::$config = require $archivo;
        date_default_timezone_set((string)self::config('app.zona', 'America/Santiago'));
        $debug = (bool)self::config('app.debug', false);
        ini_set('display_errors', $debug ? '1' : '0');
        error_reporting(E_ALL);
        set_exception_handler(static function (\Throwable $e) use ($debug): void {
            error_log((string)$e);
            http_response_code(500);
            View::render('error', ['titulo' => 'Error', 'mensaje' => $debug ? $e->getMessage() : 'Ocurrió un error inesperado.'], 'simple');
        });
        self::cabeceras();
        Sesion::iniciar();
    }

    private static function cabeceras(): void
    {
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' https://cdn.jsdelivr.net https://code.jquery.com https://cdn.datatables.net; "
            . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.datatables.net; "
            . "font-src 'self' https://cdn.jsdelivr.net data:; img-src 'self' data:; "
            . "connect-src 'self' https://cdn.datatables.net; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
        if (Request::esHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    /** URL absoluta dentro de la aplicación. */
    public static function url(string $ruta = ''): string
    {
        return rtrim((string)self::config('app.url', ''), '/') . '/' . ltrim($ruta, '/');
    }
}
