<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auditoria, Auth, Csrf, Database as DB, Request, Sesion, View};

final class AuthController
{
    public function formulario(): void
    {
        if (Auth::usuario()) {
            redirigir('');
        }
        View::render('auth/ingresar', ['error' => '', 'email' => ''], 'simple');
    }

    public function ingresar(): void
    {
        Csrf::exigir();
        $email = Request::post('email');
        $error = Auth::intentar($email, (string)($_POST['clave'] ?? ''));
        if ($error) {
            usleep(random_int(200000, 500000)); // frena los intentos automáticos
            View::render('auth/ingresar', ['error' => $error, 'email' => $email], 'simple');
            return;
        }
        $volver = $_SESSION['_volver'] ?? '';
        unset($_SESSION['_volver']);
        redirigir(preg_match('#^[A-Za-z0-9_\-/]*$#', (string)$volver) ? (string)$volver : '');
    }

    public function salir(): void
    {
        Csrf::exigir();
        Auth::salir();
        redirigir('ingresar');
    }

    public function perfil(): void
    {
        Auth::exigirIngreso();
        View::render('auth/perfil', ['u' => Auth::usuario(), 'error' => '']);
    }

    public function cambiarClave(): void
    {
        Auth::exigirIngreso();
        Csrf::exigir();
        $u = Auth::usuario();
        $hash = (string)DB::valor('SELECT password_hash FROM usuarios WHERE id = ?', [$u['id']]);
        $actual = (string)($_POST['actual'] ?? '');
        $nueva = (string)($_POST['nueva'] ?? '');
        $error = '';
        if (!password_verify($actual, $hash)) {
            $error = 'La contraseña actual no es correcta.';
        } elseif ($nueva !== (string)($_POST['repetir'] ?? '')) {
            $error = 'Las contraseñas nuevas no coinciden.';
        } elseif ($nueva === $actual) {
            $error = 'La nueva contraseña debe ser distinta de la actual.';
        } else {
            $error = Auth::validarClave($nueva);
        }
        if ($error) {
            View::render('auth/perfil', ['u' => $u, 'error' => $error]);
            return;
        }
        DB::consulta('UPDATE usuarios SET password_hash = ?, debe_cambiar_clave = 0, actualizado_en = ? WHERE id = ?',
            [password_hash($nueva, PASSWORD_DEFAULT), date('Y-m-d H:i:s'), $u['id']]);
        Sesion::regenerar();
        Auditoria::registrar('cambio_clave', 'usuarios', (string)$u['id']);
        Sesion::aviso('Contraseña actualizada.');
        redirigir('');
    }
}
