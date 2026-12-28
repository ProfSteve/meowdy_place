<?php
// cleanup_expired.php

// This script is intended to be run as a cron job, not accessed via a web browser.
// Example cron job to run every 5 minutes:
// */5 * * * * /usr/bin/php /path/to/your/project/cleanup_expired.php

echo "Starting cleanup script at " . date('Y-m-d H:i:s') . "\n";

// Use an absolute path to the config file for reliability in cron environments.
require_once __DIR__ . '/config.php';

try {
    // Delete all messages (and related history via CASCADE) where the expiration time has passed.
    $query = 'DELETE FROM geonotes.messages WHERE expires_at <= NOW();';
    
    $result = pg_query($db_connection, $query);

    if ($result) {
        $deleted_count = pg_affected_rows($result);
        echo "Cleanup successful. Deleted " . $deleted_count . " expired messages.\n";
    } else {
        echo "Cleanup failed. Error: " . pg_last_error($db_connection) . "\n";
    }

} catch (Exception $e) {
    echo "An exception occurred: " . $e->getMessage() . "\n";
}

pg_close($db_connection);

echo "Cleanup script finished at " . date('Y-m-d H:i:s') . "\n";
?>
