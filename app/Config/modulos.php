<?php
/**
 * Definición de los módulos CRUD. Cada clave es el «slug» del módulo (debe existir también en la tabla `modulos`).
 *
 *  tabla, pk, pk_auto (true si la clave es AUTO_INCREMENT), titulo, singular
 *  solo_lectura: true para módulos que no se editan desde la plataforma (auditoría)
 *  campos: nombre_columna => [
 *     etiqueta, tipo (text, textarea, number, select, checkbox, email, password, json, datetime),
 *     lista (se muestra en la tabla), buscar (entra en la búsqueda), requerido, largo (máximo),
 *     opciones ([valor => texto]) o fuente ([tabla, columna_valor, columna_texto]) para los select,
 *     formulario (false = no aparece en el formulario), unico (true = no se puede repetir), ayuda
 *  ]
 *  orden: [columna, 'asc'|'desc'] por defecto en la tabla.
 *
 * Para agregar un módulo nuevo: crea la tabla, agrégalo aquí y en la tabla `modulos`, y asigna sus permisos en
 * «Roles y permisos». No hace falta escribir otro controlador.
 */
$estados = ['pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'];
$dificultad = ['B' => 'Básica', 'M' => 'Media', 'A' => 'Alta'];

return [
    'niveles' => [
        'tabla' => 'niveles', 'pk' => 'codigo', 'pk_auto' => false, 'titulo' => 'Niveles', 'singular' => 'nivel',
        'orden' => ['orden', 'asc'],
        'campos' => [
            'codigo' => ['etiqueta' => 'Código', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 4],
            'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 40],
            'orden'  => ['etiqueta' => 'Orden', 'tipo' => 'number', 'lista' => true],
        ],
    ],
    'ejes' => [
        'tabla' => 'ejes', 'pk' => 'codigo', 'pk_auto' => false, 'titulo' => 'Ejes', 'singular' => 'eje',
        'orden' => ['codigo', 'asc'],
        'campos' => [
            'codigo' => ['etiqueta' => 'Código', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 4],
            'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 60],
        ],
    ],
    'contenidos' => [
        'tabla' => 'contenidos', 'pk' => 'id', 'pk_auto' => false, 'titulo' => 'Contenidos', 'singular' => 'contenido',
        'orden' => ['id', 'asc'],
        'campos' => [
            'id'         => ['etiqueta' => 'Código', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 20, 'ayuda' => 'Ej.: 7B-NUM-ENT'],
            'nivel'      => ['etiqueta' => 'Nivel', 'tipo' => 'select', 'fuente' => ['niveles', 'codigo', 'nombre'], 'lista' => true, 'requerido' => true],
            'eje'        => ['etiqueta' => 'Eje', 'tipo' => 'select', 'fuente' => ['ejes', 'codigo', 'nombre'], 'lista' => true, 'requerido' => true],
            'titulo'     => ['etiqueta' => 'Título', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 200],
            'oa_numero'  => ['etiqueta' => 'OA', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'largo' => 40],
            'oa_oficial' => ['etiqueta' => 'Texto del OA', 'tipo' => 'textarea'],
            'orden'      => ['etiqueta' => 'Orden', 'tipo' => 'number'],
        ],
    ],
    'subtemas' => [
        'tabla' => 'subtemas', 'pk' => 'id', 'pk_auto' => false, 'titulo' => 'Subtemas', 'singular' => 'subtema',
        'orden' => ['id', 'asc'],
        'campos' => [
            'id'           => ['etiqueta' => 'Código', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 24, 'ayuda' => 'Ej.: 7B-NUM-ENT-01'],
            'contenido_id' => ['etiqueta' => 'Contenido', 'tipo' => 'select', 'fuente' => ['contenidos', 'id', 'titulo'], 'lista' => true, 'buscar' => true, 'requerido' => true],
            'nombre'       => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 200],
            'orden'        => ['etiqueta' => 'Orden', 'tipo' => 'number', 'lista' => true],
        ],
    ],
    'teoria' => [
        'tabla' => 'teoria', 'pk' => 'id', 'pk_auto' => true, 'titulo' => 'Teoría', 'singular' => 'bloque de teoría',
        'orden' => ['subtema_id', 'asc'],
        'campos' => [
            'id'         => ['etiqueta' => 'N.°', 'tipo' => 'number', 'lista' => true, 'formulario' => false],
            'subtema_id' => ['etiqueta' => 'Subtema', 'tipo' => 'select', 'fuente' => ['subtemas', 'id', 'nombre'], 'lista' => true, 'buscar' => true, 'requerido' => true],
            'tipo'       => ['etiqueta' => 'Tipo', 'tipo' => 'select', 'opciones' => ['basica' => 'Básica', 'ampliada' => 'Ampliada'], 'lista' => true, 'requerido' => true],
            'titulo'     => ['etiqueta' => 'Título', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'largo' => 200],
            'datos'      => ['etiqueta' => 'Contenido (JSON)', 'tipo' => 'json', 'ayuda' => 'Definiciones, pasos, ejemplos y error frecuente, en formato JSON.'],
        ],
    ],
    'ejercicios' => [
        'tabla' => 'ejercicios', 'pk' => 'id', 'pk_auto' => false, 'titulo' => 'Ejercicios', 'singular' => 'ejercicio',
        'orden' => ['id', 'asc'],
        'campos' => [
            'id'              => ['etiqueta' => 'Código', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 30],
            'subtema_id'      => ['etiqueta' => 'Subtema', 'tipo' => 'select', 'fuente' => ['subtemas', 'id', 'nombre'], 'lista' => true, 'buscar' => true, 'requerido' => true],
            'dificultad'      => ['etiqueta' => 'Dificultad', 'tipo' => 'select', 'opciones' => $dificultad, 'lista' => true],
            'actividad'       => ['etiqueta' => 'Actividad', 'tipo' => 'text', 'lista' => true, 'largo' => 40],
            'habilidad'       => ['etiqueta' => 'Habilidad', 'tipo' => 'text', 'largo' => 40],
            'instruccion'     => ['etiqueta' => 'Instrucción', 'tipo' => 'textarea'],
            'enunciado'       => ['etiqueta' => 'Enunciado', 'tipo' => 'textarea', 'lista' => true, 'buscar' => true, 'requerido' => true, 'matematica' => true],
            'solucion'        => ['etiqueta' => 'Solución', 'tipo' => 'textarea', 'matematica' => true],
            'verificado'      => ['etiqueta' => 'Verificado', 'tipo' => 'checkbox'],
            'estado_revision' => ['etiqueta' => 'Revisión', 'tipo' => 'select', 'opciones' => $estados, 'lista' => true],
            'origen'          => ['etiqueta' => 'Origen', 'tipo' => 'text', 'largo' => 60],
        ],
    ],
    'items' => [
        'tabla' => 'items', 'pk' => 'id', 'pk_auto' => false, 'titulo' => 'Preguntas (ítems)', 'singular' => 'pregunta',
        'orden' => ['id', 'asc'],
        'campos' => [
            'id'              => ['etiqueta' => 'Código', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 30],
            'subtema_id'      => ['etiqueta' => 'Subtema', 'tipo' => 'select', 'fuente' => ['subtemas', 'id', 'nombre'], 'lista' => true, 'buscar' => true, 'requerido' => true],
            'tipo'            => ['etiqueta' => 'Tipo', 'tipo' => 'select', 'opciones' => ['seleccion_multiple' => 'Selección múltiple', 'verdadero_falso' => 'Verdadero o falso'], 'lista' => true],
            'dificultad'      => ['etiqueta' => 'Dificultad', 'tipo' => 'select', 'opciones' => $dificultad, 'lista' => true],
            'enunciado'       => ['etiqueta' => 'Enunciado', 'tipo' => 'textarea', 'lista' => true, 'buscar' => true, 'requerido' => true, 'matematica' => true],
            'alternativas'    => ['etiqueta' => 'Alternativas (JSON)', 'tipo' => 'json', 'ayuda' => 'Lista JSON, por ejemplo ["$2$", "$4$", "$6$", "$8$"].'],
            'clave'           => ['etiqueta' => 'Clave', 'tipo' => 'text', 'lista' => true, 'largo' => 10],
            'justificacion'   => ['etiqueta' => 'Justificación', 'tipo' => 'textarea', 'matematica' => true],
            'verificado'      => ['etiqueta' => 'Verificado', 'tipo' => 'checkbox'],
            'estado_revision' => ['etiqueta' => 'Revisión', 'tipo' => 'select', 'opciones' => $estados, 'lista' => true],
        ],
    ],
    'figuras' => [
        'tabla' => 'figuras', 'pk' => 'id', 'pk_auto' => false, 'titulo' => 'Figuras', 'singular' => 'figura',
        'orden' => ['id', 'asc'],
        'campos' => [
            'id'           => ['etiqueta' => 'Código', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 40],
            'contenido_id' => ['etiqueta' => 'Contenido', 'tipo' => 'select', 'fuente' => ['contenidos', 'id', 'titulo'], 'lista' => true, 'buscar' => true, 'requerido' => true],
            'ruta'         => ['etiqueta' => 'Archivo', 'tipo' => 'text', 'lista' => true, 'requerido' => true, 'largo' => 120, 'imagen' => true, 'ayuda' => 'Ruta dentro de public/figuras/, ej.: 7B-NUM-ENT/7B-NUM-ENT-F001.svg'],
        ],
    ],
    'usuarios' => [
        'tabla' => 'usuarios', 'pk' => 'id', 'pk_auto' => true, 'titulo' => 'Usuarios', 'singular' => 'usuario',
        'orden' => ['nombre', 'asc'],
        'campos' => [
            'id'                 => ['etiqueta' => 'N.°', 'tipo' => 'number', 'lista' => true, 'formulario' => false],
            'nombre'             => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 120],
            'email'              => ['etiqueta' => 'Correo', 'tipo' => 'email', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 190, 'unico' => true],
            'password_hash'      => ['etiqueta' => 'Contraseña', 'tipo' => 'password', 'ayuda' => 'Al editar, déjala en blanco para mantener la actual.'],
            'rol_id'             => ['etiqueta' => 'Rol', 'tipo' => 'select', 'fuente' => ['roles', 'id', 'nombre'], 'lista' => true, 'requerido' => true],
            'activo'             => ['etiqueta' => 'Activo', 'tipo' => 'checkbox', 'lista' => true],
            'debe_cambiar_clave' => ['etiqueta' => 'Pedir cambio de clave al entrar', 'tipo' => 'checkbox'],
            'ultimo_acceso'      => ['etiqueta' => 'Último acceso', 'tipo' => 'datetime', 'lista' => true, 'formulario' => false],
        ],
    ],
    'roles' => [
        'tabla' => 'roles', 'pk' => 'id', 'pk_auto' => true, 'titulo' => 'Roles y permisos', 'singular' => 'rol',
        'orden' => ['id', 'asc'], 'acciones_extra' => [['ruta' => 'roles/permisos', 'texto' => 'Permisos', 'permiso' => 'editar']],
        'campos' => [
            'id'          => ['etiqueta' => 'N.°', 'tipo' => 'number', 'lista' => true, 'formulario' => false],
            'slug'        => ['etiqueta' => 'Código', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 40, 'unico' => true, 'ayuda' => 'Sin espacios, ej.: apoderado'],
            'nombre'      => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 80],
            'descripcion' => ['etiqueta' => 'Descripción', 'tipo' => 'text', 'lista' => true, 'largo' => 255],
        ],
    ],
    'modulos' => [
        'tabla' => 'modulos', 'pk' => 'id', 'pk_auto' => true, 'titulo' => 'Módulos', 'singular' => 'módulo',
        'orden' => ['orden', 'asc'],
        'campos' => [
            'id'     => ['etiqueta' => 'N.°', 'tipo' => 'number', 'lista' => true, 'formulario' => false],
            'slug'   => ['etiqueta' => 'Código', 'tipo' => 'text', 'lista' => true, 'requerido' => true, 'largo' => 40, 'unico' => true, 'ayuda' => 'Debe existir en app/Config/modulos.php'],
            'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text', 'lista' => true, 'buscar' => true, 'requerido' => true, 'largo' => 80],
            'grupo'  => ['etiqueta' => 'Grupo del menú', 'tipo' => 'text', 'lista' => true, 'largo' => 40],
            'icono'  => ['etiqueta' => 'Ícono (Bootstrap Icons)', 'tipo' => 'text', 'largo' => 40],
            'orden'  => ['etiqueta' => 'Orden', 'tipo' => 'number', 'lista' => true],
            'activo' => ['etiqueta' => 'Activo', 'tipo' => 'checkbox', 'lista' => true],
        ],
    ],
    'auditoria' => [
        'tabla' => 'auditoria', 'pk' => 'id', 'pk_auto' => true, 'titulo' => 'Auditoría', 'singular' => 'registro',
        'orden' => ['id', 'desc'], 'solo_lectura' => true,
        'campos' => [
            'id'          => ['etiqueta' => 'N.°', 'tipo' => 'number', 'lista' => true],
            'fecha'       => ['etiqueta' => 'Fecha', 'tipo' => 'datetime', 'lista' => true],
            'usuario_id'  => ['etiqueta' => 'Usuario', 'tipo' => 'select', 'fuente' => ['usuarios', 'id', 'nombre'], 'lista' => true],
            'accion'      => ['etiqueta' => 'Acción', 'tipo' => 'text', 'lista' => true, 'buscar' => true],
            'modulo'      => ['etiqueta' => 'Módulo', 'tipo' => 'text', 'lista' => true, 'buscar' => true],
            'registro_id' => ['etiqueta' => 'Registro', 'tipo' => 'text', 'lista' => true, 'buscar' => true],
            'ip'          => ['etiqueta' => 'IP', 'tipo' => 'text', 'lista' => true],
        ],
    ],
];
