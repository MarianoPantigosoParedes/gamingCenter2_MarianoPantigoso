<?php
// ARCHIVAR / RESTAURAR TIPO DE MÓDULO
// - Archivar: el tipo y sus módulos pasan a activo = 0 (si ninguno está ocupado).
// - Restaurar: solo el tipo (sus módulos se restauran por separado).
include_once('../includes/sesion.php');
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_tipos_modulo.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $tipo = obtenerTipoModulo($conn, $id);
    if (!$tipo) {
        redirigir("$pagina?error=no_encontrado");
    }

    if ($tipo['activo'] == 0) {
        ejecutar($conn, "UPDATE tipos_modulo SET activo = 1 WHERE id_tipo_modulo = ?", array($id));
        redirigir("$pagina?ok=estado");
    }

    $ocupada = consultarUno($conn,
        "SELECT ocupaciones.id_ocupacion FROM ocupaciones
         INNER JOIN modulos ON modulos.id_modulo = ocupaciones.id_modulo
         WHERE modulos.id_tipo_modulo = ? AND ocupaciones.fecha_fin IS NULL", array($id));
    if ($ocupada) {
        redirigir("$pagina?error=ocupaciones_abiertas");
    }

    $conn->beginTransaction();
    ejecutar($conn, "UPDATE modulos SET activo = 0 WHERE id_tipo_modulo = ?", array($id));
    ejecutar($conn, "UPDATE tipos_modulo SET activo = 0 WHERE id_tipo_modulo = ?", array($id));
    $conn->commit();
    redirigir("$pagina?ok=estado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
