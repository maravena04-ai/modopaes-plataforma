<?php
declare(strict_types=1);

namespace App\Core;

/** Sesión segura: cookie HttpOnly/SameSite, Secure con HTTPS, cierre por inactividad y huella del navegador. */
final class Sesion
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('MPSESION');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => Request::esHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $limite = 60 * (int)App::config('seguridad.sesion_minutos', 30);
        $ahora = time();
        if (isset($_SESSION['_ultimo']) && ($ahora - (int)$_SESSION['_ultimo']) > $limite) {
            self::destruir();
            session_start();
            $_SESSION['_aviso'] = 'Tu sesión se cerró por inactividad.';
        }
        $huella = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if (isset($_SESSION['_huella']) && !hash_equals($_SESSION['_huella'], $huella)) {
            self::destruir();
            session_start();
        }
        $_SESSION['_huella'] = $huella;
        $_SESSION['_ultimo'] = $ahora;
    }

    public static function regenerar(): void
    {
        session_regenerate_id(true);
    }

    public static function destruir(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'],
                'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?? 'Lax']);
        }
        session_destroy();
    }

    /** Mensaje que se muestra una sola vez en la próxima página. */
    public static function aviso(string $texto, string $tipo = 'success'): void
    {
        $_SESSION['_flash'][] = ['tipo' => $tipo, 'texto' => $texto];
    }

    public static function avisos(): array
    {
        $a = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        if (!empty($_SESSION['_aviso'])) {
            $a[] = ['tipo' => 'warning', 'texto' => $_SESSION['_aviso']];
            unset($_SESSION['_aviso']);
        }
        return $a;
    }
}
