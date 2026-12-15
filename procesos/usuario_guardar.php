<?php
// GUARDAR USUARIO (solo admin): crea si id = 0, edita si id > 0.
// La contraseña es obligatoria al crear y opcional al editar. Se guarda con password_hash().
include_once('../includes/sesion.php');
// punto 13: comprobamos el rol, solo adminf puede crear usuarios
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_usuarios.php';

// punto 13 recojo los datos con filter_input  y FILTER_VALIDATE_INT que devuelve false sino son enteros y el texto con trim 
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$idRol = filter_input(INPUT_POST, 'id_rol', FILTER_VALIDATE_INT);
$username = trim($_POST['username'] ?? '');
$nombre = trim($_POST['nombre'] ?? '');
$apellido = trim($_POST['apellido'] ?? '');
$contrasena = $_POST['password'] ?? '';

// punto 13: Validamos lo mismo que en java script
// Usuario: de 3 a 30 letras, números, punto, guion o guion bajo
if (!is_int($id) || $id < 0 || !$idRol || !preg_match("/^[a-zA-Z0-9._-]{3,30}$/", $username)
    || textoIncorrecto($nombre, 50) || textoIncorrecto($apellido, 80)) {
    redirigir("$pagina?error=datos");
}
// Contraseña de 12 a 72 caracteres: obligatoria al crear; al editar, solo si se ha escrito algo
if (($id == 0 || $contrasena != '') && (strlen($contrasena) < 12 || strlen($contrasena) > 72)) {
    redirigir("$pagina?error=datos");
}

try {
    // El rol tiene que existir en la tabla roles
    if (!consultarUno($conn, "SELECT id_rol FROM roles WHERE id_rol = ?", array($idRol))) {
        redirigir("$pagina?error=datos");
    }

    //Punto 13 duplicados
    if (consultarUno($conn, "SELECT id_usuario FROM usuarios WHERE username = ? AND id_usuario <> ?", array($username, $id))) {
        redirigir("$pagina?error=duplicado");
    }

    if ($id == 0) {
        //Punto 13 consulta preparada mas contraseña cifrada
        ejecutar($conn, "INSERT INTO usuarios (username, password, nombre, apellido, id_rol) VALUES (?, ?, ?, ?, ?)",
            array($username, password_hash($contrasena, PASSWORD_DEFAULT), $nombre, $apellido, $idRol));
    } else {
        if (!obtenerUsuario($conn, $id)) {
            redirigir("$pagina?error=no_encontrado");
        }
        // Solo cambiamos la contraseña si se ha escrito una nueva
        if ($contrasena == '') {
            ejecutar($conn, "UPDATE usuarios SET username = ?, nombre = ?, apellido = ?, id_rol = ? WHERE id_usuario = ?",
                array($username, $nombre, $apellido, $idRol, $id));
        } else {
            ejecutar($conn, "UPDATE usuarios SET username = ?, nombre = ?, apellido = ?, id_rol = ?, password = ? WHERE id_usuario = ?",
                array($username, $nombre, $apellido, $idRol, password_hash($contrasena, PASSWORD_DEFAULT), $id));
        }
    }
    redirigir("$pagina?ok=guardado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
