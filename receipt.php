<?php
// ============================================================
// receipt.php  -  prints the booking confirmation (voucher)
// Returns false if the booking ID does not exist.
// ============================================================

function show_receipt($pdo, $id)
{
    // 1. Load the booking (+ hotel name) and its rooms
    // JOIN = combine two tables: bookings (b) and hotels (h) are linked by hotel_id
    $stmt = $pdo->prepare("SELECT b.*, h.hotel FROM bookings b JOIN hotels h ON h.id = b.hotel_id WHERE b.booking_id = ?");
    $stmt->execute([$id]);
    $r = $stmt->fetch();                 // one row = the booking
    if (!$r) {
        return false;                    // no such Booking ID
    }

    // The rooms are in a separate table (a booking can have several room types)
    $stmt = $pdo->prepare("SELECT room_type, qty FROM booking_rooms WHERE booking_id = ?");
    $stmt->execute([$id]);
    $rooms = $stmt->fetchAll();

    // 2. Prepare the values we print
    // $transport = seats x price, $discount = 10% when 7+ seats (same rule as calc_cost())
    $pricePerSeat  = VEHICLE_PRICE[$r['vehicle']];
    $transport     = $r['seats'] * $pricePerSeat;
    $discount      = ($r['seats'] >= 7) ? intdiv($transport * 10, 100) : 0;
    $bookedOn      = date('d-m-Y h:i A', strtotime($r['created_at']));
    $travelDate    = dmy($r['booking_date']);

    // Make the text "Single x 2, Family x 1"
    $roomParts = [];
    foreach ($rooms as $room) {
        $roomParts[] = $room['room_type'] . ' x ' . $room['qty'];
    }
    $roomsText = implode(', ', $roomParts);

    // Payment table rows (used by both layouts below)
    $transportRow = h($r['vehicle']) . ' x ' . h($r['seats']) . ' @ ' . $pricePerSeat;
    $roomRows = '';   // one table row per room type
    foreach ($rooms as $room) {
        $label = h($room['room_type']) . ' room x ' . h($room['qty']) . ' @ ' . ROOM_PRICE[$room['room_type']];
        $cost  = $room['qty'] * ROOM_PRICE[$room['room_type']];
        $roomRows .= '<tr><td>' . $label . '</td><td>' . $cost . ' BDT</td></tr>';
    }

    // 3. First layout: the receipt card (shown on the screen)
    // Every value from the database goes through h() so it is safe to print.
    echo '<div class="rcpt"><div class="rh">';
    echo '<div class="rb">Travel<span>Agency</span><small>Booking Confirmation</small></div>';
    echo '<div class="rid"><small>Booking ID</small><b>' . h($r['booking_id']) . '</b></div></div>';
    echo '<div class="rbody">';

    // Column 1: customer
    echo '<div class="rcol"><h4>Customer</h4><div class="rg">';
    echo '<div><span>Name</span><b>' . h($r['name']) . '</b></div>';
    echo '<div><span>Mobile</span><b>' . h($r['mobile']) . '</b></div>';
    echo '<div><span>Email</span><b>' . h($r['email']) . '</b></div>';
    echo '<div><span>Address</span><b>' . h($r['address']) . '</b></div>';
    echo '</div></div>';

    // Column 2: trip
    echo '<div class="rcol"><h4>Trip details</h4><div class="rg">';
    echo '<div><span>Travel date</span><b>' . h($travelDate) . '</b></div>';
    echo '<div><span>Destination</span><b>' . h($r['destination']) . '</b></div>';
    echo '<div><span>Vehicle</span><b>' . h($r['vehicle']) . ' (' . h($r['seats']) . ' seats)</b></div>';
    echo '<div><span>Hotel</span><b>' . h($r['hotel']) . '</b></div>';
    echo '<div class="full"><span>Rooms</span><b>' . h($roomsText) . '</b></div>';
    echo '</div></div>';

    // Column 3: payment table
    echo '<div class="rcol"><h4>Payment</h4><table class="pay">';
    echo '<tr><td>' . $transportRow . '</td><td>' . $transport . ' BDT</td></tr>';
    if ($discount) {                     // show the discount row only when there is one
        echo '<tr><td>Transport discount (10%)</td><td>- ' . $discount . ' BDT</td></tr>';
    }
    echo $roomRows;
    echo '<tr class="tot"><td>Total</td><td>' . h($r['total_price']) . ' BDT</td></tr>';
    echo '</table></div></div>';

    echo '<div class="rf">Booked on ' . h($bookedOn) . ' &middot; Please keep this voucher and show your Booking ID at check-in.</div></div>';

    // 4. Second layout: the simple A4 voucher (same lines as the Java VoucherPrinter, shown only when printing)
    // class "vwrap" is hidden on screen and visible only when printing (see style.css)
    echo '<div class="vwrap">';
    echo '<div class="vt">Travel Agency</div><div class="vs">Booking Voucher</div>';
    echo '<div class="vi">Booking ID: ' . h($r['booking_id']) . '</div><div class="vl"></div>';

    echo '<div class="vsec">CUSTOMER</div>';
    echo voucher_field('Name', $r['name']) . voucher_field('Mobile', $r['mobile'])
       . voucher_field('Email', $r['email']) . voucher_field('Address', $r['address']);

    echo '<div class="vsec">TRIP</div>';
    echo voucher_field('Travel date', $travelDate) . voucher_field('Destination', $r['destination'])
       . voucher_field('Vehicle', $r['vehicle'] . ' (' . $r['seats'] . ' seats)')
       . voucher_field('Hotel', $r['hotel']) . voucher_field('Rooms', $roomsText);

    // Total cost of all rooms (for the PAYMENT section)
    $roomCost = 0;
    foreach ($rooms as $room) {
        $roomCost += $room['qty'] * ROOM_PRICE[$room['room_type']];
    }
    echo '<div class="vsec">PAYMENT</div>';
    echo voucher_field('Transport', $transport . ' BDT');
    if ($discount) {
        echo voucher_field('Discount (10%)', '- ' . $discount . ' BDT');
    }
    echo voucher_field('Rooms', $roomCost . ' BDT');
    echo '<div class="vl thin"></div>';
    echo voucher_field('TOTAL', $r['total_price'] . ' BDT');

    echo '<div class="vn">Booked on ' . h($bookedOn) . '. Please show your Booking ID at check-in.</div>';
    echo '</div>';

    return true;                         // true = the receipt was shown
}

// One "label .... value" line in the voucher
function voucher_field($label, $value)
{
    return '<div class="vr"><span>' . h($label) . '</span><b>' . h($value) . '</b></div>';
}