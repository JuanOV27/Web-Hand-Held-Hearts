<?php
/**
 * Endpoint AJAX para obtener municipios por departamento
 */

// Configurar headers para AJAX
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

// Definir constantes si no están definidas
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__FILE__));
}

// Incluir el helper
require_once ROOT_PATH . '/utils/location_helper.php';

try {
    // Verificar método
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    // Obtener el departamento
    $input = json_decode(file_get_contents('php://input'), true);
    $department = $input['department'] ?? $_POST['department'] ?? '';

    if (empty($department)) {
        throw new Exception('Departamento no especificado');
    }

    // Limpiar input
    $department = trim($department);

    // Verificar que el departamento existe
    if (!LocationHelper::departmentExists($department)) {
        throw new Exception('Departamento no válido');
    }

    // Obtener municipios
    $municipalities = LocationHelper::getMunicipalities($department);

    // Preparar respuesta
    $response = [
        'success' => true,
        'department' => $department,
        'municipalities' => $municipalities,
        'count' => count($municipalities)
    ];

    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    // Error de respuesta
    http_response_code(400);
    
    $response = [
        'success' => false,
        'error' => $e->getMessage(),
        'municipalities' => []
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
}

// Log para debugging (opcional)
if (isset($_GET['debug']) && $_GET['debug'] === '1') {
    error_log("get_municipalities.php - Department: " . ($department ?? 'none') . " - Municipalities: " . count($municipalities ?? []));
}
?>