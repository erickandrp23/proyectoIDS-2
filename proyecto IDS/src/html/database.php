<?php
//require_once(__DIR__ . '/vendor/autoload.php');

//use Dotenv\Dotenv;

//$dotenv = Dotenv::createImmutable(__DIR__);
//$dotenv->load();

$host = "sql3.freesqldatabase.com";  
$port = 3306;                        
$dbname = "sql3811119";              
$user = "sql3811119";
$pass = "fQnyrMUWqE";
$charset = $_ENV['DB_CHARSET'] ?? 'utf8';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

try {
  $pdo = new PDO($dsn, $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
  die("Error de conexión: " . $e->getMessage());
}

