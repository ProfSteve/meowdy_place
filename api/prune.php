<?php
// api/prune.php
// Automatically prune expired messages on request (index-backed via idx_messages_expires_at)

if (!function_exists('prune_expired_messages')) {
    function prune_expired_messages($db_connection): int {
        if (!$db_connection) {
            return 0;
        }
        $res = @pg_query($db_connection, 'DELETE FROM geonotes.messages WHERE expires_at <= NOW()');
        if (!$res) {
            error_log('Prune expired messages failed: ' . pg_last_error($db_connection));
            return 0;
        }
        return pg_affected_rows($res);
    }
}
