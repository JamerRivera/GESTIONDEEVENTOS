<?php
include("conec.php");

// Usar el helper central de autorización
requireAdminOrProfessor();

$es_admin = isAdmin();
$es_profesor = function_exists('isProfessor') ? isProfessor() : false;
$nombre = $_SESSION['nombre'] ?? 'admin';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: gestionar_eventos.php'); exit; }

$mensaje=""; $tipo="";

// Cargar evento
$stmt = $conn->prepare("SELECT id, nombre, descripcion, Ubicacion, fecha_evento, creado_por FROM eventos WHERE id=?");
$stmt->bind_param('i',$id);
$stmt->execute();
$evento = $stmt->get_result()->fetch_assoc();
$stmt->close();
if(!$evento){ header('Location: gestionar_eventos.php'); exit; }

// Si es profesor (no admin), solo puede editar eventos propios
if (!$es_admin && $es_profesor) {
  $uid = $_SESSION['id'] ?? 0;
  if (!$uid || intval($evento['creado_por']) !== intval($uid)) {
    header('Location: gestionar_eventos.php');
    exit;
  }
}

// Guardar cambios
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['guardar'])){
  // Verificar CSRF
  $csrf = $_POST['csrf_token'] ?? '';
  if (!function_exists('verify_csrf_token_once') || !verify_csrf_token_once($csrf)) {
    $mensaje = 'Token CSRF inválido.'; $tipo='danger';
  } else {
  $nombre_evento = trim($_POST['nombre_evento']);
  $descripcion = trim($_POST['descripcion']);
  $ubicacion = trim($_POST['ubicacion']);
  $fecha_evento = $_POST['fecha_evento'];
  if($nombre_evento && $descripcion && $ubicacion && $fecha_evento){
    // Seguridad extra: si es profesor, asegurar que solo actualiza sus eventos
    if ($es_admin) {
      $stmt = $conn->prepare("UPDATE eventos SET nombre=?, descripcion=?, Ubicacion=?, fecha_evento=? WHERE id=?");
      $stmt->bind_param('ssssi', $nombre_evento, $descripcion, $ubicacion, $fecha_evento, $id);
    } else {
      $uid = $_SESSION['id'] ?? 0;
      $stmt = $conn->prepare("UPDATE eventos SET nombre=?, descripcion=?, Ubicacion=?, fecha_evento=? WHERE id=? AND creado_por=?");
      $stmt->bind_param('ssssii', $nombre_evento, $descripcion, $ubicacion, $fecha_evento, $id, $uid);
    }
    if($stmt->execute()){ $mensaje='Cambios guardados'; $tipo='success'; }
    else { $mensaje='Error al guardar: '.$conn->error; $tipo='danger'; }
    $stmt->close();
    // refrescar datos
    $stmt = $conn->prepare("SELECT id, nombre, descripcion, Ubicacion, fecha_evento FROM eventos WHERE id=?");
    $stmt->bind_param('i',$id); $stmt->execute(); $evento = $stmt->get_result()->fetch_assoc(); $stmt->close();
  } else {
    $mensaje = 'Completa todos los campos'; $tipo='warning';
  }
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Evento</title>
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
        <a href="eventos_disponibles.php" title="Eventos"><i class="bi bi-calendar-event"></i></a>
        <?php if ($es_admin): ?>
        <a href="panel_admin.php" class="active" title="Administración"><i class="bi bi-gear"></i></a>
        <?php endif; ?>
        <a href="logout.php" title="Salir"><i class="bi bi-box-arrow-right"></i></a>
      </div>
    </aside>

    <header class="app-topbar">
      <div class="inner">
        <nav class="breadcrumb-lite">
          <a href="panel_usuario.php"><i class="bi bi-house-door me-1"></i> Home</a>
          <span class="breadcrumb-sep">/</span>
          <a href="<?php echo $es_admin ? 'panel_admin.php' : 'gestionar_eventos.php'; ?>"><?php echo $es_admin ? 'Administración' : 'Mis eventos'; ?></a>
          <span class="breadcrumb-sep">/</span>
          <a href="gestionar_eventos.php"><?php echo $es_admin ? 'Gestionar eventos' : 'Mis eventos'; ?></a>
          <span class="breadcrumb-sep">/</span>
          <span class="text-dark">Editar</span>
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
        <span class="section-head-green">Editar evento</span>
        <a class="btn btn-outline-secondary" href="gestionar_eventos.php"><i class="bi bi-arrow-left me-1"></i> Volver</a>
      </div>

      <?php if(!empty($mensaje)): ?>
        <div class="alert alert-<?php echo $tipo; ?> alert-dismissible fade show" role="alert">
          <?php echo htmlspecialchars($mensaje); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm">
        <div class="card-body">
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(function_exists('generate_csrf_token') ? generate_csrf_token() : '') ?>">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label"><strong>Nombre</strong></label>
                <input type="text" name="nombre_evento" class="form-control" value="<?php echo htmlspecialchars($evento['nombre']); ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label"><strong>Fecha</strong></label>
                <input type="date" name="fecha_evento" class="form-control" value="<?php echo htmlspecialchars($evento['fecha_evento']); ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label"><strong>Ubicación</strong></label>
                <input type="text" name="ubicacion" class="form-control" maxlength="50" value="<?php echo htmlspecialchars($evento['Ubicacion']); ?>" required>
              </div>
              <div class="col-12">
                <label class="form-label"><strong>Descripción</strong></label>
                <textarea name="descripcion" class="form-control" rows="4" required><?php echo htmlspecialchars($evento['descripcion']); ?></textarea>
              </div>
            </div>
            <div class="mt-3 d-flex gap-2">
              <button type="submit" name="guardar" class="btn btn-success"><i class="bi bi-save me-1"></i> Guardar</button>
              <a href="gestionar_eventos.php" class="btn btn-outline-secondary">Cancelar</a>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
