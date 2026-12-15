<?php
// Se incluye al principio de todas las páginas privadas (vistas y procesos)
session_start();

// Sin caché: después del logout no se puede volver atrás a una página privada
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// punto 8: Sino existe ninguna variable de sesion con id usuario lo mando al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../vistas/login.php');
    exit();
}

// Solo deja pasar a los roles del array. Ejemplo: comprobarRol(array('admin', 'gerente'));
// punto 8: Se consulta el rol para los permisos
// Cada página llama a comprobarRol con la lista de roles que pueden entrar

function comprobarRol($rolesPermitidos) {
    if (!in_array($_SESSION['rol'], $rolesPermitidos)) {

// si el rol del usuario no está en la lista, se redirige a index.php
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
