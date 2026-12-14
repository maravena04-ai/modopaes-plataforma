<?php
declare(strict_types=1);

// Controlador frontal: toda petición entra por aquí.
$raiz = dirname(__DIR__);

spl_autoload_register(static function (string $clase) use ($raiz): void {
    if (strncmp($clase, 'App\\', 4) !== 0) {
        return;
    }
    $archivo = $raiz . '/app/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});
require $raiz . '/app/helpers.php';

App\Core\App::iniciar($raiz);
App\Core\Router::despachar(App\Core\Request::ruta());
