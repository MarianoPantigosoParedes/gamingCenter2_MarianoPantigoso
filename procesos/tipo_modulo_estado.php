<?php
// ARCHIVAR / RESTAURAR TIPO DE MÓDULO (solo admin)
// - Archivar: el tipo y sus módulos pasan a activo = 0 (si no hay módulos ocupados ni reservas pendientes).
// - Restaurar: solo el tipo (sus módulos se restauran por separado).
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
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

    $modulosDelTipo = "SELECT id_modulo FROM modulos WHERE id_tipo_modulo = ?";
    if (consultarUno($conn, "SELECT id_ocupacion FROM ocupaciones WHERE fecha_fin IS NULL AND id_modulo IN ($modulosDelTipo)", array($id))) {
        redirigir("$pagina?error=ocupaciones_abiertas");
    }
    if (consultarUno($conn, "SELECT id_reserva FROM reservas WHERE fecha_fin > NOW() AND id_modulo IN ($modulosDelTipo)", array($id))) {
        redirigir("$pagina?error=reservas_pendientes");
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
