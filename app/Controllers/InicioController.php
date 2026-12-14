<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Database as DB, View};

final class InicioController
{
    public function index(): void
    {
        Auth::exigirIngreso();
        $cifras = [];
        foreach (['contenidos' => 'Contenidos', 'subtemas' => 'Subtemas', 'ejercicios' => 'Ejercicios', 'items' => 'Preguntas', 'figuras' => 'Figuras', 'usuarios' => 'Usuarios'] as $t => $n) {
            if (Auth::puede($t)) {
                $cifras[] = ['modulo' => $t, 'nombre' => $n, 'total' => (int)DB::valor('SELECT COUNT(*) FROM `' . $t . '`')];
            }
        }
        View::render('inicio', ['cifras' => $cifras]);
    }
}
