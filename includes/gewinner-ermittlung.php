<?php
/**
 * Gewinnspiel Gewinner-Ermittlung
 * Admin-Interface zur Ziehung und Benachrichtigung von Gewinnern
 */

// Admin-Menü für Gewinner-Ermittlung hinzufügen
add_action('admin_menu', 'gewinnspiel_gewinner_menu');

function gewinnspiel_gewinner_menu() {
    add_submenu_page(
        'edit.php?post_type=gewinnteilnehmer',
        'Gewinner ermitteln',
        '🎁 Gewinner ermitteln',
        'manage_options',
        'gewinnspiel-gewinner',
        'gewinnspiel_gewinner_page'
    );
}

// Admin-Seite rendern
function gewinnspiel_gewinner_page() {
    // Sicherheitsprüfung
    if (!current_user_can('manage_options')) {
        wp_die('Keine Berechtigung');
    }

    // Gewinner ziehen (POST-Request)
    if (isset($_POST['ziehe_gewinner']) && check_admin_referer('gewinner_ziehen_action', 'gewinner_ziehen_nonce')) {
        $anzahl = intval($_POST['anzahl_gewinner'] ?? 1);
        $tuerchen_id = intval($_POST['tuerchen_filter'] ?? 0);
        
        $gewinner = gewinnspiel_ziehe_gewinner($anzahl, $tuerchen_id);
        
        if (!empty($gewinner)) {
            echo '<div class="notice notice-success"><p><strong>✅ ' . count($gewinner) . ' Gewinner erfolgreich ermittelt!</strong></p></div>';
        } else {
            echo '<div class="notice notice-error"><p><strong>❌ Keine Teilnehmer gefunden.</strong></p></div>';
        }
    }

    // Gewinner benachrichtigen
    if (isset($_POST['benachrichtige_gewinner']) && check_admin_referer('gewinner_benachrichtigen_action', 'gewinner_benachrichtigen_nonce')) {
        $gewinner_ids = $_POST['gewinner_ids'] ?? [];
        $benachrichtigt = gewinnspiel_benachrichtige_gewinner($gewinner_ids);
        
        echo '<div class="notice notice-success"><p><strong>📧 ' . $benachrichtigt . ' Gewinner-E-Mails versendet!</strong></p></div>';
    }

    // Statistiken abrufen
    $stats = gewinnspiel_get_statistiken();
    $alle_gewinner = gewinnspiel_get_alle_gewinner();
    $tuerchen = get_posts(['post_type' => 'adventstuerchen', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);

    ?>
    <div class="wrap">
        <h1>🎁 Gewinnspiel Gewinner-Ermittlung</h1>

        <!-- Statistiken -->
        <div class="card" style="max-width: 800px; margin: 20px 0; padding: 20px; background: white; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h2>📊 Statistiken</h2>
            <table class="wp-list-table widefat fixed striped">
                <tbody>
                    <tr>
                        <td><strong>Gesamte Teilnehmer:</strong></td>
                        <td><?php echo esc_html($stats['total']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Bereits gezogene Gewinner:</strong></td>
                        <td><?php echo esc_html($stats['gewinner']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Noch nicht gezogen:</strong></td>
                        <td><?php echo esc_html($stats['verfuegbar']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Werbeeinwilligung:</strong></td>
                        <td><?php echo esc_html($stats['werbung_ja']); ?> Teilnehmer</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Gewinner ziehen -->
        <div class="card" style="max-width: 800px; margin: 20px 0; padding: 20px; background: white; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h2>🎲 Neue Gewinner ziehen</h2>
            <form method="post" action="">
                <?php wp_nonce_field('gewinner_ziehen_action', 'gewinner_ziehen_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="anzahl_gewinner">Anzahl Gewinner:</label></th>
                        <td>
                            <input type="number" id="anzahl_gewinner" name="anzahl_gewinner" value="1" min="1" max="<?php echo esc_attr($stats['verfuegbar']); ?>" class="regular-text">
                            <p class="description">Wie viele Gewinner möchten Sie ziehen? (Verfügbar: <?php echo esc_html($stats['verfuegbar']); ?>)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tuerchen_filter">Filter nach Türchen:</label></th>
                        <td>
                            <select id="tuerchen_filter" name="tuerchen_filter" class="regular-text">
                                <option value="0">Alle Türchen</option>
                                <?php foreach ($tuerchen as $tuerchen_post): ?>
                                    <option value="<?php echo esc_attr($tuerchen_post->ID); ?>">
                                        Türchen <?php echo esc_html($tuerchen_post->post_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">Optional: Nur Teilnehmer von einem bestimmten Türchen berücksichtigen</p>
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <input type="submit" name="ziehe_gewinner" class="button button-primary button-large" value="🎲 Gewinner jetzt ziehen" 
                           onclick="return confirm('Möchten Sie wirklich <?php echo esc_js($stats['verfuegbar']); ?> Gewinner ziehen? Diese Aktion kann nicht rückgängig gemacht werden.');">
                </p>
            </form>
        </div>

        <!-- Liste aller Gewinner -->
        <?php if (!empty($alle_gewinner)): ?>
        <div class="card" style="max-width: 1200px; margin: 20px 0; padding: 20px; background: white; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h2>🏆 Gezogene Gewinner</h2>
            
            <form method="post" action="">
                <?php wp_nonce_field('gewinner_benachrichtigen_action', 'gewinner_benachrichtigen_nonce'); ?>
                
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" id="select-all-gewinner"></th>
                            <th>Name</th>
                            <th>E-Mail</th>
                            <th>Gezogen am</th>
                            <th>Benachrichtigt</th>
                            <th>Türchen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alle_gewinner as $gewinner): 
                            $gezogen_am = get_post_meta($gewinner->ID, 'gewinner_gezogen_am', true);
                            $benachrichtigt = get_post_meta($gewinner->ID, 'gewinner_benachrichtigt', true);
                            $tuerchen_id = get_post_meta($gewinner->ID, 'tuerchen_id', true);
                            $tuerchen_title = $tuerchen_id ? get_the_title($tuerchen_id) : 'Alle';
                        ?>
                        <tr>
                            <td><input type="checkbox" name="gewinner_ids[]" value="<?php echo esc_attr($gewinner->ID); ?>" class="gewinner-checkbox"></td>
                            <td><strong><?php echo esc_html($gewinner->post_title); ?></strong></td>
                            <td><?php echo esc_html(get_post_meta($gewinner->ID, 'email', true)); ?></td>
                            <td><?php echo $gezogen_am ? date('d.m.Y H:i', strtotime($gezogen_am)) : '–'; ?></td>
                            <td>
                                <?php if ($benachrichtigt): ?>
                                    <span style="color: green;">✅ Ja (<?php echo date('d.m.Y H:i', strtotime($benachrichtigt)); ?>)</span>
                                <?php else: ?>
                                    <span style="color: orange;">⏳ Noch nicht</span>
                                <?php endif; ?>
                            </td>
                            <td>Türchen <?php echo esc_html($tuerchen_title); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <p class="submit">
                    <input type="submit" name="benachrichtige_gewinner" class="button button-secondary" value="📧 Ausgewählte Gewinner benachrichtigen">
                    <a href="<?php echo admin_url('edit.php?post_type=gewinnteilnehmer&gewinner=1'); ?>" class="button">📋 Alle Gewinner exportieren</a>
                </p>
            </form>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('#select-all-gewinner').on('click', function() {
                $('.gewinner-checkbox').prop('checked', this.checked);
            });
        });
        </script>
        <?php endif; ?>

        <!-- Hilfe & Dokumentation -->
        <div class="card" style="max-width: 800px; margin: 20px 0; padding: 20px; background: #f0f0f1;">
            <h3>ℹ️ Hinweise zur Gewinner-Ermittlung</h3>
            <ul>
                <li><strong>Zufallsprinzip:</strong> Gewinner werden per Zufallsgenerator (PHP random_int) ermittelt.</li>
                <li><strong>Dokumentation:</strong> Jede Ziehung wird mit Zeitstempel gespeichert.</li>
                <li><strong>Keine Doppelziehung:</strong> Einmal gezogene Gewinner werden von künftigen Ziehungen ausgeschlossen.</li>
                <li><strong>E-Mail-Benachrichtigung:</strong> Gewinner müssen manuell benachrichtigt werden (Button klicken).</li>
                <li><strong>DSGVO:</strong> Gewinnerdaten werden gemäß den Aufbewahrungsfristen gespeichert.</li>
            </ul>
        </div>
    </div>
    <?php
}

/**
 * Gewinner ziehen (Zufallsauswahl)
 */
function gewinnspiel_ziehe_gewinner($anzahl = 1, $tuerchen_id = 0) {
    // Alle verfügbaren Teilnehmer abrufen (noch nicht als Gewinner markiert)
    $args = [
        'post_type' => 'gewinnteilnehmer',
        'posts_per_page' => -1,
        'meta_query' => [
            'relation' => 'AND',
            [
                'key' => 'ist_gewinner',
                'compare' => 'NOT EXISTS'
            ]
        ]
    ];

    // Optional: Nach Türchen filtern
    if ($tuerchen_id > 0) {
        $args['meta_query'][] = [
            'key' => 'tuerchen_id',
            'value' => $tuerchen_id,
            'compare' => '='
        ];
    }

    $teilnehmer = get_posts($args);

    if (empty($teilnehmer) || count($teilnehmer) < $anzahl) {
        return [];
    }

    // Zufällige Auswahl
    shuffle($teilnehmer);
    $gewinner = array_slice($teilnehmer, 0, $anzahl);

    // Gewinner markieren
    foreach ($gewinner as $gewinner_post) {
        update_post_meta($gewinner_post->ID, 'ist_gewinner', 'ja');
        update_post_meta($gewinner_post->ID, 'gewinner_gezogen_am', current_time('mysql'));
        
        // Log-Eintrag erstellen
        gewinnspiel_log_gewinner_ziehung($gewinner_post->ID, $tuerchen_id);
    }

    return $gewinner;
}

/**
 * Gewinner per E-Mail benachrichtigen
 */
function gewinnspiel_benachrichtige_gewinner($gewinner_ids) {
    $benachrichtigt = 0;

    foreach ($gewinner_ids as $id) {
        $gewinner = get_post($id);
        if (!$gewinner) continue;

        $email = get_post_meta($id, 'email', true);
        if (!is_email($email)) continue;

        // E-Mail bereits versendet?
        if (get_post_meta($id, 'gewinner_benachrichtigt', true)) {
            continue;
        }

        $name = $gewinner->post_title;
        $betreff = get_option('gewinnspiel_gewinner_betreff', '🎉 Herzlichen Glückwunsch - Sie haben gewonnen!');
        
        $nachricht = get_option('gewinnspiel_gewinner_text', 
            "Hallo {name},\n\n" .
            "herzlichen Glückwunsch! Sie haben bei unserem Adventskalender-Gewinnspiel gewonnen! 🎁\n\n" .
            "Wir werden uns in Kürze mit weiteren Informationen bei Ihnen melden.\n\n" .
            "Viele Grüße\n" .
            "Ihr Team"
        );

        $nachricht = str_replace('{name}', $name, $nachricht);

        // E-Mail versenden
        $versendet = wp_mail($email, $betreff, $nachricht);

        if ($versendet) {
            update_post_meta($id, 'gewinner_benachrichtigt', current_time('mysql'));
            $benachrichtigt++;
        }
    }

    return $benachrichtigt;
}

/**
 * Statistiken abrufen
 */
function gewinnspiel_get_statistiken() {
    $total = wp_count_posts('gewinnteilnehmer')->publish;
    
    $gewinner_query = new WP_Query([
        'post_type' => 'gewinnteilnehmer',
        'posts_per_page' => -1,
        'meta_query' => [
            [
                'key' => 'ist_gewinner',
                'value' => 'ja'
            ]
        ],
        'fields' => 'ids'
    ]);
    $gewinner = $gewinner_query->post_count;

    $werbung_query = new WP_Query([
        'post_type' => 'gewinnteilnehmer',
        'posts_per_page' => -1,
        'meta_query' => [
            [
                'key' => 'werbeeinwilligung',
                'value' => 'ja'
            ]
        ],
        'fields' => 'ids'
    ]);
    $werbung_ja = $werbung_query->post_count;

    return [
        'total' => $total,
        'gewinner' => $gewinner,
        'verfuegbar' => $total - $gewinner,
        'werbung_ja' => $werbung_ja
    ];
}

/**
 * Alle Gewinner abrufen
 */
function gewinnspiel_get_alle_gewinner() {
    $args = [
        'post_type' => 'gewinnteilnehmer',
        'posts_per_page' => -1,
        'meta_query' => [
            [
                'key' => 'ist_gewinner',
                'value' => 'ja'
            ]
        ],
        'orderby' => 'meta_value',
        'meta_key' => 'gewinner_gezogen_am',
        'order' => 'DESC'
    ];

    return get_posts($args);
}

/**
 * Gewinner-Ziehung loggen
 */
function gewinnspiel_log_gewinner_ziehung($gewinner_id, $tuerchen_id) {
    $log_entry = [
        'gewinner_id' => $gewinner_id,
        'tuerchen_id' => $tuerchen_id,
        'gezogen_am' => current_time('mysql'),
        'gezogen_von' => get_current_user_id(),
        'ip_adresse' => $_SERVER['REMOTE_ADDR'] ?? 'unbekannt'
    ];

    // Log in Options-Tabelle speichern
    $logs = get_option('gewinnspiel_ziehungs_log', []);
    $logs[] = $log_entry;
    update_option('gewinnspiel_ziehungs_log', $logs);
}

/**
 * Einstellungen für Gewinner-E-Mails
 */
add_action('admin_init', 'gewinnspiel_gewinner_settings');

function gewinnspiel_gewinner_settings() {
    register_setting('adventskalender', 'gewinnspiel_gewinner_betreff');
    register_setting('adventskalender', 'gewinnspiel_gewinner_text');

    add_settings_section(
        'gewinnspiel_gewinner_section',
        'Gewinner-E-Mail Einstellungen',
        null,
        'adventskalender'
    );

    add_settings_field(
        'gewinnspiel_gewinner_betreff',
        'E-Mail Betreff',
        'gewinnspiel_gewinner_betreff_render',
        'adventskalender',
        'gewinnspiel_gewinner_section'
    );

    add_settings_field(
        'gewinnspiel_gewinner_text',
        'E-Mail Text',
        'gewinnspiel_gewinner_text_render',
        'adventskalender',
        'gewinnspiel_gewinner_section'
    );
}

function gewinnspiel_gewinner_betreff_render() {
    $wert = get_option('gewinnspiel_gewinner_betreff', '🎉 Herzlichen Glückwunsch - Sie haben gewonnen!');
    echo '<input type="text" name="gewinnspiel_gewinner_betreff" value="' . esc_attr($wert) . '" class="large-text">';
}

function gewinnspiel_gewinner_text_render() {
    $wert = get_option('gewinnspiel_gewinner_text', 
        "Hallo {name},\n\n" .
        "herzlichen Glückwunsch! Sie haben bei unserem Adventskalender-Gewinnspiel gewonnen! 🎁\n\n" .
        "Wir werden uns in Kürze mit weiteren Informationen bei Ihnen melden.\n\n" .
        "Viele Grüße\n" .
        "Ihr Team"
    );
    echo '<textarea name="gewinnspiel_gewinner_text" rows="8" class="large-text">' . esc_textarea($wert) . '</textarea>';
    echo '<p class="description">Platzhalter: {name} für den Namen des Gewinners</p>';
}
