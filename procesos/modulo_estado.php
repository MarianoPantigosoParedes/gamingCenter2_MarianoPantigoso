<?php
// ARCHIVAR / RESTAURAR MÓDULO
// - Archivar: solo si no está ocupado.
// - Restaurar: solo si su sala, su zona y su tipo están activos.
include_once('../includes/sesion.php');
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
