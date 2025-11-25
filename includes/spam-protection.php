<?php
/**
 * Erweiterter Spam-Schutz für Gewinnspiel-Formular
 * - Honeypot-Feld (unsichtbares Feld gegen Bots)
 * - Rate-Limiting (Zeitbasierte Limitierung)
 * - Time-based Submission Check (zu schnelle Absendungen blockieren)
 * - IP-basierte Blockierung
 */

/**
 * Honeypot-Feld zum Formular hinzufügen
 * Wird in includes/modal-einwilligungen.php oder Formular-Template eingefügt
 */
function gewinnspiel_render_honeypot() {
    ?>
    <!-- Honeypot: Unsichtbares Feld - Bots füllen es aus, Menschen nicht -->
    <div style="position: absolute; left: -9999px; opacity: 0; pointer-events: none;" aria-hidden="true">
        <label for="gewinnspiel_website">Website (bitte leer lassen):</label>
        <input type="text" name="gewinnspiel_website" id="gewinnspiel_website" value="" tabindex="-1" autocomplete="off">
    </div>
    
    <!-- Zeitstempel für Time-based Check -->
    <input type="hidden" name="gewinnspiel_timestamp" value="<?php echo esc_attr(time()); ?>">
    <?php
}

/**
 * Spam-Prüfungen durchführen
 * Wird in gewinnspiel-handler.php VOR der Datenspeicherung aufgerufen
 */
function gewinnspiel_spam_check() {
    $errors = [];

    // 1. HONEYPOT CHECK
    if (!empty($_POST['gewinnspiel_website'])) {
        gewinnspiel_log_spam('honeypot', 'Honeypot-Feld wurde ausgefüllt (Bot erkannt)');
        $errors[] = 'spam_honeypot';
    }

    // 2. TIME-BASED CHECK (Formular zu schnell abgeschickt)
    if (isset($_POST['gewinnspiel_timestamp'])) {
        $timestamp = intval($_POST['gewinnspiel_timestamp']);
        $min_sekunden = intval(get_option('gewinnspiel_min_submit_zeit', 1)); // Mindestens 1 Sekunde (für Tests)
        
        if ((time() - $timestamp) < $min_sekunden) {
            gewinnspiel_log_spam('time_based', 'Formular zu schnell abgeschickt (Bot-Verdacht)');
            $errors[] = 'spam_too_fast';
        }
    }

    // 3. RATE LIMITING (IP-basiert)
    $ip = gewinnspiel_get_client_ip();
    $rate_limit_ok = gewinnspiel_check_rate_limit($ip);
    
    if (!$rate_limit_ok) {
        gewinnspiel_log_spam('rate_limit', "Zu viele Versuche von IP: $ip");
        $errors[] = 'spam_rate_limit';
    }

    // 4. DUPLICATE EMAIL CHECK
    $email = sanitize_email($_POST['email'] ?? '');
    if ($email && gewinnspiel_email_bereits_verwendet($email)) {
        $duplicate_erlaubt = get_option('gewinnspiel_mehrfachteilnahme', 'nein');
        if ($duplicate_erlaubt === 'nein') {
            $errors[] = 'duplicate_email';
        }
    }

    // 5. BLACKLIST CHECK (IP oder E-Mail)
    if (gewinnspiel_ist_geblockt($ip, $email)) {
        gewinnspiel_log_spam('blacklist', "Blockierte IP/E-Mail: $ip / $email");
        $errors[] = 'spam_blocked';
    }

    return empty($errors) ? true : $errors;
}

/**
 * Client-IP ermitteln (auch hinter Proxy/Cloudflare)
 */
function gewinnspiel_get_client_ip() {
    $ip_keys = [
        'HTTP_CF_CONNECTING_IP', // Cloudflare
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_REAL_IP',
        'REMOTE_ADDR'
    ];

    foreach ($ip_keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            // Falls mehrere IPs (Proxy-Chain), erste nehmen
            if (strpos($ip, ',') !== false) {
                $ip = explode(',', $ip)[0];
            }
            return trim($ip);
        }
    }

    return 'unbekannt';
}

/**
 * Rate Limiting prüfen (max. X Versuche pro Zeitraum)
 */
function gewinnspiel_check_rate_limit($ip) {
    $max_versuche = intval(get_option('gewinnspiel_max_versuche', 10)); // Max 10 Versuche (für Tests erhöht)
    $zeitraum = intval(get_option('gewinnspiel_rate_limit_zeit', 3600)); // innerhalb 1 Stunde (3600 Sek)
    
    // Transient-Key für diese IP
    $transient_key = 'gewinnspiel_ratelimit_' . md5($ip);
    $versuche = get_transient($transient_key);

    if ($versuche === false) {
        // Erster Versuch
        set_transient($transient_key, 1, $zeitraum);
        return true;
    }

    if ($versuche >= $max_versuche) {
        // Limit erreicht
        return false;
    }

    // Versuche erhöhen
    set_transient($transient_key, $versuche + 1, $zeitraum);
    return true;
}

/**
 * Prüfen, ob E-Mail bereits verwendet wurde
 */
function gewinnspiel_email_bereits_verwendet($email) {
    $query = new WP_Query([
        'post_type' => 'gewinnteilnehmer',
        'posts_per_page' => 1,
        'meta_query' => [
            [
                'key' => 'email',
                'value' => $email,
                'compare' => '='
            ]
        ],
        'fields' => 'ids'
    ]);

    return $query->post_count > 0;
}

/**
 * Prüfen, ob IP oder E-Mail auf Blacklist steht
 */
function gewinnspiel_ist_geblockt($ip, $email) {
    $blacklist_ips = get_option('gewinnspiel_blacklist_ips', []);
    $blacklist_emails = get_option('gewinnspiel_blacklist_emails', []);

    // IP-Check
    if (in_array($ip, $blacklist_ips)) {
        return true;
    }

    // E-Mail-Check
    if (in_array($email, $blacklist_emails)) {
        return true;
    }

    // Domain-Check (z.B. temporäre E-Mail-Dienste)
    $email_domain = substr(strrchr($email, "@"), 1);
    $blacklist_domains = get_option('gewinnspiel_blacklist_domains', [
        'tempmail.com',
        '10minutemail.com',
        'guerrillamail.com',
        'throwaway.email'
    ]);

    if (in_array($email_domain, $blacklist_domains)) {
        return true;
    }

    return false;
}

// Spam-Versuch loggen
function gewinnspiel_log_spam($typ, $nachricht) {
    $log_entry = [
        'typ' => $typ,
        'nachricht' => $nachricht,
        'ip' => gewinnspiel_get_client_ip(),
        'timestamp' => current_time('mysql'),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unbekannt'
    ];

    $logs = get_option('gewinnspiel_spam_log', []);
    $logs[] = $log_entry;
    
    // Nur letzte 100 Einträge behalten
    if (count($logs) > 100) {
        $logs = array_slice($logs, -100);
    }
    
    update_option('gewinnspiel_spam_log', $logs);
}

/**
 * Admin-Einstellungen für Spam-Schutz
 */
add_action('admin_init', 'gewinnspiel_spam_settings');

function gewinnspiel_spam_settings() {
    register_setting('adventskalender', 'gewinnspiel_min_submit_zeit');
    register_setting('adventskalender', 'gewinnspiel_max_versuche');
    register_setting('adventskalender', 'gewinnspiel_rate_limit_zeit');
    register_setting('adventskalender', 'gewinnspiel_mehrfachteilnahme');
    register_setting('adventskalender', 'gewinnspiel_blacklist_ips');
    register_setting('adventskalender', 'gewinnspiel_blacklist_emails');
    register_setting('adventskalender', 'gewinnspiel_blacklist_domains');

    add_settings_section(
        'gewinnspiel_spam_section',
        'Spam-Schutz Einstellungen',
        'gewinnspiel_spam_section_callback',
        'adventskalender'
    );

    add_settings_field(
        'gewinnspiel_min_submit_zeit',
        'Minimale Ausfüllzeit (Sekunden)',
        'gewinnspiel_min_submit_zeit_render',
        'adventskalender',
        'gewinnspiel_spam_section'
    );

    add_settings_field(
        'gewinnspiel_max_versuche',
        'Max. Versuche pro IP',
        'gewinnspiel_max_versuche_render',
        'adventskalender',
        'gewinnspiel_spam_section'
    );

    add_settings_field(
        'gewinnspiel_rate_limit_zeit',
        'Rate-Limit Zeitraum (Sekunden)',
        'gewinnspiel_rate_limit_zeit_render',
        'adventskalender',
        'gewinnspiel_spam_section'
    );

    add_settings_field(
        'gewinnspiel_mehrfachteilnahme',
        'Mehrfachteilnahme erlauben?',
        'gewinnspiel_mehrfachteilnahme_render',
        'adventskalender',
        'gewinnspiel_spam_section'
    );

    add_settings_field(
        'gewinnspiel_blacklist_ips',
        'Blockierte IPs',
        'gewinnspiel_blacklist_ips_render',
        'adventskalender',
        'gewinnspiel_spam_section'
    );

    add_settings_field(
        'gewinnspiel_blacklist_emails',
        'Blockierte E-Mails',
        'gewinnspiel_blacklist_emails_render',
        'adventskalender',
        'gewinnspiel_spam_section'
    );

    add_settings_field(
        'gewinnspiel_blacklist_domains',
        'Blockierte E-Mail-Domains',
        'gewinnspiel_blacklist_domains_render',
        'adventskalender',
        'gewinnspiel_spam_section'
    );
}

function gewinnspiel_spam_section_callback() {
    echo '<p>Konfigurieren Sie die Spam-Schutz-Mechanismen für das Gewinnspiel-Formular.</p>';
}

function gewinnspiel_min_submit_zeit_render() {
    $wert = get_option('gewinnspiel_min_submit_zeit', 3);
    echo '<input type="number" name="gewinnspiel_min_submit_zeit" value="' . esc_attr($wert) . '" min="1" max="60" class="small-text"> Sekunden';
    echo '<p class="description">Formular muss mindestens X Sekunden geöffnet sein. Schützt gegen Bots. (Empfohlen: 3-5 Sekunden)</p>';
}

function gewinnspiel_max_versuche_render() {
    $wert = get_option('gewinnspiel_max_versuche', 3);
    echo '<input type="number" name="gewinnspiel_max_versuche" value="' . esc_attr($wert) . '" min="1" max="10" class="small-text"> Versuche';
    echo '<p class="description">Wie viele Teilnahme-Versuche pro IP erlaubt? (Empfohlen: 3)</p>';
}

function gewinnspiel_rate_limit_zeit_render() {
    $wert = get_option('gewinnspiel_rate_limit_zeit', 3600);
    $stunden = round($wert / 3600, 1);
    echo '<input type="number" name="gewinnspiel_rate_limit_zeit" value="' . esc_attr($wert) . '" min="60" max="86400" class="small-text"> Sekunden (= ' . $stunden . ' Stunden)';
    echo '<p class="description">Zeitraum für Rate-Limiting. (Empfohlen: 3600 = 1 Stunde)</p>';
}

function gewinnspiel_mehrfachteilnahme_render() {
    $wert = get_option('gewinnspiel_mehrfachteilnahme', 'nein');
    ?>
    <label>
        <input type="radio" name="gewinnspiel_mehrfachteilnahme" value="nein" <?php checked($wert, 'nein'); ?>>
        Nein - Eine E-Mail kann nur einmal teilnehmen
    </label><br>
    <label>
        <input type="radio" name="gewinnspiel_mehrfachteilnahme" value="ja" <?php checked($wert, 'ja'); ?>>
        Ja - Mehrfachteilnahmen erlauben
    </label>
    <p class="description">Soll dieselbe E-Mail-Adresse mehrfach teilnehmen können?</p>
    <?php
}

function gewinnspiel_blacklist_ips_render() {
    $wert = get_option('gewinnspiel_blacklist_ips', []);
    $wert_string = is_array($wert) ? implode("\n", $wert) : '';
    echo '<textarea name="gewinnspiel_blacklist_ips" rows="5" class="large-text">' . esc_textarea($wert_string) . '</textarea>';
    echo '<p class="description">Eine IP pro Zeile. Diese IPs werden blockiert.</p>';
}

function gewinnspiel_blacklist_emails_render() {
    $wert = get_option('gewinnspiel_blacklist_emails', []);
    $wert_string = is_array($wert) ? implode("\n", $wert) : '';
    echo '<textarea name="gewinnspiel_blacklist_emails" rows="5" class="large-text">' . esc_textarea($wert_string) . '</textarea>';
    echo '<p class="description">Eine E-Mail pro Zeile. Diese E-Mail-Adressen werden blockiert.</p>';
}

function gewinnspiel_blacklist_domains_render() {
    $wert = get_option('gewinnspiel_blacklist_domains', [
        'tempmail.com',
        '10minutemail.com',
        'guerrillamail.com',
        'throwaway.email'
    ]);
    $wert_string = is_array($wert) ? implode("\n", $wert) : '';
    echo '<textarea name="gewinnspiel_blacklist_domains" rows="5" class="large-text">' . esc_textarea($wert_string) . '</textarea>';
    echo '<p class="description">Eine Domain pro Zeile. Temporäre E-Mail-Dienste blockieren.</p>';
}

// Arrays beim Speichern korrekt verarbeiten
add_filter('pre_update_option_gewinnspiel_blacklist_ips', 'gewinnspiel_sanitize_array_option', 10, 2);
add_filter('pre_update_option_gewinnspiel_blacklist_emails', 'gewinnspiel_sanitize_array_option', 10, 2);
add_filter('pre_update_option_gewinnspiel_blacklist_domains', 'gewinnspiel_sanitize_array_option', 10, 2);

function gewinnspiel_sanitize_array_option($value, $old_value) {
    if (is_string($value)) {
        $lines = explode("\n", $value);
        $lines = array_map('trim', $lines);
        $lines = array_filter($lines); // Leere Zeilen entfernen
        return array_values($lines);
    }
    return $value;
}

//Admin-Seite: Spam-Log anzeigen
add_action('admin_menu', 'gewinnspiel_spam_menu');

function gewinnspiel_spam_menu() {
    add_submenu_page(
        'edit.php?post_type=gewinnteilnehmer',
        'Spam-Log',
        '🛡️ Spam-Log',
        'manage_options',
        'gewinnspiel-spam-log',
        'gewinnspiel_spam_log_page'
    );
}

function gewinnspiel_spam_log_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Keine Berechtigung');
    }

    $logs = get_option('gewinnspiel_spam_log', []);
    $logs = array_reverse($logs); // Neueste zuerst

    // Log löschen
    if (isset($_POST['clear_log']) && check_admin_referer('spam_clear_log', 'spam_nonce')) {
        update_option('gewinnspiel_spam_log', []);
        echo '<div class="notice notice-success"><p>✅ Spam-Log wurde geleert.</p></div>';
        $logs = [];
    }

    ?>
    <div class="wrap">
        <h1>🛡️ Spam-Schutz & Sicherheits-Log</h1>

        <div class="card" style="max-width: 1200px; margin: 20px 0; padding: 20px; background: white;">
            <h2>📊 Spam-Statistiken</h2>
            <p><strong>Gesamt blockierte Versuche:</strong> <?php echo count($logs); ?></p>
            
            <form method="post" action="">
                <?php wp_nonce_field('spam_clear_log', 'spam_nonce'); ?>
                <p>
                    <input type="submit" name="clear_log" class="button button-secondary" value="🗑️ Log löschen"
                           onclick="return confirm('Möchten Sie wirklich alle Log-Einträge löschen?');">
                    <a href="<?php echo admin_url('options-general.php?page=adventskalender#spam'); ?>" class="button">⚙️ Spam-Einstellungen</a>
                </p>
            </form>
        </div>

        <?php if (!empty($logs)): ?>
        <div class="card" style="max-width: 1400px; margin: 20px 0; padding: 20px; background: white;">
            <h2>📜 Blockierte Spam-Versuche (letzte 100)</h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Zeitpunkt</th>
                        <th>Typ</th>
                        <th>Nachricht</th>
                        <th>IP-Adresse</th>
                        <th>User Agent</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo esc_html($log['timestamp']); ?></td>
                        <td>
                            <?php
                            $badges = [
                                'honeypot' => '🍯 Honeypot',
                                'time_based' => '⏱️ Zu schnell',
                                'rate_limit' => '🚫 Rate-Limit',
                                'blacklist' => '⛔ Blacklist'
                            ];
                            echo esc_html($badges[$log['typ']] ?? $log['typ']);
                            ?>
                        </td>
                        <td><?php echo esc_html($log['nachricht']); ?></td>
                        <td><code><?php echo esc_html($log['ip']); ?></code></td>
                        <td style="font-size: 11px;"><?php echo esc_html(substr($log['user_agent'], 0, 80)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="notice notice-info"><p>ℹ️ Noch keine Spam-Versuche protokolliert.</p></div>
        <?php endif; ?>

        <!-- Hilfe -->
        <div class="card" style="max-width: 1000px; margin: 20px 0; padding: 20px; background: #f0f0f1;">
            <h3>ℹ️ Spam-Schutz Features</h3>
            <ul>
                <li><strong>🍯 Honeypot:</strong> Unsichtbares Feld, das nur Bots ausfüllen</li>
                <li><strong>⏱️ Time-based Check:</strong> Formular muss mind. X Sekunden offen sein</li>
                <li><strong>🚫 Rate-Limiting:</strong> Max. Anzahl Versuche pro IP & Zeitraum</li>
                <li><strong>📧 Duplicate-Check:</strong> E-Mail-Adressen nur einmal (optional)</li>
                <li><strong>⛔ Blacklist:</strong> IPs, E-Mails und Domains blockieren</li>
            </ul>
        </div>
    </div>
    <?php
}
