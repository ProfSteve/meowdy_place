<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!isset($_SESSION['user_id'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'You must be logged in.']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Malformed JSON.']);
        exit;
    }

    if (!isset($data['publicName'], $data['privateName'], $data['email'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing one or more required fields.']);
        exit;
    }

    $query = '
        UPDATE geonotes.users
        SET display_name_public = $2,
            display_name_private = $3,
            email = $4
        WHERE id = $1
    ';
    $result = pg_query_params($db_connection, $query, [
        $_SESSION['user_id'],
        trim((string)$data['publicName']),
        trim((string)$data['privateName']),
        trim((string)$data['email'])
    ]);

    if (!$result) {
        error_log('Profile update failed: ' . pg_last_error($db_connection));
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database error.']);
        exit;
    }

    echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully.']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Update Profile – Meowdy Place</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#ff00aa">
  <link rel="manifest" href="../manifest.webmanifest">
  <link rel="apple-touch-icon" href="../icons/icon-192.png">
  <link rel="stylesheet" href="../styles.css">
</head>
<body>
  <header>Profile Settings</header>
  <main>
    <form id="metaUpdateForm">
      <input type="text" name="publicName" placeholder="Public Posting Name" autocomplete="nickname">
      <input type="text" name="privateName" placeholder="Private Group Name" autocomplete="organization">
      <input type="email" name="email" placeholder="Email Address" autocomplete="email">
      <button type="submit">Update Info</button>
    </form>
    <div id="metaStatus"></div>
    <p><a href="../index.php" style="color:#f0a;">Back to Grid</a></p>
  </main>
  <script>
    document.getElementById('metaUpdateForm').addEventListener('submit', async function (e) {
      e.preventDefault();
      const form = e.target;
      const response = await fetch('set_meta.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          publicName: form.publicName.value,
          privateName: form.privateName.value,
          email: form.email.value
        })
      });
      const result = await response.json();
      document.getElementById('metaStatus').textContent =
        result.status === 'success' ? '✅ ' + result.message : '❌ ' + result.message;
    });
  </script>
</body>
</html>