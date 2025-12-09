<?php
// ================================
// CONFIGURACIÓN Y SESIÓN
// ================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once("database.php");

// Verificar sesión
if (!isset($_SESSION['idUsuario'])) {
    header("Location: login1.php");
    exit;
}

$idUsuario = $_SESSION['idUsuario'];

// ================================
// OBTENER DATOS DESDE LA TABLA USUARIOS
// ================================
$sql_user = "SELECT lenguaje, nivel, objetivo FROM usuarios WHERE idUsuario = ?";
$stmt = $pdo->prepare($sql_user);
$stmt->execute([$idUsuario]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$userData) {
    die("Error: No se encontró información del usuario.");
}

$lenguaje = $userData['lenguaje'];
$nivel = $userData['nivel'];
$objetivo = $userData['objetivo'];

// Validaciones
if (!$lenguaje || !$nivel || !$objetivo) {
    die("Error: Faltan datos (lenguaje, nivel u objetivo) en tu perfil.");
}

// ================================
// CONFIGURACIÓN DEL MODELO / API
// ================================
$apiUrl = "https://prominent-emersed-essie.ngrok-free.dev";

$prompt = "
Genera un plan de aprendizaje en formato JSON ESTRICTO para 7 dias (7 temas).
NO incluyas texto fuera del JSON.

FORMATO OBLIGATORIO:
{
    \"lenguaje\": \"\",
    \"nivel\": \"\",
    \"objetivo\": \"\",
    \"plan\": [
        { \"clave\": \"T1\", \"tema\": \"\" }
    ]
}

Reglas:
- El tema debe ser conciso y ser un título breve.
- La clave SIEMPRE debe ser T1, T2, T3… en orden.
- Solo incluir clave y tema.

Genera el plan para:
Lenguaje: \"$lenguaje\"
Nivel: \"$nivel\"
Objetivo: \"$objetivo\"
";

$body = json_encode([
    "model" => "qwen-json",
    "prompt" => $prompt,
    "format" => "json",
    "stream" => false
]);

// ================================
// PETICIÓN A LA API
// ================================
$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'ngrok-skip-browser-warning: true'
]);

$response = curl_exec($ch);
curl_close($ch);

if (!$response) {
    die("Error al conectarse con la API.");
}

$data = json_decode($response, true);

if (!isset($data['response'])) {
    die("Error: Respuesta inesperada del modelo IA.");
}

$plan_json = json_decode($data['response'], true);

if (!isset($plan_json['plan']) || count($plan_json['plan']) !== 7) {
    die("Error: El plan de la IA no contiene exactamente 7 temas.");
}

// ================================
// ACTUALIZAR ACTIVIDADES DEL USUARIO
// ================================

// 1. Borrar actividades anteriores
$sql_delete = "DELETE FROM actividades WHERE idUsuario = ?";
$stmt_delete = $pdo->prepare($sql_delete);
$stmt_delete->execute([$idUsuario]);

// 2. Insertar los nuevos 7 temas
$sql_insert = "
    INSERT INTO actividades (idUsuario, descripcion, nombreTema, estado)
    VALUES (?, '', ?, 'pendiente')
";
$stmt_insert = $pdo->prepare($sql_insert);

foreach ($plan_json['plan'] as $item) {
    $tema = $item['tema'];
    $stmt_insert->execute([$idUsuario, $tema]);
}

// ================================
// REINICIAR PROGRESO
// ================================
$sql_delete_prog = "DELETE FROM progreso WHERE idUsuario = ?";
$pdo->prepare($sql_delete_prog)->execute([$idUsuario]);

$sql_insert_prog = "
    INSERT INTO progreso (idUsuario, actividadesCompletadas, totalActividades)
    VALUES (?, 0, 7)
";
$pdo->prepare($sql_insert_prog)->execute([$idUsuario]);

// ================================
// REDIRECCIÓN FINAL
// ================================
header("Location: dashboard.php");
exit;

?>
