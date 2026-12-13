<?php
// CANCELAR RESERVA (gamemaster): solo las propias y solo si todavía no han empezado
include_once('../includes/sesion.php');
comprobarRol(array('gamemaster'));
include_once('../includes/funciones.php');
$pagina = '../vistas/reservas.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir("$pagina?error=datos");
}

try {
    $reserva = consultarUno($conn,
        "SELECT id_reserva, id_gamemaster FROM reservas WHERE id_reserva = ? AND fecha_inicio > NOW()", array($id));
    if (!$reserva) {
        redirigir("$pagina?error=no_encontrado");
    }
    if ($reserva['id_gamemaster'] != $_SESSION['id_usuario']) {
        redirigir("$pagina?error=no_responsable");
    }

    ejecutar($conn, "DELETE FROM reservas WHERE id_reserva = ?", array($id));
    redirigir("$pagina?ok=cancelada");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
