<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auditoria, Auth, Csrf, Database as DB, Request, Sesion, View};
use App\Models\Modulo;

/**
 * Un solo controlador para todos los módulos de app/Config/modulos.php.
 * Cada acción revisa el permiso del rol (ver, crear, editar, eliminar) antes de hacer nada.
 */
final class CrudController
{
    private Modulo $m;

    public function __construct(string $slug)
    {
        $this->m = new Modulo($slug);
    }

    public function index(): void
    {
        Auth::exigir($this->m->slug, 'ver');
        View::render('crud/index', ['m' => $this->m]);
    }

    /** Respuesta JSON para DataTables (procesamiento en el servidor). */
    public function datos(): void
    {
        Auth::exigir($this->m->slug, 'ver');
        $orden = $_GET['order'][0] ?? [];
        [$total, $filtrado, $filas] = $this->m->pagina(
            (int)($_GET['start'] ?? 0),
            (int)($_GET['length'] ?? 25),
            mb_substr(is_string($_GET['search']['value'] ?? null) ? $_GET['search']['value'] : '', 0, 100),
            (int)($orden['column'] ?? -1),
            (string)($orden['dir'] ?? 'asc')
        );
        $cols = $this->m->columnasLista();
        $campos = $this->m->def['campos'];
        $textos = [];
        foreach ($cols as $c) {
            if (($campos[$c]['tipo'] ?? '') === 'select') {
                $textos[$c] = $this->m->opcionesFuente($campos[$c]);
            }
        }
        $data = [];
        foreach ($filas as $f) {
            $fila = [];
            foreach ($cols as $c) {
                $v = $f[$c];
                $tipo = $campos[$c]['tipo'] ?? 'text';
                if ($tipo === 'checkbox') {
                    $v = (int)$v ? 'Sí' : 'No';
                } elseif (isset($textos[$c][(string)$v])) {
                    $v = $textos[$c][(string)$v];
                }
                $v = (string)($v ?? '');
                $fila[] = mb_strlen($v) > 140 ? mb_substr($v, 0, 140) . '…' : $v; // se escapa en el navegador
            }
            $fila[] = (string)$f[$this->m->pk()];
            $data[] = $fila;
        }
        View::json(['draw' => (int)($_GET['draw'] ?? 0), 'recordsTotal' => $total, 'recordsFiltered' => $filtrado, 'data' => $data]);
    }

    public function ver(string $id): void
    {
        Auth::exigir($this->m->slug, 'ver');
        $r = $this->registro($id);
        View::render('crud/ver', ['m' => $this->m, 'r' => $r]);
    }

    public function nuevo(): void
    {
        $this->exigirEscritura('crear');
        View::render('crud/form', ['m' => $this->m, 'r' => [], 'errores' => [], 'esNuevo' => true]);
    }

    public function guardar(): void
    {
        $this->exigirEscritura('crear');
        Csrf::exigir();
        [$datos, $errores] = $this->m->preparar($_POST, true);
        if ($errores) {
            View::render('crud/form', ['m' => $this->m, 'r' => $_POST, 'errores' => $errores, 'esNuevo' => true]);
            return;
        }
        $id = $this->m->crear($datos);
        Auditoria::registrar('crear', $this->m->slug, $id);
        Sesion::aviso(ucfirst($this->m->def['singular']) . ' creado.');
        redirigir($this->m->slug);
    }

    public function editar(string $id): void
    {
        $this->exigirEscritura('editar');
        View::render('crud/form', ['m' => $this->m, 'r' => $this->registro($id), 'errores' => [], 'esNuevo' => false]);
    }

    public function actualizar(string $id): void
    {
        $this->exigirEscritura('editar');
        Csrf::exigir();
        $actual = $this->registro($id);
        [$datos, $errores] = $this->m->preparar($_POST, false, $id);
        if ($msg = $this->protegerseASiMismo($id, $datos)) {
            $errores['_'] = $msg;
        }
        if ($errores) {
            View::render('crud/form', ['m' => $this->m, 'r' => array_merge($actual, $_POST), 'errores' => $errores, 'esNuevo' => false]);
            return;
        }
        if ($this->m->slug === 'usuarios') {
            $datos['actualizado_en'] = date('Y-m-d H:i:s');
        }
        $this->m->actualizar($id, $datos);
        Auditoria::registrar('editar', $this->m->slug, $id);
        Sesion::aviso(ucfirst($this->m->def['singular']) . ' actualizado.');
        redirigir($this->m->slug);
    }

    public function eliminar(string $id): void
    {
        $this->exigirEscritura('eliminar');
        Csrf::exigir();
        $r = $this->registro($id);
        $msg = '';
        if ($this->m->slug === 'usuarios' && (int)$id === Auth::id()) {
            $msg = 'No puedes eliminar tu propio usuario.';
        } elseif ($this->m->slug === 'roles' && (int)($r['es_sistema'] ?? 0)) {
            $msg = 'Los roles del sistema no se eliminan (puedes quitarles permisos).';
        } elseif ($this->m->slug === 'roles' && (int)DB::valor('SELECT COUNT(*) FROM usuarios WHERE rol_id = ?', [$id]) > 0) {
            $msg = 'Hay usuarios con este rol: cámbialos de rol antes de eliminarlo.';
        }
        if ($msg) {
            Sesion::aviso($msg, 'danger');
            redirigir($this->m->slug);
        }
        try {
            $this->m->eliminar($id);
        } catch (\PDOException $e) {
            Sesion::aviso('No se puede eliminar: otros registros dependen de este.', 'danger');
            redirigir($this->m->slug);
        }
        Auditoria::registrar('eliminar', $this->m->slug, $id);
        Sesion::aviso(ucfirst($this->m->def['singular']) . ' eliminado.');
        redirigir($this->m->slug);
    }

    private function exigirEscritura(string $accion): void
    {
        Auth::exigir($this->m->slug, $accion);
        if (!empty($this->m->def['solo_lectura'])) {
            http_response_code(403);
            View::render('error', ['titulo' => 'Solo lectura', 'mensaje' => 'Este módulo no se modifica desde la plataforma.']);
            exit;
        }
    }

    private function registro(string $id): array
    {
        $r = $this->m->buscar($id);
        if (!$r) {
            http_response_code(404);
            View::render('error', ['titulo' => 'No encontrado', 'mensaje' => 'El registro no existe.']);
            exit;
        }
        return $r;
    }

    /** Un administrador no puede desactivarse ni quitarse el rol a sí mismo (quedaría sin acceso). */
    private function protegerseASiMismo(string $id, array $datos): string
    {
        if ($this->m->slug !== 'usuarios' || (int)$id !== Auth::id()) {
            return '';
        }
        if (isset($datos['activo']) && !(int)$datos['activo']) {
            return 'No puedes desactivar tu propio usuario.';
        }
        if (isset($datos['rol_id']) && (int)$datos['rol_id'] !== (int)Auth::usuario()['rol_id']) {
            return 'No puedes cambiar tu propio rol.';
        }
        return '';
    }
}
