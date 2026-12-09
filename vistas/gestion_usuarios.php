<?php
// Gestión de usuarios (solo admin): crear cuentas gamemaster, editarlas, cambiar contraseña,
// desactivar/reactivar y eliminar
include_once('../includes/sesion.php');
comprobarRol('admin');
include_once('../includes/funciones.php');

// Filtros por GET
$busqueda = trim($_GET['buscar'] ?? '');
$estado = $_GET['estado'] ?? 'todos';

$sql = "SELECT gamemasters.id_gamemaster, gamemasters.username, gamemasters.nombre,
               gamemasters.apellido, gamemasters.activo
        FROM gamemasters
        INNER JOIN roles ON roles.id_rol = gamemasters.id_rol
        WHERE roles.nombre = 'gamemaster'";
$parametros = array();
if ($busqueda != '') {
    // LIKE con % delante y detrás: busca el texto en cualquier posición
    $sql .= " AND (gamemasters.username LIKE ? OR gamemasters.nombre LIKE ? OR gamemasters.apellido LIKE ?)";
    $parametros = array("%$busqueda%", "%$busqueda%", "%$busqueda%");
}
if ($estado == 'activos') {
    $sql .= " AND gamemasters.activo = 1";
} elseif ($estado == 'inactivos') {
    $sql .= " AND gamemasters.activo = 0";
}
$sql .= " ORDER BY gamemasters.activo DESC, gamemasters.username";

try {
    $usuarios = consultarTodos($conn, $sql, $parametros);
} catch (PDOException $e) {
    die("Error al consultar los usuarios: " . $e->getMessage());
}

$titulo = 'Gestión de usuarios';
$paginaActual = 'gestion_usuarios.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CUENTAS Y ACCESOS</p>
    <h1>Gamemasters</h1>
    <p class="texto-secundario">Crea cuentas, modifica sus datos, cambia contraseñas y administra su acceso.</p>
</header>

<section class="bloque">
    <h2>Crear gamemaster</h2>
    <form class="formulario-linea" action="../procesos/usuario_guardar.php" method="POST" onsubmit="return validarUsuario(0)">
        <input type="hidden" name="id" value="0">
        <div class="campo">
            <label for="username-0">Usuario</label>
            <input type="text" id="username-0" name="username" maxlength="30">
        </div>
        <div class="campo">
            <label for="nombre-0">Nombre</label>
            <input type="text" id="nombre-0" name="nombre" maxlength="50">
        </div>
        <div class="campo">
            <label for="apellido-0">Apellidos</label>
            <input type="text" id="apellido-0" name="apellido" maxlength="80">
        </div>
        <div class="campo">
            <label for="password-0">Contraseña inicial</label>
            <input type="password" id="password-0" name="password" maxlength="72">
        </div>
        <button class="boton boton-principal" type="submit">Crear cuenta</button>
        <span class="aviso-campo" id="error-usuario-0"></span>
    </form>
    <p class="texto-secundario">Usuario: de 3 a 30 letras, números, punto, guion o guion bajo. Contraseña: de 12 a 72 caracteres.</p>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <h2>Listado</h2>
        <span class="texto-secundario"><?php echo count($usuarios); ?> resultado(s)</span>
    </div>

    <form class="filtros" action="gestion_usuarios.php" method="GET">
        <div class="campo">
            <label for="buscar">Buscar cuenta</label>
            <input type="text" id="buscar" name="buscar" maxlength="80" placeholder="Usuario, nombre o apellido"
                   value="<?php echo htmlspecialchars($busqueda); ?>">
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="todos">Todas</option>
                <option value="activos" <?php if ($estado == 'activos') { echo 'selected'; } ?>>Solo activas</option>
                <option value="inactivos" <?php if ($estado == 'inactivos') { echo 'selected'; } ?>>Solo desactivadas</option>
            </select>
        </div>
        <button class="boton boton-principal" type="submit">Filtrar</button>
        <a class="boton boton-secundario" href="gestion_usuarios.php">Limpiar filtros</a>
    </form>

    <?php if (count($usuarios) == 0) { ?>
        <p>No hay cuentas que coincidan con el filtro.</p>
    <?php } else { ?>
        <div class="tabla-desplazable">
            <table class="tabla-datos">
                <tr><th>Datos de la cuenta</th><th>Estado</th><th>Acceso</th><th>Eliminar</th></tr>
                <?php foreach ($usuarios as $usuario) { ?>
                    <?php $id = $usuario['id_gamemaster']; ?>
                    <tr>
                        <td>
                            <form class="formulario-linea" action="../procesos/usuario_guardar.php" method="POST" onsubmit="return validarUsuario(<?php echo $id; ?>)">
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <label class="solo-lectura" for="username-<?php echo $id; ?>">Usuario</label>
                                <input type="text" id="username-<?php echo $id; ?>" name="username" maxlength="30"
                                       value="<?php echo htmlspecialchars($usuario['username']); ?>">
                                <label class="solo-lectura" for="nombre-<?php echo $id; ?>">Nombre</label>
                                <input type="text" id="nombre-<?php echo $id; ?>" name="nombre" maxlength="50"
                                       value="<?php echo htmlspecialchars($usuario['nombre']); ?>">
                                <label class="solo-lectura" for="apellido-<?php echo $id; ?>">Apellidos</label>
                                <input type="text" id="apellido-<?php echo $id; ?>" name="apellido" maxlength="80"
                                       value="<?php echo htmlspecialchars($usuario['apellido']); ?>">
                                <label class="solo-lectura" for="password-<?php echo $id; ?>">Nueva contraseña</label>
                                <input type="password" id="password-<?php echo $id; ?>" name="password" maxlength="72"
                                       placeholder="Nueva contraseña (opcional)">
                                <button class="boton boton-secundario" type="submit">Guardar</button>
                                <span class="aviso-campo" id="error-usuario-<?php echo $id; ?>"></span>
                            </form>
                        </td>
                        <td><?php if ($usuario['activo'] == 1) { echo 'Activa'; } else { echo 'Desactivada'; } ?></td>
                        <td>
                            <form action="../procesos/usuario_estado.php" method="POST"
                                  onsubmit="return confirmarEnvio(this, '¿Cambiar el acceso de esta cuenta?')">
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <?php
                                if ($usuario['activo'] == 1) {
                                    echo "<button class='boton boton-peligro' type='submit'>Desactivar</button>";
                                } else {
                                    echo "<button class='boton boton-secundario' type='submit'>Reactivar</button>";
                                }
                                ?>
                            </form>
                        </td>
                        <td>
                            <?php if ($usuario['activo'] == 0) { ?>
                                <form action="../procesos/usuario_eliminar.php" method="POST"
                                      onsubmit="return confirmarEnvio(this, 'Se borrará la cuenta y todo su historial de ocupaciones. No se puede deshacer.')">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <button class="boton boton-peligro" type="submit">Eliminar</button>
                                </form>
                            <?php } else { ?>
                                <span class="texto-secundario">Desactiva para eliminar</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    <?php } ?>
</section>

<?php include('../includes/pie.php'); ?>
