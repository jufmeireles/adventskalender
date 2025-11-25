<?php
// Session starten (falls noch nicht aktiv)
add_action('init', function() {
    if (!session_id()) {
        session_start();
    }
});

// Prüfen, ob Nutzer heute schon ein Türchen geöffnet hat
function has_opened_today($tuerchen_id) {
    $heute = date('Y-m-d');

    // Prüfen in Session
    if (isset($_SESSION['adventskalender'][$tuerchen_id]) && $_SESSION['adventskalender'][$tuerchen_id] === $heute) {
        return true;
    }

    // Prüfen in Cookie
    if (isset($_COOKIE['adventskalender_'.$tuerchen_id]) && $_COOKIE['adventskalender_'.$tuerchen_id] === $heute) {
        return true;
    }

    return false;
}

// Markieren, dass Nutzer heute geöffnet hat
function mark_opened_today($tuerchen_id) {
    $heute = date('Y-m-d');

    // In Session speichern
    $_SESSION['adventskalender'][$tuerchen_id] = $heute;

    // Cookie für 24h setzen
    setcookie(
        'adventskalender_'.$tuerchen_id,
        $heute,
        time() + DAY_IN_SECONDS,
        COOKIEPATH,
        COOKIE_DOMAIN
    );
}
