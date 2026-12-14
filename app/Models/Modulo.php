<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

/**
 * Modelo genérico de un módulo CRUD: lee su definición de app/Config/modulos.php y arma las consultas
 * con nombres de tabla y columna tomados SOLO de esa definición (nunca de la petición).
 */
final class Modulo
{
    private static ?array $defs = null;
    public string $slug;
    public array $def;

    public static function definiciones(): array
    {
        if (self::$defs === null) {
            self::$defs = require dirname(__DIR__) . '/Config/modulos.php';
        }
        return self::$defs;
    }

    public static function existe(string $slug): bool
    {
        return isset(self::definiciones()[$slug]);
    }

    public function __construct(string $slug)
    {
        if (!self::existe($slug)) {
            throw new \InvalidArgumentException('Módulo desconocido');
        }
        $this->slug = $slug;
        $this->def = self::definiciones()[$slug];
    }

    public function tabla(): string
    {
        return DB::id($this->def['tabla']);
    }

    public function pk(): string
    {
        return $this->def['pk'];
    }

    /** Columnas visibles en la tabla (DataTables), en orden. */
    public function columnasLista(): array
    {
        return array_keys(array_filter($this->def['campos'], static fn($c) => !empty($c['lista'])));
    }

    public function camposFormulario(): array
    {
        return array_filter($this->def['campos'], static fn($c) => ($c['formulario'] ?? true) !== false);
    }

    /** Textos para los select con fuente (otra tabla). */
    public function opcionesFuente(array $campo): array
    {
        if (!empty($campo['opciones'])) {
            return $campo['opciones'];
        }
        if (empty($campo['fuente'])) {
            return [];
        }
        [$t, $v, $x] = $campo['fuente'];
        $filas = DB::filas('SELECT ' . DB::id($v) . ' AS v, ' . DB::id($x) . ' AS t FROM ' . DB::id($t) . ' ORDER BY ' . DB::id($v));
        $out = [];
        foreach ($filas as $f) {
            $out[(string)$f['v']] = $f['v'] . ' · ' . $f['t'];
        }
        return $out;
    }

    public function buscar(string $id): ?array
    {
        return DB::fila('SELECT * FROM ' . $this->tabla() . ' WHERE ' . DB::id($this->pk()) . ' = ?', [$id]);
    }

    /**
     * Datos para DataTables en modo servidor (sirve para tablas de decenas de miles de filas).
     * $orden y $dir vienen de la petición pero se validan contra las columnas de la lista.
     */
    public function pagina(int $inicio, int $largo, string $buscar, int $colOrden, string $dir): array
    {
        $cols = $this->columnasLista();
        $tabla = $this->tabla();
        $total = (int)DB::valor("SELECT COUNT(*) FROM $tabla");
        $where = '';
        $params = [];
        $buscables = array_keys(array_filter($this->def['campos'], static fn($c) => !empty($c['buscar'])));
        if ($buscar !== '' && $buscables) {
            $partes = [];
            foreach ($buscables as $c) {
                $partes[] = DB::id($c) . ' LIKE ?';
                $params[] = '%' . addcslashes($buscar, '%_\\') . '%';
            }
            $where = ' WHERE (' . implode(' OR ', $partes) . ')';
        }
        $filtrado = $where ? (int)DB::valor("SELECT COUNT(*) FROM $tabla$where", $params) : $total;
        $colSql = $cols[$colOrden] ?? ($this->def['orden'][0] ?? $this->pk());
        $dirSql = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';
        if (!isset($cols[$colOrden]) && isset($this->def['orden'][1])) {
            $dirSql = strtolower($this->def['orden'][1]) === 'desc' ? 'DESC' : 'ASC';
        }
        $largo = max(1, min(200, $largo));
        $inicio = max(0, $inicio);
        $sel = implode(', ', array_map([DB::class, 'id'], array_unique(array_merge([$this->pk()], $cols))));
        $filas = DB::filas("SELECT $sel FROM $tabla$where ORDER BY " . DB::id($colSql) . " $dirSql LIMIT $largo OFFSET $inicio", $params);
        return [$total, $filtrado, $filas];
    }

    /**
     * Valida y prepara los datos del formulario. Devuelve [datos, errores].
     * $esNuevo controla la clave primaria y la contraseña obligatoria.
     */
    public function preparar(array $entrada, bool $esNuevo, ?string $idActual = null): array
    {
        $datos = [];
        $errores = [];
        foreach ($this->camposFormulario() as $col => $c) {
            $tipo = $c['tipo'] ?? 'text';
            if ($col === $this->pk() && !$esNuevo) {
                continue; // la clave no se cambia al editar
            }
            if ($tipo === 'checkbox') {
                $datos[$col] = isset($entrada[$col]) ? 1 : 0;
                continue;
            }
            $v = $entrada[$col] ?? '';
            $v = is_string($v) ? trim($v) : '';
            if ($tipo === 'password') {
                if ($v === '') {
                    if ($esNuevo) {
                        $errores[$col] = 'La contraseña es obligatoria.';
                    }
                    continue;
                }
                $msg = \App\Core\Auth::validarClave($v);
                if ($msg) {
                    $errores[$col] = $msg;
                    continue;
                }
                $datos[$col] = password_hash($v, PASSWORD_DEFAULT);
                continue;
            }
            if ($v === '') {
                if (!empty($c['requerido'])) {
                    $errores[$col] = 'Este campo es obligatorio.';
                }
                $datos[$col] = null;
                continue;
            }
            if (!empty($c['largo']) && mb_strlen($v) > (int)$c['largo']) {
                $errores[$col] = 'Máximo ' . (int)$c['largo'] . ' caracteres.';
            }
            if ($tipo === 'number' && !is_numeric($v)) {
                $errores[$col] = 'Debe ser un número.';
            }
            if ($tipo === 'email') {
                $v = mb_strtolower($v);
                if (!filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    $errores[$col] = 'Correo no válido.';
                }
            }
            if ($tipo === 'json') {
                json_decode($v);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $errores[$col] = 'El JSON no es válido: ' . json_last_error_msg();
                }
            }
            if ($tipo === 'select') {
                $ops = $this->opcionesFuente($c);
                if (!array_key_exists($v, $ops)) {
                    $errores[$col] = 'Elige una opción de la lista.';
                }
            }
            if (!empty($c['unico']) && !isset($errores[$col])) {
                $sql = 'SELECT COUNT(*) FROM ' . $this->tabla() . ' WHERE ' . DB::id($col) . ' = ?';
                $p = [$v];
                if (!$esNuevo) {
                    $sql .= ' AND ' . DB::id($this->pk()) . ' <> ?';
                    $p[] = $idActual;
                }
                if ((int)DB::valor($sql, $p) > 0) {
                    $errores[$col] = 'Ya existe un registro con este valor.';
                }
            }
            $datos[$col] = $v;
        }
        if ($esNuevo && empty($this->def['pk_auto']) && !isset($errores[$this->pk()]) && !empty($datos[$this->pk()])
            && $this->buscar((string)$datos[$this->pk()])) {
            $errores[$this->pk()] = 'Ya existe un registro con este código.';
        }
        return [$datos, $errores];
    }

    public function crear(array $datos): string
    {
        $cols = array_keys($datos);
        $sql = 'INSERT INTO ' . $this->tabla() . ' (' . implode(', ', array_map([DB::class, 'id'], $cols)) . ') VALUES ('
            . implode(', ', array_fill(0, count($cols), '?')) . ')';
        DB::consulta($sql, array_values($datos));
        return !empty($this->def['pk_auto']) ? (string)DB::pdo()->lastInsertId() : (string)$datos[$this->pk()];
    }

    public function actualizar(string $id, array $datos): void
    {
        if (!$datos) {
            return;
        }
        $set = implode(', ', array_map(static fn($c) => DB::id($c) . ' = ?', array_keys($datos)));
        DB::consulta('UPDATE ' . $this->tabla() . " SET $set WHERE " . DB::id($this->pk()) . ' = ?', array_merge(array_values($datos), [$id]));
    }

    public function eliminar(string $id): void
    {
        DB::consulta('DELETE FROM ' . $this->tabla() . ' WHERE ' . DB::id($this->pk()) . ' = ?', [$id]);
    }
}
