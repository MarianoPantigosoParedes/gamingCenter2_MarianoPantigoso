<?php
// Punto de entrada: manda a cada usuario a su página según su rol (o al login)
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ./vistas/login.php');
} elseif ($_SESSION['rol'] == 'admin') {
    header('Location: ./vistas/administracion.php');
} else {
    header('Location: ./vistas/panel_salas.php');
}
exit();
?>
