-- ModoPAESMate · Plataforma · Roles, módulos y permisos iniciales
-- El primer administrador NO se crea aquí: se crea en public/instalar.php (que después se borra).
SET NAMES utf8mb4;

INSERT INTO roles (id, slug, nombre, descripcion, es_sistema) VALUES
 (1, 'administrador', 'Administrador', 'Acceso total: usuarios, roles, permisos y banco.', 1),
 (2, 'directivo',     'Directivo',     'Consulta todo el banco, los usuarios y la auditoría.', 1),
 (3, 'docente',       'Docente',       'Consulta, crea y edita contenido del banco.', 1),
 (4, 'alumno',        'Alumno',        'Consulta la teoría y el currículo.', 1)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

INSERT INTO modulos (id, slug, nombre, grupo, icono, orden) VALUES
 (1,  'niveles',    'Niveles',            'Currículo', 'layers',      10),
 (2,  'ejes',       'Ejes',               'Currículo', 'diagram-3',   20),
 (3,  'contenidos', 'Contenidos',         'Currículo', 'journal',     30),
 (4,  'subtemas',   'Subtemas',           'Currículo', 'list-ol',     40),
 (5,  'teoria',     'Teoría',             'Banco',     'book',        50),
 (6,  'ejercicios', 'Ejercicios',         'Banco',     'pencil',      60),
 (7,  'items',      'Preguntas (ítems)',  'Banco',     'ui-radios',   70),
 (8,  'figuras',    'Figuras',            'Banco',     'image',       80),
 (9,  'usuarios',   'Usuarios',           'Seguridad', 'people',      90),
 (10, 'roles',      'Roles y permisos',   'Seguridad', 'shield-lock', 100),
 (11, 'modulos',    'Módulos',            'Seguridad', 'grid',        110),
 (12, 'auditoria',  'Auditoría',          'Seguridad', 'clock-history', 120)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), grupo = VALUES(grupo), orden = VALUES(orden);

-- Administrador: todo
INSERT INTO permisos (rol_id, modulo_id, ver, crear, editar, eliminar)
SELECT 1, id, 1, 1, 1, 1 FROM modulos
ON DUPLICATE KEY UPDATE ver = 1, crear = 1, editar = 1, eliminar = 1;

-- Directivo: ver currículo, banco, usuarios y auditoría
INSERT INTO permisos (rol_id, modulo_id, ver, crear, editar, eliminar)
SELECT 2, id, 1, 0, 0, 0 FROM modulos WHERE slug IN
 ('niveles','ejes','contenidos','subtemas','teoria','ejercicios','items','figuras','usuarios','auditoria')
ON DUPLICATE KEY UPDATE ver = 1;

-- Docente: ver currículo; ver, crear y editar banco (no eliminar)
INSERT INTO permisos (rol_id, modulo_id, ver, crear, editar, eliminar)
SELECT 3, id, 1, 0, 0, 0 FROM modulos WHERE slug IN ('niveles','ejes','contenidos','subtemas')
ON DUPLICATE KEY UPDATE ver = 1;
INSERT INTO permisos (rol_id, modulo_id, ver, crear, editar, eliminar)
SELECT 3, id, 1, 1, 1, 0 FROM modulos WHERE slug IN ('teoria','ejercicios','items','figuras')
ON DUPLICATE KEY UPDATE ver = 1, crear = 1, editar = 1;

-- Alumno: ver currículo y teoría
INSERT INTO permisos (rol_id, modulo_id, ver, crear, editar, eliminar)
SELECT 4, id, 1, 0, 0, 0 FROM modulos WHERE slug IN ('niveles','ejes','contenidos','subtemas','teoria')
ON DUPLICATE KEY UPDATE ver = 1;
