<?php
/**
 * Natives Gutschein-System für Adventskalender
 * Funktioniert ohne ACF - nutzt native WordPress Custom Fields
 */

/**
 * Gutschein-Metabox zum Türchen-Editor hinzufügen
 */
add_action('add_meta_boxes', 'gutschein_add_meta_box');

function gutschein_add_meta_box() {
    add_meta_box(
        'gutschein_meta_box',
        '🎁 Gutschein-Einstellungen',
        'gutschein_meta_box_callback',
        'adventstuerchen',
        'normal',
        'high'
    );
}

function gutschein_meta_box_callback($post) {
    // Nonce für Sicherheit
    wp_nonce_field('gutschein_save_meta_box', 'gutschein_nonce');

    // Aktuelle Werte abrufen
    $gutschein_aktiv = get_post_meta($post->ID, '_gutschein_aktiv', true);
    $gutschein_code = get_post_meta($post->ID, '_gutschein_code', true);
    $gutschein_wert = get_post_meta($post->ID, '_gutschein_wert', true);
    $gutschein_beschreibung = get_post_meta($post->ID, '_gutschein_beschreibung', true);
    $gutschein_bedingungen = get_post_meta($post->ID, '_gutschein_bedingungen', true);
    $gutschein_gueltig_bis = get_post_meta($post->ID, '_gutschein_gueltig_bis', true);
    $gutschein_link = get_post_meta($post->ID, '_gutschein_link', true);
    $gutschein_limit = get_post_meta($post->ID, '_gutschein_limit', true);
    $gutschein_verwendet_count = get_post_meta($post->ID, '_gutschein_verwendet_count', true) ?: 0;

    ?>
    <div style="padding: 10px;">
        <!-- Gutschein aktivieren -->
        <p>
            <label>
                <input type="checkbox" name="gutschein_aktiv" value="1" <?php checked($gutschein_aktiv, '1'); ?>>
                <strong>Gutschein für dieses Türchen aktivieren</strong>
            </label>
        </p>

        <div id="gutschein-felder" style="<?php echo $gutschein_aktiv ? '' : 'display:none;'; ?>">
            <hr>

            <!-- Gutscheincode -->
            <p>
                <label for="gutschein_code"><strong>Gutscheincode:</strong></label><br>
                <input type="text" id="gutschein_code" name="gutschein_code" value="<?php echo esc_attr($gutschein_code); ?>" 
                       class="widefat" placeholder="z.B. ADVENT2025" style="font-family: monospace; font-size: 16px;">
                <span class="description">Der Code, den Nutzer verwenden können</span>
            </p>

            <!-- Gutscheinwert -->
            <p>
                <label for="gutschein_wert"><strong>Gutscheinwert:</strong></label><br>
                <input type="text" id="gutschein_wert" name="gutschein_wert" value="<?php echo esc_attr($gutschein_wert); ?>" 
                       class="widefat" placeholder="z.B. 10% Rabatt oder 5€">
                <span class="description">Was bekommt der Nutzer? (z.B. "10% Rabatt", "5€ Gutschein", "Gratis Versand")</span>
            </p>

            <!-- Beschreibung -->
            <p>
                <label for="gutschein_beschreibung"><strong>Beschreibung:</strong></label><br>
                <textarea id="gutschein_beschreibung" name="gutschein_beschreibung" rows="3" 
                          class="widefat"><?php echo esc_textarea($gutschein_beschreibung); ?></textarea>
                <span class="description">Kurze Beschreibung des Gutscheins (wird im Modal angezeigt)</span>
            </p>

            <!-- Einlösebedingungen -->
            <p>
                <label for="gutschein_bedingungen"><strong>Einlösebedingungen:</strong></label><br>
                <textarea id="gutschein_bedingungen" name="gutschein_bedingungen" rows="2" 
                          class="widefat"><?php echo esc_textarea($gutschein_bedingungen); ?></textarea>
                <span class="description">Kleingedrucktes (z.B. "Nur gültig ab 50€ Warenwert")</span>
            </p>

            <!-- Gültig bis -->
            <p>
                <label for="gutschein_gueltig_bis"><strong>Gültig bis:</strong></label><br>
                <input type="date" id="gutschein_gueltig_bis" name="gutschein_gueltig_bis" 
                       value="<?php echo esc_attr($gutschein_gueltig_bis); ?>" class="widefat">
                <span class="description">Ablaufdatum des Gutscheins</span>
            </p>

            <!-- Einlöse-Link -->
            <p>
                <label for="gutschein_link"><strong>Einlöse-Link (optional):</strong></label><br>
                <input type="url" id="gutschein_link" name="gutschein_link" value="<?php echo esc_url($gutschein_link); ?>" 
                       class="widefat" placeholder="https://shop.example.com/gutschein">
                <span class="description">Link zum Shop oder zur Einlöse-Seite</span>
            </p>

            <!-- Verwendungs-Limit -->
            <p>
                <label for="gutschein_limit"><strong>Verwendungs-Limit:</strong></label><br>
                <input type="number" id="gutschein_limit" name="gutschein_limit" value="<?php echo esc_attr($gutschein_limit); ?>" 
                       min="0" class="small-text"> mal verwendbar
                <span class="description">(0 = unbegrenzt | Aktuell verwendet: <strong><?php echo esc_html($gutschein_verwendet_count); ?></strong> mal)</span>
            </p>

            <hr>

            <p style="background: #f0f0f1; padding: 10px; border-left: 4px solid #0073aa;">
                <strong>💡 Tipp:</strong> Der Gutscheincode wird automatisch im Türchen-Modal angezeigt, wenn das Türchen geöffnet wird.
            </p>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        $('input[name="gutschein_aktiv"]').on('change', function() {
            $('#gutschein-felder').toggle(this.checked);
        });
    });
    </script>
    <?php
}

/**
 * Gutschein-Daten speichern
 */
add_action('save_post_adventstuerchen', 'gutschein_save_meta_box');

function gutschein_save_meta_box($post_id) {
    // Sicherheitsprüfungen
    if (!isset($_POST['gutschein_nonce']) || !wp_verify_nonce($_POST['gutschein_nonce'], 'gutschein_save_meta_box')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Gutschein aktiv?
    $gutschein_aktiv = isset($_POST['gutschein_aktiv']) ? '1' : '0';
    update_post_meta($post_id, '_gutschein_aktiv', $gutschein_aktiv);

    // IMMER speichern, egal ob aktiv oder nicht (damit Daten nicht verloren gehen)
    // Gutscheincode
    if (isset($_POST['gutschein_code'])) {
        $code = sanitize_text_field($_POST['gutschein_code']);
        update_post_meta($post_id, '_gutschein_code', strtoupper($code)); // Immer Großbuchstaben
    }

    // Gutscheinwert
    if (isset($_POST['gutschein_wert'])) {
        update_post_meta($post_id, '_gutschein_wert', sanitize_text_field($_POST['gutschein_wert']));
    }

    // Beschreibung
    if (isset($_POST['gutschein_beschreibung'])) {
        update_post_meta($post_id, '_gutschein_beschreibung', sanitize_textarea_field($_POST['gutschein_beschreibung']));
    }

    // Bedingungen
    if (isset($_POST['gutschein_bedingungen'])) {
        update_post_meta($post_id, '_gutschein_bedingungen', sanitize_textarea_field($_POST['gutschein_bedingungen']));
    }

    // Gültig bis
    if (isset($_POST['gutschein_gueltig_bis'])) {
        update_post_meta($post_id, '_gutschein_gueltig_bis', sanitize_text_field($_POST['gutschein_gueltig_bis']));
    }

    // Link - WICHTIG: Auch speichern wenn leer, damit es nicht verloren geht
    if (isset($_POST['gutschein_link'])) {
        $link = esc_url_raw($_POST['gutschein_link']);
        update_post_meta($post_id, '_gutschein_link', $link);
        // Debug-Log für Entwickler
        error_log('Gutschein-Link gespeichert für Post ' . $post_id . ': ' . $link);
    }

    // Limit
    if (isset($_POST['gutschein_limit'])) {
        update_post_meta($post_id, '_gutschein_limit', intval($_POST['gutschein_limit']));
    }
}

/**
 * Gutschein-Anzeige im Türchen-Modal rendern
 * Diese Funktion wird im tuerchen-template.php eingebunden
 */
function gutschein_render_modal_content($post_id) {
    $gutschein_aktiv = get_post_meta($post_id, '_gutschein_aktiv', true);

    if ($gutschein_aktiv !== '1') {
        return; // Kein Gutschein für dieses Türchen
    }

    $code = get_post_meta($post_id, '_gutschein_code', true);
    $wert = get_post_meta($post_id, '_gutschein_wert', true);
    $beschreibung = get_post_meta($post_id, '_gutschein_beschreibung', true);
    $bedingungen = get_post_meta($post_id, '_gutschein_bedingungen', true);
    $gueltig_bis = get_post_meta($post_id, '_gutschein_gueltig_bis', true);
    $link = get_post_meta($post_id, '_gutschein_link', true);
    $limit = intval(get_post_meta($post_id, '_gutschein_limit', true));
    $verwendet = intval(get_post_meta($post_id, '_gutschein_verwendet_count', true));

    // Limit-Check
    $limit_erreicht = ($limit > 0 && $verwendet >= $limit);

    ?>
    <div class="gutschein-box" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                      padding: 30px; border-radius: 12px; margin: 20px 0; color: white; text-align: center;">
        <div style="font-size: 48px; margin-bottom: 10px;">🎁</div>
        <h3 style="color: white; font-size: 24px; margin-bottom: 15px;">Dein Gutschein</h3>
        
        <?php if ($limit_erreicht): ?>
            <div style="background: rgba(255,0,0,0.3); padding: 15px; border-radius: 8px; margin: 20px 0;">
                <p style="color: white; margin: 0;">⚠️ Dieser Gutschein wurde bereits <?php echo $verwendet; ?> mal verwendet und ist nicht mehr verfügbar.</p>
            </div>
        <?php else: ?>
            <p style="font-size: 18px; margin-bottom: 20px;"><?php echo esc_html($wert); ?></p>

            <?php if ($beschreibung): ?>
                <p style="font-size: 14px; opacity: 0.9; margin-bottom: 20px;"><?php echo esc_html($beschreibung); ?></p>
            <?php endif; ?>

            <!-- Gutscheincode -->
            <div style="background: rgba(255,255,255,0.2); padding: 20px; border-radius: 8px; margin: 20px 0; backdrop-filter: blur(10px);">
                <p style="font-size: 12px; text-transform: uppercase; letter-spacing: 2px; opacity: 0.8; margin-bottom: 10px;">Gutscheincode:</p>
                <div style="display: flex; align-items: center; justify-content: center; gap: 10px;">
                    <input type="text" id="gutschein-code-<?php echo $post_id; ?>" 
                           value="<?php echo esc_attr($code); ?>" 
                           readonly
                           style="font-family: monospace; font-size: 24px; font-weight: bold; text-align: center; 
                                  padding: 15px; background: white; color: #333; border: none; border-radius: 8px; 
                                  width: 300px; max-width: 100%;">
                    <button onclick="window.gutscheinKopieren(<?php echo $post_id; ?>)" 
                            class="gutschein-kopieren-btn"
                            style="background: white; color: #667eea; border: none; padding: 15px 20px; 
                                   border-radius: 8px; cursor: pointer; font-weight: bold; transition: all 0.3s;">
                        📋 Kopieren
                    </button>
                </div>
                <p id="kopiert-meldung-<?php echo $post_id; ?>" 
                   style="font-size: 14px; margin-top: 10px; color: #a0ff9f; display: none;">
                    ✅ Code kopiert!
                </p>
            </div>

            <!-- Gültig bis -->
            <?php if ($gueltig_bis): 
                $gueltig_bis_formatted = date('d.m.Y', strtotime($gueltig_bis));
            ?>
                <p style="font-size: 13px; opacity: 0.8; margin-top: 15px;">
                    ⏰ Gültig bis: <?php echo esc_html($gueltig_bis_formatted); ?>
                </p>
            <?php endif; ?>

            <!-- Bedingungen -->
            <?php if ($bedingungen): ?>
                <p style="font-size: 11px; opacity: 0.7; margin-top: 10px; font-style: italic;">
                    <?php echo esc_html($bedingungen); ?>
                </p>
            <?php endif; ?>

            <!-- Einlöse-Button -->
            <?php if ($link): ?>
                <a href="<?php echo esc_url($link); ?>" target="_blank" rel="noopener"
                   onclick="window.gutscheinVerwendung(<?php echo $post_id; ?>)"
                   style="display: inline-block; margin-top: 20px; background: white; color: #667eea; 
                          padding: 15px 30px; border-radius: 8px; text-decoration: none; font-weight: bold; 
                          transition: all 0.3s; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                    🛒 Jetzt einlösen
                </a>
            <?php endif; ?>

            <!-- Verwendungs-Counter (falls Limit gesetzt) -->
            <?php if ($limit > 0): ?>
                <p style="font-size: 11px; opacity: 0.6; margin-top: 15px;">
                    Noch <?php echo max(0, $limit - $verwendet); ?> von <?php echo $limit; ?> verfügbar
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <style>
    .gutschein-kopieren-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 20px rgba(0,0,0,0.3);
    }
    </style>
    <?php
}

/**
 * AJAX: Gutschein-Verwendung tracken
 */
add_action('wp_ajax_gutschein_verwendet', 'gutschein_ajax_verwendet');
add_action('wp_ajax_nopriv_gutschein_verwendet', 'gutschein_ajax_verwendet');

function gutschein_ajax_verwendet() {
    check_ajax_referer('gutschein_tracking', 'nonce');

    $post_id = intval($_POST['post_id'] ?? 0);
    
    if (!$post_id) {
        wp_send_json_error('Keine Post-ID');
    }

    // Verwendungs-Counter erhöhen
    $count = intval(get_post_meta($post_id, '_gutschein_verwendet_count', true));
    update_post_meta($post_id, '_gutschein_verwendet_count', $count + 1);

    // Log-Eintrag
    $logs = get_option('gutschein_verwendungs_log', []);
    $logs[] = [
        'post_id' => $post_id,
        'timestamp' => current_time('mysql'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unbekannt',
        'code' => get_post_meta($post_id, '_gutschein_code', true)
    ];
    update_option('gutschein_verwendungs_log', $logs);

    wp_send_json_success(['count' => $count + 1]);
}

/**
 * Admin-Spalte: Gutschein-Status anzeigen
 */
add_filter('manage_adventstuerchen_posts_columns', 'gutschein_admin_column');
add_action('manage_adventstuerchen_posts_custom_column', 'gutschein_admin_column_content', 10, 2);

function gutschein_admin_column($columns) {
    $columns['gutschein'] = '🎁 Gutschein';
    return $columns;
}

function gutschein_admin_column_content($column, $post_id) {
    if ($column === 'gutschein') {
        $aktiv = get_post_meta($post_id, '_gutschein_aktiv', true);
        
        if ($aktiv === '1') {
            $code = get_post_meta($post_id, '_gutschein_code', true);
            $wert = get_post_meta($post_id, '_gutschein_wert', true);
            echo '✅ <code>' . esc_html($code) . '</code><br>';
            echo '<small>' . esc_html($wert) . '</small>';
        } else {
            echo '–';
        }
    }
}

/**
 * Shortcode für Gutschein-Übersicht
 * [gutschein_liste]
 */
add_shortcode('gutschein_liste', 'gutschein_liste_shortcode');

function gutschein_liste_shortcode() {
    $args = [
        'post_type' => 'adventstuerchen',
        'posts_per_page' => -1,
        'meta_query' => [
            [
                'key' => '_gutschein_aktiv',
                'value' => '1'
            ]
        ],
        'orderby' => 'title',
        'order' => 'ASC'
    ];

    $query = new WP_Query($args);

    if (!$query->have_posts()) {
        return '<p>Aktuell sind keine Gutscheine verfügbar.</p>';
    }

    ob_start();
    ?>
    <div class="gutschein-liste" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
        <?php while ($query->have_posts()): $query->the_post(); 
            $post_id = get_the_ID();
            $code = get_post_meta($post_id, '_gutschein_code', true);
            $wert = get_post_meta($post_id, '_gutschein_wert', true);
            $gueltig_bis = get_post_meta($post_id, '_gutschein_gueltig_bis', true);
        ?>
            <div class="gutschein-karte" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <h3>Türchen <?php echo get_the_title(); ?></h3>
                <p><strong><?php echo esc_html($wert); ?></strong></p>
                <code style="background: #f0f0f0; padding: 5px 10px; border-radius: 4px;"><?php echo esc_html($code); ?></code>
                <?php if ($gueltig_bis): ?>
                    <p><small>Gültig bis: <?php echo date('d.m.Y', strtotime($gueltig_bis)); ?></small></p>
                <?php endif; ?>
            </div>
        <?php endwhile; wp_reset_postdata(); ?>
    </div>
    <?php
    return ob_get_clean();
}
