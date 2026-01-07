<?php
session_start();
include("conec.php");

// Verificación de sesión
if (!isset($_SESSION['correo'])) {
    header("Location: login.php");
    exit;
}

// Roles permitidos: admin (id=1) o profesor (id=3)
$permiso_id = $_SESSION['permiso_id'] ?? null;
$permiso_str = $_SESSION['permiso'] ?? null;
$es_admin = ($permiso_id == 1 || $permiso_str === 'admin' || $permiso_str === 'administrador');
$es_profesor = ($permiso_id == 3 || $permiso_str === 'profesor');
if (!$es_admin && !$es_profesor) {
    header("Location: panel_usuario.php");
    exit;
}

$evento_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$evento_id) {
    header("Location: gestionar_eventos.php");
    exit;
}

// Obtener datos del evento
$stmtEv = $conn->prepare("SELECT nombre, fecha_evento FROM eventos WHERE id = ?");
$stmtEv->bind_param('i', $evento_id);
$stmtEv->execute();
$evento = $stmtEv->get_result()->fetch_assoc();
$stmtEv->close();

$mensaje = '';
$tipo_mensaje = '';

// Guardar asistencia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_asistencia'])) {
    // Lista de IDs de usuarios marcados como asistieron
    $asistieron = isset($_POST['asistencia']) && is_array($_POST['asistencia']) ? array_map('intval', $_POST['asistencia']) : [];

    $conn->begin_transaction();
    try {
        // Poner asistencia=0 por defecto para todos los inscritos del evento
        $stmtReset = $conn->prepare("UPDATE evento_estudiante SET asistencia = 0, marcado_en = NULL WHERE id_evento = ?");
        $stmtReset->bind_param('i', $evento_id);
        $stmtReset->execute();
        $stmtReset->close();

        if (!empty($asistieron)) {
            // Actualizar individualmente los que asistieron
            $stmtUpd = $conn->prepare("UPDATE evento_estudiante SET asistencia = 1, marcado_en = NOW() WHERE id_evento = ? AND id_usuario = ?");
            foreach ($asistieron as $uid) {
                $stmtUpd->bind_param('ii', $evento_id, $uid);
                $stmtUpd->execute();
            }
            $stmtUpd->close();
        }

        $conn->commit();
        $mensaje = 'Asistencia actualizada correctamente.';
        $tipo_mensaje = 'success';
    } catch (Exception $e) {
        $conn->rollback();
        $mensaje = 'Error al actualizar la asistencia: ' . $e->getMessage();
        $tipo_mensaje = 'danger';
    }
}

// Obtener inscritos y su estado de asistencia
$stmt = $conn->prepare("SELECT u.id, u.nombre, u.correo, ee.asistencia, ee.marcado_en FROM usuarios u INNER JOIN evento_estudiante ee ON u.id = ee.id_usuario WHERE ee.id_evento = ? ORDER BY u.nombre ASC");
$stmt->bind_param('i', $evento_id);
$stmt->execute();
$inscritos = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistencia del Evento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="static/css/layout.css">
    <style>
      .table thead th { white-space: nowrap; }
    </style>
    <base href="/proyectoaula/">
    </head>
<body>
    <div class="app-layout">
        <aside class="app-sidebar">
            <div class="brand">EA</div>
            <div class="nav-icons">
                <a href="panel_usuario.php" title="Inicio"><i class="bi bi-grid-3x3-gap"></i></a>
                <?php if ($es_admin): ?><a href="panel_admin.php" class="active" title="Administración"><i class="bi bi-gear"></i></a><?php endif; ?>
                <a href="logout.php" title="Salir"><i class="bi bi-box-arrow-right"></i></a>
            </div>
        </aside>

        <main class="app-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Asistencia</h1>
                    <p class="text-secondary mb-0">Evento: <?php echo htmlspecialchars($evento['nombre'] ?? ''); ?> · Fecha: <?php echo isset($evento['fecha_evento']) ? date('d/m/Y', strtotime($evento['fecha_evento'])) : ''; ?></p>
                </div>
                <div class="btn-group">
                    <a href="ver_inscritos.php?id=<?php echo $evento_id; ?>" class="btn btn-outline-secondary"><i class="bi bi-people me-2"></i>Ver inscritos</a>
                    <a href="gestionar_eventos.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Volver</a>
                </div>
            </div>

            <?php if(!empty($mensaje)): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($mensaje); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <form method="post">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Asistió</th>
                                        <th>Usuario</th>
                                        <th>Correo</th>
                                        <th>Marcado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($inscritos->num_rows > 0): ?>
                                        <?php while($row = $inscritos->fetch_assoc()): ?>
                                        <tr>
                                            <td style="width: 90px;">
                                                <input class="form-check-input" type="checkbox" name="asistencia[]" value="<?php echo (int)$row['id']; ?>" <?php echo ($row['asistencia'] ? 'checked' : ''); ?> />
                                            </td>
                                            <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                                            <td><?php echo htmlspecialchars($row['correo']); ?></td>
                                            <td class="text-muted small"><?php echo $row['marcado_en'] ? date('d/m/Y H:i', strtotime($row['marcado_en'])) : '-'; ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-secondary">No hay inscritos para este evento.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button type="submit" name="guardar_asistencia" class="btn btn-success">
                                <i class="bi bi-check2-circle me-2"></i>Guardar asistencia
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
