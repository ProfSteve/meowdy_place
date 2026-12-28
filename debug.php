<?php
require_once __DIR__ . '/config.php';

if (getenv('APP_DEBUG') !== 'true') {
    http_response_code(403);
    echo 'Debug dashboard is disabled. Set APP_DEBUG=true in .env to enable.';
    exit;
}

ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>🛠️ Meowdy Place Debug Dashboard</h1>";

function print_table(string $title, string $query, array $params = []): void {
    global $db_connection;
    echo "<h2>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</h2>";
    $res = pg_query_params($db_connection, $query, $params);
    if (!$res) {
        echo "<p style='color:red;'>❌ Query failed: " . htmlspecialchars(pg_last_error($db_connection), ENT_QUOTES, 'UTF-8') . "</p>";
        return;
    }
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    $first = true;
    while ($row = pg_fetch_assoc($res)) {
        if ($first) {
            echo "<tr>";
            foreach ($row as $col => $val) {
                echo "<th>" . htmlspecialchars((string)$col, ENT_QUOTES, 'UTF-8') . "</th>";
            }
            echo "</tr>";
            $first = false;
        }
        echo "<tr>";
        foreach ($row as $val) {
            echo "<td>" . htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8') . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
}

print_table("📜 Recent Messages", '
    SELECT m.id, content, grid_x, grid_y, expires_at, u.username, c.name AS channel
    FROM geonotes.messages m
    LEFT JOIN geonotes.users u ON m.user_id = u.id
    LEFT JOIN geonotes.channels c ON m.channel_id = c.id
    ORDER BY m.created_at DESC
    LIMIT 20
');

print_table("📡 Channels", '
    SELECT id, name, is_public, requires_auth, created_at FROM geonotes.channels ORDER BY id
');

print_table("👥 Channel Members", '
    SELECT cm.user_id, u.username, cm.channel_id, c.name AS channel
    FROM geonotes.channel_members cm
    LEFT JOIN geonotes.users u ON cm.user_id = u.id
    LEFT JOIN geonotes.channels c ON cm.channel_id = c.id
    ORDER BY cm.channel_id
');

print_table("👤 Users", '
    SELECT id, username, created_at FROM geonotes.users ORDER BY id
');