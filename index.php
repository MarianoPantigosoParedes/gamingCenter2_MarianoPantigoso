<?php
// Punto de entrada: manda a cada usuario a la página de su rol (o al login)
session_start();

// sino existe la variable de sesion de id usuario te manda para la location del header
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ./vistas/login.php');
// si el usuario tiene la variable de sesion con el rol de admin o gerente 
} elseif ($_SESSION['rol'] == 'admin' || $_SESSION['rol'] == 'gerente') {
    header('Location: ./vistas/administracion.php');
// si el usuario tiene la variable de sesion con el rol de mantenimiento
} elseif ($_SESSION['rol'] == 'mantenimiento') {
    header('Location: ./vistas/gestion_puestos.php');
// Si tiene sesión iniciada, pero su rol no es admin, gerente ni mantenimiento, lo envía al panel de salas.
} else {
    header('Location: ./vistas/panel_salas.php');
}
exit();
?>
