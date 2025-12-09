<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once('database.php');

if ($_SERVER["REQUEST_METHOD"] === 'POST') {

    // Validar campos
    if (
        !isset($_POST['nombreUsuario']) ||
        !isset($_POST['passwordUsuario']) ||
        !isset($_POST['correoUsuario'])
    ) {
        $_SESSION['error'] = "Todos los campos son obligatorios.";
        header("Location: register1.php");
        exit;
    }

    $nombreUsuario   = trim($_POST['nombreUsuario']);
    $passwordUsuario = trim($_POST['passwordUsuario']);
    $correoUsuario   = trim($_POST['correoUsuario']);

    if (empty($nombreUsuario) || empty($passwordUsuario) || empty($correoUsuario)) {
        $_SESSION['error'] = "Todos los campos son obligatorios.";
        header("Location: register1.php");
        exit;
    }

    try {
        // Guardar usuario
        $hashed = password_hash($passwordUsuario, PASSWORD_BCRYPT);

        $sql = "INSERT INTO usuarios (nombreUsuario, correoUsuario, passwordUsuario)
                VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nombreUsuario, $correoUsuario, $hashed]);

        $nuevoId = $pdo->lastInsertId();

        // Crear progreso del usuario
        $sqlProgreso = "INSERT INTO progreso (idUsuario, actividadesCompletadas, totalActividades)
                        VALUES (?, 0, 7)";
        $stmtProgreso = $pdo->prepare($sqlProgreso);
        $stmtProgreso->execute([$nuevoId]);

        // Guardar sesión del nuevo usuario
        $_SESSION['idUsuario'] = $nuevoId;

        // Mandar al primer paso de configuración
        header("Location: setup.php");
        exit;

    } catch (Exception $e) {
        die("Ocurrió un error: " . $e->getMessage());
    }

} else {
    header("Location: register1.php");
    exit;
}
?>
