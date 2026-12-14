<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Csrf;

/** Escapa texto para HTML. Usar SIEMPRE al imprimir datos. */
function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $ruta = ''): string
{
    return App::url($ruta);
}

function csrf_campo(): string
{
    return Csrf::campo();
}

function redirigir(string $ruta): void
{
    header('Location: ' . App::url($ruta));
    exit;
}
