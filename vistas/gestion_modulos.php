<?php
// Gestión de módulos: crear, editar (código, sala y tipo), archivar/restaurar y eliminar
include_once('../includes/sesion.php');
include_once('../includes/funciones.php');

try {
    $modulos = obtenerModulos($conn);
    $salasActivas = obtenerSalasActivas($conn);
    $tiposActivos = consultarTodos($conn, "SELECT id_tipo_modulo, nombre, capacidad FROM tipos_modulo WHERE activo = 1 ORDER BY nombre");
} catch (PDOException $e) {
    die("Error al consultar los módulos: " . $e->getMessage());
}

// Pintan las <option> de los desplegables y marcan la seleccionada
function opcionesSalas($salasActivas, $idSeleccionada) {
    foreach ($salasActivas as $sala) {
        echo "<option value='" . $sala['id_sala'] . "'";
        if ($sala['id_sala'] == $idSeleccionada) {
            echo " selected";
        }
        echo ">" . htmlspecialchars($sala['zona'] . ' · ' . $sala['nombre']) . "</option>";
    }
}

function opcionesTipos($tiposActivos, $idSeleccionado) {
    foreach ($tiposActivos as $tipo) {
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
    <p class="texto-secundario">Al crear un módulo se crean tantos puestos de juego como su capacidad.</p>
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
            <label for="tipo-modulo-0">Tipo</label>
            <select id="tipo-modulo-0" name="id_tipo_modulo">
                <option value="">- Selecciona un tipo -</option>
                <?php opcionesTipos($tiposActivos, 0); ?>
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
    <div class="tabla-desplazable">
        <table class="tabla-datos">
            <tr><th>Código, sala y tipo</th><th>Ubicación actual</th><th>Estado</th><th>Archivar</th><th>Eliminar</th></tr>
            <?php foreach ($modulos as $modulo) { ?>
                <?php $id = $modulo['id_modulo']; ?>
                <tr>
                    <td>
                        <form class="formulario-linea" action="../procesos/modulo_guardar.php" method="POST" onsubmit="return validarModulo(<?php echo $id; ?>)">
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
                                <?php opcionesTipos($tiposActivos, $modulo['id_tipo_modulo']); ?>
                            </select>
                            <button class="boton boton-secundario" type="submit">Guardar</button>
                            <span class="aviso-campo" id="error-modulo-<?php echo $id; ?>"></span>
                        </form>
                    </td>
                    <td><?php echo htmlspecialchars($modulo['zona'] . ' · ' . $modulo['sala'] . ' · ' . $modulo['tipo']); ?></td>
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
                                  onsubmit="return confirmarEnvio(this, 'Se borrará el módulo con sus puestos e historial. No se puede deshacer.')">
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
