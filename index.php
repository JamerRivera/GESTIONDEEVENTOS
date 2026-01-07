<?php
// index.php - Portal de Eventos Académicos
// Integrado con sistema de login y permisos

// `conec.php` incluye el helper de autorización (auth.php) que inicia la sesión
include("conec.php");

function e($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Verificar si el usuario está logueado usando el helper central
$isLoggedIn = isLoggedIn();
$currentUserId = $_SESSION['id'] ?? null;
$currentUserName = $_SESSION['nombre'] ?? 'invitado';
$currentUserPermiso = $_SESSION['permiso'] ?? 'invitado';
$isAdmin = isAdmin();

// Datos para la interfaz
$now = new DateTime('now', new DateTimeZone(date_default_timezone_get()));
$hour = (int)$now->format('G');
if ($hour >= 6 && $hour < 12) $saludo = 'Buenos días';
elseif ($hour >= 12 && $hour < 20) $saludo = 'Buenas tardes';
else $saludo = 'Buenas noches';

$localeDate = function(DateTime $dt) {
    if (extension_loaded('intl')) {
        $fmt = new IntlDateFormatter(
            setlocale(LC_TIME, 0) ?: 'es_ES',
            IntlDateFormatter::LONG,
            IntlDateFormatter::SHORT,
            $dt->getTimezone()->getName(),
            IntlDateFormatter::GREGORIAN
        );
        return $fmt->format($dt);
    }
    return $dt->format('d/m/Y H:i:s');
};

$phpVersion = phpversion();
$serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Desconocido';
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? __DIR__);
$scriptFile = $_SERVER['SCRIPT_FILENAME'] ?? __FILE__;

// Obtener eventos desde la base de datos
$events = [];
$sql_eventos = "SELECT e.*, 
                COUNT(DISTINCT ee.id_usuario) as inscritos 
                FROM eventos e 
                LEFT JOIN evento_estudiante ee ON e.id = ee.id_evento 
                GROUP BY e.id 
                ORDER BY e.fecha_evento ASC";
$resultado_eventos = $conn->query($sql_eventos);

if ($resultado_eventos && $resultado_eventos->num_rows > 0) {
    while ($evento = $resultado_eventos->fetch_assoc()) {
        $events[] = [
            'id' => $evento['id'],
            'titulo' => $evento['nombre'],
            'fecha' => $evento['fecha_evento'],
            'hora' => '00:00', // Puedes agregar este campo a la BD si lo necesitas
            'lugar' => $evento['Ubicacion'] ?? 'Por definir',
            'cupos' => 100, // Puedes agregar este campo a la BD si lo necesitas
            'inscritos' => $evento['inscritos'],
            'tags' => ['Evento'], // Puedes agregar tags a la BD si lo necesitas
            'descripcion' => $evento['descripcion']
        ];
    }
}

// Métricas rápidas
$totalEventos = count($events);
$cuposTotales = array_sum(array_map(fn($e)=>$e['cupos'], $events));
$inscritosTotales = array_sum(array_map(fn($e)=>$e['inscritos'], $events));
$ocupacion = $cuposTotales > 0 ? round(($inscritosTotales/$cuposTotales)*100) : 0;

// Pequeño tip aleatorio
$tips = [
    "Revisa regularmente los eventos disponibles para no perderte ninguno.",
    "Inscríbete con anticipación para asegurar tu lugar.",
    "Los administradores pueden crear y gestionar eventos desde el panel.",
    "Mantén tu perfil actualizado para recibir notificaciones.",
];
$tip = $tips[array_rand($tips)];

// Incluir el template HTML
include 'templates/index.html';

$conn->close();
?>