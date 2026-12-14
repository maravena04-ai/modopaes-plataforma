<?php
declare(strict_types=1);

namespace App\Core;

final class Auditoria
{
    public static function registrar(string $accion, ?string $modulo = null, ?string $registro = null, ?string $detalle = null): void
    {
        try {
            Database::consulta('INSERT INTO auditoria (usuario_id, accion, modulo, registro_id, detalle, ip, fecha) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [Auth::id(), $accion, $modulo, $registro !== null ? mb_substr($registro, 0, 60) : null,
                    $detalle !== null ? mb_substr($detalle, 0, 255) : null, Request::ip(), date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
            error_log('Auditoría: ' . $e->getMessage()); // la auditoría nunca debe romper la acción
        }
    }
}
