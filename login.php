<?php
session_start();
include("conec.php"); 

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = $_POST['email'];
    $contrasena = $_POST['password'];

    // Obtener usuario por correo
    $sql = "SELECT u.*, p.permiso 
            FROM usuarios u 
            LEFT JOIN permisos p ON u.permiso_id = p.id 
            WHERE u.correo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows == 1) {
        $usuario = $resultado->fetch_assoc();
        $stored = $usuario['contrasena'];

        // Soportar contraseñas hasheadas (password_hash) y también las antiguas en texto plano
        $ok = false;
        if (password_verify($contrasena, $stored)) {
            $ok = true;
        } elseif ($contrasena === $stored) {
            // Legacy: contraseña en texto plano
            $ok = true;
        }

        if ($ok) {
            // Guardar datos en sesión
            $_SESSION['id'] = $usuario['id'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['correo'] = $usuario['correo'];
            $_SESSION['permiso'] = $usuario['permiso'] ?? 'usuario';
            $_SESSION['permiso_id'] = $usuario['permiso_id'];

            // Si se requiere cambio forzado de contraseña, redirigir al flujo de cambio
            if (isset($usuario['reset_forzado']) && intval($usuario['reset_forzado']) === 1) {
                header("Location: cambiar_contrasena.php");
                exit;
            }

            header("Location: panel_usuario.php");
            exit;
        } else {
            $mensaje = "❌ Correo o contraseña incorrectos.";
        }
    } else {
        $mensaje = "❌ Correo o contraseña incorrectos.";
    }

    $stmt->close();
}

$conn->close();

// Cargar la plantilla HTML
include("templates/login.html");
?>









