<?php
// MOVER UN PUESTO (admin y gamemaster)
// - id_modulo > 0: coge el puesto del almacén y lo añade a ese módulo (una plaza más)
// - id_modulo = 0: quita el puesto de su módulo y lo devuelve al almacén (una plaza menos)
include_once('../includes/sesion.php');
comprobarRol(array('admin', 'gamemaster'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_puestos.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$idModulo = filter_input(INPUT_POST, 'id_modulo', FILTER_VALIDATE_INT);
if (!$id || !is_int($idModulo) || $idModulo < 0) {
    redirigir("$pagina?error=datos");
}

try {
    $puesto = consultarUno($conn, "SELECT id_puesto, id_modulo, averiado FROM puestos_juego WHERE id_puesto = ?", array($id));
    if (!$puesto) {
        redirigir("$pagina?error=no_encontrado");
    }

    if ($idModulo == 0) {
        // DEVOLVER AL ALMACÉN
        if ($puesto['id_modulo'] == null) {
            redirigir("$pagina?error=datos");
        }
        $error = errorAlQuitarPuesto($conn, $puesto['id_modulo']);
        if ($error != '') {
            redirigir("$pagina?error=$error");
        }
        ejecutar($conn, "UPDATE puestos_juego SET id_modulo = NULL WHERE id_puesto = ?", array($id));
    } else {
        // AÑADIR A UN MÓDULO: solo puestos del almacén que no estén averiados
        if ($puesto['averiado'] == 1) {
            redirigir("$pagina?error=puesto_averiado");
        }
        if ($puesto['id_modulo'] != null) {
            redirigir("$pagina?error=datos");
        }
        if (!moduloDisponible(obtenerModulo($conn, $idModulo))) {
            redirigir("$pagina?error=padre_archivado");
        }
        ejecutar($conn, "UPDATE puestos_juego SET id_modulo = ? WHERE id_puesto = ?", array($idModulo, $id));
    }
    redirigir("$pagina?ok=asignado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
