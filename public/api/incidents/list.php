<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../../src/db_connection.php';

try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("
        SELECT incident_id, emergency_type, description, persons_affected,
               latitude, longitude, gps_accuracy, photo_filename, photo_path,
               status, reported_at, updated_at
        FROM public.emergency_incidents
        ORDER BY reported_at DESC
        LIMIT 100
    ");
    echo json_encode(['success' => true, 'incidents' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
