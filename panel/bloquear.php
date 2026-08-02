<?php
header('Content-Type: application/json');

// Leer los datos enviados por el panel
$input = json_decode(file_get_contents('php://input'), true);
$ip_a_bloquear = $input['ip'] ?? '';

if (empty($ip_a_bloquear) || $ip_a_bloquear === '::1' || $ip_a_bloquear === '127.0.0.1') {
    echo json_encode(['status' => 'error', 'message' => 'IP inválida o local']);
    exit;
}

$archivo_bloqueados = 'bloqueados.txt';

// Leer IPs ya bloqueadas para no duplicar
$bloqueadas = [];
if (file_exists($archivo_bloqueados)) {
    $bloqueadas = array_map('trim', file($archivo_bloqueados));
}

if (!in_array($ip_a_bloquear, $bloqueadas)) {
    // Guardar la IP con un salto de línea
    file_put_contents($archivo_bloqueados, $ip_a_bloquear . "\n", FILE_APPEND | LOCK_EX);
    echo json_encode(['status' => 'success', 'message' => 'IP bloqueada correctamente']);
} else {
    echo json_encode(['status' => 'success', 'message' => 'La IP ya estaba bloqueada']);
}
exit;