<?php
// GUARDAR USUARIO GAMEMASTER (solo admin): crea si id = 0, edita si id > 0.
// La contraseña es obligatoria al crear y opcional al editar. Se guarda con password_hash().
include_once('../includes/sesion.php');
comprobarRol('admin');
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_usuarios.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$username = trim($_POST['username'] ?? '');
$nombre = trim($_POST['nombre'] ?? '');
$apellido = trim($_POST['apellido'] ?? '');
$contrasena = $_POST['password'] ?? '';

// Usuario: de 3 a 30 letras, números, punto, guion o guion bajo
if (!is_int($id) || $id < 0 || !preg_match("/^[a-zA-Z0-9._-]{3,30}$/", $username)
    || textoIncorrecto($nombre, 50) || textoIncorrecto($apellido, 80)) {
    redirigir("$pagina?error=datos");
}
// Contraseña de 12 a 72 caracteres: obligatoria al crear; al editar, solo si se ha escrito algo
if (($id == 0 || $contrasena != '') && (strlen($contrasena) < 12 || strlen($contrasena) > 72)) {
    redirigir("$pagina?error=datos");
}

try {
    if (consultarUno($conn, "SELECT id_gamemaster FROM gamemasters WHERE username = ? AND id_gamemaster <> ?", array($username, $id))) {
        redirigir("$pagina?error=duplicado");
    }

    if ($id == 0) {
        ejecutar($conn,
            "INSERT INTO gamemasters (username, password, nombre, apellido, id_rol)
             VALUES (?, ?, ?, ?, (SELECT id_rol FROM roles WHERE nombre = 'gamemaster'))",
            array($username, password_hash($contrasena, PASSWORD_DEFAULT), $nombre, $apellido));
    } else {
        if (!obtenerGamemaster($conn, $id)) {
            redirigir("$pagina?error=no_encontrado");
        }
        // Solo cambiamos la contraseña si se ha escrito una nueva
        if ($contrasena == '') {
            ejecutar($conn, "UPDATE gamemasters SET username = ?, nombre = ?, apellido = ? WHERE id_gamemaster = ?",
                array($username, $nombre, $apellido, $id));
        } else {
            ejecutar($conn, "UPDATE gamemasters SET username = ?, nombre = ?, apellido = ?, password = ? WHERE id_gamemaster = ?",
                array($username, $nombre, $apellido, password_hash($contrasena, PASSWORD_DEFAULT), $id));
        }
    }
    redirigir("$pagina?ok=guardado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
