<?php
// ARCHIVAR / RESTAURAR MÓDULO (solo admin)
// - Archivar: solo si no está ocupado y no tiene reservas pendientes.
// - Restaurar: solo si su sala, su zona y su tipo están activos.
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_modulos.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $modulo = obtenerModulo($conn, $id);
    if (!$modulo) {
        redirigir("$pagina?error=no_encontrado");
    }

    if ($modulo['activo'] == 1) {
        if (moduloEstaOcupado($conn, $id)) {
            redirigir("$pagina?error=ocupaciones_abiertas");
        }
        if (consultarUno($conn, "SELECT id_reserva FROM reservas WHERE fecha_fin > NOW() AND id_modulo = ?", array($id))) {
            redirigir("$pagina?error=reservas_pendientes");
        }
        $nuevoEstado = 0;
    } else {
        if ($modulo['sala_activa'] == 0 || $modulo['zona_activa'] == 0 || $modulo['tipo_activo'] == 0) {
            redirigir("$pagina?error=padre_archivado");
        }
        $nuevoEstado = 1;
    }

    ejecutar($conn, "UPDATE modulos SET activo = ? WHERE id_modulo = ?", array($nuevoEstado, $id));
    redirigir("$pagina?ok=estado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
