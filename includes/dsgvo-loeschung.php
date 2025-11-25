<?php
/**
 * DSGVO Aufbewahrungsfristen & Automatische Datenlöschung
 * Implementiert automatische Löschung von Teilnehmerdaten nach definierten Fristen
 */

// Cronjob bei Plugin-Aktivierung registrieren
register_activation_hook(ADVENTSKALENDER_PATH . 'adventskalender-plugin.php', 'gewinnspiel_aktiviere_cronjob');

function gewinnspiel_aktiviere_cronjob() {
    if (!wp_next_scheduled('gewinnspiel_auto_loeschen')) {
        wp_schedule_event(time(), 'daily', 'gewinnspiel_auto_loeschen');
    }
}

// Cronjob bei Plugin-Deaktivierung entfernen
register_deactivation_hook(ADVENTSKALENDER_PATH . 'adventskalender-plugin.php', 'gewinnspiel_deaktiviere_cronjob');

function gewinnspiel_deaktiviere_cronjob() {
    wp_clear_scheduled_hook('gewinnspiel_auto_loeschen');
}

// Cronjob-Aktion: Alte Teilnehmerdaten löschen
add_action('gewinnspiel_auto_loeschen', 'gewinnspiel_alte_daten_loeschen');

function gewinnspiel_alte_daten_loeschen() {
    // Aufbewahrungsfrist in Tagen (Standard: 90 Tage nach Gewinnspiel-Ende)
    $aufbewahrungsfrist = intval(get_option('gewinnspiel_aufbewahrungsfrist', 90));
    $gewinnspiel_ende = get_option('gewinnspiel_ende_datum', date('Y-12-24')); // Standard: 24. Dezember
    
    // Ablaufdatum berechnen
    $ablauf_timestamp = strtotime($gewinnspiel_ende . ' +' . $aufbewahrungsfrist . ' days');
    $heute = current_time('timestamp');

    // Nur löschen, wenn Frist abgelaufen
    if ($heute < $ablauf_timestamp) {
        return;
    }

    // Teilnehmer abrufen, die gelöscht werden sollen
    $zu_loeschen = gewinnspiel_get_zu_loeschende_teilnehmer($ablauf_timestamp);

    $geloescht = 0;
    foreach ($zu_loeschen as $teilnehmer_id) {
        // Daten anonymisieren statt komplett löschen (DSGVO Best Practice)
        gewinnspiel_anonymisiere_teilnehmer($teilnehmer_id);
        $geloescht++;
    }

    // Log-Eintrag erstellen
    if ($geloescht > 0) {
        gewinnspiel_log_datenloeschung($geloescht, $ablauf_timestamp);
    }
}

/**
 * Teilnehmer abrufen, die gelöscht werden sollen
 */
function gewinnspiel_get_zu_loeschende_teilnehmer($ablauf_timestamp) {
    $args = [
        'post_type' => 'gewinnteilnehmer',
        'posts_per_page' => -1,
        'date_query' => [
            [
                'before' => date('Y-m-d', $ablauf_timestamp),
                'inclusive' => true
            ]
        ],
        'fields' => 'ids'
    ];

    // Gewinner behalten (optional - kann angepasst werden)
    $gewinner_behalten = get_option('gewinnspiel_gewinner_behalten', 'ja');
    
    if ($gewinner_behalten === 'ja') {
        $args['meta_query'] = [
            [
                'key' => 'ist_gewinner',
                'compare' => 'NOT EXISTS'
            ]
        ];
    }

    $query = new WP_Query($args);
    return $query->posts;
}

/**
 * Teilnehmer anonymisieren (DSGVO-konform)
 */
function gewinnspiel_anonymisiere_teilnehmer($teilnehmer_id) {
    // Name anonymisieren
    wp_update_post([
        'ID' => $teilnehmer_id,
        'post_title' => 'Anonymisiert ' . $teilnehmer_id
    ]);

    // E-Mail anonymisieren
    update_post_meta($teilnehmer_id, 'email', 'anonymisiert@example.com');
    
    // Markierung setzen
    update_post_meta($teilnehmer_id, 'dsgvo_anonymisiert', 'ja');
    update_post_meta($teilnehmer_id, 'dsgvo_anonymisiert_am', current_time('mysql'));
    
    // Optional: Komplett löschen statt anonymisieren
    $vollstaendig_loeschen = get_option('gewinnspiel_vollstaendig_loeschen', 'nein');
    if ($vollstaendig_loeschen === 'ja') {
        wp_delete_post($teilnehmer_id, true); // true = endgültig löschen
    }
}

/**
 * Datenlöschung loggen
 */
function gewinnspiel_log_datenloeschung($anzahl, $ablauf_timestamp) {
    $log_entry = [
        'anzahl_geloescht' => $anzahl,
        'geloescht_am' => current_time('mysql'),
        'ablauf_datum' => date('Y-m-d', $ablauf_timestamp),
        'methode' => get_option('gewinnspiel_vollstaendig_loeschen', 'nein') === 'ja' ? 'vollstaendig' : 'anonymisiert'
    ];

    $logs = get_option('gewinnspiel_loeschungs_log', []);
    $logs[] = $log_entry;
    update_option('gewinnspiel_loeschungs_log', $logs);

    // Admin-Benachrichtigung per E-Mail
    $admin_email = get_option('admin_email');
    wp_mail(
        $admin_email,
        'DSGVO: Automatische Datenlöschung durchgeführt',
        "Es wurden $anzahl Teilnehmerdaten gemäß DSGVO-Aufbewahrungsfrist automatisch gelöscht/anonymisiert.\n\n" .
        "Datum: " . current_time('mysql') . "\n" .
        "Ablaufdatum: " . date('Y-m-d', $ablauf_timestamp)
    );
}

/**
 * Admin-Einstellungen für DSGVO-Löschung
 */
add_action('admin_init', 'gewinnspiel_dsgvo_settings');

function gewinnspiel_dsgvo_settings() {
    register_setting('adventskalender', 'gewinnspiel_aufbewahrungsfrist');
    register_setting('adventskalender', 'gewinnspiel_ende_datum');
    register_setting('adventskalender', 'gewinnspiel_gewinner_behalten');
    register_setting('adventskalender', 'gewinnspiel_vollstaendig_loeschen');

    add_settings_section(
        'gewinnspiel_dsgvo_section',
        'DSGVO Aufbewahrungsfristen',
        'gewinnspiel_dsgvo_section_callback',
        'adventskalender'
    );

    add_settings_field(
        'gewinnspiel_ende_datum',
        'Gewinnspiel-Ende',
        'gewinnspiel_ende_datum_render',
        'adventskalender',
        'gewinnspiel_dsgvo_section'
    );

    add_settings_field(
        'gewinnspiel_aufbewahrungsfrist',
        'Aufbewahrungsfrist (Tage)',
        'gewinnspiel_aufbewahrungsfrist_render',
        'adventskalender',
        'gewinnspiel_dsgvo_section'
    );

    add_settings_field(
        'gewinnspiel_gewinner_behalten',
        'Gewinner-Daten behalten?',
        'gewinnspiel_gewinner_behalten_render',
        'adventskalender',
        'gewinnspiel_dsgvo_section'
    );

    add_settings_field(
        'gewinnspiel_vollstaendig_loeschen',
        'Vollständig löschen?',
        'gewinnspiel_vollstaendig_loeschen_render',
        'adventskalender',
        'gewinnspiel_dsgvo_section'
    );
}

function gewinnspiel_dsgvo_section_callback() {
    echo '<p>Konfigurieren Sie die automatische Löschung von Teilnehmerdaten gemäß DSGVO.</p>';
    echo '<p><strong>Wichtig:</strong> Die Löschung erfolgt täglich automatisch per Cronjob.</p>';
}

function gewinnspiel_ende_datum_render() {
    $wert = get_option('gewinnspiel_ende_datum', date('Y') . '-12-24');
    echo '<input type="date" name="gewinnspiel_ende_datum" value="' . esc_attr($wert) . '" class="regular-text">';
    echo '<p class="description">Das offizielle Ende des Gewinnspiels (z.B. 24.12.2025)</p>';
}

function gewinnspiel_aufbewahrungsfrist_render() {
    $wert = get_option('gewinnspiel_aufbewahrungsfrist', 90);
    echo '<input type="number" name="gewinnspiel_aufbewahrungsfrist" value="' . esc_attr($wert) . '" min="1" max="365" class="small-text"> Tage';
    echo '<p class="description">Nach wie vielen Tagen nach Gewinnspiel-Ende sollen Daten gelöscht werden? (Empfohlen: 90 Tage)</p>';
    
    // Löschdatum berechnen und anzeigen
    $ende = get_option('gewinnspiel_ende_datum', date('Y-12-24'));
    $loeschdatum = date('d.m.Y', strtotime($ende . ' +' . $wert . ' days'));
    echo '<p class="description"><strong>⚠️ Automatische Löschung erfolgt am: ' . esc_html($loeschdatum) . '</strong></p>';
}

function gewinnspiel_gewinner_behalten_render() {
    $wert = get_option('gewinnspiel_gewinner_behalten', 'ja');
    ?>
    <label>
        <input type="radio" name="gewinnspiel_gewinner_behalten" value="ja" <?php checked($wert, 'ja'); ?>>
        Ja, Gewinner-Daten behalten (empfohlen für Nachweiszwecke)
    </label><br>
    <label>
        <input type="radio" name="gewinnspiel_gewinner_behalten" value="nein" <?php checked($wert, 'nein'); ?>>
        Nein, auch Gewinner-Daten löschen
    </label>
    <p class="description">Gewinner-Daten sollten für Nachweiszwecke länger aufbewahrt werden.</p>
    <?php
}

function gewinnspiel_vollstaendig_loeschen_render() {
    $wert = get_option('gewinnspiel_vollstaendig_loeschen', 'nein');
    ?>
    <label>
        <input type="radio" name="gewinnspiel_vollstaendig_loeschen" value="nein" <?php checked($wert, 'nein'); ?>>
        Nein, nur anonymisieren (empfohlen - DSGVO Best Practice)
    </label><br>
    <label>
        <input type="radio" name="gewinnspiel_vollstaendig_loeschen" value="ja" <?php checked($wert, 'ja'); ?>>
        Ja, vollständig aus Datenbank löschen
    </label>
    <p class="description">
        <strong>Anonymisieren:</strong> Name und E-Mail werden unkenntlich gemacht, Post bleibt in DB (für Statistiken).<br>
        <strong>Vollständig löschen:</strong> Post wird komplett entfernt (keine Wiederherstellung möglich).
    </p>
    <?php
}

/**
 * Admin-Seite: DSGVO-Übersicht und manuelle Löschung
 */
add_action('admin_menu', 'gewinnspiel_dsgvo_menu');

function gewinnspiel_dsgvo_menu() {
    add_submenu_page(
        'edit.php?post_type=gewinnteilnehmer',
        'DSGVO Datenlöschung',
        '🔒 DSGVO Löschung',
        'manage_options',
        'gewinnspiel-dsgvo',
        'gewinnspiel_dsgvo_page'
    );
}

function gewinnspiel_dsgvo_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Keine Berechtigung');
    }

    // Manuelle Löschung durchführen
    if (isset($_POST['manuell_loeschen']) && check_admin_referer('dsgvo_manuell_loeschen', 'dsgvo_nonce')) {
        $ablauf_timestamp = strtotime('-1 year'); // Beispiel: alles älter als 1 Jahr
        $zu_loeschen = gewinnspiel_get_zu_loeschende_teilnehmer($ablauf_timestamp);
        
        foreach ($zu_loeschen as $id) {
            gewinnspiel_anonymisiere_teilnehmer($id);
        }
        
        echo '<div class="notice notice-success"><p>✅ ' . count($zu_loeschen) . ' Teilnehmer wurden anonymisiert.</p></div>';
    }

    $stats = gewinnspiel_dsgvo_get_stats();
    $logs = get_option('gewinnspiel_loeschungs_log', []);
    $logs = array_reverse($logs); // Neueste zuerst

    ?>
    <div class="wrap">
        <h1>🔒 DSGVO Datenlöschung & Aufbewahrungsfristen</h1>

        <!-- Statistiken -->
        <div class="card" style="max-width: 800px; margin: 20px 0; padding: 20px; background: white;">
            <h2>📊 Datenbestand</h2>
            <table class="wp-list-table widefat fixed striped">
                <tbody>
                    <tr>
                        <td><strong>Aktive Teilnehmer:</strong></td>
                        <td><?php echo esc_html($stats['aktiv']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Bereits anonymisiert:</strong></td>
                        <td><?php echo esc_html($stats['anonymisiert']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Gewinner (geschützt):</strong></td>
                        <td><?php echo esc_html($stats['gewinner']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Nächste automatische Löschung:</strong></td>
                        <td><?php echo esc_html($stats['naechste_loeschung']); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Konfiguration -->
        <div class="card" style="max-width: 800px; margin: 20px 0; padding: 20px; background: white;">
            <h2>⚙️ Aktuelle Konfiguration</h2>
            <p><strong>Gewinnspiel-Ende:</strong> <?php echo esc_html(get_option('gewinnspiel_ende_datum', 'Nicht gesetzt')); ?></p>
            <p><strong>Aufbewahrungsfrist:</strong> <?php echo esc_html(get_option('gewinnspiel_aufbewahrungsfrist', 90)); ?> Tage</p>
            <p><strong>Gewinner behalten:</strong> <?php echo get_option('gewinnspiel_gewinner_behalten', 'ja') === 'ja' ? '✅ Ja' : '❌ Nein'; ?></p>
            <p><strong>Löschmethode:</strong> <?php echo get_option('gewinnspiel_vollstaendig_loeschen', 'nein') === 'ja' ? 'Vollständig löschen' : 'Anonymisieren'; ?></p>
            
            <a href="<?php echo admin_url('options-general.php?page=adventskalender#dsgvo'); ?>" class="button button-primary">Einstellungen ändern</a>
        </div>

        <!-- Manuelle Löschung -->
        <div class="card" style="max-width: 800px; margin: 20px 0; padding: 20px; background: white;">
            <h2>🗑️ Manuelle Datenlöschung</h2>
            <p>Sie können die automatische Löschung auch manuell auslösen.</p>
            
            <form method="post" action="">
                <?php wp_nonce_field('dsgvo_manuell_loeschen', 'dsgvo_nonce'); ?>
                <p class="submit">
                    <input type="submit" name="manuell_loeschen" class="button button-secondary" value="🗑️ Alte Daten jetzt löschen"
                           onclick="return confirm('Möchten Sie wirklich alle abgelaufenen Teilnehmerdaten löschen? Diese Aktion kann nicht rückgängig gemacht werden.');">
                </p>
            </form>
        </div>

        <!-- Löschungs-Log -->
        <?php if (!empty($logs)): ?>
        <div class="card" style="max-width: 1000px; margin: 20px 0; padding: 20px; background: white;">
            <h2>📜 Löschungs-Protokoll</h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Anzahl gelöscht</th>
                        <th>Ablaufdatum</th>
                        <th>Methode</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($logs, 0, 20) as $log): ?>
                    <tr>
                        <td><?php echo esc_html($log['geloescht_am']); ?></td>
                        <td><?php echo esc_html($log['anzahl_geloescht']); ?> Teilnehmer</td>
                        <td><?php echo esc_html($log['ablauf_datum']); ?></td>
                        <td><?php echo $log['methode'] === 'vollstaendig' ? 'Vollständig gelöscht' : 'Anonymisiert'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Hilfe -->
        <div class="card" style="max-width: 800px; margin: 20px 0; padding: 20px; background: #f0f0f1;">
            <h3>ℹ️ DSGVO-Hinweise</h3>
            <ul>
                <li><strong>Automatische Löschung:</strong> Erfolgt täglich um <?php echo date('H:i', wp_next_scheduled('gewinnspiel_auto_loeschen')); ?> Uhr</li>
                <li><strong>Aufbewahrungsfrist:</strong> Beginnt mit dem Gewinnspiel-Ende</li>
                <li><strong>Anonymisierung:</strong> Name und E-Mail werden unkenntlich gemacht (empfohlen)</li>
                <li><strong>Vollständige Löschung:</strong> Post wird komplett entfernt (keine Statistiken mehr möglich)</li>
                <li><strong>Gewinner-Schutz:</strong> Gewinner-Daten können länger aufbewahrt werden (Nachweispflicht)</li>
            </ul>
        </div>
    </div>
    <?php
}

/**
 * DSGVO Statistiken
 */
function gewinnspiel_dsgvo_get_stats() {
    $total = wp_count_posts('gewinnteilnehmer')->publish;
    
    $anonymisiert_query = new WP_Query([
        'post_type' => 'gewinnteilnehmer',
        'posts_per_page' => -1,
        'meta_query' => [
            ['key' => 'dsgvo_anonymisiert', 'value' => 'ja']
        ],
        'fields' => 'ids'
    ]);
    
    $gewinner_query = new WP_Query([
        'post_type' => 'gewinnteilnehmer',
        'posts_per_page' => -1,
        'meta_query' => [
            ['key' => 'ist_gewinner', 'value' => 'ja']
        ],
        'fields' => 'ids'
    ]);

    $naechste_loeschung = wp_next_scheduled('gewinnspiel_auto_loeschen');
    $naechste_loeschung_text = $naechste_loeschung ? date('d.m.Y H:i', $naechste_loeschung) . ' Uhr' : 'Nicht geplant';

    return [
        'aktiv' => $total - $anonymisiert_query->post_count,
        'anonymisiert' => $anonymisiert_query->post_count,
        'gewinner' => $gewinner_query->post_count,
        'naechste_loeschung' => $naechste_loeschung_text
    ];
}
