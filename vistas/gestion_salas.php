<?php
// Gestión de salas (solo admin): crear, editar (nombre, zona e imagen), archivar/restaurar y eliminar
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');

// Filtros por GET (se pueden combinar)
$busqueda = trim($_GET['buscar'] ?? '');
$filtroZona = filter_input(INPUT_GET, 'zona', FILTER_VALIDATE_INT);
$filtroEstado = $_GET['estado'] ?? '';

$sql = "SELECT salas.id_sala, salas.nombre, salas.id_zona, salas.imagen, salas.activo, zonas.nombre AS zona
        FROM salas
        INNER JOIN zonas ON zonas.id_zona = salas.id_zona
        WHERE 1 = 1";
$parametros = array();
if ($busqueda != '') {
    $sql .= " AND salas.nombre LIKE ?";
    $parametros[] = "%$busqueda%";
}
if ($filtroZona) {
    $sql .= " AND salas.id_zona = ?";
    $parametros[] = $filtroZona;
}
if ($filtroEstado == 'activos') {
    $sql .= " AND salas.activo = 1";
} elseif ($filtroEstado == 'archivados') {
    $sql .= " AND salas.activo = 0";
}
$sql .= " ORDER BY salas.activo DESC, zonas.nombre, salas.nombre";

try {
    $salas = consultarTodos($conn, $sql, $parametros);
    $zonas = obtenerZonas($conn);
    $zonasActivas = consultarTodos($conn, "SELECT id_zona, nombre FROM zonas WHERE activo = 1 ORDER BY nombre");
} catch (PDOException $e) {
    die("Error al consultar las salas: " . $e->getMessage());
}

// Pinta las <option> de las zonas y marca la seleccionada
function opcionesZonas($zonas, $idSeleccionada) {
    foreach ($zonas as $zona) {
        echo "<option value='" . $zona['id_zona'] . "'";
        if ($zona['id_zona'] == $idSeleccionada) {
            echo " selected";
        }
        echo ">" . htmlspecialchars($zona['nombre']) . "</option>";
    }
}

$titulo = 'Gestión de salas';
$paginaActual = 'gestion_salas.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CONFIGURACIÓN DEL LOCAL</p>
    <h1>Salas</h1>
    <p class="texto-secundario">Cada sala pertenece a una zona activa y puede tener una imagen (JPG, PNG o WEBP de hasta 2 MB).</p>
</header>

<section class="bloque">
    <h2>Crear sala</h2>
    <!-- enctype="multipart/form-data" es obligatorio para poder enviar archivos -->
    <form class="formulario-linea" action="../procesos/sala_guardar.php" method="POST" enctype="multipart/form-data"
          onsubmit="return validarSala(0) && validarImagen(0)">
        <input type="hidden" name="id" value="0">
        <div class="campo">
            <label for="nombre-sala-0">Nombre de la sala</label>
            <input type="text" id="nombre-sala-0" name="nombre" maxlength="50">
        </div>
        <div class="campo">
            <label for="zona-sala-0">Zona</label>
            <select id="zona-sala-0" name="id_zona">
                <option value="">- Selecciona una zona -</option>
                <?php opcionesZonas($zonasActivas, 0); ?>
            </select>
        </div>
        <div class="campo">
            <label for="imagen-sala-0">Imagen (opcional)</label>
            <input type="file" id="imagen-sala-0" name="imagen" accept=".jpg,.jpeg,.png,.webp">
        </div>
        <button class="boton boton-principal" type="submit">Crear sala</button>
        <span class="aviso-campo" id="error-sala-0"></span>
    </form>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <h2>Listado</h2>
        <span class="texto-secundario"><?php echo count($salas); ?> sala(s)</span>
    </div>

    <form class="filtros" action="gestion_salas.php" method="GET">
        <div class="campo">
            <label for="buscar">Nombre</label>
            <input type="text" id="buscar" name="buscar" maxlength="50" value="<?php echo htmlspecialchars($busqueda); ?>">
        </div>
        <div class="campo">
            <label for="zona">Zona</label>
            <select id="zona" name="zona">
                <option value="">Todas las zonas</option>
                <?php opcionesZonas($zonas, $filtroZona); ?>
            </select>
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todas</option>
                <option value="activos" <?php if ($filtroEstado == 'activos') { echo 'selected'; } ?>>Activas</option>
                <option value="archivados" <?php if ($filtroEstado == 'archivados') { echo 'selected'; } ?>>Archivadas</option>
            </select>
        </div>
        <button class="boton boton-principal" type="submit">Filtrar</button>
        <a class="boton boton-secundario" href="gestion_salas.php">Limpiar filtros</a>
    </form>

    <div class="tabla-desplazable">
        <table class="tabla-datos">
            <tr><th>Imagen</th><th>Sala, zona y nueva imagen</th><th>Estado</th><th>Archivar</th><th>Eliminar</th></tr>
            <?php foreach ($salas as $sala) { ?>
                <?php
                $id = $sala['id_sala'];
                // Si la sala no tiene imagen, enseñamos el logo
                $imagen = '../img/logo.png';
                if ($sala['imagen'] != null) {
                    $imagen = '../img/salas/' . $sala['imagen'];
                }
                ?>
                <tr>
                    <td><img class="miniatura" src="<?php echo htmlspecialchars($imagen); ?>" alt="Imagen de <?php echo htmlspecialchars($sala['nombre']); ?>"></td>
                    <td>
                        <form class="formulario-linea" action="../procesos/sala_guardar.php" method="POST" enctype="multipart/form-data"
                              onsubmit="return validarSala(<?php echo $id; ?>) && validarImagen(<?php echo $id; ?>) && confirmarEnvio(this, '¿Guardar los cambios de esta sala?')">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <label class="solo-lectura" for="nombre-sala-<?php echo $id; ?>">Nombre</label>
                            <input type="text" id="nombre-sala-<?php echo $id; ?>" name="nombre" maxlength="50"
                                   value="<?php echo htmlspecialchars($sala['nombre']); ?>">
                            <label class="solo-lectura" for="zona-sala-<?php echo $id; ?>">Zona</label>
                            <select id="zona-sala-<?php echo $id; ?>" name="id_zona">
                                <option value="">- Zona -</option>
                                <?php opcionesZonas($zonasActivas, $sala['id_zona']); ?>
                            </select>
                            <label class="solo-lectura" for="imagen-sala-<?php echo $id; ?>">Nueva imagen</label>
                            <input type="file" id="imagen-sala-<?php echo $id; ?>" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                            <button class="boton boton-secundario" type="submit">Guardar</button>
                            <span class="aviso-campo" id="error-sala-<?php echo $id; ?>"></span>
                        </form>
                    </td>
                    <td><?php if ($sala['activo'] == 1) { echo 'Activa'; } else { echo 'Archivada'; } ?></td>
                    <td>
                        <form action="../procesos/sala_estado.php" method="POST"
                              onsubmit="return confirmarEnvio(this, '¿Cambiar el estado de esta sala? Al archivarla también se archivan sus módulos.')">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <?php
                            if ($sala['activo'] == 1) {
                                echo "<button class='boton boton-peligro' type='submit'>Archivar</button>";
                            } else {
                                echo "<button class='boton boton-secundario' type='submit'>Restaurar</button>";
                            }
                            ?>
                        </form>
                    </td>
                    <td>
                        <?php if ($sala['activo'] == 0) { ?>
                            <form action="../procesos/sala_eliminar.php" method="POST"
                                  onsubmit="return confirmarEnvio(this, 'Se borrará la sala con sus módulos e historial. Sus puestos de juego volverán al almacén.')">
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <button class="boton boton-peligro" type="submit">Eliminar</button>
                            </form>
                        <?php } else { ?>
                            <span class="texto-secundario">Archiva para eliminar</span>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>
</section>

<?php include('../includes/pie.php'); ?>
