<?php
// Incluir helper de autorización (disponible globalmente)
if (file_exists(__DIR__ . '/auth.php')) {
	require_once __DIR__ . '/auth.php';
}

$servername = "localhost"; // Cambia esto por el nombre del servidor si es diferente 

$username = "root"; // Cambia esto por tu nombre de usuario de MySQL 

$password = ""; // Cambia esto por tu contraseña de MySQL 

$database = "proyectoaula"; // Cambia esto por el nombre de tu base de datos 

 // Crear una conexión a la base de datos 

$conn = new mysqli($servername, $username, $password, $database); 

 // Verificar la conexión 

if ($conn->connect_error) { 

 die("Conexión fallida: " . $conn->connect_error); 



}
?>