<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/** Conexión única PDO a MySQL con consultas preparadas (sin emulación) y errores como excepciones. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = App::config('db');
            // 'dsn' solo se usa en las pruebas automáticas (SQLite); en cPanel se usan host, puerto y nombre
            $dsn = $c['dsn'] ?? sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], (int)$c['puerto'], $c['nombre'], $c['charset'] ?? 'utf8mb4');
            self::$pdo = new PDO($dsn, $c['usuario'] ?? null, $c['clave'] ?? null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /** Para pruebas: usar otra conexión (por ejemplo SQLite en memoria). */
    public static function usar(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function consulta(string $sql, array $params = []): \PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function fila(string $sql, array $params = []): ?array
    {
        $f = self::consulta($sql, $params)->fetch();
        return $f === false ? null : $f;
    }

    public static function filas(string $sql, array $params = []): array
    {
        return self::consulta($sql, $params)->fetchAll();
    }

    public static function valor(string $sql, array $params = [])
    {
        $v = self::consulta($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Nombre de tabla o columna ya validado contra la configuración, entre comillas invertidas. */
    public static function id(string $nombre): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $nombre)) {
            throw new \InvalidArgumentException('Identificador no válido');
        }
        return '`' . $nombre . '`';
    }
}
