<?php
// ============================================================
// layout.php  -  everything that draws the common page parts:
// header, footer, icons and small form helpers.
// ============================================================

// h() makes text safe to print inside HTML (stops "<script>" tricks = XSS attack).
// It turns characters like < > " ' into harmless codes (&lt; &gt; ...).
// Rule of this project: ALWAYS wrap user data in h() before echo.
function h($text)
{
    // (string) makes sure null/numbers also work; UTF-8 supports Bangla letters
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// ico() returns a small SVG icon (a vector picture drawn with code, so no image files).
// Example: ico('home', 20)  ->  a 20px home icon.
function ico($name, $size = 20)
{
    // icon name => the SVG shapes (lines, circles, paths) that draw it
    $icons = [
        'home'        => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'plane'       => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'search'      => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'exit'        => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'printer'     => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'pin'         => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'brief'       => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'arrow-right' => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'arrow-left'  => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'bus'         => '<rect x="3" y="3" width="18" height="15" rx="3"/><line x1="3" y1="11" x2="21" y2="11"/><line x1="7" y1="18" x2="7" y2="21"/><line x1="17" y1="18" x2="17" y2="21"/><circle cx="7.5" cy="14.5" r="1"/><circle cx="16.5" cy="14.5" r="1"/>',
        'train'       => '<rect x="5" y="2" width="14" height="16" rx="3"/><line x1="5" y1="11" x2="19" y2="11"/><circle cx="9" cy="14.5" r="1"/><circle cx="15" cy="14.5" r="1"/><line x1="8" y1="22" x2="10" y2="18"/><line x1="16" y1="22" x2="14" y2="18"/>',
        'airplane'    => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
        'hotel'       => '<path d="M3 21V7a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v14"/><path d="M15 11h4a2 2 0 0 1 2 2v8"/><line x1="2" y1="21" x2="22" y2="21"/><line x1="8" y1="9" x2="10" y2="9"/><line x1="8" y1="13" x2="10" y2="13"/>',
        'minus'       => '<line x1="5" y1="12" x2="19" y2="12"/>',
        'plus'        => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'tick'        => '<polyline points="20 6 9 17 4 12"/>',
        'check'       => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
    ];
    // Wrap the shapes in an <svg> tag. stroke="currentColor" = the icon takes the text colour.
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $icons[$name] . '</svg>';
}

// ------------------------------------------------------------
// Top of every page: <head>, top menu bar and the big title.
// $title     = big heading
// $active    = which menu item is highlighted: 'dash', 'book' or 'view'
// $subtitle  = small text under the heading
// $bodyClass = extra CSS class for <body> (used for 'wide')
// ------------------------------------------------------------
function header_html($title, $active = '', $subtitle = '', $bodyClass = '')
{
    // menu key => [link keyword used in ?go=..., icon name, label shown]
    $menu = [
        'dash' => ['menu', 'home',   'Dashboard'],
        'book' => ['book', 'plane',  'Book Travel'],
        'view' => ['view', 'search', 'View Booking'],
    ];

    // ----- <head>: page settings, fonts, stylesheet -----
    echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
    // viewport = makes the page fit phone screens (responsive)
    echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . h($title) . ' - Travel Agency</title>';
    // Load Google fonts (Montserrat for headings, Poppins for buttons)
    echo '<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;800&family=Poppins:wght@500;600&display=swap" rel="stylesheet">';
    // style.css?v=<file time> : the number changes when style.css changes, so browsers never use an old cached copy
    echo '<link rel="stylesheet" href="style.css?v=' . @filemtime(__DIR__ . '/style.css') . '">';
    echo '</head><body class="site' . ($bodyClass !== '' ? ' ' . h($bodyClass) : '') . '">';

    // ----- Top menu bar (class "noprint" = hidden when printing) -----
    echo '<div class="topnav noprint">';
    echo '<a class="tb" href="index.php?go=menu"><span class="mk">T</span><span class="wm">Travel<b>Agency</b></span></a><nav>';
    // Draw one link per menu item; the active page gets class "on" (highlighted)
    foreach ($menu as $key => $item) {
        $class = ($key === $active) ? ' class="on"' : '';
        echo '<a' . $class . ' href="index.php?go=' . $item[0] . '">' . ico($item[1], 17) . $item[2] . '</a>';
    }
    echo '</nav></div>';

    // ----- Big blue title area under the menu -----
    echo '<div class="hero noprint"><h1>' . h($title) . '</h1>';
    if ($subtitle !== '') {                              // small text only if one was given
        echo '<p>' . h($subtitle) . '</p>';
    }
    echo '</div><div class="page">';
}

// Bottom of every page: closes the content <div> and shows the copyright line.
// date('Y') = current year, so the year updates itself.
function footer_html()
{
    echo '</div><div class="sitefoot noprint">&copy; ' . date('Y') . ' Travel Agency. All rights reserved.</div></body></html>';
}

// ------------------------------------------------------------
// Small helpers to draw the question boxes.
// ------------------------------------------------------------

// Opens a white card. The caller must print '</div>' to close it.
function card($heading, $sub = '')
{
    echo '<div class="card"><h3>' . h($heading) . '</h3>';
    if ($sub !== '') {
        echo '<p class="hint">' . h($sub) . '</p>';
    }
}

// A question with a text box and a "Next" button (used by the View Booking page).
function ask($question, $hint = '', $type = 'text', $value = '', $example = '', $extraAttr = '')
{
    // If an example is given, show it as a tooltip when the mouse is over the box
    $title = ($example !== '') ? ' title="Example: ' . h($example) . '"' : '';
    // The answer is sent as POST with the field name "v"; steps.php reads $_POST['v']
    echo '<form method="post"><label class="q">' . h($question);
    echo '<input type="' . $type . '" name="v" value="' . h($value) . '"' . $title . $extraAttr . ' autofocus autocomplete="off">';   // no "required": the server checks the answer and shows our own message
    echo '</label>';
    if ($hint !== '') {                                  // small grey hint under the box
        echo '<p class="stepno">' . h($hint) . '</p>';
    }
    echo '<button class="btn ir">Next ' . ico('arrow-right', 16) . '</button></form>';
}