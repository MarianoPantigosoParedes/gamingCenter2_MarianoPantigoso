# gamingCenter2_MarianoPantigoso
# Mario DAW World

Intranet del Gaming Center de Mario DAW World. El personal puede:
- consultar el estado de las salas;
- ocupar un módulo cuando llega un grupo y liberarlo cuando se marcha;
- consultar el historial de uso.

Está hecha en PHP procedimental (sin programación orientada a objetos), con PDO, sesiones, MySQL, JavaScript y CSS.

## Requisitos

- WAMP (o similar) con PHP 8 y MySQL 8.
- Navegador con JavaScript activado.
- Conexión a Internet para cargar SweetAlert2 desde su CDN. Las ventanas de confirmación usan esta librería; si no carga, se usa el `confirm()` del navegador.

## Puesta en marcha

1. Arranca Apache y MySQL en WAMP.
2. Importa `bd/gamingcenter.sql` desde phpMyAdmin o desde la consola de MySQL.
   **Cuidado:** el script borra y vuelve a crear la base de datos `gamingCenter`.
3. Revisa los datos de conexión en `bd/conexion.php` (por defecto `root` sin contraseña).
4. Copia la carpeta del proyecto dentro de `C:\wamp64\www\` y abre `http://localhost/<carpeta-del-proyecto>/`.

## Cuentas de prueba

| Rol | Usuario | Contraseña |
|---|---|---|
| Administración | `admin` | `AdminGaming2026!` |
| Gamemaster | `mariano` | `PlayGaming2026!` |

La base de datos trae más gamemasters de prueba (`damian`, `david`, `alejandro`, `lucia`). Para entrar con ellos, el admin puede ponerles una contraseña nueva desde «Usuarios». También incluye 273 ocupaciones cerradas y 4 abiertas para poder probar el historial.

## Roles

| Rol | Qué puede hacer |
|---|---|
| **Gamemaster** | Panel de salas (ocupar y liberar), historial, gestión de zonas, salas, tipos de módulo y módulos. |
| **Admin** | Resumen general y ocupaciones abiertas, historial, gestión de zonas, salas, tipos de módulo, módulos y usuarios gamemaster. |

## Estructura de carpetas

```
index.php                Punto de entrada: redirige al login o a la página de su rol
bd/
  conexion.php           Conexión PDO a la base de datos ($conn)
  gamingcenter.sql       Estructura completa y datos de prueba
includes/                Código que comparten todas las páginas
  sesion.php             Comprueba la sesión; define comprobarRol() y redirigir()
  funciones.php          Atajos de PDO (consultarTodos, consultarUno, ejecutar), consultas
                         que usan varias páginas, agruparPorZonas() y regenerarPuestos()
  cabecera.php           <head>, menú según el rol y avisos ?ok=... / ?error=...
  pie.php                Cierre del HTML y carga de los scripts
vistas/                  Páginas que ve el usuario (leen datos y pintan HTML)
  login.php, panel_salas.php, administracion.php, historial.php
  gestion_zonas.php, gestion_salas.php, gestion_tipos_modulo.php,
  gestion_modulos.php, gestion_usuarios.php
procesos/                Reciben los formularios (POST), validan, escriben en la BBDD y redirigen
  login.php, logout.php, ocupar.php, liberar.php
  <tabla>_guardar.php    Crear (id = 0) o editar (id > 0)
  <tabla>_estado.php     Archivar / restaurar (o desactivar / reactivar usuarios)
  <tabla>_eliminar.php   Borrado definitivo (solo de registros archivados)
css/estilos.css          Hoja de estilos (responsive)
js/scripts.js            Validaciones, confirmaciones con SweetAlert2 y filtros dependientes
img/logo.png             Logotipo
```

### Cómo se añade una tabla nueva (escalabilidad)

Todas las tablas del local siguen la misma plantilla. Para añadir una tabla nueva:
1. Crea `vistas/gestion_<tabla>.php` con el formulario de crear (id 0) y la tabla de edición.
2. Crea `procesos/<tabla>_guardar.php`, `<tabla>_estado.php` y `<tabla>_eliminar.php`.
3. Si alguna consulta la necesitan varias páginas, añádela a `includes/funciones.php`.
4. Añade el enlace al menú en `includes/cabecera.php`.

## Funcionamiento

1. **Login:** la contraseña se compara con el hash guardado usando `password_verify`. Solo pueden entrar las cuentas activas. Después se guardan en `$_SESSION` el id, el nombre y el rol.
2. **Panel de salas (gamemaster):** muestra las salas agrupadas por zonas, con los módulos libres y ocupados. Se puede filtrar por zona, sala y estado.
3. **Ocupar:** el gamemaster indica el número de jugadores. Se valida en JavaScript y otra vez en PHP: entre 1 y la capacidad del módulo, y el módulo debe estar libre. Se guarda una fila en `ocupaciones` con `fecha_inicio = NOW()` y `fecha_fin = NULL`.
4. **Liberar:** solo puede hacerlo el gamemaster que ocupó el módulo. Se rellena `fecha_fin`, de forma que el registro se queda en el historial.
5. **Historial:** filtra por zona, sala, módulo y rango de fechas. Los datos se obtienen con `INNER JOIN` entre `ocupaciones`, `modulos`, `salas`, `zonas`, `tipos_modulo` y `gamemasters`.
6. **Gestión del local:** zonas, salas, tipos de módulo y módulos se pueden crear, editar, archivar, restaurar y eliminar.
   - Al crear un módulo se generan sus puestos de juego según la capacidad del tipo.
   - Si cambia la capacidad de un tipo, los puestos se regeneran.
7. **Gestión de usuarios (admin):** crear, editar, cambiar contraseña, desactivar, reactivar y eliminar cuentas gamemaster.

### Borrados sin cascada

La base de datos **no usa `ON DELETE CASCADE` ni `ON UPDATE CASCADE`**. Las claves foráneas son simples, así que MySQL no deja borrar un registro "padre" mientras tenga "hijos". Por eso los borrados se hacen a mano desde PHP:
- **Archivar antes de borrar:** solo se pueden eliminar registros archivados (o cuentas desactivadas). Además, no se puede archivar nada que tenga un módulo ocupado.
- **Orden de borrado:** primero los hijos y al final el padre. Por ejemplo, al eliminar una zona se borran ocupaciones → puestos de juego → módulos → salas → zona.
- **Transacción:** cuando hay varias consultas de escritura, van dentro de una transacción (`beginTransaction` / `commit` / `rollBack`). Si una falla, no se queda nada a medias.
- **Tipos de módulo:** un tipo solo se puede eliminar si ningún módulo lo usa.

### Seguridad

- Todas las consultas con datos del usuario usan sentencias preparadas.
- Los datos que se muestran en pantalla pasan por `htmlspecialchars`.
- Cada página y cada proceso comprueba la sesión y el rol con `comprobarRol()`.
- Los formularios que modifican datos usan POST, y el servidor vuelve a validarlo todo aunque el JavaScript esté desactivado.

## Pruebas manuales

- Entra como `mariano` y comprueba que llegas al panel de salas.
- Filtra por zona, sala y estado. Al elegir una zona, el desplegable de salas solo muestra las de esa zona.
- Intenta ocupar un módulo con más jugadores que su capacidad: el formulario y el servidor deben rechazarlo.
- Ocupa un módulo libre, comprueba que pasa a ocupado y que aparece en el historial como "En curso".
- Entra con otro gamemaster y comprueba que no aparece el botón de liberar ese módulo.
- Libéralo con la cuenta responsable y comprueba que el historial muestra la hora de salida.
- Entra como `admin` y revisa el resumen por zonas y las ocupaciones abiertas.
- Crea, edita, archiva, restaura y elimina una zona, una sala, un tipo y un módulo de prueba.
- Intenta archivar una sala con un módulo ocupado: debe mostrarse un error.
- En «Usuarios», crea una cuenta, cámbiale la contraseña, desactívala y elimínala.

## Equipo, roles y seguimiento

Completar con información real del grupo antes de la entrega; no se han inventado integrantes ni tareas.

| Integrante | Rol | Tareas concretas realizadas |
|---|---|---|
| [Nombre y apellidos] | Coordinación | [Completar] |
| [Nombre y apellidos] | Impulso | [Completar] |
| [Nombre y apellidos] | Finalización | [Completar] |
| [Nombre y apellidos] | [Rol del equipo] | [Completar] |
| [Nombre y apellidos] | [Rol del equipo] | [Completar] |

- Repositorio GitHub compartido con el profesorado: [Añadir enlace].
- Planificación Gantt: [Añadir enlace o ubicación].
- Seguimiento de reuniones diarias: [Añadir ubicación de las actas].

## Explicación del código

Antes de entregar, cada integrante debe revisar, probar y explicar con sus propias palabras las rutas, consultas, validaciones y decisiones que haya trabajado, tal como pide la ficha de actividad.
