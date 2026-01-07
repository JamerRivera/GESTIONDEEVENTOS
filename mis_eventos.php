<?php
session_start();
include("conec.php");

// Verificamos que haya sesión
if (!isset($_SESSION['correo'])) {
    header("Location: login.php");
    exit;
}

$nombre = $_SESSION['nombre'];
$permiso = $_SESSION['permiso'] ?? 'usuario';
$es_admin = ($permiso === 'administrador' || $permiso === 'admin');
$usuario_id = $_SESSION['id'];
$mensaje = "";
$tipo_mensaje = "";

// Procesar cancelación de inscripción
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cancelar'])) {
    $evento_id = $_POST['evento_id'];
    
    $sql_cancelar = "DELETE FROM evento_estudiante WHERE id_evento = ? AND id_usuario = ?";
    $stmt_cancelar = $conn->prepare($sql_cancelar);
    $stmt_cancelar->bind_param("ii", $evento_id, $usuario_id);
    
    if ($stmt_cancelar->execute()) {
        $mensaje = "Inscripción cancelada exitosamente.";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al cancelar inscripción: " . $conn->error;
        $tipo_mensaje = "danger";
    }
    $stmt_cancelar->close();
}

// Obtener eventos en los que está inscrito el usuario
$sql_mis_eventos = "SELECT e.*, u.nombre AS creador_nombre FROM eventos e 
                    INNER JOIN evento_estudiante ee ON e.id = ee.id_evento 
                    LEFT JOIN usuarios u ON u.id = e.creado_por
                    WHERE ee.id_usuario = ? 
                    ORDER BY e.fecha_evento DESC";
$stmt_mis_eventos = $conn->prepare($sql_mis_eventos);
$stmt_mis_eventos->bind_param("i", $usuario_id);
$stmt_mis_eventos->execute();
$resultado_mis_eventos = $stmt_mis_eventos->get_result();

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Eventos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="static/css/layout.css">
    <link rel="stylesheet" href="static/css/eventos.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <aside class="app-sidebar">
            <div class="brand">EA</div>
            <div class="nav-icons">
                <a href="panel_usuario.php" title="Inicio" class="active"><i class="bi bi-grid-3x3-gap"></i></a>
                <a href="eventos_disponibles.php" title="Eventos"><i class="bi bi-calendar-event"></i></a>
                <a href="mis_eventos.php" title="Mis eventos"><i class="bi bi-calendar-check"></i></a>
                <?php if ($es_admin): ?>
                <a href="panel_admin.php" title="Administración"><i class="bi bi-gear"></i></a>
                <?php endif; ?>
                <a href="logout.php" title="Salir"><i class="bi bi-box-arrow-right"></i></a>
            </div>
        </aside>

        <!-- Topbar -->
        <header class="app-topbar">
            <div class="inner">
                <nav class="breadcrumb-lite">
                    <a href="panel_usuario.php"><i class="bi bi-house-door me-1"></i> Home</a>
                    <span class="breadcrumb-sep">/</span>
                    <a href="mis_eventos.php">Mis eventos</a>
                    <span class="breadcrumb-sep">/</span>
                    <span class="text-dark">Inscritos</span>
                </nav>
                <div class="user-chip">
                    <div class="avatar"><?php echo strtoupper(substr($nombre,0,1)); ?></div>
                    <div class="meta">
                        <div class="fw-semibold small"><?= htmlspecialchars($nombre) ?></div>
                        <?php if ($es_admin): ?><span class="role">Admin</span><?php else: ?><span class="role">Usuario</span><?php endif; ?>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content -->
        <main class="app-content">
            <div class="mb-3">
                <span class="section-head-green">Mis Eventos Inscritos</span>
            </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

    <div class="row g-4">
            <?php if ($resultado_mis_eventos->num_rows > 0): ?>
                <?php while ($evento = $resultado_mis_eventos->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm border-success">
                            <div class="card-header bg-success text-white">
                                <h5 class="card-title mb-0"><?= htmlspecialchars($evento['nombre']) ?></h5>
                            </div>
                            <div class="card-body">
                                <p class="card-text"><?= htmlspecialchars($evento['descripcion']) ?></p>
                                <ul class="list-unstyled">
                                    <li><strong>Fecha de realización:</strong> <?= date('d/m/Y', strtotime($evento['fecha_evento'])) ?></li>
                                    <?php if (!empty($evento['Ubicacion'])): ?>
                                        <li><strong>Ubicación:</strong> <?= htmlspecialchars($evento['Ubicacion']) ?></li>
                                    <?php endif; ?>
                                    <?php if (!empty($evento['creador_nombre'])): ?>
                                        <li><strong>Creado por:</strong> <?= htmlspecialchars($evento['creador_nombre']) ?></li>
                                    <?php endif; ?>
                                </ul>
                                <div class="alert alert-success mb-0" role="alert">
                                    ✓ Ya estás inscrito en este evento
                                </div>
                            </div>
                            <div class="card-footer bg-white">
                                <form method="POST" action="" onsubmit="return confirm('¿Estás seguro de cancelar tu inscripción?');">
                                    <input type="hidden" name="evento_id" value="<?= $evento['id'] ?>">
                                    <button type="submit" name="cancelar" class="btn btn-danger w-100">
                                        Cancelar Inscripción
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <h4>No estás inscrito en ningún evento</h4>
                        <p>Ve a la sección de <a href="eventos_disponibles.php" class="alert-link">Eventos Disponibles</a> para inscribirte.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
