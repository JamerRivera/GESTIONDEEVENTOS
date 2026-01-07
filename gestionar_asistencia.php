<?php
session_start();
include("conec.php");

// Autorización: admin o profesor
if (!isset($_SESSION['correo'])) { header("Location: login.php"); exit; }
$permiso = $_SESSION['permiso'] ?? null;
$permiso_id = $_SESSION['permiso_id'] ?? $_SESSION['permisoId'] ?? null;
$es_admin = ($permiso === 'administrador' || $permiso === 'admin' || $permiso_id == 1);
$es_profesor = ($permiso === 'profesor' || $permiso_id == 3);
if (!$es_admin && !$es_profesor) { header("Location: panel_usuario.php"); exit; }

$usuario_actual_id = $_SESSION['id'] ?? null;

// Validar evento
$evento_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$evento_id) { header("Location: gestionar_eventos.php"); exit; }

// Datos del evento (incluye creador para validar propiedad cuando es profesor)
$stmt = $conn->prepare("SELECT id, nombre, fecha_evento, creado_por FROM eventos WHERE id = ?");
$stmt->bind_param('i', $evento_id);
$stmt->execute();
$evento = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$evento) { header("Location: gestionar_eventos.php"); exit; }

// Si es profesor, solo puede gestionar asistencia de sus propios eventos
if (!$es_admin && $es_profesor) {
  if (intval($evento['creado_por']) !== intval($usuario_actual_id)) {
    header("Location: gestionar_eventos.php");
    exit;
  }
}

// Exportar asistencia a CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
  header('Content-Type: text/csv; charset=UTF-8');
  header('Content-Disposition: attachment; filename="asistencia_evento_' . $evento_id . '.csv"');
  echo "\xEF\xBB\xBF"; // BOM UTF-8 para Excel

  $stmt = $conn->prepare("SELECT u.nombre, u.correo, ee.asistencia, ee.marcado_en
               FROM usuarios u
               INNER JOIN evento_estudiante ee ON ee.id_usuario = u.id
               WHERE ee.id_evento = ?
               ORDER BY u.nombre ASC");
  $stmt->bind_param('i', $evento_id);
  $stmt->execute();
  $rs = $stmt->get_result();

  $out = fopen('php://output', 'w');
  fputcsv($out, ['Usuario', 'Correo', 'Asistencia', 'Marcado']);
  while ($r = $rs->fetch_assoc()) {
    fputcsv($out, [
      $r['nombre'],
      $r['correo'],
      ($r['asistencia'] ? 'Sí' : 'No'),
      ($r['marcado_en'] ? date('Y-m-d H:i', strtotime($r['marcado_en'])) : '')
    ]);
  }
  fclose($out);
  exit;
}

// Inscritos
$sql = "SELECT u.id as user_id, u.nombre, u.correo,
               ee.asistencia, ee.marcado_en
        FROM usuarios u
        INNER JOIN evento_estudiante ee ON ee.id_usuario = u.id
        WHERE ee.id_evento = ?
        ORDER BY u.nombre ASC";
$stmt = $conn->prepare($sql);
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
  <base href="/proyectoaula/">
  <title>Asistencia · <?= htmlspecialchars($evento['nombre']) ?></title>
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
      </div>
    </aside>

    <header class="app-topbar">
      <div class="inner d-flex flex-wrap justify-content-between align-items-center gap-2">
        <nav class="breadcrumb-lite">
          <a href="gestionar_eventos.php"><i class="bi bi-arrow-left me-1"></i> Volver</a>
          <span class="breadcrumb-sep">/</span>
          <span>Asistencia</span>
        </nav>
        <div class="d-flex align-items-center gap-2">
          <div class="input-group input-group-sm" style="max-width: 260px;">
            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
            <input class="form-control border-start-0" id="searchUsers" placeholder="Buscar usuario..." />
          </div>
          <a href="gestionar_asistencia.php?id=<?= (int)$evento_id ?>&export=csv" class="btn btn-sm btn-success">
            <i class="bi bi-download me-1"></i> Exportar CSV
          </a>
          <button class="btn btn-sm btn-outline-primary" id="markAll"><i class="bi bi-check2-all me-1"></i> Marcar todos</button>
          <button class="btn btn-sm btn-outline-secondary" id="unmarkAll"><i class="bi bi-x-circle me-1"></i> Desmarcar todos</button>
        </div>
        <div class="text-end small ms-auto">
          <div class="fw-semibold">Evento: <?= htmlspecialchars($evento['nombre']) ?></div>
          <div class="text-muted">Fecha: <?= date('d/m/Y', strtotime($evento['fecha_evento'])) ?></div>
        </div>
      </div>
    </header>

    <main class="app-content">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th>Usuario</th>
                  <th>Correo</th>
                  <th class="text-center" style="width:140px">Asistió</th>
                  <th>Marcado</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($inscritos->num_rows > 0): ?>
                  <?php while ($row = $inscritos->fetch_assoc()): ?>
                  <tr data-user-id="<?= (int)$row['user_id'] ?>">
                    <td><?= htmlspecialchars($row['nombre']) ?></td>
                    <td><?= htmlspecialchars($row['correo']) ?></td>
                    <td class="text-center">
                      <input type="checkbox" class="form-check-input asistencia-toggle" <?= $row['asistencia'] ? 'checked' : '' ?> />
                    </td>
                    <td class="small text-muted marcado-en">
                      <?= $row['marcado_en'] ? date('d/m/Y H:i', strtotime($row['marcado_en'])) : '—' ?>
                    </td>
                  </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr><td colspan="4" class="text-center text-muted">No hay inscritos.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script>
  // Filtrar por texto
  document.getElementById('searchUsers').addEventListener('input', function(){
    const q = this.value.toLowerCase();
    document.querySelectorAll('tbody tr').forEach(tr => {
      const text = tr.textContent.toLowerCase();
      tr.style.display = text.includes(q) ? '' : 'none';
    });
  });

  document.addEventListener('change', function(e){
    if (!e.target.classList.contains('asistencia-toggle')) return;
    const row = e.target.closest('tr');
    const userId = row.getAttribute('data-user-id');
    const asistio = e.target.checked ? 1 : 0;

    const fd = new FormData();
    fd.append('evento_id', '<?= (int)$evento_id ?>');
    fd.append('usuario_id', userId);
    fd.append('asistencia', asistio);

    fetch('api_asistencia.php', { method:'POST', body: fd, credentials:'same-origin' })
      .then(async (r) => {
        if (!r.ok) {
          const text = await r.text();
          throw new Error(`HTTP ${r.status} ${r.statusText}: ${text.substring(0,200)}`);
        }
        return r.json();
      })
      .then(d => {
        if (!d.success) {
          alert(d.message || 'No se pudo actualizar asistencia');
          e.target.checked = !asistio; // revertir
        } else {
          row.querySelector('.marcado-en').textContent = d.marcado_en || '—';
        }
      }).catch(err => {
        console.error(err);
        alert(err.message || 'Error de red');
        e.target.checked = !asistio;
      });
  });

  // Marcar/Desmarcar todos con eventos change para disparar API por cada fila
  function toggleAll(value) {
    const checks = Array.from(document.querySelectorAll('.asistencia-toggle'));
    checks.forEach((chk, idx) => {
      const desired = !!value;
      if (chk.checked !== desired) {
        chk.checked = desired;
        // Disparar change para cada checkbox (con pequeño retraso para no saturar)
        setTimeout(() => {
          const ev = new Event('change', { bubbles: true });
          chk.dispatchEvent(ev);
        }, idx * 30);
      }
    });
  }
  document.getElementById('markAll').addEventListener('click', function(){ toggleAll(true); });
  document.getElementById('unmarkAll').addEventListener('click', function(){ toggleAll(false); });
  </script>
</body>
</html>
