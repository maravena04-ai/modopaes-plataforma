<?php
declare(strict_types=1);

namespace App\Core;

/** Token contra falsificación de peticiones (CSRF), uno por sesión, comparado en tiempo constante. */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function campo(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function valido(): bool
    {
        $enviado = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return is_string($enviado) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $enviado);
    }

    /** Corta la petición si el token no es válido. */
    public static function exigir(): void
    {
        if (!self::valido()) {
            http_response_code(419);
            View::render('error', ['titulo' => 'Sesión vencida', 'mensaje' => 'El formulario venció. Vuelve atrás, recarga la página e inténtalo de nuevo.'], 'simple');
            exit;
        }
    }
}
