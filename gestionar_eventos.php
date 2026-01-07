<?php
include("conec.php");

// Usar helper central de autorización (admin o profesor)
requireAdminOrProfessor();

$es_admin = isAdmin();
$es_profesor = function_exists('isProfessor') ? isProfessor() : false;
$uid_actual = $_SESSION['id'] ?? 0;
$nombre = $_SESSION['nombre'] ?? 'admin';

// CRUD simple: listar eventos con acciones Editar/Eliminar
$mensaje = ""; $tipo = "";
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if (isset($_POST['eliminar']) && isset($_POST['id'])){
    // Verificar CSRF (one-time)
    $csrf = $_POST['csrf_token'] ?? '';
    if (!function_exists('verify_csrf_token_once') || !verify_csrf_token_once($csrf)) {
      $mensaje = 'Token CSRF inválido'; $tipo='danger';
    } else {
    $id = (int)$_POST['id'];

    // Si es profesor, validar que el evento le pertenece
    $puedeEliminar = true;
    if (!$es_admin && $es_profesor) {
      $chk = $conn->prepare("SELECT creado_por FROM eventos WHERE id = ?");
      $chk->bind_param('i', $id);
      $chk->execute();
      $resChk = $chk->get_result()->fetch_assoc();
      $chk->close();
      if (!$resChk || intval($resChk['creado_por']) !== intval($uid_actual)) {
        $mensaje = 'No tienes permisos para eliminar este evento.'; $tipo='danger';
        $puedeEliminar = false;
      }
    }
    if ($puedeEliminar) {
      $conn->begin_transaction();
      try {
        $del_rel = $conn->prepare("DELETE FROM evento_estudiante WHERE id_evento = ?");
        $del_rel->bind_param('i', $id);
        $del_rel->execute();
        $del_rel->close();

        $stmt = $conn->prepare("DELETE FROM eventos WHERE id = ?");
        $stmt->bind_param('i',$id);
        if($stmt->execute()){
          $conn->commit();
          $mensaje='Evento eliminado'; $tipo='success';
        } else {
          $conn->rollback();
          $mensaje='Error al eliminar: '.$conn->error; $tipo='danger';
        }
        $stmt->close();
      } catch (Exception $e) {
        $conn->rollback();
        $mensaje = 'Error al eliminar (excepción): ' . $e->getMessage();
        $tipo = 'danger';
      }
    }
      }
  }
}

if ($es_admin) {
  $res = $conn->query("SELECT e.id, e.nombre, e.Ubicacion, e.fecha_evento, u.nombre AS creador_nombre
                       FROM eventos e
                       LEFT JOIN usuarios u ON u.id = e.creado_por
                       ORDER BY e.fecha_evento DESC");
} else {
  // Profesor: solo eventos propios
  $stmtList = $conn->prepare("SELECT e.id, e.nombre, e.Ubicacion, e.fecha_evento, u.nombre AS creador_nombre
                              FROM eventos e
                              LEFT JOIN usuarios u ON u.id = e.creado_por
                              WHERE e.creado_por = ?
                              ORDER BY e.fecha_evento DESC");
  $stmtList->bind_param('i', $uid_actual);
  $stmtList->execute();
  $res = $stmtList->get_result();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestionar Eventos</title>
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
        <?php if ($es_admin): ?>
        <a href="panel_admin.php" class="active" title="Administración"><i class="bi bi-gear"></i></a>
        <?php endif; ?>
        <a href="logout.php" title="Salir"><i class="bi bi-box-arrow-right"></i></a>
    </aside>

    <header class="app-topbar">
      <div class="inner">
        <nav class="breadcrumb-lite">
          <a href=""><i class="bi bi-house-door me-1"></i> Home</a>
         <span class="text-dark">/</span>
          <span class="text-dark"><?php echo $es_admin ? 'Administración' : 'Mis eventos'; ?></span>
          <span class="text-dark">/</span>
          <span class="text-dark"><?php echo $es_admin ? 'Gestionar eventos' : 'Mis eventos'; ?></span>
        </nav>
        <div class="user-chip">
          <div class="avatar"><?php echo strtoupper(substr($nombre,0,1)); ?></div>
          <div class="meta">
            <div class="fw-semibold small"><?php echo htmlspecialchars($nombre); ?></div>
            <span class="role"><?php echo htmlspecialchars(function_exists('role_display_name') ? role_display_name($_SESSION['permiso'] ?? '') : (isAdmin() ? 'Admin' : 'Usuario')); ?></span>
          </div>
        </div>
      </div>
    </header>

    <main class="app-content">
      <div class="mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span class="section-head-green">Administrar eventos</span>
        <a class="btn btn-success" href="crear_evento.php"><i class="bi bi-plus-lg me-1"></i> Crear evento</a>
      </div>

      <?php if(!empty($mensaje)): ?>
        <div class="alert alert-<?php echo $tipo; ?> alert-dismissible fade show" role="alert">
          <?php echo htmlspecialchars($mensaje); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="row g-3">
        <?php if($res && $res->num_rows>0): ?>
          <?php while($e = $res->fetch_assoc()): ?>
            <div class="col-12 col-md-6 col-lg-4">
              <div class="card h-100">
                <div class="card-body d-flex flex-column">
                  <h6 class="fw-bold mb-2"><?php echo htmlspecialchars($e['nombre']); ?></h6>
                  <div class="text-secondary small mb-2">
                    <?php if(!empty($e['Ubicacion'])): ?>
                      <span class="ms-2"><i class="bi bi-geo-alt me-1 text-primary"></i><?php echo htmlspecialchars($e['Ubicacion']); ?></span>
                    <?php endif; ?>
                      <i class="bi bi-clock me-1 text-success"></i> <?php echo date('d/m/Y', strtotime($e['fecha_evento'])); ?>
                      <?php if(!empty($e['Ubicacion'])): ?>
                        <span class="ms-2"><i class="bi bi-geo-alt me-1 text-primary"></i><?php echo htmlspecialchars($e['Ubicacion']); ?></span>
                      <?php endif; ?>
                      <?php if(!empty($e['creador_nombre'])): ?>
                        <span class="ms-2"><i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($e['creador_nombre']); ?></span>
                      <?php endif; ?>
                  </div>
                  <div class="mt-auto d-flex gap-2">
                    <a class="btn btn-outline-primary btn-sm" href="editar_evento.php?id=<?php echo (int)$e['id']; ?>">
                      <i class="bi bi-pencil-square me-1"></i> Editar
                    </a>
                    <a class="btn btn-outline-info btn-sm" href="ver_inscritos.php?id=<?php echo (int)$e['id']; ?>">
                      <i class="bi bi-people me-1"></i> Ver inscritos
                    </a>
                    <a class="btn btn-outline-warning btn-sm" href="gestionar_asistencia.php?id=<?php echo (int)$e['id']; ?>">
                      <i class="bi bi-clipboard-check me-1"></i> Asistencia
                    </a>
                    <form method="post" onsubmit="return confirm('¿Eliminar evento?');">
                      <input type="hidden" name="id" value="<?php echo (int)$e['id']; ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(function_exists('generate_csrf_token') ? generate_csrf_token() : '') ?>">
                      <button type="submit" name="eliminar" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-trash me-1"></i> Eliminar
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="col-12">
            <div class="alert alert-info">No hay eventos para gestionar.</div>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
