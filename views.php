<?php
// ============================================================
// views.php  -  what the user SEES for each step.
// show_page() draws the header, then calls the right show_xxx()
// function for the current step, then the footer.
// ============================================================

function show_page($pdo, array $booking, $step)
{
    // Message saved by flash() on the previous request (shown only once, then deleted below)
    $flash = $_SESSION['flash'] ?? null;
    $focus = $_SESSION['focus'] ?? '';      // the box with the mistake
    unset($_SESSION['flash'], $_SESSION['focus']);

    // The 3 booking steps and their place in the progress bar (0, 1, 2)
    // $isBooking = true when the user is inside the booking flow
    $phases    = ['customer' => 0, 'trip' => 1, 'confirm' => 2];
    $isBooking = isset($phases[$step]);

    // Which menu item is highlighted?  book / view / dash
    if ($isBooking) {
        $active = 'book';
    } elseif (in_array($step, ['view', 'details'])) {
        $active = 'view';
    } else {
        $active = 'dash';
    }

    // Big title and small text for each page (steps not listed use the default text below)
    $titles = ['menu' => 'Dashboard', 'view' => 'View Booking', 'details' => 'Booking Details',
               'result' => 'Dashboard', 'done' => 'Booking Complete', 'bye' => 'Goodbye'];
    $subtitles = [
        'menu'    => 'Plan your trip: transport, hotels and rooms in one place',
        'view'    => 'Find a booking and print its details',
        'details' => 'Your booking voucher',
        'done'    => 'Your booking is confirmed',
        'result'  => 'Travel Agency Booking System',
        'bye'     => 'We hope to see you again',
    ];

    // Wide layout for the dashboard and the receipt pages
    $bodyClass = in_array($step, ['menu', 'done', 'details']) ? 'wide' : '';

    // Draw the top of the page (menu bar + blue title area)
    header_html($titles[$step] ?? 'Book Travel', $active,
                $subtitles[$step] ?? 'Complete your booking in 3 simple steps', $bodyClass);

    if ($isBooking) {                    // progress circles only inside the booking flow
        show_progress_bar($phases[$step]);
    }

    // Red/green message box (the "result" page shows its own)
    if ($flash && $step !== 'result') {
        echo '<div class="alert ' . $flash[0] . '">' . h($flash[1]) . '</div>';
    }

    // Draw the page for the current step: each case calls one show_xxx() function
    switch ($step) {
        case 'menu':     show_menu($pdo); break;
        case 'customer': show_customer($booking); break;
        case 'trip':     show_trip($pdo, $booking); break;
        case 'confirm':  show_confirm($booking); break;
        case 'done':     show_done($pdo); break;
        case 'result':   show_result($flash); break;
        case 'view':     show_view_form(); break;
        case 'details':  show_details($pdo); break;
        case 'bye':      show_bye(); break;
    }

    // "Cancel" link under every booking step and under the search box
    if ($isBooking || $step === 'view') {
        echo '<p class="cancel"><a href="index.php?go=menu">' . ico('arrow-left', 16) . 'Cancel and return to dashboard</a></p>';
    }

    // Put the cursor in the box that has the mistake and mark it red
    // (a tiny JavaScript: find the box by id, add CSS class "bad" = red border, focus it,
    //  and remove the red mark as soon as the user types or changes it)
    if ($flash && $focus !== '') {
        echo '<script>(function(){var el=document.getElementById(' . json_encode($focus) . ');if(!el)return;'
           . 'el.classList.add("bad");el.focus();'
           . 'if(el.type==="text"){var n=el.value.length;el.setSelectionRange(n,n);}'
           . 'el.scrollIntoView({block:"center"});'
           . 'var clear=function(){el.classList.remove("bad");};'
           . 'el.addEventListener("input",clear);el.addEventListener("change",clear);el.addEventListener("click",clear);})();</script>';
    }

    footer_html();                       // bottom of the page
}

// The 3 circles at the top: Customer details / Trip details / Confirmation
function show_progress_bar($phase)
{
    echo '<div class="steps noprint">';
    foreach (['Customer details', 'Trip details', 'Confirmation'] as $i => $label) {
        // Circle colour depends on the step: green tick / blue current / grey future
        if ($i < $phase)       { $class = 'fin'; $mark = '&#10003;'; }   // finished
        elseif ($i == $phase)  { $class = 'on';  $mark = $i + 1; }       // current
        else                   { $class = '';    $mark = $i + 1; }       // not yet
        echo '<div class="' . $class . '"><i>' . $mark . '</i>' . $label . '</div>';
    }
    echo '</div>';
}

// ---------- Dashboard ----------
function show_menu($pdo)
{
    // Count rows in the database for the 3 number boxes
    $countDestinations = $pdo->query("SELECT COUNT(DISTINCT destination) FROM hotels")->fetchColumn();
    $countHotels       = $pdo->query("SELECT COUNT(*) FROM hotels")->fetchColumn();
    $countBookings     = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();

    // Three number boxes
    echo '<div class="stats">';
    $stats = [[$countDestinations, 'Destinations', 'pin'], [$countHotels, 'Partner hotels', 'brief'], [$countBookings, 'Bookings made', 'check']];
    foreach ($stats as $s) {
        echo '<div class="stat"><div class="ic">' . ico($s[2], 22) . '</div><div><b>' . h($s[0]) . '</b><span>' . $s[1] . '</span></div></div>';
    }
    echo '</div>';

    // Three big buttons: [link word, icon, title, small text]
    card('What would you like to do?', 'Choose an option to continue');
    echo '<div class="tiles">';
    $tiles = [['book', 'plane', 'Book Travel', 'Transport, hotel & rooms'],
              ['view', 'search', 'View Booking', 'Search by ID & print voucher'],
              ['bye', 'exit', 'Exit', 'End this session']];
    foreach ($tiles as $t) {
        echo '<a class="tile" href="index.php?go=' . $t[0] . '"><div class="ic">' . ico($t[1], 26) . '</div><b>' . $t[2] . '</b><small>' . h($t[3]) . '</small></a>';
    }
    echo '</div></div>';
}

// ---------- Step 1: customer details ----------
function show_customer(array $booking)
{
    // The box wants 1712 345678 (saved as 01712345678)
    // If the user comes back (Back / Edit) the boxes are filled with the old answers
    $mobile = $booking['mobile'] ?? '';
    $digits = ($mobile !== '' && $mobile[0] === '0') ? substr($mobile, 1) : '';
    $shown  = strlen($digits) > 4 ? substr($digits, 0, 4) . ' ' . substr($digits, 4) : $digits;

    card('Customer details', "Please enter the traveller's information");
    // method="post" : the data is sent to index.php, where handle_post() receives it
    echo '<form method="post" autocomplete="off">';

    echo '<label class="fl" for="name">Full name</label>';
    echo '<input class="fi" id="name" name="name" type="text" value="' . h($booking['name'] ?? '') . '" autofocus>';

    echo '<label class="fl" for="mobile">Mobile number</label>';
    echo '<div class="phone"><span>+880</span>'
       . '<input class="fi" id="mobile" name="mobile" type="text" inputmode="numeric" value="' . h($shown) . '" placeholder="1712 345678"></div>';

    echo '<label class="fl" for="email">Email</label>';
    echo '<input class="fi" id="email" name="email" type="text" value="' . h($booking['email'] ?? '') . '" placeholder="name@gmail.com">';

    echo '<label class="fl" for="address">Address</label>';
    echo '<input class="fi last" id="address" name="address" type="text" value="' . h($booking['address'] ?? '') . '">';

    echo '<button class="btn ir">Next ' . ico('arrow-right', 16) . '</button>';
    echo '</form></div>';

    // JavaScript for this page (runs in the browser). <<<'HTML' ... HTML; is a "nowdoc":
    // a big block of text printed exactly as written.
    // Same helpers as Java: PhoneInput.format() and the email key filter
    echo <<<'HTML'
<script>
(function () {
    var phone = document.getElementById('mobile');
    var email = document.getElementById('email');

    // Mobile box: keep only digits, drop a leading 880 or 0, put a space after 4 digits
    function formatPhone() {
        var raw = phone.value, s = raw.replace(/[^0-9]/g, '');
        if (s.indexOf('880') === 0 && (s.length > 10 || raw.trim().charAt(0) === '+')) s = s.substring(3);
        if (s.charAt(0) === '0') s = s.substring(1);
        if (s.length > 10) s = s.substring(0, 10);
        var shown = s.length > 4 ? s.substring(0, 4) + ' ' + s.substring(4) : s;
        if (shown !== phone.value) phone.value = shown;
    }
    phone.addEventListener('input', formatPhone);

    // (the typing in the box is cleaned live; the server checks everything again in steps.php)
    // Enter in a box moves to the next box (same as Java). Only Enter in Address sends the form.
    var order = ['name', 'mobile', 'email', 'address'].map(function (id) { return document.getElementById(id); });
    order.forEach(function (box, i) {
        box.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || i === order.length - 1) return;
            e.preventDefault();
            order[i + 1].focus();
        });
    });

    // Email box: capital letters become small, only a-z 0-9 @ . are accepted
    email.addEventListener('input', function () {
        var clean = email.value.toLowerCase().replace(/[^a-z0-9@.]/g, '');
        if (clean !== email.value) email.value = clean;
    });
})();
</script>
HTML;
}

// ---------- Step 2: trip details (one page) ----------
function show_trip($pdo, array $booking)
{
    // Start values: use the old answers if the user came back, otherwise defaults
    $date    = $booking['date'] ?? today_bd();
    if ($date < today_bd()) {
        $date = today_bd();
    }
    $dest    = $booking['dest'] ?? '';
    $vehicle = $booking['vehicle'] ?? '';
    $seats   = max(1, (int)($booking['seats'] ?? 1));
    $rooms   = $booking['rooms'] ?? [];
    // The calendar allows dates from today up to 2 years ahead
    $maxDate = (new DateTime(today_bd()))->modify('+2 years')->format('Y-m-d');

    card('Trip details', 'Choose where and when you travel, how you get there, and where you stay');
    echo '<form method="post" id="tripform" autocomplete="off">';

    // --- Destination and date ---
    trip_title('pin', 'Destination and date', 'Where do you want to go, and on which day?');
    echo '<div class="pair"><div><label class="fl" for="dest">Destination</label><select class="fi" id="dest" name="dest">';
    echo '<option value="">Select destination</option>';
    foreach (get_destinations($pdo) as $d) {
        echo '<option value="' . h($d) . '"' . ($d === $dest ? ' selected' : '') . '>' . h($d) . '</option>';
    }
    echo '</select></div><div><label class="fl" for="date">Travel date</label>'
       . '<input class="fi" id="date" name="date" type="date" value="' . h($date) . '" min="' . h(today_bd()) . '" max="' . h($maxDate) . '"></div></div>';
    // the status line is filled by JavaScript ("Checking availability...")
    echo '<p class="status" id="status">&nbsp;</p><hr>';

    // --- Transport ---
    trip_title('bus', 'Transport', 'Pick a vehicle and the number of seats');
    // The chosen vehicle is stored in a hidden box; the 3 tiles are buttons that fill it (JavaScript)
    echo '<input type="hidden" name="vehicle" id="vehicle" value="' . h($vehicle) . '"><div class="vtiles">';
    $icons = ['Bus' => 'bus', 'Train' => 'train', 'Plane' => 'airplane'];
    foreach (VEHICLES as $v) {
        echo '<button type="button"' . ($v === VEHICLES[0] ? ' id="vtile-first"' : '') . ' class="vtile' . ($v === $vehicle ? ' sel' : '') . '" data-v="' . $v . '">'
           . '<span class="vic">' . ico($icons[$v], 20) . '</span>'
           . '<span class="tick">' . ico('tick', 12) . '</span>'
           . '<b>' . $v . '</b><small>' . VEHICLE_PRICE[$v] . ' BDT / seat</small><em></em></button>';
    }
    echo '</div>';
    // The - 2 + counter for seats (min 1, max 50; the script lowers the max to the seats left)
    counter_row('Number of seats', '7 or more seats get 10% off the transport cost', 'seats', 'seats', $seats, 1, 50, false);
    echo '<hr>';

    // --- Hotel and rooms ---
    trip_title('hotel', 'Hotel and rooms', 'Choose a hotel, then how many rooms of each type');
    // The hotel list starts empty; JavaScript fills it when a destination is chosen
    echo '<label class="fl" for="hotel">Hotel</label><select class="fi gap" id="hotel" name="hotel"><option value="0">Select hotel</option></select>';
    foreach (ROOM_TYPES as $type) {
        $key = strtolower($type);
        counter_row($type . ' room', ROOM_PRICE[$type] . ' BDT per room', 'room_' . $key, 'room-' . $key, (int)($rooms[$type] ?? 0), 0, 20, true);
    }

    // --- Live total (calculated by JavaScript while the user clicks) ---
    echo '<div class="est"><div><b>Estimated total</b><span id="totalnote">&nbsp;</span></div><strong id="total">0 BDT</strong></div>';

    // Next is written first so the Enter key sends "Next", not "Back" (CSS shows Back on the left)
    echo '<div class="btnrow"><button class="btn ir" name="act" value="next">Next ' . ico('arrow-right', 16) . '</button>'
       . '<button class="btn light" name="act" value="back" formnovalidate>' . ico('arrow-left', 16) . 'Back</button></div>';
    echo '</form></div>';

    // Send PHP data to JavaScript as JSON in a variable called TRIP.
    // JSON_HEX_* flags make the text safe inside <script>.
    // Data for the script: hotels per destination, prices, what was chosen before
    $config = [
        'hotels'   => get_hotel_map($pdo),
        'hotel'    => (int)($booking['hotel_id'] ?? 0),
        'vehicles' => VEHICLES,
        'vprice'   => VEHICLE_PRICE,
        'rooms'    => ROOM_TYPES,
        'rprice'   => ROOM_PRICE,
    ];
    echo '<script>var TRIP = ' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>';
    echo trip_script();                  // print the JavaScript of this page
}

// Icon + title + small text above each part of the trip page
function trip_title($icon, $title, $hint)
{
    echo '<div class="ttl"><div class="ic">' . ico($icon, 20) . '</div><div><b>' . h($title) . '</b><span>' . h($hint) . '</span></div></div>';
}

// One row: title + small text on the left, a  - 2 +  counter on the right.
// $isRoom = true  -> the small text is filled by the script (rooms available)
function counter_row($title, $help, $name, $id, $value, $min, $max, $isRoom)
{
    echo '<div class="crow"><div><b>' . h($title) . '</b><span id="info-' . $id . '">' . h($help) . '</span></div>'
       . '<div class="counter" id="' . $id . '" data-min="' . $min . '" data-max="' . $max . '">'
       . '<button type="button" class="cm" aria-label="Less">' . ico('minus', 16) . '</button>'
       . '<span class="cv">' . (int)$value . '</span>'
       . '<button type="button" class="cp" aria-label="More">' . ico('plus', 16) . '</button>'
       . '<input type="hidden" name="' . $name . '" value="' . (int)$value . '"></div></div>';
}

// The script of the trip page (browser side).
//   - vehicles that are sold out cannot be chosen
//   - seats / rooms cannot go above what is left (asked from index.php?ajax=avail)
//   - the total price is shown live (same rules as calc_cost() in functions.php)
function trip_script()
{
    return <<<'HTML'
<script>
(function () {
    var C = TRIP;
    var $ = function (id) { return document.getElementById(id); };
    var destBox = $('dest'), hotelBox = $('hotel'), dateBox = $('date'), vehicleInput = $('vehicle');
    var statusBox = $('status');
    var tiles = [].slice.call(document.querySelectorAll('.vtile'));
    var seatsCounter = $('seats');
    var roomCounters = C.rooms.map(function (t) { return $('room-' + t.toLowerCase()); });
    var avail = null;      // {seats:[..], rooms:[..]} or null while unknown
    var ticket = 0;        // ignores answers that arrive too late

    // ----- counters (- 2 +) -----
    // value() reads the number; show() updates the hidden input and greys out - or + at the limit;
    // setValue() changes it but keeps it between min and max.
    function value(c) { return parseInt(c.querySelector('.cv').textContent, 10) || 0; }
    function show(c) {
        var v = value(c), min = +c.dataset.min, max = +c.dataset.max;
        c.querySelector('input').value = v;
        c.querySelector('.cm').classList.toggle('off', v <= min);
        c.querySelector('.cp').classList.toggle('off', v >= max);
    }
    function setValue(c, v) {
        v = Math.max(+c.dataset.min, Math.min(+c.dataset.max, v));
        c.querySelector('.cv').textContent = v;
        show(c);
    }
    function setMax(c, max) {                       // the limit = what is still available
        c.dataset.max = Math.max(+c.dataset.min, max);
        if (value(c) > +c.dataset.max) setValue(c, +c.dataset.max);
        show(c);
        updateTotal();
    }
    [seatsCounter].concat(roomCounters).forEach(function (c) {
        c.querySelector('.cm').addEventListener('click', function () { setValue(c, value(c) - 1); updateTotal(); });
        c.querySelector('.cp').addEventListener('click', function () { setValue(c, value(c) + 1); updateTotal(); });
        show(c);
    });

    // ----- live total: transport + rooms - discount -----
    // Same rule as calc_cost() in functions.php (7+ seats = 10% off transport)
    function updateTotal() {
        var v = vehicleInput.value;
        var seats = v ? value(seatsCounter) : 0;
        var transport = v ? seats * C.vprice[v] : 0;
        var discount = seats >= 7 ? Math.floor(transport * 10 / 100) : 0;
        var rooms = 0;
        C.rooms.forEach(function (t, i) { rooms += value(roomCounters[i]) * C.rprice[t]; });
        $('total').textContent = (rooms + transport - discount) + ' BDT';
        var note = 'Transport ' + (transport - discount) + ' + Rooms ' + rooms;
        if (discount > 0) note += '   (10% transport discount applied)';
        $('totalnote').textContent = note;
    }

    // ----- hotels of the chosen destination -----
    function fillHotels(selectedId) {
        hotelBox.innerHTML = '';
        hotelBox.appendChild(new Option('Select hotel', 0));
        (C.hotels[destBox.value] || []).forEach(function (h) {
            var o = new Option(h.name, h.id);
            if (h.id === selectedId) o.selected = true;
            hotelBox.appendChild(o);
        });
    }

    // ----- seats left / sold out / room limits -----
    // apply() uses the numbers from the server (avail) to: show "x seats left" / "Sold out" on the
    // vehicle tiles, limit the seat counter, and limit each room counter.
    function dmy(s) { var p = s.split('-'); return p[2] + '-' + p[1] + '-' + p[0]; }

    function apply() {
        tiles.forEach(function (t, i) {
            var info = t.querySelector('em');
            if (avail === null) { info.textContent = ''; t.classList.remove('sold'); return; }
            var left = avail.seats[i];
            info.textContent = left === 0 ? 'Sold out' : left + ' seats left';
            t.classList.toggle('sold', left === 0);
            if (left === 0 && vehicleInput.value === t.dataset.v) {
                vehicleInput.value = '';
                t.classList.remove('sel');
            }
        });
        var vi = C.vehicles.indexOf(vehicleInput.value);
        setMax(seatsCounter, (avail === null || vi < 0) ? 50 : Math.max(1, avail.seats[vi]));

        var haveHotel = +hotelBox.value > 0;
        C.rooms.forEach(function (t, i) {
            var info = $('info-room-' + t.toLowerCase());
            var text = C.rprice[t] + ' BDT per room';
            if (avail === null || !haveHotel) {
                info.textContent = text + (haveHotel || avail === null ? '' : '  -  select a hotel first');
                info.classList.remove('bad');
                setMax(roomCounters[i], 20);
            } else {
                var left = avail.rooms[i];
                info.textContent = text + '  -  ' + (left === 0 ? 'none available' : left + ' available');
                info.classList.toggle('bad', left === 0);
                setMax(roomCounters[i], left);
            }
        });
        updateTotal();
    }

    // ----- ask the server what is free (AJAX: fetch() = a request without reloading the page) -----
    // ticket = a number that makes us ignore old, late answers.
    // ask the server what is free (date, destination or hotel changed) -----
    function refresh() {
        var mine = ++ticket;
        if (!destBox.value || !dateBox.value) {
            avail = null;
            statusBox.textContent = destBox.value ? 'Select a travel date.' : 'Select a destination to see live availability.';
            apply();
            return;
        }
        statusBox.textContent = 'Checking availability...';
        var url = 'index.php?ajax=avail&date=' + encodeURIComponent(dateBox.value)
                + '&dest=' + encodeURIComponent(destBox.value) + '&hotel=' + encodeURIComponent(hotelBox.value);
        fetch(url).then(function (r) { return r.json(); }).then(function (data) {
            if (mine !== ticket) return;
            if (data.error) { statusBox.textContent = 'Database error: ' + data.error; return; }
            avail = data;
            statusBox.textContent = 'Live availability for ' + dmy(dateBox.value)
                + (+hotelBox.value > 0 ? '' : ' (select a hotel to see rooms)');
            apply();
        }).catch(function (e) {
            if (mine === ticket) statusBox.textContent = 'Database error: ' + e.message;
        });
    }

    // ----- choosing a vehicle: a sold-out one cannot be chosen -----
    tiles.forEach(function (t) {
        t.addEventListener('click', function () {
            if (t.classList.contains('sold')) return;
            vehicleInput.value = t.dataset.v;
            tiles.forEach(function (x) { x.classList.toggle('sel', x === t); });
            apply();
        });
    });

    // Enter inside a box must not send the form by accident (only the Next button does)
    $('tripform').addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') e.preventDefault();
    });

    // When the date / destination / hotel changes, ask the server again
    dateBox.addEventListener('change', refresh);
    destBox.addEventListener('change', function () { fillHotels(0); refresh(); });
    hotelBox.addEventListener('change', refresh);

    // First run when the page opens
    fillHotels(C.hotel);
    updateTotal();
    refresh();
})();
</script>
HTML;
}

// ---------- Step 3: confirmation ----------
function show_confirm(array $booking)
{
    // Unpack the 4 results of calc_cost() into 4 variables
    [$transport, $discount, $roomCost, $total] = calc_cost($booking['seats'], $booking['vehicle'], $booking['rooms']);

    if ($discount) {
        echo '<div class="alert ok">You got a 10% discount on transport!</div>';
    }
    card('Confirmation', 'Please check your booking. Press Edit to change something.');
    echo '<form method="post">';

    // Each section has an Edit button (name="act" value="edit_customer" / "edit_trip", handled in steps.php)
    echo '<div class="sh"><b>Customer details</b><button class="btn sm light" name="act" value="edit_customer">Edit</button></div>';
    summary_rows([
        ['Name',    $booking['name']],
        ['Mobile',  $booking['mobile']],
        ['Email',   $booking['email']],
        ['Address', $booking['address']],
    ]);

    echo '<div class="sh"><b>Trip details</b><button class="btn sm light" name="act" value="edit_trip">Edit</button></div>';
    summary_rows([
        ['Travel date', dmy($booking['date'])],
        ['Destination', $booking['dest']],
        ['Vehicle',     $booking['vehicle']],
        ['Seats',       (string)$booking['seats']],
        ['Hotel',       $booking['hotel']],
        ['Rooms',       rooms_text($booking['rooms'])],
    ]);

    echo '<div class="sh"><b>Price</b></div>';
    summary_rows([
        ['Transport cost', ($transport - $discount) . ' BDT'],
        ['Room cost',      $roomCost . ' BDT'],
        ['Total price',    $total . ' BDT'],
    ], true);

    // The Confirm button saves the booking in the database (submit_confirm -> save_booking)
    echo '<button class="btn" name="act" value="confirm">' . ico('check', 16) . 'Confirm booking</button>';
    echo '</form></div>';
}

// Grey rows: label on the left, value on the right. $highlightLast colours the last row (Total price).
function summary_rows(array $rows, $highlightLast = false)
{
    echo '<div class="rows">';
    foreach ($rows as $i => $row) {
        $last = $highlightLast && $i === count($rows) - 1;
        echo '<div' . ($last ? ' class="hl"' : '') . '><span>' . h($row[0]) . '</span><b>' . h($row[1]) . '</b></div>';
    }
    echo '</div>';
}

// ---------- End pages ----------
function show_done($pdo)
{
    $id = $_SESSION['bid'] ?? '';        // the Booking ID saved by submit_confirm()
    echo '<div class="alert ok">Travel booked successfully! Your Booking ID is <b>' . h($id) . '</b></div>';
    show_receipt($pdo, $id);
    // window.print() opens the browser's print window; the print CSS shows only the A4 voucher
    echo '<div class="acts noprint"><button class="btn" onclick="window.print()">' . ico('printer', 16) . ' Print booking details</button>'
       . '<a class="btn light" href="index.php?go=menu">Back to dashboard</a></div>';
}

// Shows the message (e.g. "Booking ID not found!") with a back button
function show_result($flash)
{
    echo '<div style="margin-top:auto;margin-bottom:auto">';
    if ($flash) {
        echo '<div class="alert ' . $flash[0] . '">' . h($flash[1]) . '</div>';
    }
    echo '<a class="btn" href="index.php?go=menu">Back to dashboard</a>';
    echo '</div>';
}

// The search box of the "View Booking" page (ask() is in layout.php)
function show_view_form()
{
    echo '<div class="card"><h3>View Booking by ID</h3>';
    echo '<p class="hint">Search a booking to see and print its details</p>';
    ask('Enter Booking ID to search:', 'Example: BK12345', 'text', '', '');
    echo '</div>';
}

// Shows the receipt of the booking that was searched (show_receipt() is in receipt.php)
function show_details($pdo)
{
    echo '<div style="margin-top:auto;margin-bottom:auto">';
    if (!show_receipt($pdo, $_SESSION['show'] ?? '')) {
        echo '<div class="alert err">Booking ID not found!</div>';
    } else {
        echo '<div class="acts noprint"><button class="btn" onclick="window.print()">' . ico('printer', 16) . ' Print booking details</button>'
           . '<a class="btn light" href="index.php?go=view">Search another</a>'
           . '<a class="btn light" href="index.php?go=menu">Dashboard</a></div>';
    }
    echo '</div>';
}

// The Goodbye page (Exit button)
function show_bye()
{
    echo '<div class="card" style="text-align:center;padding:28px 26px;margin-top:auto;margin-bottom:auto">';
    echo '<h3 style="font-size:24px;margin-bottom:8px">Thank you for using Travel Agency.</h3>';
    echo '<p class="bye">Goodbye! Have a safe and happy journey.</p>';
    echo '<div class="acts" style="justify-content:center;margin-top:18px">';
    echo '<a class="btn" href="index.php?go=menu">Start again</a>';
    echo '</div></div>';
}