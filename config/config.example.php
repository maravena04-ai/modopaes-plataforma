<?php
/**
 * Copia este archivo como config/config.php y completa los datos de tu cPanel.
 * config/config.php NO se sube a Git (tiene la clave de la base de datos).
 */
return [
    'app' => [
        'nombre'    => 'ModoPAESMate',
        // URL pública sin barra final, por ejemplo https://tudominio.cl o https://tudominio.cl/plataforma
        'url'       => 'https://tudominio.cl',
        'zona'      => 'America/Santiago',
        'debug'     => false, // true solo mientras pruebas: muestra los errores en pantalla
    ],
    'db' => [
        'host'     => 'localhost',
        'puerto'   => 3306,
        'nombre'   => 'usuariocpanel_modopaes',
        'usuario'  => 'usuariocpanel_modopaes',
        'clave'    => 'CAMBIA_ESTA_CLAVE',
        'charset'  => 'utf8mb4',
    ],
    'seguridad' => [
        'sesion_minutos'      => 30, // cierre por inactividad
        'max_intentos'        => 5,  // intentos fallidos antes de bloquear la cuenta
        'bloqueo_minutos'     => 15,
        'max_intentos_ip'     => 20, // intentos fallidos por IP en 15 minutos
        'largo_minimo_clave'  => 10,
    ],
];
