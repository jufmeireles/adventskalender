<?php
/**
 * Gewinnspiel Formular-Handler
 * Verarbeitet Teilnahmen am Gewinnspiel mit integriertem Spam-Schutz
 */

// Formularverarbeitung
function gewinnspiel_formular_verarbeiten() {
    // Nonce prüfen
    if (
        !isset($_POST['gewinnspiel_nonce']) ||
        !wp_verify_nonce($_POST['gewinnspiel_nonce'], 'gewinnspiel_nonce_action')
    ) {
        wp_die('Sicherheitsüberprüfung fehlgeschlagen.');
    }

    // === SPAM-SCHUTZ PRÜFUNGEN ===
    $spam_check = gewinnspiel_spam_check();
    if ($spam_check !== true) {
        // Spam erkannt - Fehlerseite mit Meldung
        $redirect_url = sanitize_text_field($_POST['redirect_to'] ?? home_url('/danke/'));
        wp_redirect(add_query_arg('status', 'spam', $redirect_url));
        exit;
    }

    $name  = sanitize_text_field($_POST['name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $redirect_url = sanitize_text_field($_POST['redirect_to'] ?? home_url('/danke/'));
    $teilnehmer_id = sanitize_text_field($_POST['teilnehmer_id'] ?? '');
    $tuerchen_id = intval($_POST['tuerchen_id'] ?? 0);

    // Pflicht: Teilnahme-Einwilligung muss gegeben sein
    $teilnahme_ok = isset($_POST['teilnahme_einwilligung']) && $_POST['teilnahme_einwilligung'] === 'ja';
    $werbung_ok   = isset($_POST['werbeeinwilligung']) && $_POST['werbeeinwilligung'] === 'ja' ? 'ja' : 'nein';

    if (!$name || !is_email($email) || !$teilnahme_ok) {
        wp_redirect(add_query_arg('status', 'fehler', $redirect_url));
        exit;
    }

    // Teilnehmer speichern
    $postarr = [
        'post_title'  => $name . ' (' . $teilnehmer_id . ')',
        'post_type'   => 'gewinnteilnehmer',
        'post_status' => 'publish',
        'meta_input'  => [
            'email' => $email,
            'teilnahme_einwilligung' => 'ja',
            'werbeeinwilligung' => $werbung_ok,
            'ip_adresse' => gewinnspiel_get_client_ip(), // IP für Tracking
            'teilnahme_datum' => current_time('mysql'),
            'teilnehmer_id' => $teilnehmer_id, // Eindeutige ID
            'tuerchen_id' => $tuerchen_id // Von welchem Türchen
        ],
    ];

    $post_id = wp_insert_post($postarr);

    if (is_wp_error($post_id)) {
        wp_redirect(add_query_arg('status', 'fehler', $redirect_url));
        exit;
    }

    // Teilnehmer-Counter erhöhen für nächste Teilnahme
    update_option('adventskalender_teilnehmer_count', intval($teilnehmer_id));

    // Optional: Bestätigungs-E-Mail an Teilnehmer
    $subject = get_option('gewinnspiel_bestaetigung_betreff', 'Danke für deine Teilnahme am Gewinnspiel');
    $message_template = get_option('gewinnspiel_bestaetigung_text', 
        "Hallo {name},\n\n" .
        "vielen Dank für deine Teilnahme am Gewinnspiel!\n" .
        "Wir drücken dir die Daumen.\n\n" .
        "Liebe Grüße\n" .
        "Dein Team"
    );
    
    $message = str_replace('{name}', $name, $message_template);
    
    // E-Mail Headers für bessere Zustellbarkeit
    $headers = array(
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . get_option('admin_email'),
    );
    
    // E-Mail senden und Fehler loggen
    $email_sent = wp_mail($email, $subject, $message, $headers);
    
    if (!$email_sent) {
        error_log('Adventskalender: E-Mail konnte nicht an ' . $email . ' gesendet werden.');
    }

    // Redirect mit Erfolg
    wp_redirect(add_query_arg('status', 'ok', $redirect_url));
    exit;
}

add_action('admin_post_nopriv_gewinnspiel_absenden', 'gewinnspiel_formular_verarbeiten');
add_action('admin_post_gewinnspiel_absenden', 'gewinnspiel_formular_verarbeiten');

/**
 * Admin-Einstellungen für Bestätigungs-E-Mail
 */
add_action('admin_init', 'gewinnspiel_email_settings');

function gewinnspiel_email_settings() {
    register_setting('adventskalender', 'gewinnspiel_bestaetigung_betreff');
    register_setting('adventskalender', 'gewinnspiel_bestaetigung_text');

    add_settings_section(
        'gewinnspiel_email_section',
        'Bestätigungs-E-Mail Einstellungen',
        function() {
            echo '<p>Konfigurieren Sie die automatische Bestätigungs-E-Mail nach Teilnahme.</p>';
        },
        'adventskalender'
    );

    add_settings_field(
        'gewinnspiel_bestaetigung_betreff',
        'E-Mail Betreff',
        'gewinnspiel_bestaetigung_betreff_render',
        'adventskalender',
        'gewinnspiel_email_section'
    );

    add_settings_field(
        'gewinnspiel_bestaetigung_text',
        'E-Mail Text',
        'gewinnspiel_bestaetigung_text_render',
        'adventskalender',
        'gewinnspiel_email_section'
    );
}

function gewinnspiel_bestaetigung_betreff_render() {
    $wert = get_option('gewinnspiel_bestaetigung_betreff', 'Danke für deine Teilnahme am Gewinnspiel');
    echo '<input type="text" name="gewinnspiel_bestaetigung_betreff" value="' . esc_attr($wert) . '" class="large-text">';
}

function gewinnspiel_bestaetigung_text_render() {
    $wert = get_option('gewinnspiel_bestaetigung_text', 
        "Hallo {name},\n\n" .
        "vielen Dank für deine Teilnahme am Gewinnspiel!\n" .
        "Wir drücken dir die Daumen.\n\n" .
        "Liebe Grüße\n" .
        "Dein Team"
    );
    echo '<textarea name="gewinnspiel_bestaetigung_text" rows="8" class="large-text">' . esc_textarea($wert) . '</textarea>';
    echo '<p class="description">Platzhalter: {name} für den Namen des Teilnehmers</p>';
}
