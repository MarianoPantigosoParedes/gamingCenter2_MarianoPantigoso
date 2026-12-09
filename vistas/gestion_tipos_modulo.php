<?php
// Gestión de tipos de módulo: crear, editar (nombre y capacidad), archivar/restaurar y eliminar
include_once('../includes/sesion.php');
include_once('../includes/funciones.php');

try {
    $tipos = consultarTodos($conn, "SELECT id_tipo_modulo, nombre, capacidad, activo FROM tipos_modulo ORDER BY activo DESC, nombre");
} catch (PDOException $e) {
    die("Error al consultar los tipos de módulo: " . $e->getMessage());
}

$titulo = 'Gestión de tipos de módulo';
$paginaActual = 'gestion_tipos_modulo.php';
include('../includes/cabecera.php');
?>

<header class="encabezado-pagina">
    <p class="etiqueta">CONFIGURACIÓN DEL LOCAL</p>
    <h1>Tipos de módulo</h1>
    <p class="texto-secundario">La capacidad indica cuántos jugadores caben en cada módulo de ese tipo.</p>
</header>

<section class="bloque">
    <h2>Crear tipo de módulo</h2>
    <form class="formulario-linea" action="../procesos/tipo_modulo_guardar.php" method="POST" onsubmit="return validarTipoModulo(0)">
        <input type="hidden" name="id" value="0">
        <div class="campo">
            <label for="nombre-tipo-0">Nombre</label>
            <input type="text" id="nombre-tipo-0" name="nombre" maxlength="40">
        </div>
        <div class="campo">
            <label for="capacidad-tipo-0">Capacidad</label>
            <input type="number" id="capacidad-tipo-0" name="capacidad" min="1" max="20">
        </div>
        <button class="boton boton-principal" type="submit">Crear tipo</button>
        <span class="aviso-campo" id="error-tipo-0"></span>
    </form>
</section>

<section class="bloque">
    <div class="titulo-seccion">
        <h2>Listado</h2>
        <span class="texto-secundario"><?php echo count($tipos); ?> tipo(s)</span>
    </div>
    <div class="tabla-desplazable">
        <table class="tabla-datos">
            <tr><th>Nombre y capacidad</th><th>Estado</th><th>Archivar</th><th>Eliminar</th></tr>
            <?php foreach ($tipos as $tipo) { ?>
                <?php $id = $tipo['id_tipo_modulo']; ?>
                <tr>
                    <td>
                        <form class="formulario-linea" action="../procesos/tipo_modulo_guardar.php" method="POST" onsubmit="return validarTipoModulo(<?php echo $id; ?>)">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <label class="solo-lectura" for="nombre-tipo-<?php echo $id; ?>">Nombre</label>
                            <input type="text" id="nombre-tipo-<?php echo $id; ?>" name="nombre" maxlength="40"
                                   value="<?php echo htmlspecialchars($tipo['nombre']); ?>">
                            <label class="solo-lectura" for="capacidad-tipo-<?php echo $id; ?>">Capacidad</label>
                            <input type="number" id="capacidad-tipo-<?php echo $id; ?>" name="capacidad" min="1" max="20"
                                   value="<?php echo $tipo['capacidad']; ?>">
                            <button class="boton boton-secundario" type="submit">Guardar</button>
                            <span class="aviso-campo" id="error-tipo-<?php echo $id; ?>"></span>
                        </form>
                    </td>
                    <td><?php if ($tipo['activo'] == 1) { echo 'Activo'; } else { echo 'Archivado'; } ?></td>
                    <td>
                        <form action="../procesos/tipo_modulo_estado.php" method="POST"
                              onsubmit="return confirmarEnvio(this, '¿Cambiar el estado de este tipo? Al archivarlo también se archivan sus módulos.')">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <?php
                            if ($tipo['activo'] == 1) {
                                echo "<button class='boton boton-peligro' type='submit'>Archivar</button>";
                            } else {
                                echo "<button class='boton boton-secundario' type='submit'>Restaurar</button>";
                            }
                            ?>
                        </form>
                    </td>
                    <td>
                        <?php if ($tipo['activo'] == 0) { ?>
                            <form action="../procesos/tipo_modulo_eliminar.php" method="POST"
                                  onsubmit="return confirmarEnvio(this, '¿Eliminar este tipo de módulo? Solo es posible si ningún módulo lo usa.')">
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
