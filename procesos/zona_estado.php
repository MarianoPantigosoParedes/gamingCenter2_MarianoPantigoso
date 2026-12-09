<?php
// ARCHIVAR / RESTAURAR ZONA
// - Archivar: la zona, sus salas y sus módulos pasan a activo = 0 (si no hay módulos ocupados).
// - Restaurar: solo la zona (sus salas y módulos se restauran por separado).
include_once('../includes/sesion.php');
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_zonas.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $zona = obtenerZona($conn, $id);
    if (!$zona) {
        redirigir("$pagina?error=no_encontrado");
    }

    if ($zona['activo'] == 0) {
        ejecutar($conn, "UPDATE zonas SET activo = 1 WHERE id_zona = ?", array($id));
        redirigir("$pagina?ok=estado");
    }

    $ocupada = consultarUno($conn,
        "SELECT ocupaciones.id_ocupacion FROM ocupaciones
         INNER JOIN modulos ON modulos.id_modulo = ocupaciones.id_modulo
         INNER JOIN salas ON salas.id_sala = modulos.id_sala
         WHERE salas.id_zona = ? AND ocupaciones.fecha_fin IS NULL", array($id));
    if ($ocupada) {
        redirigir("$pagina?error=ocupaciones_abiertas");
    }

    // Varias escrituras: transacción (o se hacen todas o ninguna)
    $conn->beginTransaction();
    ejecutar($conn, "UPDATE modulos SET activo = 0 WHERE id_sala IN (SELECT id_sala FROM salas WHERE id_zona = ?)", array($id));
    ejecutar($conn, "UPDATE salas SET activo = 0 WHERE id_zona = ?", array($id));
    ejecutar($conn, "UPDATE zonas SET activo = 0 WHERE id_zona = ?", array($id));
    $conn->commit();
    redirigir("$pagina?ok=estado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
