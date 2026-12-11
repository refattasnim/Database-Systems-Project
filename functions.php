<?php
// ============================================================
// functions.php  -  the "brain" helpers:
//   prices, date helpers, input checks (validation),
//   database questions (availability), price calculation,
//   session helpers and text helpers.
// (Same rules as the Java version: Booking.java, Validator.java, BookingDAO.java)
// ============================================================

// ---------- Prices (change them here) ----------
// const = a value that never changes while the program runs.
const VEHICLE_PRICE = ['Bus' => 500, 'Train' => 800, 'Plane' => 3000];        // BDT per seat
const ROOM_PRICE    = ['Single' => 2000, 'Double' => 3500, 'Family' => 5000]; // BDT per room

// Which column of the "hotels" table holds the capacity (total seats / rooms)
const VEHICLE_COLUMN = ['Bus' => 'bus_seats', 'Train' => 'train_seats', 'Plane' => 'plane_seats'];
const ROOM_COLUMN    = ['Single' => 'single_rooms', 'Double' => 'double_rooms', 'Family' => 'family_rooms'];

// Lists of names, always in this order (index 0 = Bus, 1 = Train, 2 = Plane)
const VEHICLES   = ['Bus', 'Train', 'Plane'];
const ROOM_TYPES = ['Single', 'Double', 'Family'];

// ---------- Date helpers ----------

// Today's date in Bangladesh time, like 2026-12-06
function today_bd()
{
    return (new DateTime('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
}

// Change the date style for display:  2026-12-06  ->  06-12-2026
function dmy($date)
{
    return date('d-m-Y', strtotime($date));
}

// Accepts 2026-12-06 (calendar box) or 06-12-2026 (typed).
// Returns 'Y-m-d', or null if it is not a real date (like 31-02-2026).
function parse_date($text)
{
    // Pattern 1: yyyy-mm-dd   ($m holds the matched parts)
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $m)) {
        $year = (int)$m[1]; $month = (int)$m[2]; $day = (int)$m[3];
    // Pattern 2: dd-mm-yyyy
    } elseif (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $text, $m)) {
        $year = (int)$m[3]; $month = (int)$m[2]; $day = (int)$m[1];
    } else {
        return null;                                 // neither pattern matched
    }
    // checkdate() knows month lengths and leap years
    if ($year < 1 || !checkdate($month, $day, $year)) {
        return null;
    }
    return sprintf('%04d-%02d-%02d', $year, $month, $day);   // always return the same style
}

// ---------- Input checks (Validator.java) ----------

// Cleans a mobile number: keeps only digits, removes a leading 880 (country code)
// or 0, and keeps at most 10 digits.
// +8801712345678, 01712345678 and 1712-345678 all become 1712345678.
function clean_mobile($raw)
{
    $s = preg_replace('/[^0-9]/', '', (string)$raw);          // remove everything that is not a digit
    // Starts with 880 AND (is too long OR the user typed "+") -> it is the country code, remove it
    if (strncmp($s, '880', 3) === 0 && (strlen($s) > 10 || strncmp(trim($raw), '+', 1) === 0)) {
        $s = (string)substr($s, 3);
    }
    // Remove the leading 0 of 01712...
    if (strncmp($s, '0', 1) === 0) {
        $s = (string)substr($s, 1);
    }
    // Never more than 10 digits
    if (strlen($s) > 10) {
        $s = substr($s, 0, 10);
    }
    return $s;
}

// What is wrong with the number? Returns a message, or null when it is fine.
// Rule: 10 digits after +880, first digit 1, second digit 3..9 (operators 013 - 019).
function mobile_problem($digits)
{
    if ($digits === '') {
        return 'Enter your mobile number';
    }
    if ($digits[0] !== '1') {                                  // must begin with 1 (as in 01...)
        return 'A Bangladesh mobile number starts with 01';
    }
    if (strlen($digits) >= 2 && ($digits[1] < '3' || $digits[1] > '9')) {   // operator code check
        return 'Operator code must be 013 - 019 (for example 017, 018, 019)';
    }
    $missing = 10 - strlen($digits);                           // how many digits are still missing
    if ($missing > 0) {
        return $missing . ' more digit' . ($missing == 1 ? '' : 's') . ' needed';
    }
    return null;                                               // null = no problem
}

// The number as it is saved in the database, e.g. 01712345678
function full_mobile($digits)
{
    return '0' . $digits;
}

// Email rule: only small letters and numbers, then @gmail.com
function valid_gmail($email)
{
    return (bool)preg_match('/^[a-z0-9]+@gmail\.com$/', $email);
}

// ---------- Questions to the database ----------

// All destination names (Cox Bazar, Sundarban ...) in the order they were added.
function get_destinations($pdo)
{
    // GROUP BY removes repeats (many hotels share one destination)
    $sql = "SELECT destination FROM hotels GROUP BY destination ORDER BY MIN(id)";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);     // a simple list of names
}

// All hotels of one destination.
function get_hotels($pdo, $destination)
{
    // prepare() + "?" = a prepared statement: protects against SQL injection
    $stmt = $pdo->prepare("SELECT * FROM hotels WHERE destination = ? ORDER BY id");
    $stmt->execute([$destination]);                            // the value replaces the "?"
    return $stmt->fetchAll();
}

// Every destination with its hotels:
//   ['Cox Bazar' => [['id' => 1, 'name' => '...'], ...], ...]
// (the Trip page uses it to fill the hotel list without reloading)
function get_hotel_map($pdo)
{
    $map = [];
    foreach ($pdo->query("SELECT id, destination, hotel FROM hotels ORDER BY id")->fetchAll() as $row) {
        $map[$row['destination']][] = ['id' => (int)$row['id'], 'name' => $row['hotel']];
    }
    return $map;
}

// Live availability on one date.
//   seats left = total seats of the destination's hotels - seats already booked that day (per vehicle)
//   rooms left = rooms of the chosen hotel - rooms already booked that day (per room type)
// Returns ['seats' => [bus, train, plane], 'rooms' => [single, double, family]]. Never negative.
function availability($pdo, $date, $destination, $hotelId)
{
    $seats = [0, 0, 0];                                        // [Bus, Train, Plane]
    $rooms = [0, 0, 0];                                        // [Single, Double, Family]
    $hotels = get_hotels($pdo, $destination);

    // Step 1: add up the total seats of all hotels in this destination
    foreach ($hotels as $hotel) {
        foreach (VEHICLES as $i => $vehicle) {
            $seats[$i] += (int)$hotel[VEHICLE_COLUMN[$vehicle]];
        }
    }
    // Step 2: subtract the seats already booked on this date (per vehicle)
    $stmt = $pdo->prepare("SELECT vehicle, SUM(seats) FROM bookings
                           WHERE booking_date = ? AND destination = ? GROUP BY vehicle");
    $stmt->execute([$date, $destination]);
    foreach ($stmt->fetchAll(PDO::FETCH_NUM) as $row) {
        $i = array_search($row[0], VEHICLES, true);            // position of "Bus"/"Train"/"Plane"
        if ($i !== false) {
            $seats[$i] -= (int)$row[1];
        }
    }

    // Step 3: if a hotel is chosen, start from that hotel's room capacity
    if ($hotelId > 0) {
        foreach ($hotels as $hotel) {
            if ((int)$hotel['id'] === (int)$hotelId) {
                foreach (ROOM_TYPES as $i => $type) {
                    $rooms[$i] = (int)$hotel[ROOM_COLUMN[$type]];
                }
            }
        }
        // ... and subtract the rooms already booked in that hotel on that date
        $stmt = $pdo->prepare("SELECT r.room_type, SUM(r.qty)
                               FROM booking_rooms r
                               JOIN bookings b ON b.booking_id = r.booking_id
                               WHERE b.booking_date = ? AND b.hotel_id = ? GROUP BY r.room_type");
        $stmt->execute([$date, $hotelId]);
        foreach ($stmt->fetchAll(PDO::FETCH_NUM) as $row) {
            $i = array_search($row[0], ROOM_TYPES, true);
            if ($i !== false) {
                $rooms[$i] -= (int)$row[1];
            }
        }
    }

    // Step 4: never return a negative number
    for ($i = 0; $i < 3; $i++) {
        $seats[$i] = max(0, $seats[$i]);
        $rooms[$i] = max(0, $rooms[$i]);
    }
    return ['seats' => $seats, 'rooms' => $rooms];
}

// ---------- Price calculation ----------
// Returns [transport cost, discount, room cost, total].
// 7 or more seats = 10% discount on transport. Rooms never get a discount.
function calc_cost($seats, $vehicle, $rooms)
{
    $transport = $seats * VEHICLE_PRICE[$vehicle];                   // seats x price per seat
    $discount  = ($seats >= 7) ? intdiv($transport * 10, 100) : 0;   // 10% (whole number)

    $roomCost = 0;
    foreach ($rooms as $type => $qty) {                              // e.g. 'Single' => 2
        $roomCost += $qty * ROOM_PRICE[$type];
    }

    return [$transport, $discount, $roomCost, $roomCost + $transport - $discount];
}

// ---------- Session helpers ----------
// $_SESSION['step'] = which page is shown now (customer, trip, confirm, done ...)
// $_SESSION['b']    = the answers so far (we call it $booking)

// Save a message to show on the NEXT page.  $type is 'err' (red) or 'ok' (green).
// $field = id of the box that has the mistake: the next page puts the cursor there.
function flash($message, $type = 'err', $field = '')
{
    $_SESSION['flash'] = [$type, $message];
    unset($_SESSION['focus']);
    if ($field !== '') {
        $_SESSION['focus'] = $field;
    }
}

// Go to another step and reload the page (so a refresh does not re-send the form).
// This is the Post/Redirect/Get pattern.
function go($step)
{
    $_SESSION['step'] = $step;
    header('Location: index.php');
    exit;
}

// ---------- Text helpers ----------

// Makes "Single x 2, Family x 1"  (or "none") from the rooms array
function rooms_text($rooms)
{
    if (empty($rooms)) {
        return 'none';
    }
    $parts = [];
    foreach ($rooms as $type => $qty) {
        $parts[] = "$type x $qty";
    }
    return implode(', ', $parts);                                    // join with commas
}
