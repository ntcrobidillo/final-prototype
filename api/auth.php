<?php
require __DIR__ . '/../vendor/autoload.php';

use \Firebase\JWT\JWT;

// --- Configuration ---
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { exit(0); }

$users_file = __DIR__ . '/../data/users.json';
$jwt_secret_key = 'your-super-secret-key-for-jwt';

// --- Helper Functions ---
function getUsers($file) {
    if (!file_exists($file) || filesize($file) === 0) return [];
    return json_decode(file_get_contents($file), true);
}
function saveUsers($file, $users) {
    file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT));
}

// --- Main Logic ---
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$email = $input['email'] ?? '';
$password = $input['password'] ?? '';

$users = getUsers($users_file);

if ($action === 'register') {
    if (isset($users[$email])) {
        http_response_code(409); // Conflict
        echo json_encode(['error' => 'User with this email already exists.']);
        exit();
    }
    $users[$email] = [
        'name' => $input['name'],
        'passwordHash' => password_hash($password, PASSWORD_DEFAULT)
    ];
    saveUsers($users_file, $users);
    echo json_encode(['message' => 'Registration successful. Please log in.']);

} elseif ($action === 'login') {
    if (!isset($users[$email]) || !password_verify($password, $users[$email]['passwordHash'])) {
        http_response_code(401); // Unauthorized
        echo json_encode(['error' => 'Invalid email or password.']);
        exit();
    }

    $payload = [
        "iat" => time(),
        "exp" => time() + 3600, // 1 hour expiration
        "data" => [ "email" => $email, "name" => $users[$email]['name'] ]
    ];
    $token = JWT::encode($payload, $jwt_secret_key, 'HS256');

    echo json_encode([ 'message' => 'Login successful.', 'token' => $token, 'name' => $users[$email]['name'] ]);

} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action specified.']);
}