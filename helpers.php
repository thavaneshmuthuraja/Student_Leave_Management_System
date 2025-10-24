<?php
// This file will contain reusable helper functions for our application.

/**
 * Converts a timestamp into a human-readable "time ago" string.
 * E.g., "just now", "5 minutes ago", "1 hour ago", "2 days ago", "3 weeks ago".
 *
 * @param string|null $datetime_string The timestamp from the database (e.g., '2023-10-27 10:30:00').
 * @return string The formatted "time ago" string.
 */
function format_time_ago($datetime_string) {
    if ($datetime_string === null) {
        return 'N/A';
    }

    // We already set the timezone in config.php, so new DateTime() will use it.
    try {
        $now = new DateTime();
        $ago = new DateTime($datetime_string);
    } catch (Exception $e) {
        // Handle cases where the date string might be invalid
        return 'Invalid date';
    }
    
    $diff = $now->diff($ago);

    // The diff object has properties for years, months, days, etc.
    // We can check them in order from largest to smallest.
    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $time_strings = [
        'y' => 'year', 'm' => 'month', 'w' => 'week', 'd' => 'day',
        'h' => 'hour', 'i' => 'minute', 's' => 'second',
    ];

    foreach ($time_strings as $key => $value) {
        if ($diff->$key) {
            $period = $diff->$key . ' ' . $value . ($diff->$key > 1 ? 's' : '');
            return $period . ' ago';
        }
    }

    // If we get here, it was less than a second ago.
    return 'just now';
}

// You can add other helper functions here in the future!

?>