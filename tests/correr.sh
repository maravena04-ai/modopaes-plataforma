#!/bin/sh
# Pruebas de humo con SQLite y el servidor de PHP: instalación, ingreso, CRUD, DataTables, permisos y seguridad.
# Uso: sh tests/correr.sh   (necesita php con pdo_sqlite y python3 con requests). No toca config/config.php real:
# lo respalda y lo restaura al terminar.
set -e
cd "$(dirname "$0")/.."
python3 tests/preparar_sqlite.py
rm -f /tmp/mp.db
php -r '$p=new PDO("sqlite:/tmp/mp.db");$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$p->exec(file_get_contents("/tmp/esq_sqlite.sql"));$p->exec(file_get_contents("/tmp/sem_sqlite.sql"));
$p->exec("insert into niveles values(\"7B\",\"7° básico\",1); insert into ejes values(\"NUM\",\"Números\"); insert into contenidos (id,nivel,eje,titulo,orden) values(\"7B-NUM-ENT\",\"7B\",\"NUM\",\"Enteros\",1); insert into subtemas values(\"7B-NUM-ENT-01\",\"7B-NUM-ENT\",\"Los enteros\",1);");
$s=$p->prepare("insert into ejercicios(id,subtema_id,dificultad,enunciado,solucion,verificado,estado_revision) values(?,?,?,?,?,?,?)");
for($i=1;$i<=60;$i++)$s->execute([sprintf("7B-NUM-ENT-E%03d",$i),"7B-NUM-ENT-01","B","Calcula \$-$i+5\$ <script>x</script>","\\ro{".(5-$i)."}",1,"aprobado"]);'
[ -f config/config.php ] && mv config/config.php config/config.php.respaldo
cat > config/config.php <<'CFG'
<?php return ['app'=>['nombre'=>'ModoPAESMate','url'=>'http://127.0.0.1:8899','zona'=>'America/Santiago','debug'=>true],
'db'=>['dsn'=>'sqlite:/tmp/mp.db'],
'seguridad'=>['sesion_minutos'=>30,'max_intentos'=>3,'bloqueo_minutos'=>15,'max_intentos_ip'=>50,'largo_minimo_clave'=>10]];
CFG
php -S 127.0.0.1:8899 tests/router.php >/tmp/php.log 2>&1 &
PID=$!
sleep 1
python3 tests/humo.py || true
kill $PID
rm -f config/config.php
[ -f config/config.php.respaldo ] && mv config/config.php.respaldo config/config.php
