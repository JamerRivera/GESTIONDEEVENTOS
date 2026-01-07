<?php
include("conec.php");
$mensaje = "";

// Verificar si se envió el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre     = $_POST['nombre'];
    $correo     = $_POST['correo'];
    $contrasena = $_POST['contrasena'];

    // Permiso por defecto = 2 (usuario normal)
    $permiso_id = isset($_POST['permiso_id']) ? $_POST['permiso_id'] : 2;

    // Hashear la contraseña antes de guardar
    $hashed = password_hash($contrasena, PASSWORD_DEFAULT);

    // Preparar consulta
    $sql = "INSERT INTO usuarios (nombre, correo, contrasena, permiso_id) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("sssi", $nombre, $correo, $hashed, $permiso_id);
        if ($stmt->execute()) {
            $mensaje = "<div class='alert alert-success text-center'>
                          ✅ Registro exitoso <br>
                          <a href='login.php' class='text-decoration-underline'>Iniciar sesión</a>
                        </div>";
        } else {
            $mensaje = "<div class='alert alert-danger text-center'>❌ Error al registrar: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } else {
        $mensaje = "<div class='alert alert-danger text-center'>❌ Error al preparar la consulta: " . $conn->error . "</div>";
    }
}

$conn->close();

// Incluir el HTML
include 'templates/registro.html';
?>


