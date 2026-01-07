<?php
include("conec.php");

// Requerir que el usuario esté autenticado
requireLogin();

$es_admin = isAdmin();
$nombre = $_SESSION['nombre'] ?? '';
$usuario_id = $_SESSION['id'] ?? 0;
$mensaje = "";
$tipo_mensaje = "";

// Procesar inscripción (soporta petición AJAX)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['inscribirse'])) {
    $evento_id = $_POST['evento_id'];
    $is_ajax = isset($_POST['ajax']) && $_POST['ajax'] == '1';

    // Verificar si ya está inscrito
    $sql_verificar = "SELECT * FROM evento_estudiante WHERE id_evento = ? AND id_usuario = ?";
    $stmt_verificar = $conn->prepare($sql_verificar);
    $stmt_verificar->bind_param("ii", $evento_id, $usuario_id);
    $stmt_verificar->execute();
    $resultado_verificar = $stmt_verificar->get_result();

    if ($resultado_verificar->num_rows > 0) {
        $mensaje = "Ya estás inscrito en este evento.";
        $tipo_mensaje = "warning";
        if ($is_ajax) {
            $stmt_verificar->close();
            $conn->close();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'already' => true, 'message' => $mensaje]);
            exit;
        }
    } else {
        // Inscribir al usuario
        $sql_inscribir = "INSERT INTO evento_estudiante (id_evento, id_usuario) VALUES (?, ?)";
        $stmt_inscribir = $conn->prepare($sql_inscribir);
        $stmt_inscribir->bind_param("ii", $evento_id, $usuario_id);

        if ($stmt_inscribir->execute()) {
            $mensaje = "¡Inscripción exitosa!";
            $tipo_mensaje = "success";
            if ($is_ajax) {
                $stmt_inscribir->close();
                $stmt_verificar->close();
                $conn->close();
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'already' => false, 'message' => $mensaje]);
                exit;
            }
        } else {
            $mensaje = "Error al inscribirse: " . $conn->error;
            $tipo_mensaje = "danger";
            if ($is_ajax) {
                $stmt_inscribir->close();
                $stmt_verificar->close();
                $conn->close();
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'already' => false, 'message' => $mensaje]);
                exit;
            }
        }
        $stmt_inscribir->close();
    }
    $stmt_verificar->close();
}

// Obtener todos los eventos disponibles
$sql_eventos = "SELECT e.*, u.nombre AS creador_nombre
                FROM eventos e
                LEFT JOIN usuarios u ON u.id = e.creado_por
                ORDER BY e.fecha_evento DESC";
$resultado_eventos = $conn->query($sql_eventos);

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eventos Disponibles</title>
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
                    <a href="eventos_disponibles.php">Eventos</a>
                    <span class="breadcrumb-sep">/</span>
                    <span class="text-dark">Disponibles</span>
                </nav>
                <div class="user-chip">
                    <div class="avatar"><?php echo strtoupper(substr($nombre,0,1)); ?></div>
                    <div class="meta">
                        <div class="fw-semibold small"><?= htmlspecialchars($nombre) ?></div>
                        <span class="role"><?php echo htmlspecialchars(function_exists('role_display_name') ? role_display_name($_SESSION['permiso'] ?? '') : ($es_admin ? 'Admin' : 'Usuario')); ?></span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content -->
        <main class="app-content">
            <div class="mb-3">
                <span class="section-head-green">Lista de Eventos Disponibles</span>
            </div>

            <div class="mb-3">
                <div class="input-group card-search">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control border-start-0" placeholder="Buscar..." oninput="filterCards(this.value)">
                </div>
            </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4" id="cardsList">
            <?php if ($resultado_eventos->num_rows > 0): ?>
                <?php while ($evento = $resultado_eventos->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-header bg-primary text-white">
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
                            </div>
                            <div class="card-footer bg-white">
                                <form method="POST" action="" class="inscripcion-form">
                                    <input type="hidden" name="evento_id" value="<?= $evento['id'] ?>">
                                    <input type="hidden" name="ajax" value="1">
                                    <button type="submit" name="inscribirse" class="btn btn-success w-100 inscribirse-btn">
                                        Inscribirse
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <h4>No hay eventos disponibles</h4>
                        <p>Vuelve más tarde para ver nuevos eventos.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function filterCards(query) {
        query = (query || '').toLowerCase();
        document.querySelectorAll('#cardsList .col-md-6, #cardsList .col-lg-4, #cardsList .col-sm-6').forEach(function(col){
            var text = col.textContent.toLowerCase();
            col.style.display = text.includes(query) ? '' : 'none';
        });
    }
    </script>
    <script>
    // Manejo de inscripción por AJAX y cambio de estado del botón
    (function(){
        function setButtonInscrito(btn) {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-secondary');
            btn.textContent = 'Inscrito';
            btn.disabled = true;
        }

        function handleFormSubmit(e) {
            e.preventDefault();
            var form = e.currentTarget;
            var btn = form.querySelector('.inscribirse-btn');
            if (!btn) return;
            if (btn.disabled) return;

            // Preparar datos
            var formData = new FormData(form);
            // Asegurar que el campo 'inscribirse' esté presente (FormData no incluye el botón submit por defecto)
            if (!formData.has('inscribirse')) {
                formData.append('inscribirse', '1');
            }

            // Cambiar UI inmediatamente para mejor UX (optimista)
            setButtonInscrito(btn);

            // Enviar petición AJAX
            fetch(form.action || window.location.href, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(function(resp){
                return resp.json().catch(function(){ return { success: false, message: 'Respuesta no JSON' }; });
            }).then(function(data){
                if (!data || !data.success) {
                    // Si fallo, revertir y mostrar alert
                    btn.classList.remove('btn-secondary');
                    btn.classList.add('btn-danger');
                    btn.textContent = 'Error';
                    btn.disabled = true;
                    // Mostrar mensaje global (crea dinamicamente)
                    var alert = document.createElement('div');
                    alert.className = 'alert alert-warning alert-dismissible fade show mt-3';
                    alert.role = 'alert';
                    alert.innerHTML = (data && data.message) ? data.message : 'No se pudo inscribir.';
                    var container = document.querySelector('.app-content');
                    if (container) container.insertBefore(alert, container.firstChild.nextSibling);
                } else {
                    // éxito — ya se dejó el botón como 'Inscrito'
                }
            }).catch(function(err){
                console.error('Error en fetch:', err);
                btn.classList.remove('btn-secondary');
                btn.classList.add('btn-danger');
                btn.textContent = 'Error';
                btn.disabled = true;
            });
        }

        document.addEventListener('DOMContentLoaded', function(){
            document.querySelectorAll('.inscripcion-form').forEach(function(form){
                form.addEventListener('submit', handleFormSubmit);
            });
        });
    })();
    </script>
</body>
</html>
