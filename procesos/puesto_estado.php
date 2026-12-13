<?php
// AVERÍAS (mantenimiento y admin)
// - Marcar averiado: el puesto sale de su módulo (si estaba en uno) y queda retirado (averiado = 1).
// - Marcar reparado: averiado = 0. Vuelve al almacén, listo para añadirlo a un módulo.
include_once('../includes/sesion.php');
comprobarRol(array('admin', 'mantenimiento'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_puestos.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $puesto = consultarUno($conn, "SELECT id_puesto, id_modulo, averiado FROM puestos_juego WHERE id_puesto = ?", array($id));
    if (!$puesto) {
        redirigir("$pagina?error=no_encontrado");
    }

    if ($puesto['averiado'] == 1) {
        ejecutar($conn, "UPDATE puestos_juego SET averiado = 0 WHERE id_puesto = ?", array($id));
        redirigir("$pagina?ok=estado");
    }

    // Si está en un módulo, comprobamos que se puede quitar (no hay nadie jugando, reservas...)
    if ($puesto['id_modulo'] != null) {
        $error = errorAlQuitarPuesto($conn, $puesto['id_modulo']);
        if ($error != '') {
            redirigir("$pagina?error=$error");
        }
    }
    ejecutar($conn, "UPDATE puestos_juego SET averiado = 1, id_modulo = NULL WHERE id_puesto = ?", array($id));
    redirigir("$pagina?ok=estado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
