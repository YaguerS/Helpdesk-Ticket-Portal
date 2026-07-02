<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'tickets/error_log.txt');
header('Content-Type: text/html; charset=utf-8');

// Discord Webhook URL
require_once 'config.php';

file_put_contents('tickets/debug.txt', "=== DEBUG START " . date("Y-m-d H:i:s") . " ===\n", FILE_APPEND | LOCK_EX);
file_put_contents('tickets/debug.txt', "POST data: " . print_r($_POST, true) . "\n", FILE_APPEND | LOCK_EX);


// Validar que el acceso sea por método POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    file_put_contents('tickets/debug.txt', "Non-POST request\n", FILE_APPEND | LOCK_EX);
    echo "Acceso no válido. <a href='ticket-form.html'>Volver al formulario</a>";
    exit;
}


// =====================
// RECOGER Y SANITIZAR DATOS
// =====================
$nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
$apellido = isset($_POST['apellido']) ? trim($_POST['apellido']) : '';
$problema = isset($_POST['problema']) ? trim($_POST['problema']) : '';
$urgencia = isset($_POST['urgencia']) ? $_POST['urgencia'] : '';

// Convertir urgencia a formato legible
if ($urgencia == 'alta') {
    $urgencia = 'Alta';
} elseif ($urgencia == 'media') {
    $urgencia = 'Media';
} elseif ($urgencia == 'baja') {
    $urgencia = 'Baja';
}

// =====================
// VALIDAR DATOS
// =====================

// Verificar que los campos obligatorios no estén vacíos
if (empty($nombre) || empty($apellido) || empty($problema) || empty($urgencia)) {
    echo "Error: Es necesario rellenar todos los campos. <a href='ticket-form.html'>Volver al formulario</a>";
    exit;
}

// Validar longitud mínima
if (strlen($nombre) < 2) {
    echo "Error: El nombre debe tener al menos 2 caracteres. <a href='ticket-form.html'>Volver al formulario</a>";
    exit;
}

if (strlen($apellido) < 2) {
    echo "Error: El apellido debe tener al menos 2 caracteres. <a href='ticket-form.html'>Volver al formulario</a>";
    exit;
}

if (strlen($problema) < 10) {
    echo "Error: La descripción debe tener al menos 10 caracteres. <a href='ticket-form.html'>Volver al formulario</a>";
    exit;
}

// Validar que el nombre solo contenga letras y espacios
if (!preg_match("/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]+$/", $nombre)) {
    echo "Error: El nombre solo puede contener letras y espacios. <a href='ticket-form.html'>Volver al formulario</a>";
    exit;
}

// Validar que el apellido solo contenga letras y espacios
if (!preg_match("/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]+$/", $apellido)) {
    echo "Error: El apellido solo puede contener letras y espacios. <a href='ticket-form.html'>Volver al formulario</a>";
    exit;
}

// Validar urgencia válida
$urgencias_validas = ['Alta', 'Media', 'Baja'];
if (!in_array($urgencia, $urgencias_validas)) {
    echo "Error: Nivel de urgencia inválido. <a href='ticket-form.html'>Volver al formulario</a>";
    exit;
}

// =====================
// SANITIZAR PARA PREVENIR XSS
// =====================
$nombre = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
$apellido = htmlspecialchars($apellido, ENT_QUOTES, 'UTF-8');
$problema = htmlspecialchars($problema, ENT_QUOTES, 'UTF-8');

// =====================
// MANEJO DE ERRORES - CARPETA
// =====================
$carpeta = 'tickets';

// Verificar si la carpeta existe, si no, crearla
if (!is_dir($carpeta)) {
    if (!mkdir($carpeta, 0755, true)) {
        echo "Error: No se pudo crear la carpeta de tickets. <a href='ticket-form.html'>Volver al formulario</a>";
        exit;
    }
}

// Verificar permisos de escritura
if (!is_writable($carpeta)) {
    echo "Error: La carpeta de tickets no tiene permisos de escritura. <a href='ticket-form.html'>Volver al formulario</a>";
    exit;
}

// =====================
// CREAR CONTENIDO DEL TICKET
// =====================
$contenido = "=== TICKET ===\n";
$contenido .= "Fecha: " . date("Y-m-d H:i:s") . "\n";
$contenido .= "Nombre: " . $nombre . "\n";
$contenido .= "Apellido: " . $apellido . "\n";
$contenido .= "Problema: " . $problema . "\n";
$contenido .= "Urgencia: " . $urgencia . "\n";
$contenido .= "=============\n";

// =====================
// GENERAR NOMBRE DE ARCHIVO ÚNICO
// =====================
// 使用时间戳+随机数确保每天每张票都有唯一的文件名
$timestamp = time();
$aleatorio = rand(1000, 9999);
$nombre_archivo = $carpeta . "/ticket_" . date("Y-m-d") . "_" . $timestamp . "_" . $aleatorio . ".txt";

// =====================
// GUARDAR EN EL ARCHIVO
// =====================
file_put_contents('tickets/debug.txt', "Attempting to write to: $nombre_archivo\n", FILE_APPEND | LOCK_EX);
if (file_put_contents($nombre_archivo, $contenido) !== false) {
    file_put_contents('tickets/debug.txt', "File written successfully\n", FILE_APPEND | LOCK_EX);
    
    // Enviar notificación a Discord CON NOMBRE DEL ARCHIVO - VERSIÓN ROBUSTA
    $ticket_filename = basename($nombre_archivo);
    $payload = [
        'content' => "**🎫 Nuevo ticket: `{$ticket_filename}`**\n👤 {$nombre} {$apellido} | 🔥 {$urgencia}\n📝 " . substr($problema, 0, 100) . "..."
    ];
    $data = json_encode($payload);
    
    file_put_contents('tickets/debug.txt', "Sending Discord webhook for: {$ticket_filename}\nPayload: {$data}\n", FILE_APPEND | LOCK_EX);
    
    $ch = curl_init(DISCORD_WEBHOOK_URL);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_POST => 1,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT => 'TicketBot/1.0 (https://yourdomain.com)'
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    file_put_contents('tickets/debug.txt', "Discord RESULT: HTTP {$http_code} | cURL Error: '{$curl_error}' | Response: " . substr($response, 0, 300) . "\n\n", FILE_APPEND | LOCK_EX);
    
    echo "✅ Ticket '{$ticket_filename}' guardado y notificación Discord enviada. <a href='ticket-form.html'>Volver al formulario</a>";
} else {
    file_put_contents('tickets/debug.txt', "ERROR: file_put_contents FAILED for {$nombre_archivo}\n", FILE_APPEND | LOCK_EX);
    echo "❌ Error al guardar el ticket. <a href='ticket-form.html'>Volver al formulario</a>";
}
file_put_contents('tickets/debug.txt', "=== DEBUG END ===\n\n", FILE_APPEND | LOCK_EX);
exit;

?>

