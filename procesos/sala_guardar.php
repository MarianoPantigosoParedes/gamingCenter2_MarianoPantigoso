<?php
// GUARDAR SALA (solo admin): crea si id = 0, edita si id > 0.
// Si se envía una imagen, se valida, se renombra y se guarda en img/salas/.
include_once('../includes/sesion.php');
comprobarRol(array('admin'));
include_once('../includes/funciones.php');
$pagina = '../vistas/gestion_salas.php';
$carpetaImagenes = '../img/salas/';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$idZona = filter_input(INPUT_POST, 'id_zona', FILTER_VALIDATE_INT);
$nombre = trim($_POST['nombre'] ?? '');

if (!is_int($id) || $id < 0 || !$idZona || textoIncorrecto($nombre, 50)) {
    redirigir("$pagina?error=datos");
}

// ---- Imagen (opcional). UPLOAD_ERR_NO_FILE significa que no se ha elegido ninguna ----
$imagenNueva = null;
// Punto 20 
if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] != UPLOAD_ERR_NO_FILE) {
    // La extensión es lo que hay detrás del último punto del nombre
    $partesNombre = explode('.', $_FILES['imagen']['name']);
    $extension = strtolower(end($partesNombre));

    // Comprobamos: sin errores de subida, extensión permitida, máximo 2 MB
    // y que de verdad sea una imagen (getimagesize devuelve false si no lo es)
    if ($_FILES['imagen']['error'] != UPLOAD_ERR_OK
        || !in_array($extension, array('jpg', 'jpeg', 'png', 'webp'))
        || $_FILES['imagen']['size'] > 2 * 1024 * 1024
        || getimagesize($_FILES['imagen']['tmp_name']) === false) {
        redirigir("$pagina?error=imagen");
    }
    // Nombre nuevo y único (uniqid) para no pisar otras imágenes
    $imagenNueva = 'sala_' . uniqid() . '.' . $extension;
}

try {
    // La zona elegida tiene que existir y estar activa
    $zona = obtenerZona($conn, $idZona);
    if (!$zona || $zona['activo'] == 0) {
        redirigir("$pagina?error=padre_archivado");
    }
    if (consultarUno($conn, "SELECT id_sala FROM salas WHERE nombre = ? AND id_sala <> ?", array($nombre, $id))) {
        redirigir("$pagina?error=duplicado");
    }
    if ($id > 0) {
        $sala = obtenerSala($conn, $id);
        if (!$sala) {
            redirigir("$pagina?error=no_encontrado");
        }
    }

    // Movemos la imagen de la carpeta temporal a su carpeta definitiva
    if ($imagenNueva != null) {
        if (!is_dir($carpetaImagenes)) {
            mkdir($carpetaImagenes);
        }
        if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $carpetaImagenes . $imagenNueva)) {
            redirigir("$pagina?error=imagen");
        }
    }

    if ($id == 0) {
        ejecutar($conn, "INSERT INTO salas (nombre, id_zona, imagen) VALUES (?, ?, ?)", array($nombre, $idZona, $imagenNueva));
    } elseif ($imagenNueva == null) {
        ejecutar($conn, "UPDATE salas SET nombre = ?, id_zona = ? WHERE id_sala = ?", array($nombre, $idZona, $id));
    } else {
        ejecutar($conn, "UPDATE salas SET nombre = ?, id_zona = ?, imagen = ? WHERE id_sala = ?", array($nombre, $idZona, $imagenNueva, $id));
        // Borramos la imagen antigua para no dejar archivos sin usar
        if ($sala['imagen'] != null && file_exists($carpetaImagenes . $sala['imagen'])) {
            unlink($carpetaImagenes . $sala['imagen']);
        }
    }
    redirigir("$pagina?ok=guardado");
} catch (PDOException $e) {
    redirigir("$pagina?error=bd");
}
?>
