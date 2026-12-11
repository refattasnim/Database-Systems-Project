<?php
// ============================================================
// steps.php  -  what happens when the user presses a button.
//
// The booking has 3 steps (same as the Java program):
//   1 customer   name, mobile, email, address
//   2 trip       destination, date, vehicle, seats, hotel, rooms
//   3 confirm    check everything, then save
// After saving, the "done" page shows the receipt.
//
// $booking is the array that remembers all answers (kept in the session).
// ============================================================

// This is the "traffic police": it looks at WHICH step sent the form and calls the right function.
// Every submit_xxx() function ends with go(...) which redirects and exits,
// so the code never "falls through" to the next case.
function handle_post($pdo, array &$booking, $step)
{
    switch ($step) {
        case 'customer': submit_customer($booking);
        case 'trip':     submit_trip($pdo, $booking);
        case 'confirm':  submit_confirm($pdo, $booking);
        case 'view':     submit_view($pdo);
    }
    go('menu');          // unknown step: go back to the dashboard
}

// ------------------------------------------------------------
// Step 1: customer details
// Checks in this order: name, mobile, email, address.
// ------------------------------------------------------------
function submit_customer(array &$booking)
{
    // Read the form. trim() removes spaces at both ends; ?? '' = use empty text if the field is missing.
    $name    = trim($_POST['name'] ?? '');
    $digits  = clean_mobile($_POST['mobile'] ?? '');
    $email   = strtolower(trim($_POST['email'] ?? ''));    // email is always made small letters
    $address = trim($_POST['address'] ?? '');

    // Keep what was typed, even if it is wrong, so the boxes are not emptied.
    $booking['name']    = $name;
    $booking['mobile']  = ($digits === '') ? '' : full_mobile($digits);
    $booking['email']   = $email;
    $booking['address'] = $address;

    // Validate one thing at a time; show only the FIRST problem found.
    // flash(message, type, id of the box to put the cursor in)
    $phoneProblem = mobile_problem($digits);
    if ($name === '') {
        flash('Name cannot be empty!', 'err', 'name');
    } elseif ($phoneProblem !== null) {
        flash('Please check the mobile number: ' . $phoneProblem . '.', 'err', 'mobile');
    } elseif (!valid_gmail($email)) {
        flash('Invalid email! Use only small letters and numbers, and end with @gmail.com.', 'err', 'email');
    } elseif ($address === '') {
        flash('Address cannot be empty!', 'err', 'address');
    } else {
        // All good.
        // "Edit" on the confirm page sends the person back here: return to the confirm page.
        $next = !empty($_SESSION['from_summary']) ? 'confirm' : 'trip';
        unset($_SESSION['from_summary']);
        go($next);
    }
    go('customer');      // there was an error: show the same page again
}

// ------------------------------------------------------------
// Step 2: trip details
// ------------------------------------------------------------

// A whole number from the form (0 if it is not a number).
function post_int($key)
{
    $value = trim($_POST[$key] ?? '');
    // only 1 to 8 digits are accepted; anything else (letters, minus, empty) becomes 0
    return preg_match('/^\d{1,8}$/', $value) ? (int)$value : 0;
}

// Copies the trip answers from the form into $booking (like TripStep.keepTripInput).
function keep_trip_input($pdo, array &$booking)
{
    // Date: becomes null if it is not a real date
    $booking['date'] = parse_date(trim($_POST['date'] ?? ''));

    // Destination: accepted only if it really exists in the database (stops fake values)
    $dest = $_POST['dest'] ?? '';
    $booking['dest'] = in_array($dest, get_destinations($pdo), true) ? $dest : null;

    // Vehicle: must be Bus, Train or Plane
    $vehicle = $_POST['vehicle'] ?? '';
    $booking['vehicle'] = in_array($vehicle, VEHICLES, true) ? $vehicle : null;

    $booking['seats'] = post_int('seats');

    // Rooms: keep only the room types that have 1 or more rooms, e.g. ['Single' => 2]
    $booking['rooms'] = [];
    foreach (ROOM_TYPES as $type) {
        $qty = post_int('room_' . strtolower($type));
        if ($qty > 0) {
            $booking['rooms'][$type] = $qty;
        }
    }

    // The hotel must belong to the chosen destination: we look for it in that destination's hotel list.
    $booking['hotel_id'] = 0;
    $booking['hotel']    = null;
    if ($booking['dest'] !== null) {
        foreach (get_hotels($pdo, $booking['dest']) as $hotel) {
            if ((int)$hotel['id'] === post_int('hotel')) {
                $booking['hotel_id'] = (int)$hotel['id'];
                $booking['hotel']    = $hotel['hotel'];
            }
        }
    }
}

function submit_trip($pdo, array &$booking)
{
    keep_trip_input($pdo, $booking);     // first save what the user chose

    // The Back button has name="act" value="back"
    if (($_POST['act'] ?? '') === 'back') {
        go('customer');
    }

    // ----- CHECK 1: is everything chosen? (stop at the first problem) -----
    if ($booking['date'] === null) {
        flash('Please select a valid travel date.', 'err', 'date');
        go('trip');
    }
    if ($booking['date'] < today_bd()) {
        flash('Past dates are not allowed! Please select today or a future date.', 'err', 'date');
        go('trip');
    }
    if ($booking['dest'] === null) {
        flash('Please select a destination.', 'err', 'dest');
        go('trip');
    }
    if ($booking['vehicle'] === null) {
        flash('Please choose a vehicle (Bus, Train or Plane).', 'err', 'vtile-first');
        go('trip');
    }
    if ($booking['seats'] < 1) {
        flash('Please choose at least 1 seat.', 'err', 'seats');
        go('trip');
    }
    if ($booking['hotel_id'] === 0) {
        flash('Please select a hotel.', 'err', 'hotel');
        go('trip');
    }
    if (array_sum($booking['rooms']) < 1) {
        flash('Please book at least one room.', 'err', 'room-single');
        go('trip');
    }

    // ----- CHECK 2: ask the database one more time: are the seats and rooms still free?
    $left = availability($pdo, $booking['date'], $booking['dest'], $booking['hotel_id']);
    $seatsLeft = $left['seats'][array_search($booking['vehicle'], VEHICLES, true)];
    if ($seatsLeft < 1) {
        flash('No ' . $booking['vehicle'] . ' seats available on ' . dmy($booking['date']) . '. Please choose another vehicle or date.', 'err', 'vtile-first');
        go('trip');
    }
    if ($booking['seats'] > $seatsLeft) {
        flash('Only ' . $seatsLeft . ' ' . $booking['vehicle'] . ' seats are available.', 'err', 'seats');
        go('trip');
    }
    foreach (ROOM_TYPES as $i => $type) {
        if (($booking['rooms'][$type] ?? 0) > $left['rooms'][$i]) {
            flash('Only ' . $left['rooms'][$i] . ' ' . $type . ' rooms are available in ' . $booking['hotel'] . '.', 'err', 'room-' . strtolower($type));
            go('trip');
        }
    }

    go('confirm');       // everything is OK: show the confirmation page
}

// ------------------------------------------------------------
// Step 3: confirmation page (Edit buttons, Confirm button)
// ------------------------------------------------------------
function submit_confirm($pdo, array &$booking)
{
    $action = $_POST['act'] ?? '';       // which button was pressed

    if ($action === 'edit_customer') {
        // remember that we came from the summary, so after editing we return to it
        $_SESSION['from_summary'] = true;
        go('customer');
    }
    if ($action === 'edit_trip') {
        go('trip');
    }

    // Any other button = "Confirm booking": save everything in the database
    try {
        $bookingId = save_booking($pdo, $booking);
    } catch (Exception $e) {
        // Seats or rooms were just taken: back to the trip page, keep the answers.
        flash($e->getMessage());
        go('trip');
    }
    $_SESSION['bid'] = $bookingId;       // remember the new ID for the receipt page
    $booking = [];                       // clear the answers (booking is finished)
    go('done');
}

// ------------------------------------------------------------
// View a booking by its ID
// ------------------------------------------------------------
function submit_view($pdo)
{
    $id = strtoupper(trim($_POST['v'] ?? ''));     // "bk12345" works the same as "BK12345"
    $stmt = $pdo->prepare("SELECT 1 FROM bookings WHERE booking_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetch()) {                          // a row came back = the booking exists
        $_SESSION['show'] = $id;
        go('details');
    }
    flash('Booking ID not found!');                // not found: show a red message
    go('result');
}

// ------------------------------------------------------------
// A page needs the answers of the earlier steps. If they are missing
// (for example the session ended), go back to the step that has them.
// ------------------------------------------------------------
function guard_step(array $booking, $step)
{
    // Are all customer answers / trip answers present?
    $hasCustomer = !empty($booking['name']) && !empty($booking['mobile']) && !empty($booking['email']) && !empty($booking['address']);
    $hasTrip     = !empty($booking['date']) && !empty($booking['dest']) && !empty($booking['vehicle'])
                && !empty($booking['seats']) && !empty($booking['hotel_id']) && !empty($booking['rooms']);

    // Trip page needs the customer name; Confirm page needs both customer and trip data
    if ($step === 'trip' && empty($booking['name'])) {
        go('customer');
    }
    if ($step === 'confirm' && !$hasCustomer) {
        go('customer');
    }
    if ($step === 'confirm' && !$hasTrip) {
        go('trip');
    }
}

// ------------------------------------------------------------
// Saves the booking in the database. Throws an Exception if
// someone else took the seats/rooms a moment ago.
// All inserts are in one "transaction": either all are saved or none.
// ------------------------------------------------------------
function save_booking($pdo, $booking)
{
    // calc_cost() returns 4 values; [3] = the total price
    $total = calc_cost($booking['seats'], $booking['vehicle'], $booking['rooms'])[3];

    try {
        $pdo->beginTransaction();            // START: nothing is permanent until commit()

        // Lock this destination's hotels so two people cannot book the same seat together.
        $pdo->prepare("SELECT id FROM hotels WHERE destination = ? FOR UPDATE")->execute([$booking['dest']]);

        // Check once more that seats and rooms are still free
        // (someone may have booked while this user was on the confirm page).
        $left = availability($pdo, $booking['date'], $booking['dest'], $booking['hotel_id']);
        if ($booking['seats'] > $left['seats'][array_search($booking['vehicle'], VEHICLES, true)]) {
            throw new Exception('Sorry! The seats were just taken by another booking. Booking cancelled.');
        }
        foreach (ROOM_TYPES as $i => $type) {
            if (($booking['rooms'][$type] ?? 0) > $left['rooms'][$i]) {
                throw new Exception('Sorry! The rooms were just taken by another booking. Booking cancelled.');
            }
        }

        // Make a new unique ID like BK12345: pick a random number, repeat if it already exists
        do {
            $id = 'BK' . random_int(10000, 99999);
            $check = $pdo->prepare("SELECT 1 FROM bookings WHERE booking_id = ?");
            $check->execute([$id]);
        } while ($check->fetch());

        // Save the main booking row (prepared statement: the ? are filled safely)
        $pdo->prepare("INSERT INTO bookings
                (booking_id, booking_date, name, mobile, email, address, destination, vehicle, seats, hotel_id, total_price)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$id, $booking['date'], $booking['name'], $booking['mobile'], $booking['email'],
                       $booking['address'], $booking['dest'], $booking['vehicle'], $booking['seats'],
                       $booking['hotel_id'], $total]);

        // Save one row per room type (Single / Double / Family) in booking_rooms
        $insertRoom = $pdo->prepare("INSERT INTO booking_rooms (booking_id, room_type, qty) VALUES (?,?,?)");
        foreach ($booking['rooms'] as $type => $qty) {
            $insertRoom->execute([$id, $type, $qty]);
        }

        $pdo->commit();                      // END: make everything permanent
        return $id;                          // give the new Booking ID back to the caller

    } catch (Exception $e) {
        // Something went wrong: undo everything (no half-saved booking)
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;   // pass the error up so the caller can show it
    }
}