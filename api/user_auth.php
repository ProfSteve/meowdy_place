<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

function send_response(string $status, string $message, int $code = 200, array $extra = []): void {
    http_response_code($code);
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_response('error', 'Method not allowed.', 405);
}

$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    send_response('error', 'Malformed JSON: ' . json_last_error_msg(), 400);
}

if (!isset($data['action'], $data['username'], $data['password'])) {
    send_response('error', 'Missing required fields.', 400);
}

$action = strtolower(trim((string)$data['action']));
$username = trim((string)$data['username']);
$password = (string)$data['password'];

if ($username === '' || $password === '') {
    send_response('error', 'Username and password cannot be empty.', 400);
}

if ($action === 'signup') {
    $action = 'register';
}

if (!in_array($action, ['login', 'register'], true)) {
    send_response('error', 'Invalid action type.', 400);
}

if ($action === 'register') {
    if (strlen($password) < 8) {
        send_response('error', 'Password must be at least 8 characters.', 400);
    }

    $displayPublic = trim((string)($data['displayNamePublic'] ?? $username));
    $displayPrivate = trim((string)($data['displayNamePrivate'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));

    $existing = pg_query_params($db_connection, 'SELECT id FROM geonotes.users WHERE username = $1', [$username]);
    if ($existing && pg_num_rows($existing) > 0) {
        send_response('error', 'Username is already taken.', 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = pg_query_params(
        $db_connection,
        'INSERT INTO geonotes.users (username, password_hash, display_name_public, display_name_private, email)
         VALUES ($1, $2, $3, $4, $5)
         RETURNING id',
        [$username, $hash, $displayPublic !== '' ? $displayPublic : $username, $displayPrivate !== '' ? $displayPrivate : null, $email !== '' ? $email : null]
    );

    if (!$insert) {
        error_log('User registration failed: ' . pg_last_error($db_connection));
        send_response('error', 'Registration failed.', 500);
    }

    $user_id = (int) pg_fetch_result($insert, 0, 'id');
    session_regenerate_id(true);
    $_SESSION['username'] = $username;
    $_SESSION['user_id'] = $user_id;

    send_response('success', 'Account created successfully.', 201, ['user_id' => $user_id]);
}

// Login flow
$res = pg_query_params(
    $db_connection,
    'SELECT id, username, password_hash FROM geonotes.users WHERE username = $1',
    [$username]
);

if (!$res) {
    error_log('Login query failed: ' . pg_last_error($db_connection));
    send_response('error', 'Authentication error.', 500);
}

$user = pg_fetch_assoc($res);
if (!$user || !password_verify($password, $user['password_hash'])) {
    send_response('error', 'Invalid username or password.', 401);
}

$user_id = (int) $user['id'];
session_regenerate_id(true);
$_SESSION['username'] = $user['username'];
$_SESSION['user_id'] = $user_id;

send_response('success', 'Logged in successfully.', 200, ['user_id' => $user_id]);