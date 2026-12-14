<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auditoria, Auth, Csrf, Database as DB, Sesion, View};

/** Matriz de permisos de un rol: qué módulos ve y qué opciones del CRUD puede usar en cada uno. */
final class RolesController
{
    private const ACCIONES = ['ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Eliminar'];

    public function permisos(string $id): void
    {
        Auth::exigir('roles', 'editar');
        $rol = DB::fila('SELECT * FROM roles WHERE id = ?', [$id]);
        if (!$rol) {
            http_response_code(404);
            View::render('error', ['titulo' => 'No encontrado', 'mensaje' => 'El rol no existe.']);
            return;
        }
        $modulos = DB::filas('SELECT m.*, COALESCE(p.ver,0) ver, COALESCE(p.crear,0) crear, COALESCE(p.editar,0) editar, COALESCE(p.eliminar,0) eliminar
                              FROM modulos m LEFT JOIN permisos p ON p.modulo_id = m.id AND p.rol_id = ? ORDER BY m.orden', [$id]);
        View::render('roles/permisos', ['rol' => $rol, 'modulos' => $modulos, 'acciones' => self::ACCIONES]);
    }

    public function guardarPermisos(string $id): void
    {
        Auth::exigir('roles', 'editar');
        Csrf::exigir();
        $rol = DB::fila('SELECT * FROM roles WHERE id = ?', [$id]);
        if (!$rol) {
            redirigir('roles');
        }
        $marcados = is_array($_POST['p'] ?? null) ? $_POST['p'] : [];
        $modulos = DB::filas('SELECT id, slug FROM modulos');
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        try {
            DB::consulta('DELETE FROM permisos WHERE rol_id = ?', [$id]);
            foreach ($modulos as $m) {
                $p = is_array($marcados[$m['id']] ?? null) ? $marcados[$m['id']] : [];
                $v = [];
                foreach (array_keys(self::ACCIONES) as $a) {
                    $v[$a] = isset($p[$a]) ? 1 : 0;
                }
                if ($v['crear'] || $v['editar'] || $v['eliminar']) {
                    $v['ver'] = 1; // sin «ver» no se llega a las demás opciones
                }
                // el rol propio no puede perder el acceso a «Roles y permisos» (evita quedar sin administración)
                if ((int)$id === (int)Auth::usuario()['rol_id'] && $m['slug'] === 'roles') {
                    $v['ver'] = $v['editar'] = 1;
                }
                if (array_sum($v)) {
                    DB::consulta('INSERT INTO permisos (rol_id, modulo_id, ver, crear, editar, eliminar) VALUES (?, ?, ?, ?, ?, ?)',
                        [$id, $m['id'], $v['ver'], $v['crear'], $v['editar'], $v['eliminar']]);
                }
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        Auditoria::registrar('permisos', 'roles', $id);
        Sesion::aviso('Permisos del rol «' . $rol['nombre'] . '» guardados.');
        redirigir('roles');
    }
}
