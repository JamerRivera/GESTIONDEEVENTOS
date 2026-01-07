<?php
session_start();
require_once __DIR__ . '/conec.php';

// Solo admin o profesor
$es_admin = function_exists('isAdmin') ? isAdmin() : false;
$es_prof  = function_exists('isProfessor') ? isProfessor() : false;
if (!$es_admin && !$es_prof) { http_response_code(403); exit('No autorizado'); }

$evento_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($evento_id <= 0) { http_response_code(400); exit('Evento inválido'); }

// Nombre del evento para el archivo
$stmt = $conn->prepare("SELECT nombre FROM eventos WHERE id=?");
$stmt->bind_param('i', $evento_id);
$stmt->execute();
$ev = $stmt->get_result()->fetch_assoc();
$stmt->close();
$evName = $ev ? preg_replace('/[^A-Za-z0-9_-]+/','_', $ev['nombre']) : 'evento';

// Helper: verificar columnas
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

// Consulta de datos
$cols = "
  u.nombre, u.correo,
  CASE 
    WHEN u.permiso_id = 1 THEN 'Administrador'
    WHEN u.permiso_id = 3 THEN 'Profesor'
    ELSE 'Usuario'
  END AS rol,
  ".($hasAsist ? "IFNULL(ee.asistencia,0)" : "0")." AS asistencia,
  ".($hasInsc ? "ee.fecha_inscripcion" : "NULL")." AS fecha_inscripcion,
  ".($hasMarc ? "ee.marcado_en" : "NULL")." AS marcado_en
";
$sql = "SELECT $cols
        FROM evento_estudiante ee
        JOIN usuarios u ON u.id = ee.id_usuario
        WHERE ee.id_evento = ?
        ORDER BY u.nombre ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $evento_id);
$stmt->execute();
$res = $stmt->get_result();
$rows = [];
while ($r = $res->fetch_assoc()) { $rows[] = $r; }
$stmt->close();

// Limpiar buffers para evitar .tmp
if (function_exists('ob_get_level')) { while (ob_get_level()) { ob_end_clean(); } }

// Encabezados XLS (sin librerías)
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="inscritos_'.$evName.'_'.$evento_id.'.xls"');
header('Pragma: public');
header('Cache-Control: max-age=0, must-revalidate');
header('Expires: 0');

// HTML tabla que Excel abre como .xls
echo "<html><head><meta charset='UTF-8'><style>
table{border-collapse:collapse;font-family:Segoe UI,Arial,sans-serif;font-size:12px}
th,td{border:1px solid #cccccc;padding:6px}
thead th{background:#e9ecef;font-weight:700}
</style></head><body>";

echo "<table>";
echo "<thead><tr>
        <th>Usuario</th>
        <th>Correo</th>
        <th>Rol</th>
        <th>Inscrito</th>
        <th>Asistió</th>
        <th>Fecha inscripción</th>
        <th>Marcado</th>
      </tr></thead><tbody>";

foreach ($rows as $r) {
  $usuario = htmlspecialchars((string)$r['nombre']);
  $correo  = htmlspecialchars((string)$r['correo']);
  $rol     = htmlspecialchars((string)$r['rol']);
  $insc    = 'Sí'; // está en evento_estudiante
  $asist   = ((int)$r['asistencia'] === 1) ? 'Sí' : 'No';
  $finsc   = htmlspecialchars($r['fecha_inscripcion'] ?: '');
  $marcado = htmlspecialchars($r['marcado_en'] ?: '');

  echo "<tr>
          <td>{$usuario}</td>
          <td>{$correo}</td>
          <td>{$rol}</td>
          <td>{$insc}</td>
          <td>{$asist}</td>
          <td>{$finsc}</td>
          <td>{$marcado}</td>
        </tr>";
}

echo "</tbody></table></body></html>";
exit;