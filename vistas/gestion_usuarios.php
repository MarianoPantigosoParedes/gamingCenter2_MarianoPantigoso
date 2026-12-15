<?php
// Gestión de usuarios (solo admin): crear, editar, cambiar contraseña y rol, y eliminar.
// Los usuarios no se desactivan: se eliminan de verdad.
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');

// Filtros por GET. Se pueden combinar: cada filtro que llega añade un "AND" a la consulta.
$busqueda = trim($_GET['buscar'] ?? '');
$filtroRol = filter_input(INPUT_GET, 'rol', FILTER_VALIDATE_INT);

$sql = "SELECT usuarios.id_usuario, usuarios.username, usuarios.nombre, usuarios.apellido,
               usuarios.id_rol, roles.nombre AS rol
        FROM usuarios
        INNER JOIN roles ON roles.id_rol = usuarios.id_rol
        WHERE 1 = 1";
$parametros = array();
if ($busqueda != '') {
    // LIKE con % delante y detrás: busca el texto en cualquier posición
    $sql .= " AND (usuarios.username LIKE ? OR usuarios.nombre LIKE ? OR usuarios.apellido LIKE ?)";
    $parametros[] = "%$busqueda%";
    $parametros[] = "%$busqueda%";
    $parametros[] = "%$busqueda%";
}
if ($filtroRol) {
    $sql .= " AND usuarios.id_rol = ?";
    $parametros[] = $filtroRol;
}
$sql .= " ORDER BY roles.nombre, usuarios.username";

try {
    $usuarios = consultarTodos($conn, $sql, $parametros);
    $roles = consultarTodos($conn, "SELECT id_rol, nombre FROM roles ORDER BY nombre");
} catch (PDOException $e) {
    die("Error al consultar los usuarios: " . $e->getMessage());
}

// Pinta las <option> de los roles y marca el seleccionado
function opcionesRoles($roles, $idSeleccionado) {
    foreach ($roles as $rol) {
        echo "<option value='" . $rol['id_rol'] . "'";
        if ($rol['id_rol'] == $idSeleccionado) {
            echo " selected";
        }
        echo ">" . htmlspecialchars($rol['nombre']) . "</option>";
    }
}

$titulo = 'Gestión de usuarios';
$paginaActual = 'gestion_usuarios.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CUENTAS Y ACCESOS</p>
    <h1>Personal del local</h1>
    <p class="texto-secundario">Crea cuentas, cambia sus datos, su rol o su contraseña, y elimínalas cuando ya no hagan falta.</p>
</header>

<section class="bloque">
    <h2>Crear usuario</h2>
    <!-- Punto 10 usamos el onsubmit -->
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
            <label for="rol-0">Rol</label>
            <select id="rol-0" name="id_rol">
                <option value="">- Rol -</option>
                <?php opcionesRoles($roles, 0); ?>
            </select>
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
            <label for="buscar">Buscar</label>
            <input type="text" id="buscar" name="buscar" maxlength="80" placeholder="Usuario, nombre o apellido"
                   value="<?php echo htmlspecialchars($busqueda); ?>">
        </div>
        <div class="campo">
            <label for="filtro-rol">Rol</label>
            <select id="filtro-rol" name="rol">
                <option value="">Todos los roles</option>
                <?php opcionesRoles($roles, $filtroRol); ?>
            </select>
        </div>
        <button class="boton boton-principal" type="submit">Filtrar</button>
        <a class="boton boton-secundario" href="gestion_usuarios.php">Limpiar filtros</a>
    </form>

    <?php if (count($usuarios) == 0) { ?>
        <p>No hay cuentas que coincidan con los filtros.</p>
    <?php } else { ?>
        <div class="tabla-desplazable">
            <table class="tabla-datos">
                <tr><th>Datos de la cuenta</th><th>Eliminar</th></tr>
                <?php foreach ($usuarios as $usuario) { ?>
                    <?php $id = $usuario['id_usuario']; ?>
                    <tr>
                        <td>
                            <form class="formulario-linea" action="../procesos/usuario_guardar.php" method="POST"
                                  onsubmit="return validarUsuario(<?php echo $id; ?>) && confirmarEnvio(this, '¿Guardar los cambios de esta cuenta?')">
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
                                <label class="solo-lectura" for="rol-<?php echo $id; ?>">Rol</label>
                                <select id="rol-<?php echo $id; ?>" name="id_rol">
                                    <option value="">- Rol -</option>
                                    <?php opcionesRoles($roles, $usuario['id_rol']); ?>
                                </select>
                                <label class="solo-lectura" for="password-<?php echo $id; ?>">Nueva contraseña</label>
                                <input type="password" id="password-<?php echo $id; ?>" name="password" maxlength="72"
                                       placeholder="Nueva contraseña (opcional)">
                                <button class="boton boton-secundario" type="submit">Guardar</button>
                                <span class="aviso-campo" id="error-usuario-<?php echo $id; ?>"></span>
                            </form>
                        </td>
                        <td>
                            <?php if ($id == $_SESSION['id_usuario']) { ?>
                                <span class="texto-secundario">Tu cuenta</span>
                            <?php } else { ?>
                                <form action="../procesos/usuario_eliminar.php" method="POST"
                                      onsubmit="return confirmarEnvio(this, 'Se borrará la cuenta con sus reservas y su historial de ocupaciones. No se puede deshacer.')">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <button class="boton boton-peligro" type="submit">Eliminar</button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    <?php } ?>
</section>

<?php include('../includes/pie.php'); ?>
