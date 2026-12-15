<?php
// LOGIN: comprueba usuario y contraseña y guarda los datos en la sesión
session_start();

if (!isset($_POST['login'])) {
    header('Location: ../vistas/login.php');
    exit();
}

include_once('../bd/conexion.php');

$username = trim($_POST['username'] ?? '');
$contrasena = $_POST['password'] ?? '';

try {

// punto 8: Buscamos el usuario con una consulta que tambien trae el nombre del rol
    $sql = "SELECT usuarios.id_usuario, usuarios.password, usuarios.nombre, usuarios.apellido, roles.nombre AS rol
            FROM usuarios
            INNER JOIN roles ON roles.id_rol = usuarios.id_rol
            WHERE usuarios.username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array($username));
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    // password_verify compara la contraseña escrita con el hash guardado
//  punto 8: Si se comprueba la contraseña con password verify se crean las variables de sesion
    if ($fila && password_verify($contrasena, $fila['password'])) {
        $_SESSION['id_usuario'] = $fila['id_usuario'];
        $_SESSION['nombre'] = $fila['nombre'];
        $_SESSION['apellido'] = $fila['apellido'];
        $_SESSION['rol'] = $fila['rol'];
        header('Location: ../index.php');
        exit();
    }

    header('Location: ../vistas/login.php?error=credenciales');
    exit();
} catch (PDOException $e) {
    die("Error en el login: " . $e->getMessage());
}
?>
