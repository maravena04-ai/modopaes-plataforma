<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Dibuja app/Views/<vista>.php dentro de app/Views/layouts/<layout>.php. */
    public static function render(string $vista, array $datos = [], string $layout = 'principal'): void
    {
        $archivo = dirname(__DIR__) . '/Views/' . $vista . '.php';
        if (!is_file($archivo)) {
            throw new \RuntimeException('Vista no encontrada: ' . $vista);
        }
        extract($datos, EXTR_SKIP);
        ob_start();
        require $archivo;
        $contenido = ob_get_clean();
        require dirname(__DIR__) . '/Views/layouts/' . $layout . '.php';
    }

    public static function json($datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
