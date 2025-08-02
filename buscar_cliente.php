<?php
/**
 * API para búsqueda de clientes - Sistema La Rubia
 * Autor: Carlos Samuel Castillo
 * Matrícula: 2024-1306
 */

session_start();

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Incluir configuración
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión']);
    exit;
}

header('Content-Type: application/json');

// Búsqueda por código específico
if (isset($_GET['codigo'])) {
    $codigo = $_GET['codigo'];
    $stmt = $pdo->prepare("SELECT codigo, nombre, telefono, direccion FROM clientes WHERE codigo = ? LIMIT 1");
    $stmt->execute([$codigo]);
    $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($resultado);
    exit;
}

// Búsqueda general
if (isset($_GET['q'])) {
    $busqueda = '%' . $_GET['q'] . '%';
    $stmt = $pdo->prepare("
        SELECT codigo, nombre, telefono, direccion 
        FROM clientes 
        WHERE codigo LIKE ? OR nombre LIKE ? 
        ORDER BY nombre ASC 
        LIMIT 10
    ");
    $stmt->execute([$busqueda, $busqueda]);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($resultados);
    exit;
}

echo json_encode([]);
?>