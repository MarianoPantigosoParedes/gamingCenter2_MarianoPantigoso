<?php
// Formulario de acceso. Los datos se envían a procesos/login.php
session_start();

// Si ya ha hecho login, no tiene sentido mostrar el formulario
if (isset($_SESSION['id_usuario'])) {
    header('Location: ../index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | Mario DAW World</title>
    <link rel="icon" type="image/png" href="../img/logo.png">
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body class="pagina-acceso">
    <main class="tarjeta tarjeta-acceso">
        <img class="logo" src="../img/logo.png" alt="Mario DAW World">
        <p class="etiqueta">ACCESO DE PERSONAL</p>
        <h1>¡Tu próxima partida empieza aquí!</h1>
        <p class="texto-secundario">Introduce tus credenciales para consultar las salas y gestionar los módulos.</p>

        <?php
        if (isset($_GET['error'])) {
            echo "<p class='aviso aviso-error'>Usuario o contraseña incorrectos.</p>";
        }
        ?>

        <form id="form-login" action="../procesos/login.php" method="POST">
            <div class="campo">
                <label for="username">Usuario</label>
                <input type="text" id="username" name="username" maxlength="30" placeholder="Tu nombre de usuario">
                <span class="aviso-campo" id="error-username"></span>
            </div>
            <div class="campo">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" placeholder="Tu contraseña">
                <span class="aviso-campo" id="error-password"></span>
            </div>
            <button class="boton boton-principal" type="submit" name="login">Entrar al panel →</button>
        </form>
    </main>
    <script src="../js/scripts.js"></script>
</body>
</html>
