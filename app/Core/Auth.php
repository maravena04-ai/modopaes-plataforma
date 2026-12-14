<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Autenticación y autorización.
 * - Contraseñas con password_hash (bcrypt/argon según PHP) y rehash automático.
 * - Bloqueo de la cuenta tras N intentos fallidos y límite de intentos por IP.
 * - Mismo mensaje y tiempo parecido si el correo no existe (no revela qué cuentas hay).
 * - Permisos por rol y módulo: ver, crear, editar, eliminar.
 */
final class Auth
{
    private static ?array $usuario = null;
    private static ?array $permisos = null;

    /** Devuelve '' si entra, o el mensaje de error. */
    public static function intentar(string $email, string $clave): string
    {
        $ip = Request::ip();
        $maxIp = (int)App::config('seguridad.max_intentos_ip', 20);
        $fallosIp = (int)Database::valor(
            'SELECT COUNT(*) FROM login_intentos WHERE ip = ? AND exito = 0 AND fecha > ?',
            [$ip, date('Y-m-d H:i:s', time() - 900)]
        );
        if ($fallosIp >= $maxIp) {
            return 'Demasiados intentos desde esta conexión. Espera 15 minutos.';
        }
        $email = mb_strtolower(trim($email));
        $u = Database::fila('SELECT * FROM usuarios WHERE email = ?', [$email]);
        $falso = '$2y$10$cBARjqdguQlj0rPbgNkQo.WGKFUZONwnCVrqwDVAGIOd1eTdVD57i'; // tiempo constante si no existe
        $ok = password_verify($clave, $u['password_hash'] ?? $falso);
        $mensaje = 'Correo o contraseña incorrectos.';

        if ($u && $u['bloqueado_hasta'] !== null && strtotime((string)$u['bloqueado_hasta']) > time()) {
            self::registrarIntento($ip, $email, false);
            return 'La cuenta está bloqueada por intentos fallidos. Inténtalo más tarde.';
        }
        if (!$u || !$ok || !(int)$u['activo']) {
            self::registrarIntento($ip, $email, false);
            if ($u && !$ok) {
                $n = (int)$u['intentos_fallidos'] + 1;
                $bloqueo = $n >= (int)App::config('seguridad.max_intentos', 5)
                    ? date('Y-m-d H:i:s', time() + 60 * (int)App::config('seguridad.bloqueo_minutos', 15)) : null;
                Database::consulta('UPDATE usuarios SET intentos_fallidos = ?, bloqueado_hasta = ? WHERE id = ?',
                    [$bloqueo ? 0 : $n, $bloqueo, $u['id']]);
            }
            return ($u && $ok && !(int)$u['activo']) ? 'La cuenta está desactivada.' : $mensaje;
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Database::consulta('UPDATE usuarios SET password_hash = ? WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), $u['id']]);
        }
        Database::consulta('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = ? WHERE id = ?',
            [date('Y-m-d H:i:s'), $u['id']]);
        self::registrarIntento($ip, $email, true);
        Sesion::regenerar();
        $_SESSION['usuario_id'] = (int)$u['id'];
        unset($_SESSION['_csrf']);
        Auditoria::registrar('ingreso', null, (string)$u['id']);
        return '';
    }

    private static function registrarIntento(string $ip, string $email, bool $exito): void
    {
        Database::consulta('INSERT INTO login_intentos (ip, email, exito, fecha) VALUES (?, ?, ?, ?)',
            [$ip, mb_substr($email, 0, 190), $exito ? 1 : 0, date('Y-m-d H:i:s')]);
    }

    public static function salir(): void
    {
        if (self::id()) {
            Auditoria::registrar('salida', null, (string)self::id());
        }
        Sesion::destruir();
    }

    public static function id(): ?int
    {
        return isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
    }

    public static function usuario(): ?array
    {
        if (self::$usuario === null && self::id()) {
            $u = Database::fila('SELECT u.id, u.nombre, u.email, u.rol_id, u.activo, u.debe_cambiar_clave, r.slug AS rol_slug, r.nombre AS rol_nombre
                                 FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = ?', [self::id()]);
            if (!$u || !(int)$u['activo']) {
                Sesion::destruir();
                return null;
            }
            self::$usuario = $u;
        }
        return self::$usuario;
    }

    /** Permisos del rol del usuario: [slug => ['ver'=>bool,...]] (solo módulos activos). */
    public static function permisos(): array
    {
        if (self::$permisos === null) {
            self::$permisos = [];
            $u = self::usuario();
            if ($u) {
                $filas = Database::filas('SELECT m.slug, p.ver, p.crear, p.editar, p.eliminar FROM permisos p
                                          JOIN modulos m ON m.id = p.modulo_id WHERE p.rol_id = ? AND m.activo = 1', [$u['rol_id']]);
                foreach ($filas as $f) {
                    self::$permisos[$f['slug']] = ['ver' => (bool)$f['ver'], 'crear' => (bool)$f['crear'],
                        'editar' => (bool)$f['editar'], 'eliminar' => (bool)$f['eliminar']];
                }
            }
        }
        return self::$permisos;
    }

    public static function puede(string $modulo, string $accion = 'ver'): bool
    {
        return (bool)(self::permisos()[$modulo][$accion] ?? false);
    }

    /** Exige sesión iniciada (y cambio de clave pendiente resuelto). */
    public static function exigirIngreso(): void
    {
        if (!self::usuario()) {
            $_SESSION['_volver'] = Request::ruta();
            header('Location: ' . App::url('ingresar'));
            exit;
        }
        if ((int)self::usuario()['debe_cambiar_clave'] && !in_array(Request::ruta(), ['perfil', 'perfil/clave', 'salir'], true)) {
            Sesion::aviso('Debes cambiar tu contraseña antes de continuar.', 'warning');
            header('Location: ' . App::url('perfil'));
            exit;
        }
    }

    public static function exigir(string $modulo, string $accion = 'ver'): void
    {
        self::exigirIngreso();
        if (!self::puede($modulo, $accion)) {
            http_response_code(403);
            View::render('error', ['titulo' => 'Sin permiso', 'mensaje' => 'Tu rol no tiene permiso para esta acción.']);
            exit;
        }
    }

    /** Reglas de contraseña: largo mínimo, letras y números. Devuelve '' si es válida. */
    public static function validarClave(string $clave): string
    {
        $min = (int)App::config('seguridad.largo_minimo_clave', 10);
        if (mb_strlen($clave) < $min) {
            return "La contraseña debe tener al menos $min caracteres.";
        }
        if (!preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) {
            return 'La contraseña debe tener letras y números.';
        }
        return '';
    }
}
