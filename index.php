<?php
// ============================================================
// index.php  -  the ONLY page of the website (the "front controller").
// Open it in the browser:  http://localhost/travelD
//
// How the project is divided (each file has one job):
//   layout.php     header, footer, icons, small form helpers
//   config.php     database settings + connection
//   functions.php  prices, input checks, database questions
//   steps.php      logic: what happens when a button is pressed
//   receipt.php    booking voucher
//   views.php      what is shown for each step
//   style.css      design
//   schema.sql     database tables + hotel data (import once)
//
// Idea: the page never changes its address. We remember in the
// SESSION which "step" the user is on, and draw that step.
// ============================================================

// Start the session: PHP remembers each visitor's data between page loads.
session_start();

// Load all the other files (order matters: config.php uses functions from layout.php)
require 'layout.php';
require 'config.php';
require 'functions.php';
require 'steps.php';
require 'receipt.php';
require 'views.php';

// ------------------------------------------------------------
// PART 1 - AJAX: live seats / rooms for the Trip page.
// The browser's JavaScript calls  index.php?ajax=avail&date=..&dest=..&hotel=..
// and we answer with JSON (data), not with a web page.
// ------------------------------------------------------------
if (($_GET['ajax'] ?? '') === 'avail') {
    session_write_close();                          // release the session lock so other requests are not blocked
    header('Content-Type: application/json');       // tell the browser the answer is JSON
    try {
        $date = parse_date($_GET['date'] ?? '');    // check the date is real, e.g. 2026-12-06
        $dest = $_GET['dest'] ?? '';                // destination name
        // Reject a bad date or a destination that is not in the database
        if ($date === null || !in_array($dest, get_destinations($pdo), true)) {
            http_response_code(400);                // 400 = bad request
            echo json_encode(['error' => 'Invalid date or destination']);
        } else {
            // Good request: count free seats and rooms and send them back
            echo json_encode(availability($pdo, $date, $dest, (int)($_GET['hotel'] ?? 0)));
        }
    } catch (Exception $e) {
        http_response_code(500);                    // database problem
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;                                           // this request ends here (no HTML page)
}

// ------------------------------------------------------------
// PART 2 - Menu links:  index.php?go=book / view / bye / menu
// Each link starts a fresh flow: old answers are cleared.
// ------------------------------------------------------------
if (isset($_GET['go'])) {
    // link word => step name.  Anything else (like "menu") goes to the dashboard.
    $pages = ['book' => 'customer', 'view' => 'view', 'bye' => 'bye'];
    $_SESSION['b'] = [];                            // forget the old booking answers
    unset($_SESSION['from_summary']);               // forget the "came from Edit" flag
    $_SESSION['step'] = $pages[$_GET['go']] ?? 'menu';
    header('Location: index.php');                  // reload with a clean address
    exit;
}

// ------------------------------------------------------------
// PART 3 - Normal page load
// ------------------------------------------------------------
// $booking = all answers so far (stored in the session, so they survive page loads)
// $step    = which page we are on (menu, customer, trip, confirm, done ...)
if (!isset($_SESSION['b'])) {
    $_SESSION['b'] = [];
}
$booking = &$_SESSION['b'];                         // "&" = a reference: changing $booking changes the session
$step    = $_SESSION['step'] ?? 'menu';             // default step is the dashboard

// A form was submitted (a button was pressed): handle it.
// handle_post() always ends with a redirect, so the code below is not reached.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_post($pdo, $booking, $step);
}

// Safety check: if earlier steps are not filled in, send the user back to them
guard_step($booking, $step);

// Otherwise just draw the page for the current step
show_page($pdo, $booking, $step);
