<?php
// Punto de entrada: manda a cada usuario a la página de su rol (o al login)
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ./vistas/login.php');
} elseif ($_SESSION['rol'] == 'admin' || $_SESSION['rol'] == 'gerente') {
    header('Location: ./vistas/administracion.php');
} elseif ($_SESSION['rol'] == 'mantenimiento') {
    header('Location: ./vistas/gestion_puestos.php');
} else {
    header('Location: ./vistas/panel_salas.php');
}
exit();
?>
