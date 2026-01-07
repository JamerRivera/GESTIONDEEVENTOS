<?php
session_start();
require_once __DIR__.'/auth.php';
requireLogin();
include __DIR__."/conec.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: eventos_disponibles.php'); exit; }

$uid       = $_SESSION['id'] ?? 0;
$nombreUsr = $_SESSION['nombre'] ?? 'usuario';
$es_admin  = function_exists('isAdmin') ? isAdmin() : false;
$es_prof   = function_exists('isProfessor') ? isProfessor() : false;

// Detalle del evento + métricas e info de asistencia del usuario
$stmt = $conn->prepare("
  SELECT 
    e.id, e.nombre, e.descripcion, e.Ubicacion, e.fecha_evento, e.creado_por,
    IFNULL(e.asistencia_habilitada,0) AS asistencia_habilitada,
    (SELECT COUNT(*) FROM evento_estudiante ee WHERE ee.id_evento = e.id) AS inscritos,
    (SELECT ee.asistencia FROM evento_estudiante ee WHERE ee.id_evento = e.id AND ee.id_usuario = ?) AS mi_asistencia,
    (SELECT COUNT(*) FROM evento_estudiante ee WHERE ee.id_evento = e.id AND ee.asistencia = 1) AS asistieron
  FROM eventos e
  WHERE e.id = ?
");
$stmt->bind_param('ii', $uid, $id);
$stmt->execute();
$evento = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$evento) { header('Location: eventos_disponibles.php'); exit; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($evento['nombre']); ?></title>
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
          <a href="panel_admin.php" title="Administración"><i class="bi bi-gear"></i></a>
        <?php endif; ?>
        <a href="logout.php" title="Salir"><i class="bi bi-box-arrow-right"></i></a>
      </div>
    </aside>

    <header class="app-topbar">
      <div class="inner">
        <nav class="breadcrumb-lite">
          <a href="panel_usuario.php"><i class="bi bi-house-door me-1"></i> Home</a>
          <span class="text-dark">/</span>
          <span class="text-dark">Eventos</span>
          <span class="text-dark">/</span>
          <span class="text-dark"><?php echo htmlspecialchars($evento['nombre']); ?></span>
        </nav>
        <div class="user-chip">
          <div class="avatar"><?php echo strtoupper(substr($nombreUsr,0,1)); ?></div>
          <div class="meta">
            <div class="fw-semibold small"><?php echo htmlspecialchars($nombreUsr); ?></div>
            <span class="role">
              <?php echo htmlspecialchars(function_exists('role_display_name') ? role_display_name($_SESSION['permiso'] ?? '') : ($es_admin ? 'Admin' : 'Usuario')); ?>
            </span>
          </div>
        </div>
      </div>
    </header>

    <main class="app-content">
      <div class="row g-4">
        <div class="col-12 col-lg-8">
          <div class="card shadow-sm">
            <div class="card-body">
              <h3 class="mb-2"><?php echo htmlspecialchars($evento['nombre']); ?></h3>
              <div class="text-muted small mb-3">
                <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($evento['Ubicacion']); ?> ·
                <i class="bi bi-calendar-event"></i> <?php echo date('d/m/Y', strtotime($evento['fecha_evento'])); ?>
              </div>
              <p class="mb-0"><?php echo nl2br(htmlspecialchars($evento['descripcion'] ?? '')); ?></p>
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2 mt-3">
            <?php if ($es_admin || $es_prof): ?>
              <a href="editar_evento.php?id=<?php echo (int)$evento['id']; ?>" class="btn btn-outline-primary">
                <i class="bi bi-pencil-square me-1"></i>Editar
              </a>
              <button class="btn btn-outline-success" id="btnCfgAsistencia">
                <i class="bi bi-shield-lock me-1"></i>Configurar asistencia
              </button>
            <?php endif; ?>

            <a href="ver_inscritos.php?id=<?php echo (int)$evento['id']; ?>" class="btn btn-outline-info">
              <i class="bi bi-people me-1"></i>Ver inscritos
            </a>

            <!-- Nuevo: visible para usuario, profesor y admin -->
            <button class="btn btn-success" id="btnConfirmar">
              <i class="bi bi-check2-circle me-1"></i>Confirmar asistencia
            </button>
          </div>
        </div>

        <div class="col-12 col-lg-4">
          <div class="card shadow-sm">
            <div class="card-body">
              <div class="d-flex justify-content-between">
                <span class="text-muted">Inscritos</span>
                <span class="fw-semibold"><?php echo (int)$evento['inscritos']; ?></span>
              </div>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Asistieron</span>
                <span class="fw-semibold"><?php echo (int)$evento['asistieron']; ?></span>
              </div>
              <?php if (!$es_admin && !$es_prof): ?>
                <div class="d-flex justify-content-between">
                  <span class="text-muted">Mi asistencia</span>
                  <span class="fw-semibold">
                    <?php echo is_null($evento['mi_asistencia']) ? '—' : ((int)$evento['mi_asistencia'] === 1 ? 'Marcada' : 'No'); ?>
                  </span>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Modal configurar asistencia (admin/prof) -->
      <div class="modal fade" id="mdlCfg" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-shield-lock me-2"></i>Configurar asistencia</h5>
            <button class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Código de asistencia</label>
              <div class="input-group">
                <input type="text" class="form-control" id="cfg-codigo" placeholder="Ej: EVT-ABCD12">
                <button class="btn btn-outline-secondary" type="button" id="btnGenerarCodigo">Generar</button>
              </div>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="cfg-habilitar" <?php echo ((int)$evento['asistencia_habilitada']===1)?'checked':''; ?>>
              <label class="form-check-label" for="cfg-habilitar">Habilitar asistencia</label>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            <button class="btn btn-success" id="cfg-guardar"><i class="bi bi-save me-1"></i>Guardar</button>
          </div>
        </div></div>
      </div>

      <!-- Modal confirmar/validar asistencia (código) -->
      <div class="modal fade" id="mdlValidar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-qr-code me-2"></i>Confirmar asistencia</h5>
            <button class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <label class="form-label">Ingrese el código de asistencia</label>
            <input type="text" class="form-control" id="val-codigo" placeholder="Ej: EVT-ABCD12" autocomplete="one-time-code">
            <div class="form-text">Pide el código al administrador/profesor.</div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            <button class="btn btn-success" id="val-confirmar"><i class="bi bi-check2 me-1"></i>Confirmar</button>
          </div>
        </div></div>
      </div>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const eventoId = <?php echo (int)$evento['id']; ?>;

    // Abrir modal config
    const btnCfg = document.getElementById('btnCfgAsistencia');
    if (btnCfg) {
      const mdl = new bootstrap.Modal(document.getElementById('mdlCfg'));
      btnCfg.addEventListener('click', ()=> mdl.show());

      document.getElementById('btnGenerarCodigo').addEventListener('click', ()=>{
        const rnd = Math.random().toString(36).slice(2,8).toUpperCase();
        document.getElementById('cfg-codigo').value = 'EVT-' + rnd;
      });

      document.getElementById('cfg-guardar').addEventListener('click', async ()=>{
        const fd = new FormData();
        fd.append('action','set_config');
        fd.append('evento_id', eventoId);
        fd.append('codigo', document.getElementById('cfg-codigo').value.trim());
        fd.append('habilitar', document.getElementById('cfg-habilitar').checked ? 1 : 0);
        const r = await fetch('api_asistencia.php', {method:'POST', body:fd});
        const j = await r.json().catch(()=>({ok:false,msg:'Error inesperado'}));
        alert(j.msg || (j.ok ? 'Guardado' : 'Error'));
        if (j.ok) mdl.hide();
      });
    }

    // Botón confirmar (todos los roles)
    (function () {
      const btn = document.getElementById('btnConfirmar');
      if (!btn) return;
      const mdl = new bootstrap.Modal(document.getElementById('mdlValidar'));

      btn.addEventListener('click', () => mdl.show());

      document.getElementById('val-confirmar').addEventListener('click', async () => {
        const codigo = document.getElementById('val-codigo').value.trim();
        if (!codigo) { alert('Ingrese el código'); return; }

        const fd = new FormData();
        fd.append('action','validar');
        fd.append('evento_id', eventoId);
        fd.append('codigo', codigo);

        const r = await fetch('api_asistencia.php', { method:'POST', body: fd });
        const j = await r.json().catch(()=>({ok:false,msg:'Error inesperado'}));
        alert(j.msg || (j.ok ? 'Asistencia confirmada' : 'Error'));
        if (j.ok) { mdl.hide(); btn.disabled = true; btn.textContent = 'Asistencia confirmada'; }
      });
    })();
  </script>
</body>
</html>
