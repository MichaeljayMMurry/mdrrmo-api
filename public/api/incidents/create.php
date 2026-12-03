<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/../../../src/db_connection.php';

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = str_contains($contentType, 'application/json')
    ? (json_decode(file_get_contents('php://input'), true) ?? [])
    : $_POST;

$emergencyType = trim((string)($input['emergency_type'] ?? $input['incident_type'] ?? ''));
$description = trim((string)($input['description'] ?? ''));
$personsAffected = (int)($input['persons_affected'] ?? 0);
$latitude = isset($input['latitude']) ? (float)$input['latitude'] : null;
$longitude = isset($input['longitude']) ? (float)$input['longitude'] : null;
$gpsAccuracy = isset($input['gps_accuracy']) && $input['gps_accuracy'] !== ''
    ? (float)$input['gps_accuracy']
    : (isset($input['accuracy_m']) && $input['accuracy_m'] !== '' ? (float)$input['accuracy_m'] : null);

if ($emergencyType === '' || strlen($description) < 5 || $latitude === null || $longitude === null) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Missing required incident fields or GPS coordinates.']);
    exit;
}

$photoFilename = null;
$photoData = null;
if (!empty($_FILES['photo']['tmp_name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
    $photoFilename = basename($_FILES['photo']['name']);
    $photoData = file_get_contents($_FILES['photo']['tmp_name']);
}

try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("
        INSERT INTO public.emergency_incidents
            (emergency_type, description, persons_affected, latitude, longitude, gps_accuracy, photo_filename, photo_data, status)
        VALUES
            (:emergency_type, :description, :persons_affected, :latitude, :longitude, :gps_accuracy, :photo_filename, :photo_data, 'Reported')
        RETURNING incident_id, emergency_type, description, persons_affected, latitude, longitude, gps_accuracy, photo_filename, status, reported_at, updated_at
    ");
    $stmt->bindValue(':emergency_type', $emergencyType);
    $stmt->bindValue(':description', $description);
    $stmt->bindValue(':persons_affected', $personsAffected, PDO::PARAM_INT);
    $stmt->bindValue(':latitude', $latitude);
    $stmt->bindValue(':longitude', $longitude);
    $stmt->bindValue(':gps_accuracy', $gpsAccuracy);
    $stmt->bindValue(':photo_filename', $photoFilename);
    $stmt->bindValue(':photo_data', $photoData, $photoData !== null ? PDO::PARAM_LOB : PDO::PARAM_NULL);
    $stmt->execute();

    $incident = $stmt->fetch();
    http_response_code(201);
    echo json_encode(['success' => true, 'incident' => $incident]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
