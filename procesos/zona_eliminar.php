<?php
// ELIMINAR ZONA DEFINITIVAMENTE (solo si está archivada)
// La BBDD no tiene borrado en cascada: borramos a mano de hijos a padre, en una transacción:
// ocupaciones -> puestos_juego -> modulos -> salas -> zona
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
    if ($zona['activo'] == 1) {
        redirigir("$pagina?error=no_archivado");
    }

    // Subconsulta con los módulos de todas las salas de la zona
    $modulosDeLaZona = "SELECT modulos.id_modulo FROM modulos
                        INNER JOIN salas ON salas.id_sala = modulos.id_sala WHERE salas.id_zona = ?";

    $conn->beginTransaction();
    ejecutar($conn, "DELETE FROM ocupaciones WHERE id_modulo IN ($modulosDeLaZona)", array($id));
    ejecutar($conn, "DELETE FROM puestos_juego WHERE id_modulo IN ($modulosDeLaZona)", array($id));
    ejecutar($conn, "DELETE FROM modulos WHERE id_sala IN (SELECT id_sala FROM salas WHERE id_zona = ?)", array($id));
    ejecutar($conn, "DELETE FROM salas WHERE id_zona = ?", array($id));
    ejecutar($conn, "DELETE FROM zonas WHERE id_zona = ?", array($id));
    $conn->commit();
    redirigir("$pagina?ok=eliminado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
