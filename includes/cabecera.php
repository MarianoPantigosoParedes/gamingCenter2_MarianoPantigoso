<?php
// Cabecera común de las páginas privadas.
// Antes de incluirla, cada página define $titulo y $paginaActual (para marcar el enlace del menú).

// Enlaces del menú según el rol (archivo => texto)
if ($_SESSION['rol'] == 'admin') {
    $enlaces = array('administracion.php' => 'Resumen');
    $textoRol = 'Administración';
} else {
    $enlaces = array('panel_salas.php' => 'Panel');
    $textoRol = 'Gamemaster';
}
$enlaces['historial.php'] = 'Historial';
$enlaces['gestion_zonas.php'] = 'Zonas';
$enlaces['gestion_salas.php'] = 'Salas';
$enlaces['gestion_tipos_modulo.php'] = 'Tipos de módulo';
$enlaces['gestion_modulos.php'] = 'Módulos';
if ($_SESSION['rol'] == 'admin') {
    $enlaces['gestion_usuarios.php'] = 'Usuarios';
}

// Textos de los avisos: los procesos redirigen con ?ok=codigo o ?error=codigo
$mensajesOk = array(
    'guardado' => 'Los cambios se han guardado correctamente.',
    'estado' => 'El estado se ha actualizado correctamente.',
    'eliminado' => 'El elemento y sus registros relacionados se han eliminado definitivamente.',
    'ocupado' => 'Módulo ocupado correctamente.',
    'liberado' => 'Módulo liberado correctamente.'
);
$mensajesError = array(
    'datos' => 'Revisa los datos introducidos: hay campos vacíos o con un formato incorrecto.',
    'duplicado' => 'Ya existe un elemento con ese nombre o código.',
    'no_encontrado' => 'No se ha encontrado el elemento solicitado.',
    'ocupaciones_abiertas' => 'No se puede hacer mientras haya módulos ocupados en este elemento.',
    'no_archivado' => 'Solo se pueden eliminar definitivamente los elementos archivados o desactivados.',
    'padre_archivado' => 'No se puede usar o restaurar: la zona, la sala o el tipo de módulo está archivado.',
    'tiene_modulos' => 'No se puede eliminar el tipo porque todavía hay módulos que lo usan.',
    'capacidad' => 'El número de jugadores debe estar entre 1 y la capacidad del módulo.',
    'capacidad_ocupacion' => 'La nueva capacidad es menor que los jugadores de un módulo ocupado ahora mismo.',
    'modulo_ocupado' => 'Ese módulo ya está ocupado. Actualiza la página para ver su estado.',
    'no_responsable' => 'Solo el gamemaster que ocupó el módulo puede liberarlo.',
    'bd' => 'No se ha podido completar la operación en la base de datos.'
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?> | Mario DAW World</title>
    <link rel="icon" type="image/png" href="../img/logo.png">
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <header class="barra-superior">
        <a href="../index.php"><img class="logo" src="../img/logo.png" alt="Mario DAW World"></a>
        <nav class="navegacion">
            <?php
            foreach ($enlaces as $archivo => $texto) {
                if ($archivo == $paginaActual) {
                    echo "<a class='actual' href='$archivo'>$texto</a>";
                } else {
                    echo "<a href='$archivo'>$texto</a>";
                }
            }
            ?>
            <span class="usuario-activo">
                <?php echo htmlspecialchars($_SESSION['nombre'] . ' ' . $_SESSION['apellido']) . ' · ' . $textoRol; ?>
            </span>
            <a class="boton boton-secundario" href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>

    <main class="contenedor">
    <?php
    if (isset($_GET['ok'])) {
        echo "<p class='aviso aviso-correcto'>" . ($mensajesOk[$_GET['ok']] ?? 'Operación realizada.') . "</p>";
    }
    if (isset($_GET['error'])) {
        echo "<p class='aviso aviso-error'>" . ($mensajesError[$_GET['error']] ?? 'Se ha producido un error.') . "</p>";
    }
    ?>
