<?php
require_once __DIR__ . '/auth.php';
requireLogin();
include __DIR__ . "/conec.php";

// Roles
$es_admin = function_exists('isAdmin') ? isAdmin() : false;
$es_prof  = function_exists('isProfessor') ? isProfessor() : false;

// Evento
$evento_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$evento_id) {
    header("Location: gestionar_eventos.php");
    exit;
}

// Info del evento
$stmt = $conn->prepare("SELECT nombre, fecha_evento FROM eventos WHERE id = ?");
$stmt->bind_param('i', $evento_id);
$stmt->execute();
$evento = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$evento) { header("Location: gestionar_eventos.php"); exit; }

// Detectar columnas
function col_exists(mysqli $conn, string $table, string $col): bool {
  $sql = "SELECT COUNT(*) c FROM INFORMATION_SCHEMA.COLUMNS 
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?";
  $st = $conn->prepare($sql);
  $st->bind_param('ss', $table, $col);
  $st->execute();
  $c = (int)$st->get_result()->fetch_assoc()['c'];
  $st->close();
  return $c > 0;
}
$hasAsist = col_exists($conn,'evento_estudiante','asistencia');
$hasMarc  = col_exists($conn,'evento_estudiante','marcado_en');
$hasInsc  = col_exists($conn,'evento_estudiante','fecha_inscripcion');

$cols = "
  u.id, u.nombre, u.correo, u.permiso_id,
  CASE 
    WHEN u.permiso_id = 1 THEN 'Administrador'
    WHEN u.permiso_id = 3 THEN 'Profesor'
    ELSE 'Usuario'
  END AS rol,
  ".($hasAsist ? "IFNULL(ee.asistencia,0)" : "0")." AS asistencia,
  ".($hasInsc ? "ee.fecha_inscripcion" : "NULL")." AS fecha_inscripcion,
  ".($hasMarc ? "ee.marcado_en" : "NULL")." AS marcado_en
";
$sql = "
  SELECT $cols
  FROM evento_estudiante ee
  JOIN usuarios u ON u.id = ee.id_usuario
  WHERE ee.id_evento = ?
  ORDER BY u.nombre ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $evento_id);
$stmt->execute();
$inscritos = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Inscritos · <?php echo htmlspecialchars($evento['nombre']); ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="static/css/layout.css">
</head>
<body>
<div class="app-layout">
  <aside class="app-sidebar">
    <div class="brand">EA</div>
    <div class="nav-icons">
      <a href="panel_usuario.php" title="Inicio"><i class="bi bi-grid-3x3-gap"></i></a>
      <?php if ($es_admin): ?><a href="panel_admin.php" title="Administración"><i class="bi bi-gear"></i></a><?php endif; ?>
      <a href="logout.php" title="Salir"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </aside>

  <header class="app-topbar">
    <div class="inner d-flex justify-content-between align-items-center">
      <div>
        <h1 class="h5 mb-0">Usuarios inscritos</h1>
        <small class="text-muted">Evento: <?php echo htmlspecialchars($evento['nombre']); ?> · <?php echo htmlspecialchars($evento['fecha_evento']); ?></small>
      </div>
      <div class="d-flex gap-2">
        <?php if ($es_admin || $es_prof): ?>
          <a class="btn btn-success" href="export_asistencia.php?id=<?php echo (int)$evento_id; ?>">
            <i class="bi bi-download me-1"></i>Exportar Excel
          </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="app-content">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>Usuario</th>
                <?php if ($es_admin || $es_prof): ?>
                  <th>Correo</th>
                <?php endif; ?>
                <th>Rol</th>
                <th>Asistió</th>
                <th>Fecha de inscripción</th>
                <th>Marcado</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($inscritos->num_rows): ?>
                <?php while ($row = $inscritos->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                    <?php if ($es_admin || $es_prof): ?>
                      <td><?php echo htmlspecialchars($row['correo']); ?></td>
                    <?php endif; ?>
                    <td><?php echo htmlspecialchars($row['rol']); ?></td>
                    <td><?php echo ((int)$row['asistencia']===1) ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>'; ?></td>
                    <td><?php echo htmlspecialchars($row['fecha_inscripcion'] ?: '—'); ?></td>
                    <td><?php echo htmlspecialchars($row['marcado_en'] ?: '—'); ?></td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr><td colspan="<?php echo ($es_admin || $es_prof)?6:5; ?>" class="text-center">No hay inscritos.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>