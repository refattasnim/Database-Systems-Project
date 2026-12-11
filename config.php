<?php
// ============================================================
// config.php  -  database settings + database connection
// ------------------------------------------------------------
// PURPOSE : Connect PHP to the MySQL database once, at the start.
//           The connection object is called $pdo and every other
//           file uses it to read / write data.
// NOTE    : On XAMPP (localhost) the default user is "root" and
//           the password is empty. Here the values are for the
//           online host (InfinityFree).
// ============================================================

// ---------- Connection details ----------
$DB_HOST = 'localhost';        // address of the MySQL server
$DB_NAME = 'travel_agency';     // name of the database
$DB_USER = 'root';                   // database username
$DB_PASS = '';                     // database password (keep it secret!)

// ---------- Try to connect ----------
// PDO = PHP Data Objects, the safe, modern way to talk to MySQL.
try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        // If an SQL query fails, throw an Exception (so we can catch it with try/catch)
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Every row we read comes as an array with column names: $row['name']
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Run this SQL right after connecting: use Bangladesh time (UTC+6),
        // so the "Booked on" time in the receipt is correct.
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+06:00'",
    ]);
} catch (PDOException $e) {
    // The connection failed (wrong password, MySQL stopped ...).
    // Show a friendly error page instead of a blank white screen.
    http_response_code(500);                                   // 500 = server error
    header_html('Database error', 'dash', 'Travel Agency Booking System');   // page top (from layout.php)
    echo '<div class="alert err">Database error: ' . h($e->getMessage()) . '</div>';  // h() = safe text
    echo '<p class="hint">Check that MySQL is running in XAMPP and that schema.sql has been imported.</p>';
    echo '<a class="btn" href="index.php?go=menu">Try again</a>';
    footer_html();                                             // page bottom (from layout.php)
    exit;                                                      // stop the program here
}
