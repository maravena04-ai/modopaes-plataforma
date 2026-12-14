<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\{AuthController, CrudController, InicioController, RolesController};
use App\Models\Modulo;

/**
 * Rutas (todas pasan por public/index.php):
 *   ingresar (GET/POST) · salir (POST) · perfil (GET) · perfil/clave (POST)
 *   roles/permisos/{id} (GET/POST)
 *   {modulo} · {modulo}/datos · {modulo}/ver/{id} · {modulo}/nuevo · {modulo}/guardar (POST)
 *   {modulo}/editar/{id} · {modulo}/actualizar/{id} (POST) · {modulo}/eliminar/{id} (POST)
 */
final class Router
{
    public static function despachar(string $ruta): void
    {
        $p = $ruta === '' ? [] : explode('/', $ruta);
        $post = Request::esPost();
        $a = $p[0] ?? '';

        if ($a === '') {
            (new InicioController())->index();
            return;
        }
        if ($a === 'ingresar') {
            $post ? (new AuthController())->ingresar() : (new AuthController())->formulario();
            return;
        }
        if ($a === 'salir' && $post) {
            (new AuthController())->salir();
            return;
        }
        if ($a === 'perfil') {
            if (($p[1] ?? '') === 'clave' && $post) {
                (new AuthController())->cambiarClave();
            } else {
                (new AuthController())->perfil();
            }
            return;
        }
        if ($a === 'roles' && ($p[1] ?? '') === 'permisos' && isset($p[2])) {
            $post ? (new RolesController())->guardarPermisos($p[2]) : (new RolesController())->permisos($p[2]);
            return;
        }
        if (Modulo::existe($a)) {
            $c = new CrudController($a);
            $accion = $p[1] ?? '';
            $id = isset($p[2]) ? implode('/', array_slice($p, 2)) : null;
            $tabla = [
                ''           => ['GET', false, 'index'],
                'datos'      => ['GET', false, 'datos'],
                'nuevo'      => ['GET', false, 'nuevo'],
                'guardar'    => ['POST', false, 'guardar'],
                'ver'        => ['GET', true, 'ver'],
                'editar'     => ['GET', true, 'editar'],
                'actualizar' => ['POST', true, 'actualizar'],
                'eliminar'   => ['POST', true, 'eliminar'],
            ];
            if (isset($tabla[$accion]) && Request::metodo() === $tabla[$accion][0] && ($tabla[$accion][1] === ($id !== null))) {
                $metodo = $tabla[$accion][2];
                $tabla[$accion][1] ? $c->$metodo($id) : $c->$metodo();
                return;
            }
        }
        http_response_code(404);
        View::render('error', ['titulo' => 'Página no encontrada', 'mensaje' => 'La dirección no existe.'], Auth::usuario() ? 'principal' : 'simple');
    }
}
