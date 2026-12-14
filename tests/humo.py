import re,requests,json,sys
B="http://127.0.0.1:8899"
def tok(h): return re.search(r'name="_csrf" value="([^"]+)"',h).group(1)
ok=lambda c,m: print(("OK  " if c else "FALLA ")+m)
s=requests.Session()
h=s.get(B+"/instalar.php").text; ok("primer administrador" in h,"instalador muestra formulario")
r=s.post(B+"/instalar.php",data={"_csrf":"malo","nombre":"A","email":"a@b.cl","clave":"x","repetir":"x"}); ok(r.status_code==419,"instalador rechaza CSRF inválido")
r=s.post(B+"/instalar.php",data={"_csrf":tok(h),"nombre":"Admin","email":"Admin@Liceo.cl","clave":"corta1","repetir":"corta1"}); ok("al menos" in r.text,"clave corta rechazada")
r=s.post(B+"/instalar.php",data={"_csrf":tok(h),"nombre":"Admin","email":"Admin@Liceo.cl","clave":"Segura2026x","repetir":"Segura2026x"}); ok("Administrador creado" in r.text,"crea administrador")
ok(s.get(B+"/instalar.php").status_code==403,"instalador se bloquea tras crear el usuario")
s=requests.Session()
r=s.get(B+"/ejercicios",allow_redirects=False); ok(r.status_code==302 and "ingresar" in r.headers["Location"],"sin sesión redirige a ingresar")
h=s.get(B+"/ingresar").text
r=s.post(B+"/ingresar",data={"_csrf":tok(h),"email":"admin@liceo.cl","clave":"mala"}); ok("incorrectos" in r.text,"clave mala rechazada")
h=r.text
r=s.post(B+"/ingresar",data={"_csrf":tok(h),"email":"admin@liceo.cl","clave":"Segura2026x"}); ok("Salir" in r.text,"ingreso correcto (correo sin distinguir mayúsculas)")
ok("X-Frame-Options" in r.headers and "Content-Security-Policy" in r.headers,"cabeceras de seguridad")
h=s.get(B+"/ejercicios").text; ok("tabla-crud" in h,"lista de ejercicios")
d=s.get(B+"/ejercicios/datos",params={"draw":1,"start":0,"length":25,"search[value]":"-1","order[0][column]":0,"order[0][dir]":"desc"}).json()
ok(d["recordsTotal"]==60 and d["recordsFiltered"]>=1 and len(d["data"])<=25,"DataTables servidor: total, filtro y página (%d/%d)"%(d["recordsFiltered"],d["recordsTotal"]))
d=s.get(B+"/ejercicios/datos",params={"order[0][column]":"99; DROP TABLE usuarios","order[0][dir]":"desc'--","length":"5"}).json(); ok(len(d["data"])==5,"orden malicioso ignorado")
h=s.get(B+"/ejercicios/nuevo").text; t=tok(h)
r=s.post(B+"/ejercicios/guardar",data={"_csrf":t,"id":"7B-NUM-ENT-E999","subtema_id":"7B-NUM-ENT-01","dificultad":"M","enunciado":"Nuevo $1+1$","estado_revision":"pendiente"}); ok("creado" in r.text,"crear ejercicio")
r=s.post(B+"/ejercicios/guardar",data={"_csrf":t,"id":"7B-NUM-ENT-E999","subtema_id":"7B-NUM-ENT-01","enunciado":"x"}); ok("Ya existe" in r.text,"clave repetida rechazada")
r=s.post(B+"/ejercicios/guardar",data={"_csrf":t,"id":"X1","subtema_id":"NO-EXISTE","enunciado":"x"}); ok("Elige una opción" in r.text,"select con valor fuera de la lista rechazado")
r=s.post(B+"/ejercicios/actualizar/7B-NUM-ENT-E999",data={"_csrf":t,"subtema_id":"7B-NUM-ENT-01","dificultad":"A","enunciado":"Editado","estado_revision":"aprobado"}); ok("actualizado" in r.text,"editar ejercicio")
h=s.get(B+"/ejercicios/ver/7B-NUM-ENT-E001").text; ok("&lt;script&gt;" in h and "<script>x" not in h,"ver: texto escapado (sin XSS)")
r=s.post(B+"/ejercicios/eliminar/7B-NUM-ENT-E999",data={"_csrf":"malo"}); ok(r.status_code==419,"eliminar sin CSRF rechazado")
r=s.post(B+"/ejercicios/eliminar/7B-NUM-ENT-E999",data={"_csrf":t}); ok("eliminado" in r.text,"eliminar ejercicio")
# usuarios y roles
h=s.get(B+"/usuarios/nuevo").text
r=s.post(B+"/usuarios/guardar",data={"_csrf":t,"nombre":"Profe","email":"profe@liceo.cl","password_hash":"Docente2026x","rol_id":"3","activo":"1"}); ok("creado" in r.text,"crear usuario docente")
r=s.post(B+"/usuarios/actualizar/1",data={"_csrf":t,"nombre":"Admin","email":"admin@liceo.cl","rol_id":"1"}); ok("No puedes desactivar" in r.text,"admin no puede desactivarse")
h=s.get(B+"/roles/permisos/3").text; ok("tabla-permisos" in h,"matriz de permisos")
r=s.post(B+"/roles/permisos/3",data={"_csrf":t,"p[6][editar]":"1","p[5][ver]":"1"}); ok("guardados" in r.text,"guardar permisos (docente: editar ejercicios, ver teoría)")
r=s.post(B+"/roles/permisos/1",data={"_csrf":t}); ok("guardados" in r.text,"vaciar permisos del propio rol")
ok("tabla-crud" in s.get(B+"/roles").text,"el admin conserva Roles y permisos")
r=s.post(B+"/roles/permisos/1",data=dict([("_csrf",t)]+[(f"p[{m}][{a}]","1") for m in range(1,13) for a in ("ver","crear","editar","eliminar")])); ok("guardados" in r.text,"restaurar permisos del admin")
s.post(B+"/salir",data={"_csrf":t})
# docente
d=requests.Session(); h=d.get(B+"/ingresar").text
r=d.post(B+"/ingresar",data={"_csrf":tok(h),"email":"profe@liceo.cl","clave":"Docente2026x"}); ok("Hola, Profe" in r.text,"docente ingresa")
ok(d.get(B+"/ejercicios").status_code==200,"docente ve ejercicios")
ok(d.get(B+"/ejercicios/nuevo").status_code==403,"docente NO crea (permiso quitado)")
h=d.get(B+"/ejercicios/editar/7B-NUM-ENT-E001"); ok(h.status_code==200,"docente edita")
r=d.post(B+"/ejercicios/eliminar/7B-NUM-ENT-E001",data={"_csrf":tok(h.text)}); ok(r.status_code==403,"docente NO elimina")
ok(d.get(B+"/usuarios").status_code==403,"docente NO entra a usuarios")
ok(d.get(B+"/ejercicios/datos").status_code==200 and d.get(B+"/usuarios/datos").status_code==403,"JSON respeta permisos")
# bloqueo por intentos
x=requests.Session()
for k in range(3):
    h=x.get(B+"/ingresar").text; r=x.post(B+"/ingresar",data={"_csrf":tok(h),"email":"profe@liceo.cl","clave":"mala%d"%k})
h=x.get(B+"/ingresar").text; r=x.post(B+"/ingresar",data={"_csrf":tok(h),"email":"profe@liceo.cl","clave":"Docente2026x"}); ok("bloqueada" in r.text,"cuenta bloqueada tras 3 intentos fallidos")
ok(requests.get(B+"/no/existe").status_code==404,"404 para rutas desconocidas")
