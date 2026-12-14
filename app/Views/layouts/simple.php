<?php use App\Core\App; ?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e(($titulo ?? '') ? $titulo . ' · ' : '') ?><?= e(App::config('app.nombre', 'ModoPAESMate')) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>">
</head>
<body class="fondo-simple">
<main class="container py-5"><?= $contenido ?></main>
</body>
</html>
