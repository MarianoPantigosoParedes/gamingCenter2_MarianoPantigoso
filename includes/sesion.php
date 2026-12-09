<?php
// Se incluye al principio de todas las páginas privadas (vistas y procesos)
session_start();

// Sin caché: después del logout no se puede volver atrás a una página privada
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../vistas/login.php');
    exit();
}

// Solo deja pasar al rol indicado ('admin' o 'gamemaster')
function comprobarRol($rol) {
    if ($_SESSION['rol'] != $rol) {
        header('Location: ../index.php');
        exit();
    }
}

// Redirige a otra página (por ejemplo con ?ok=... o ?error=...) y termina el script
function redirigir($url) {
    header('Location: ' . $url);
    exit();
}
?>
