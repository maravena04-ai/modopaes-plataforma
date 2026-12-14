<?php
// Enrutador para el servidor de pruebas de PHP (php -S): imita el .htaccess de public/.
$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$archivo = dirname(__DIR__) . '/public' . $ruta;
if ($ruta !== '/' && is_file($archivo)) {
    if (substr($ruta, -4) === '.php') { require $archivo; return true; }
    return false;
}
$_GET['url'] = ltrim($ruta, '/');
require dirname(__DIR__) . '/public/index.php';
