<?php
// Inventario de puestos de juego. Lo que se puede hacer depende del rol:
// - admin: todo (crear, cambiar código, eliminar, mover y averías)
// - gamemaster: añadir puestos del almacén a un módulo y devolverlos al almacén
// - mantenimiento: marcar un puesto como averiado (sale de producción) y como reparado
include_once('../includes/sesion.php');
comprobarRol(array('admin', 'gamemaster', 'mantenimiento'));
include_once('../includes/funciones.php');

$esAdmin = ($_SESSION['rol'] == 'admin');
$puedeMover = ($_SESSION['rol'] == 'admin' || $_SESSION['rol'] == 'gamemaster');
$puedeAveriar = ($_SESSION['rol'] == 'admin' || $_SESSION['rol'] == 'mantenimiento');

// Filtros por GET (se pueden combinar)
$busqueda = trim($_GET['buscar'] ?? '');
$filtroUbicacion = $_GET['ubicacion'] ?? '';
$filtroZona = filter_input(INPUT_GET, 'zona', FILTER_VALIDATE_INT);
$filtroSala = filter_input(INPUT_GET, 'sala', FILTER_VALIDATE_INT);

// LEFT JOIN: así también salen los puestos sin módulo (los del almacén y los averiados)
$sql = "SELECT puestos_juego.id_puesto, puestos_juego.codigo, puestos_juego.id_modulo, puestos_juego.averiado,
               modulos.codigo AS modulo, salas.nombre AS sala, zonas.nombre AS zona
        FROM puestos_juego
        LEFT JOIN modulos ON modulos.id_modulo = puestos_juego.id_modulo
        LEFT JOIN salas ON salas.id_sala = modulos.id_sala
        LEFT JOIN zonas ON zonas.id_zona = salas.id_zona
        WHERE 1 = 1";
$parametros = array();
if ($busqueda != '') {
    $sql .= " AND puestos_juego.codigo LIKE ?";
    $parametros[] = "%$busqueda%";
}
if ($filtroUbicacion == 'almacen') {
    $sql .= " AND puestos_juego.id_modulo IS NULL AND puestos_juego.averiado = 0";
} elseif ($filtroUbicacion == 'modulo') {
    $sql .= " AND puestos_juego.id_modulo IS NOT NULL";
} elseif ($filtroUbicacion == 'averiado') {
    $sql .= " AND puestos_juego.averiado = 1";
}
if ($filtroZona) {
    $sql .= " AND salas.id_zona = ?";
    $parametros[] = $filtroZona;
}
if ($filtroSala) {
    $sql .= " AND salas.id_sala = ?";
    $parametros[] = $filtroSala;
}
$sql .= " ORDER BY puestos_juego.averiado DESC, puestos_juego.id_modulo IS NOT NULL, puestos_juego.codigo";

try {
    $puestos = consultarTodos($conn, $sql, $parametros);
    $modulosActivos = obtenerModulosActivos($conn);
    $zonas = obtenerZonas($conn);
    $salas = obtenerSalas($conn);
    // Contadores para las tarjetas de arriba
    $totales = consultarUno($conn,
        "SELECT SUM(id_modulo IS NULL AND averiado = 0) AS almacen, SUM(id_modulo IS NOT NULL) AS en_modulo,
                SUM(averiado = 1) AS averiados
         FROM puestos_juego");
} catch (PDOException $e) {
    die("Error al consultar los puestos: " . $e->getMessage());
}

$titulo = 'Puestos de juego';
$paginaActual = 'gestion_puestos.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">INVENTARIO</p>
    <h1>Puestos de juego</h1>
    <p class="texto-secundario">
        Los puestos no se crean al montar un módulo: se cogen del almacén y vuelven a él al quitarlos.
        Un puesto averiado sale de su módulo y no se puede usar hasta que mantenimiento lo marque como reparado.
    </p>
</header>

<section class="resumen">
    <div class="dato-resumen"><span>En módulos</span><strong><?php echo $totales['en_modulo'] ?? 0; ?></strong></div>
    <div class="dato-resumen"><span>En el almacén</span><strong><?php echo $totales['almacen'] ?? 0; ?></strong></div>
    <div class="dato-resumen"><span>Averiados</span><strong><?php echo $totales['averiados'] ?? 0; ?></strong></div>
</section>

<?php if ($esAdmin) { ?>
    <section class="bloque">
        <h2>Dar de alta un puesto nuevo</h2>
        <p class="texto-secundario">Se guarda en el almacén. Después se puede añadir a cualquier módulo.</p>
        <form class="formulario-linea" action="../procesos/puesto_guardar.php" method="POST" onsubmit="return validarPuesto(0)">
            <input type="hidden" name="id" value="0">
            <div class="campo">
                <label for="codigo-puesto-0">Código (ej: PC-46)</label>
                <input type="text" id="codigo-puesto-0" name="codigo" maxlength="20">
            </div>
            <button class="boton boton-principal" type="submit">Dar de alta</button>
            <span class="aviso-campo" id="error-puesto-0"></span>
        </form>
    </section>
<?php } ?>

<section class="bloque">
    <div class="titulo-seccion">
        <h2>Listado</h2>
        <span class="texto-secundario"><?php echo count($puestos); ?> puesto(s)</span>
    </div>

    <form class="filtros" action="gestion_puestos.php" method="GET">
        <div class="campo">
            <label for="buscar">Código</label>
            <input type="text" id="buscar" name="buscar" maxlength="20" value="<?php echo htmlspecialchars($busqueda); ?>">
        </div>
        <div class="campo">
            <label for="ubicacion">Situación</label>
            <select id="ubicacion" name="ubicacion">
                <option value="">Todas</option>
                <option value="modulo" <?php if ($filtroUbicacion == 'modulo') { echo 'selected'; } ?>>En un módulo</option>
                <option value="almacen" <?php if ($filtroUbicacion == 'almacen') { echo 'selected'; } ?>>En el almacén</option>
                <option value="averiado" <?php if ($filtroUbicacion == 'averiado') { echo 'selected'; } ?>>Averiados</option>
            </select>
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
                <?php
                foreach ($salas as $sala) {
                    echo "<option value='" . $sala['id_sala'] . "' data-zona='" . $sala['id_zona'] . "'";
                    if ($sala['id_sala'] == $filtroSala) {
                        echo " selected";
                    }
                    echo ">" . htmlspecialchars($sala['nombre']) . "</option>";
                }
                ?>
            </select>
        </div>
        <button class="boton boton-principal" type="submit">Filtrar</button>
        <a class="boton boton-secundario" href="gestion_puestos.php">Limpiar filtros</a>
    </form>

    <?php if (count($puestos) == 0) { ?>
        <p>No hay puestos que coincidan con los filtros.</p>
    <?php } else { ?>
        <div class="tabla-desplazable">
            <table class="tabla-datos">
                <tr><th>Código</th><th>Situación</th><th>Mover</th><th>Avería</th><?php if ($esAdmin) { echo '<th>Eliminar</th>'; } ?></tr>
                <?php foreach ($puestos as $puesto) { ?>
                    <?php $id = $puesto['id_puesto']; ?>
                    <tr>
                        <!-- CÓDIGO: el admin lo puede cambiar; el resto solo lo ve -->
                        <td>
                            <?php if ($esAdmin) { ?>
                                <form class="formulario-linea" action="../procesos/puesto_guardar.php" method="POST"
                                      onsubmit="return validarPuesto(<?php echo $id; ?>) && confirmarEnvio(this, '¿Guardar el nuevo código de este puesto?')">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <label class="solo-lectura" for="codigo-puesto-<?php echo $id; ?>">Código</label>
                                    <input type="text" id="codigo-puesto-<?php echo $id; ?>" name="codigo" maxlength="20"
                                           value="<?php echo htmlspecialchars($puesto['codigo']); ?>">
                                    <button class="boton boton-secundario" type="submit">Guardar</button>
                                    <span class="aviso-campo" id="error-puesto-<?php echo $id; ?>"></span>
                                </form>
                            <?php } else { ?>
                                <strong><?php echo htmlspecialchars($puesto['codigo']); ?></strong>
                            <?php } ?>
                        </td>

                        <!-- SITUACIÓN -->
                        <td>
                            <?php
                            if ($puesto['averiado'] == 1) {
                                echo "<span class='estado estado-ocupado'>Averiado</span>";
                            } elseif ($puesto['id_modulo'] == null) {
                                echo "<span class='estado estado-reservado'>En el almacén</span>";
                            } else {
                                echo "<span class='estado estado-libre'>En uso</span> ";
                                echo htmlspecialchars($puesto['zona'] . ' · ' . $puesto['sala'] . ' · ' . $puesto['modulo']);
                            }
                            ?>
                        </td>

                        <!-- MOVER: añadir a un módulo (si está en el almacén) o devolver al almacén -->
                        <td>
                            <?php if (!$puedeMover) { ?>
                                <span class="texto-secundario">-</span>
                            <?php } elseif ($puesto['averiado'] == 1) { ?>
                                <span class="texto-secundario">Pendiente de reparar</span>
                            <?php } elseif ($puesto['id_modulo'] == null) { ?>
                                <form class="formulario-linea" action="../procesos/puesto_asignar.php" method="POST"
                                      onsubmit="return confirmarEnvio(this, '¿Añadir este puesto al módulo elegido?')">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <label class="solo-lectura" for="modulo-puesto-<?php echo $id; ?>">Módulo</label>
                                    <select id="modulo-puesto-<?php echo $id; ?>" name="id_modulo">
                                        <?php
                                        foreach ($modulosActivos as $modulo) {
                                            echo "<option value='" . $modulo['id_modulo'] . "'>"
                                                . htmlspecialchars($modulo['sala'] . ' · ' . $modulo['codigo'])
                                                . " (" . $modulo['capacidad'] . " plazas)</option>";
                                        }
                                        ?>
                                    </select>
                                    <button class="boton boton-principal" type="submit">Añadir</button>
                                </form>
                            <?php } else { ?>
                                <!-- id_modulo = 0 significa "devolver al almacén" -->
                                <form action="../procesos/puesto_asignar.php" method="POST"
                                      onsubmit="return confirmarEnvio(this, '¿Quitar este puesto del módulo y devolverlo al almacén?')">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <input type="hidden" name="id_modulo" value="0">
                                    <button class="boton boton-secundario" type="submit">Devolver al almacén</button>
                                </form>
                            <?php } ?>
                        </td>

                        <!-- AVERÍA: marcar averiado o reparado -->
                        <td>
                            <?php if (!$puedeAveriar) { ?>
                                <span class="texto-secundario">-</span>
                            <?php } elseif ($puesto['averiado'] == 1) { ?>
                                <form action="../procesos/puesto_estado.php" method="POST"
                                      onsubmit="return confirmarEnvio(this, '¿El puesto ya está reparado? Volverá al almacén, listo para usarse.')">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <button class="boton boton-principal" type="submit">Marcar reparado</button>
                                </form>
                            <?php } else { ?>
                                <form action="../procesos/puesto_estado.php" method="POST"
                                      onsubmit="return confirmarEnvio(this, '¿Retirar este puesto por avería? Si está en un módulo, saldrá de él.')">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <button class="boton boton-peligro" type="submit">Marcar averiado</button>
                                </form>
                            <?php } ?>
                        </td>

                        <?php if ($esAdmin) { ?>
                            <td>
                                <?php if ($puesto['id_modulo'] == null) { ?>
                                    <form action="../procesos/puesto_eliminar.php" method="POST"
                                          onsubmit="return confirmarEnvio(this, 'Se dará de baja este puesto para siempre. No se puede deshacer.')">
                                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                                        <button class="boton boton-peligro" type="submit">Eliminar</button>
                                    </form>
                                <?php } else { ?>
                                    <span class="texto-secundario">Devuélvelo al almacén</span>
                                <?php } ?>
                            </td>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </table>
        </div>
    <?php } ?>
</section>

<?php include('../includes/pie.php'); ?>
