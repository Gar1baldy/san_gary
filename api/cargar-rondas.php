<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';
require_once '../includes/functions-pagos.php';

header('Content-Type: application/json');

if (!Auth::isLoggedIn()) {
    echo json_encode([]);
    exit;
}

$sanId = $_GET['san_id'] ?? '';
if ($sanId) {
    $rondas = obtenerRondasPorSan($sanId);
    echo json_encode($rondas);
} else {
    echo json_encode([]);
}