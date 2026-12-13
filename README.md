# Mario DAW World · PJ2 (Ampliación)

Intranet del Gaming Center de Mario DAW World. En esta ampliación el personal puede:
- consultar el estado de las salas en tiempo real (**Libre**, **Reservado** u **Ocupado**);
- ocupar y liberar módulos;
- reservar un módulo para un día y una franja horaria;
- gestionar el inventario de puestos de juego: añadirlos a un módulo, quitarlos y retirarlos por avería;
- gestionar usuarios con roles y los recursos del local (zonas, salas con imagen, tipos de módulo y módulos);
- consultar el historial de ocupaciones y reservas con filtros combinables.

Está hecha en PHP procedimental (sin programación orientada a objetos), con PDO y sentencias preparadas, sesiones, MySQL, JavaScript y CSS responsive.

## Requisitos

- WAMP (o similar) con PHP 8 y MySQL 8.
- Navegador con JavaScript activado.
- Conexión a Internet para cargar SweetAlert2 desde su CDN. Las ventanas de confirmación y los errores de validación usan esta librería; si no carga, se usa el `confirm()` del navegador y el error se ve junto al formulario.

## Puesta en marcha

1. Arranca Apache y MySQL en WAMP.
2. Importa `sql/db_pj2_ampliem_gamingCenter.sql` desde phpMyAdmin o desde la consola de MySQL.
   **Cuidado:** el script borra y vuelve a crear la base de datos `gamingcenter_pj2`. La base de datos del proyecto 1 (`gamingCenter`) no se toca.
3. Revisa los datos de conexión en `bd/conexion.php` (por defecto `root` sin contraseña).
4. Comprueba que existe la carpeta `img/salas/` y que Apache puede escribir en ella (ahí se guardan las imágenes de las salas).
5. Copia la carpeta del proyecto dentro de `C:\wamp64\www\` y abre `http://localhost/<carpeta-del-proyecto>/`.

## Cuentas de prueba

| Rol | Usuario | Contraseña |
|---|---|---|
| Administración | `admin` | `AdminGaming2026!` |
| Gerencia | `gerente` | `GerenteGaming2026!` |
| Gamemaster | `mariano` | `PlayGaming2026!` |
| Mantenimiento | `tecnico` | `TecnicoGaming2026!` |

La base de datos trae más gamemasters (`damian`, `david`, `alejandro`, `lucia`). Para entrar con ellos, el admin puede ponerles una contraseña nueva desde «Usuarios».

## Datos de prueba

- 3 zonas, 9 salas, 10 tipos de módulo y 37 módulos.
- 100 puestos de juego: 87 en módulos, 10 en el almacén y 3 averiados. El módulo `S3-T1B` se ha quedado sin puestos porque su único puesto (`PC-29`) está averiado.
- 273 ocupaciones cerradas y 4 abiertas.
- 16 reservas: pasadas (salen en el historial), en curso (el módulo sale ocupado), en las próximas horas (el módulo sale reservado) y futuras. Las fechas son relativas al día en que se importa el script, así siempre hay datos de todos los tipos.

## Roles

| Rol | Qué puede hacer |
|---|---|
| **Admin** | Resumen, historial, CRUD de zonas, salas (con imagen), tipos de módulo, módulos, puestos de juego y usuarios. |
| **Gerente** | Resumen del local e historial (solo consulta). |
| **Gamemaster** | Panel de salas (ocupar y liberar), reservas, historial y mover puestos entre el almacén y los módulos. |
| **Mantenimiento** | Inventario de puestos: marcar un puesto como averiado (sale de su módulo) y como reparado (vuelve al almacén). |

## Reglas principales

- **Plazas de un módulo:** son los puestos de juego que tiene asignados en cada momento. Los puestos no aparecen de la nada: salen del almacén y vuelven a él. Al crear un módulo, este empieza vacío.
- **Estados:** un módulo está *Ocupado* si tiene una ocupación abierta o una reserva en curso; *Reservado* si tiene una reserva que empieza en las próximas 24 horas; si no, está *Libre*.
- **Viabilidad de una reserva:** el módulo tiene que estar activo, la franja tiene que ser futura y en horas enteras entre las 10:00 y las 23:00, los jugadores tienen que caber en el módulo y no puede solaparse con otra reserva del mismo módulo.
- **Puestos averiados:** no se pueden añadir a ningún módulo hasta que mantenimiento los marca como reparados. No se puede quitar un puesto de un módulo ocupado ni dejar a un módulo con menos plazas de las que necesita una reserva pendiente.
- **Usuarios:** no se deshabilitan, se eliminan definitivamente (junto con sus reservas y su historial). No se puede eliminar un usuario con un módulo ocupado ni la propia cuenta.
- **Borrados:** la base de datos no usa borrado en cascada. Los borrados se hacen a mano desde PHP, de hijos a padres y dentro de una transacción. Al eliminar una zona, sala o módulo, sus puestos vuelven al almacén.
- **Archivar:** no se puede archivar una zona, sala, tipo o módulo con módulos ocupados o con reservas pendientes.
- **Validación:** en el cliente con JavaScript y SweetAlert, y otra vez en el servidor. Los cambios (UPDATE) piden confirmación con SweetAlert.

## Estructura de carpetas

```
index.php                 Redirige a cada usuario a la página de su rol
bd/conexion.php           Conexión PDO
sql/                      Script completo de la base de datos (estructura y datos de prueba)
includes/                 sesion.php, funciones.php, cabecera.php, pie.php
vistas/                   Páginas (login, panel, reservas, resumen, historial y gestiones)
procesos/                 Scripts que reciben los formularios y redirigen con ?ok= o ?error=
css/estilos.css           Estilos (responsive)
js/scripts.js             Validaciones, confirmaciones con SweetAlert y filtros dependientes
img/                      Logo e imágenes de las salas (img/salas/)
```
