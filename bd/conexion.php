<?php
// Conexión PDO a la base de datos. Después de incluirlo tenemos la variable $conn.
$host = 'localhost';
$dbname = 'gamingcenter_pj2';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Si una consulta falla, PDO lanza una excepción (PDOException)
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error al conectar a la base de datos: " . $e->getMessage());
}
?>
