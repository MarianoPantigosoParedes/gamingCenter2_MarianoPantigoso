<?php
// ELIMINAR ZONA DEFINITIVAMENTE (solo admin y solo si está archivada)
// La BBDD no tiene borrado en cascada: borramos a mano de hijos a padre, en una transacción.
// Los puestos de juego NO se borran: vuelven al almacén (id_modulo = NULL) para poder reutilizarlos.
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_zonas.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

$modulosDeLaZona = "SELECT modulos.id_modulo FROM modulos
                    INNER JOIN salas ON salas.id_sala = modulos.id_sala WHERE salas.id_zona = ?";

try {
    $zona = obtenerZona($conn, $id);
    if (!$zona) {
        redirigir("$pagina?error=no_encontrado");
    }
    if ($zona['activo'] == 1) {
        redirigir("$pagina?error=no_archivado");
    }
    $salas = consultarTodos($conn, "SELECT imagen FROM salas WHERE id_zona = ?", array($id));

    $conn->beginTransaction();
    ejecutar($conn, "DELETE FROM reservas WHERE id_modulo IN ($modulosDeLaZona)", array($id));
    ejecutar($conn, "DELETE FROM ocupaciones WHERE id_modulo IN ($modulosDeLaZona)", array($id));
    ejecutar($conn, "UPDATE puestos_juego SET id_modulo = NULL WHERE id_modulo IN ($modulosDeLaZona)", array($id));
    ejecutar($conn, "DELETE FROM modulos WHERE id_sala IN (SELECT id_sala FROM salas WHERE id_zona = ?)", array($id));
    ejecutar($conn, "DELETE FROM salas WHERE id_zona = ?", array($id));
    ejecutar($conn, "DELETE FROM zonas WHERE id_zona = ?", array($id));
    $conn->commit();

    // Borramos del disco las imágenes de las salas eliminadas
    foreach ($salas as $sala) {
        if ($sala['imagen'] != null && file_exists('../img/salas/' . $sala['imagen'])) {
            unlink('../img/salas/' . $sala['imagen']);
        }
    }
    redirigir("$pagina?ok=eliminado");
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    redirigir("$pagina?error=bd");
}
?>
