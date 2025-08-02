<?php
require __DIR__ . '/../vendor/autoload.php';

use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;
use PhpMqtt\Client\MqttClient;

// --- Configuration ---
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { exit(0); }

$jwt_secret_key = 'your-super-secret-key-for-jwt';
$mqtt_broker   = '127.0.0.1'; // Use the reliable IP for localhost
$mqtt_port     = 1883;
$mqtt_topic    = 'enrollments/success';

// 1. --- JWT Authentication ---
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    http_response_code(401);
    echo json_encode(['error' => 'Authorization token not found.']);
    exit();
}
$token = $matches[1];

try {
    $decoded = JWT::decode($token, new Key($jwt_secret_key, 'HS256'));
    $user_email = $decoded->data->email;
    $user_name = $decoded->data->name;
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid or expired token. Please log in again.']);
    exit();
}

// 2. --- Enrollment Logic ---
$input = json_decode(file_get_contents('php://input'), true);
$courseId = $input['courseId'] ?? '';
if (empty($courseId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Course ID is required.']);
    exit();
}

// 3. --- Publish Event to MQTT ---
try {
    $mqtt = new MqttClient($mqtt_broker, $mqtt_port, 'enrollment-publisher');
    $mqtt->connect();
    
    $payload = json_encode([
        'user_email' => $user_email,
        'user_name' => $user_name,
        'courseId' => $courseId,
        'timestamp' => date('c')
    ]);
    $mqtt->publish($mqtt_topic, $payload, 0);
    $mqtt->disconnect();
    
    echo json_encode(['message' => "Successfully enrolled in {$courseId}. A confirmation will be sent."]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not process enrollment event. Is the MQTT broker running?']);
}