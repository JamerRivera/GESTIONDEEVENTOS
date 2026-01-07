<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include("conec.php");

if (!isset($_SESSION['correo'])) { echo json_encode(['success'=>false,'message'=>'No autorizado']); exit; }
$permiso = $_SESSION['permiso'] ?? null;
$permiso_id = $_SESSION['permiso_id'] ?? $_SESSION['permisoId'] ?? null;
$es_admin = ($permiso === 'administrador' || $permiso === 'admin' || $permiso_id == 1);
$es_profesor = ($permiso === 'profesor' || $permiso_id == 3);
if (!$es_admin && !$es_profesor) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Sin permisos']); exit; }

$evento_id = isset($_POST['evento_id']) ? (int)$_POST['evento_id'] : 0;
$usuario_id = isset($_POST['usuario_id']) ? (int)$_POST['usuario_id'] : 0;
$asistencia = isset($_POST['asistencia']) ? (int)$_POST['asistencia'] : 0;

if (!$evento_id || !$usuario_id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Datos incompletos']); exit; }

// Si es profesor (no admin), asegurar que el evento le pertenece
if (!$es_admin && $es_profesor) {
  $uid = $_SESSION['id'] ?? 0;
  $chk = $conn->prepare("SELECT creado_por FROM eventos WHERE id = ?");
  $chk->bind_param('i', $evento_id);
  $chk->execute();
  $row = $chk->get_result()->fetch_assoc();
  $chk->close();
  if (!$row || intval($row['creado_por']) !== intval($uid)) {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'No puedes gestionar este evento']);
    exit;
  }
}

// Asegurar que el registro existe en evento_estudiante
$stmt = $conn->prepare("SELECT id FROM evento_estudiante WHERE id_evento=? AND id_usuario=?");
$stmt->bind_param('ii', $evento_id, $usuario_id);
$stmt->execute();
$res = $stmt->get_result();
$exists = $res->fetch_assoc();
$stmt->close();

if (!$exists) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Usuario no inscrito en el evento']); exit; }

// Actualizar asistencia y timestamp
$marcado = $asistencia ? date('Y-m-d H:i:s') : NULL;
$stmt2 = $conn->prepare("UPDATE evento_estudiante SET asistencia = ?, marcado_en = ? WHERE id_evento = ? AND id_usuario = ?");
$stmt2->bind_param('isii', $asistencia, $marcado, $evento_id, $usuario_id);
$ok = $stmt2->execute();
$stmt2->close();

if ($ok) {
  echo json_encode(['success'=>true, 'marcado_en' => $marcado]);
} else {
  http_response_code(500);
  echo json_encode(['success'=>false, 'message'=>'No se pudo guardar']);
}
exit;
