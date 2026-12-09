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
    // Solo pueden entrar las cuentas activas
    $sql = "SELECT gamemasters.id_gamemaster, gamemasters.password, gamemasters.nombre,
                   gamemasters.apellido, roles.nombre AS rol
            FROM gamemasters
            INNER JOIN roles ON roles.id_rol = gamemasters.id_rol
            WHERE gamemasters.username = ? AND gamemasters.activo = 1";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array($username));
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    // password_verify compara la contraseña escrita con el hash guardado
    if ($fila && password_verify($contrasena, $fila['password'])) {
        $_SESSION['id_usuario'] = $fila['id_gamemaster'];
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
