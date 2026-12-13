<?php
// Gestión de módulos (solo admin): crear, editar (código, sala y tipo), archivar/restaurar y eliminar.
// Los módulos se crean vacíos: sus plazas se añaden desde la página de Puestos (inventario).
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');

// Filtros por GET (se pueden combinar)
$busqueda = trim($_GET['buscar'] ?? '');
$filtroZona = filter_input(INPUT_GET, 'zona', FILTER_VALIDATE_INT);
$filtroSala = filter_input(INPUT_GET, 'sala', FILTER_VALIDATE_INT);
$filtroTipo = filter_input(INPUT_GET, 'tipo', FILTER_VALIDATE_INT);
$filtroEstado = $_GET['estado'] ?? '';

$sql = "SELECT modulos.id_modulo, modulos.codigo, modulos.id_sala, modulos.id_tipo_modulo, modulos.activo,
               salas.nombre AS sala, zonas.nombre AS zona, tipos_modulo.nombre AS tipo, " . SQL_PLAZAS . " AS capacidad
        FROM modulos
        INNER JOIN salas ON salas.id_sala = modulos.id_sala
        INNER JOIN zonas ON zonas.id_zona = salas.id_zona
        INNER JOIN tipos_modulo ON tipos_modulo.id_tipo_modulo = modulos.id_tipo_modulo
        WHERE 1 = 1";
$parametros = array();
if ($busqueda != '') {
    $sql .= " AND modulos.codigo LIKE ?";
    $parametros[] = "%$busqueda%";
}
if ($filtroZona) {
    $sql .= " AND salas.id_zona = ?";
    $parametros[] = $filtroZona;
}
if ($filtroSala) {
    $sql .= " AND modulos.id_sala = ?";
    $parametros[] = $filtroSala;
}
if ($filtroTipo) {
    $sql .= " AND modulos.id_tipo_modulo = ?";
    $parametros[] = $filtroTipo;
}
if ($filtroEstado == 'activos') {
    $sql .= " AND modulos.activo = 1";
} elseif ($filtroEstado == 'archivados') {
    $sql .= " AND modulos.activo = 0";
}
$sql .= " ORDER BY modulos.activo DESC, zonas.nombre, salas.nombre, modulos.codigo";

try {
    $modulos = consultarTodos($conn, $sql, $parametros);
    $zonas = obtenerZonas($conn);
    $salas = obtenerSalas($conn);
    $salasActivas = obtenerSalasActivas($conn);
    $tipos = consultarTodos($conn, "SELECT id_tipo_modulo, nombre, capacidad, activo FROM tipos_modulo ORDER BY nombre");
} catch (PDOException $e) {
    die("Error al consultar los módulos: " . $e->getMessage());
}

// Pintan las <option> de los desplegables y marcan la seleccionada.
// data-zona sirve para que el JS esconda las salas que no son de la zona elegida en el filtro.
function opcionesSalas($salas, $idSeleccionada) {
    foreach ($salas as $sala) {
        echo "<option value='" . $sala['id_sala'] . "' data-zona='" . $sala['id_zona'] . "'";
        if ($sala['id_sala'] == $idSeleccionada) {
            echo " selected";
        }
        echo ">" . htmlspecialchars($sala['zona'] . ' · ' . $sala['nombre']) . "</option>";
    }
}

// $soloActivos = true para los formularios de crear/editar (no se puede usar un tipo archivado)
function opcionesTipos($tipos, $idSeleccionado, $soloActivos) {
    foreach ($tipos as $tipo) {
        if ($soloActivos && $tipo['activo'] == 0) {
            continue;
        }
        echo "<option value='" . $tipo['id_tipo_modulo'] . "'";
        if ($tipo['id_tipo_modulo'] == $idSeleccionado) {
            echo " selected";
        }
        echo ">" . htmlspecialchars($tipo['nombre']) . " (" . $tipo['capacidad'] . ")</option>";
    }
}

$titulo = 'Gestión de módulos';
$paginaActual = 'gestion_modulos.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CONFIGURACIÓN DEL LOCAL</p>
    <h1>Módulos</h1>
    <p class="texto-secundario">Un módulo nuevo empieza sin plazas: añádele puestos de juego desde la página de Puestos.</p>
</header>

<section class="bloque">
    <h2>Crear módulo</h2>
    <form class="formulario-linea" action="../procesos/modulo_guardar.php" method="POST" onsubmit="return validarModulo(0)">
        <input type="hidden" name="id" value="0">
        <div class="campo">
            <label for="codigo-modulo-0">Código (ej: S1-T2C)</label>
            <input type="text" id="codigo-modulo-0" name="codigo" maxlength="10">
        </div>
        <div class="campo">
            <label for="sala-modulo-0">Sala</label>
            <select id="sala-modulo-0" name="id_sala">
                <option value="">- Selecciona una sala -</option>
                <?php opcionesSalas($salasActivas, 0); ?>
            </select>
        </div>
        <div class="campo">
            <label for="tipo-modulo-0">Tipo (plazas recomendadas)</label>
            <select id="tipo-modulo-0" name="id_tipo_modulo">
                <option value="">- Selecciona un tipo -</option>
                <?php opcionesTipos($tipos, 0, true); ?>
            </select>
        </div>
        <button class="boton boton-principal" type="submit">Crear módulo</button>
        <span class="aviso-campo" id="error-modulo-0"></span>
    </form>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <h2>Listado</h2>
        <span class="texto-secundario"><?php echo count($modulos); ?> módulo(s)</span>
    </div>

    <form class="filtros" action="gestion_modulos.php" method="GET">
        <div class="campo">
            <label for="buscar">Código</label>
            <input type="text" id="buscar" name="buscar" maxlength="10" value="<?php echo htmlspecialchars($busqueda); ?>">
        </div>
        <div class="campo">
            <label for="filtro-zona">Zona</label>
            <select id="filtro-zona" name="zona">
                <option value="">Todas las zonas</option>
                <?php
                foreach ($zonas as $zona) {
                    echo "<option value='" . $zona['id_zona'] . "'";
                    if ($zona['id_zona'] == $filtroZona) {
                        echo " selected";
                    }
                    echo ">" . htmlspecialchars($zona['nombre']) . "</option>";
                }
                ?>
            </select>
        </div>
        <div class="campo">
            <label for="filtro-sala">Sala</label>
            <select id="filtro-sala" name="sala">
                <option value="">Todas las salas</option>
                <?php opcionesSalas($salas, $filtroSala); ?>
            </select>
        </div>
        <div class="campo">
            <label for="tipo">Tipo</label>
            <select id="tipo" name="tipo">
                <option value="">Todos los tipos</option>
                <?php opcionesTipos($tipos, $filtroTipo, false); ?>
            </select>
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                <option value="activos" <?php if ($filtroEstado == 'activos') { echo 'selected'; } ?>>Activos</option>
                <option value="archivados" <?php if ($filtroEstado == 'archivados') { echo 'selected'; } ?>>Archivados</option>
            </select>
        </div>
        <button class="boton boton-principal" type="submit">Filtrar</button>
        <a class="boton boton-secundario" href="gestion_modulos.php">Limpiar filtros</a>
    </form>

    <div class="tabla-desplazable">
        <table class="tabla-datos">
            <tr><th>Código, sala y tipo</th><th>Ubicación actual</th><th>Plazas</th><th>Estado</th><th>Archivar</th><th>Eliminar</th></tr>
            <?php foreach ($modulos as $modulo) { ?>
                <?php $id = $modulo['id_modulo']; ?>
                <tr>
                    <td>
                        <form class="formulario-linea" action="../procesos/modulo_guardar.php" method="POST"
                              onsubmit="return validarModulo(<?php echo $id; ?>) && confirmarEnvio(this, '¿Guardar los cambios de este módulo?')">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <label class="solo-lectura" for="codigo-modulo-<?php echo $id; ?>">Código</label>
                            <input type="text" id="codigo-modulo-<?php echo $id; ?>" name="codigo" maxlength="10"
                                   value="<?php echo htmlspecialchars($modulo['codigo']); ?>">
                            <label class="solo-lectura" for="sala-modulo-<?php echo $id; ?>">Sala</label>
                            <select id="sala-modulo-<?php echo $id; ?>" name="id_sala">
                                <option value="">- Sala -</option>
                                <?php opcionesSalas($salasActivas, $modulo['id_sala']); ?>
                            </select>
                            <label class="solo-lectura" for="tipo-modulo-<?php echo $id; ?>">Tipo</label>
                            <select id="tipo-modulo-<?php echo $id; ?>" name="id_tipo_modulo">
                                <option value="">- Tipo -</option>
                                <?php opcionesTipos($tipos, $modulo['id_tipo_modulo'], true); ?>
                            </select>
                            <button class="boton boton-secundario" type="submit">Guardar</button>
                            <span class="aviso-campo" id="error-modulo-<?php echo $id; ?>"></span>
                        </form>
                    </td>
                    <td><?php echo htmlspecialchars($modulo['zona'] . ' · ' . $modulo['sala'] . ' · ' . $modulo['tipo']); ?></td>
                    <td>
                        <?php
                        if ($modulo['capacidad'] == 0) {
                            echo "<span class='texto-aviso'>Sin puestos</span>";
                        } else {
                            echo $modulo['capacidad'];
                        }
                        ?>
                    </td>
                    <td><?php if ($modulo['activo'] == 1) { echo 'Activo'; } else { echo 'Archivado'; } ?></td>
                    <td>
                        <form action="../procesos/modulo_estado.php" method="POST"
                              onsubmit="return confirmarEnvio(this, '¿Cambiar el estado de este módulo?')">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <?php
                            if ($modulo['activo'] == 1) {
                                echo "<button class='boton boton-peligro' type='submit'>Archivar</button>";
                            } else {
                                echo "<button class='boton boton-secundario' type='submit'>Restaurar</button>";
                            }
                            ?>
                        </form>
                    </td>
                    <td>
                        <?php if ($modulo['activo'] == 0) { ?>
                            <form action="../procesos/modulo_eliminar.php" method="POST"
                                  onsubmit="return confirmarEnvio(this, 'Se borrará el módulo con su historial. Sus puestos de juego volverán al almacén.')">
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
