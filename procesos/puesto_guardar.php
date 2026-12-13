<?php
// GUARDAR PUESTO (solo admin): id = 0 da de alta un puesto nuevo en el almacén; id > 0 cambia su código
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_puestos.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$codigo = strtoupper(trim($_POST['codigo'] ?? ''));

// Código: letras, números y guiones, de 2 a 20 (ej: PC-46)
if (!is_int($id) || $id < 0 || !preg_match("/^[A-Z0-9-]{2,20}$/", $codigo)) {
    redirigir("$pagina?error=datos");
}

try {
    // El código de cada puesto es único en todo el local
    if (consultarUno($conn, "SELECT id_puesto FROM puestos_juego WHERE codigo = ? AND id_puesto <> ?", array($codigo, $id))) {
        redirigir("$pagina?error=duplicado");
    }

    if ($id == 0) {
        // id_modulo NULL = en el almacén
        ejecutar($conn, "INSERT INTO puestos_juego (codigo, id_modulo, averiado) VALUES (?, NULL, 0)", array($codigo));
    } else {
        if (!consultarUno($conn, "SELECT id_puesto FROM puestos_juego WHERE id_puesto = ?", array($id))) {
            redirigir("$pagina?error=no_encontrado");
        }
        ejecutar($conn, "UPDATE puestos_juego SET codigo = ? WHERE id_puesto = ?", array($codigo, $id));
    }
    redirigir("$pagina?ok=guardado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
