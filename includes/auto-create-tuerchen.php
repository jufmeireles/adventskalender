<?php
/**
 * Automatische Erstellung der 24 Adventstürchen
 */

function adventskalender_create_initial_tuerchen() {
    // Prüfen ob bereits Türchen existieren
    $existing = get_posts([
        'post_type' => 'adventstuerchen',
        'posts_per_page' => 1,
        'post_status' => 'any'
    ]);
    
    if (!empty($existing)) {
        return; // Bereits Türchen vorhanden
    }
    
    // Layout-Typ aus Einstellungen laden
    $layout_typ = get_option('adventskalender_layout_typ', '24');
    $anzahl_tuerchen = ($layout_typ === '25') ? 25 : 24;
    
    $current_year = date('Y');
    
    // Türchen erstellen (24 oder 25)
    for ($i = 1; $i <= $anzahl_tuerchen; $i++) {
        $release_date = sprintf('%02d/12/%d', $i, $current_year);
        
        $post_id = wp_insert_post([
            'post_title' => (string)$i,
            'post_type' => 'adventstuerchen',
            'post_status' => 'publish',
            'post_content' => 'Überraschung für Tag ' . $i . '!'
        ]);
        
        if ($post_id && !is_wp_error($post_id)) {
            // ACF-Felder setzen (angepasst an bestehende Feldnamen)
            if (function_exists('update_field')) {
                // Mit ACF-Funktion (empfohlen)
                update_field('door_number', $i, $post_id);           // Türchen-Nummer
                update_field('release_date', $release_date, $post_id); // Freigabedatum
                update_field('door_content', 'Überraschung für Tag ' . $i . '!', $post_id); // Inhalt
                update_field('form_enabled', false, $post_id);        // Gewinnspiel aus
            } else {
                // Fallback: Direkt als Post Meta (funktioniert auch ohne ACF)
                update_post_meta($post_id, 'door_number', $i);
                update_post_meta($post_id, 'release_date', $release_date);
                update_post_meta($post_id, 'door_content', 'Überraschung für Tag ' . $i . '!');
                update_post_meta($post_id, 'door_media', '');
                update_post_meta($post_id, 'coupon_code', '');
                update_post_meta($post_id, 'form_enabled', '0');
            }
        }
    }
}

// Manueller Aufruf über Admin-Menü ermöglichen
add_action('admin_menu', function() {
    add_submenu_page(
        'edit.php?post_type=adventstuerchen',
        'Türchen erstellen',
        'Türchen neu erstellen',
        'manage_options',
        'create-tuerchen',
        function() {
            // ACF-Check
            $acf_installed = function_exists('acf');
            
            if (isset($_POST['create_tuerchen']) && check_admin_referer('create_tuerchen_action')) {
                // Alle bestehenden Türchen löschen
                $posts = get_posts([
                    'post_type' => 'adventstuerchen',
                    'posts_per_page' => -1,
                    'post_status' => 'any'
                ]);
                
                foreach ($posts as $post) {
                    wp_delete_post($post->ID, true);
                }
                
                // Neu erstellen
                adventskalender_create_initial_tuerchen();
                
                $layout_typ = get_option('adventskalender_layout_typ', '24');
                $anzahl = ($layout_typ === '25') ? 25 : 24;
                
                echo '<div class="notice notice-success"><p><strong>✅ Erfolg!</strong> ' . $anzahl . ' Türchen wurden erfolgreich erstellt!</p></div>';
                
                if (!$acf_installed) {
                    echo '<div class="notice notice-warning"><p><strong>⚠️ Hinweis:</strong> ACF Plugin nicht installiert. Felder wurden als einfache Post Meta erstellt. Installieren Sie ACF für bessere Verwaltung.</p></div>';
                }
            }
            ?>
            <div class="wrap">
                <h1>🎄 Adventstürchen erstellen</h1>
                
                <?php if (!$acf_installed): ?>
                <div class="notice notice-warning">
                    <p><strong>⚠️ ACF Plugin fehlt!</strong></p>
                    <p>Das Plugin "Advanced Custom Fields" (ACF) ist nicht installiert. Die Türchen werden trotzdem erstellt, aber die Felder sind schwerer zu bearbeiten.</p>
                    <p><strong>Empfehlung:</strong> Installieren Sie ACF für eine bessere Benutzererfahrung:</p>
                    <ol>
                        <li>Plugins → Installieren</li>
                        <li>Suche: "Advanced Custom Fields"</li>
                        <li>Installieren & Aktivieren</li>
                        <li>Dann diese Seite neu laden</li>
                    </ol>
                </div>
                <?php else: ?>
                <div class="notice notice-success">
                    <p>✅ ACF Plugin ist installiert und aktiv!</p>
                </div>
                <?php endif; ?>
                
                <div class="card" style="max-width: 800px; margin-top: 20px;">
                    <h2>Türchen automatisch erstellen</h2>
                    <?php 
                    $layout_typ = get_option('adventskalender_layout_typ', '24');
                    $anzahl = ($layout_typ === '25') ? 25 : 24;
                    ?>
                    <p>Erstellt automatisch <strong><?php echo $anzahl; ?> Türchen</strong> für den Dezember <?php echo date('Y'); ?> basierend auf dem ausgewählten Layout-Typ.</p>
                    
                    <h3>Was wird erstellt?</h3>
                    <ul>
                        <li>✅ <?php echo $anzahl; ?> Posts vom Typ "adventstuerchen"</li>
                        <li>✅ Titel: 1, 2, 3, ... <?php echo $anzahl; ?></li>
                        <li>✅ Freigabedatum: 01/12/<?php echo date('Y'); ?> bis <?php echo $anzahl; ?>/12/<?php echo date('Y'); ?></li>
                        <li>✅ Standard-Beschreibung für jedes Türchen</li>
                        <li>✅ Gewinnspiel standardmäßig deaktiviert</li>
                    </ul>
                    
                    <div class="notice notice-info inline">
                        <p><strong>ℹ️ Nach dem Erstellen:</strong></p>
                        <ol>
                            <li>Gehen Sie zu "Adventstürchen" im Menü</li>
                            <li>Bearbeiten Sie jedes Türchen einzeln</li>
                            <li>Fügen Sie Bilder, Videos, Texte hinzu</li>
                            <li>Aktivieren Sie Gewinnspiele wo gewünscht</li>
                        </ol>
                    </div>
                    
                    <h3 style="color: #d63638;">⚠️ WARNUNG</h3>
                    <div style="background: #fcf0f1; border-left: 4px solid #d63638; padding: 12px; margin: 16px 0;">
                        <p><strong>Dies löscht ALLE bestehenden Türchen unwiderruflich!</strong></p>
                        <p>Erstellen Sie vorher ein Backup, falls Sie Inhalte behalten möchten.</p>
                    </div>
                    
                    <form method="post" onsubmit="return confirm('Wirklich ALLE Türchen löschen und neu erstellen? Dies kann nicht rückgängig gemacht werden!');">
                        <?php wp_nonce_field('create_tuerchen_action'); ?>
                        <p>
                            <button type="submit" name="create_tuerchen" class="button button-primary button-hero">
                                🎄 Jetzt <?php echo $anzahl; ?> Türchen erstellen
                            </button>
                        </p>
                    </form>
                </div>
                
                <?php if ($acf_installed): ?>
                <div class="card" style="max-width: 800px; margin-top: 20px;">
                    <h2>🔧 ACF-Feldgruppe einrichten</h2>
                    <p>Stellen Sie sicher, dass folgende ACF-Felder konfiguriert sind:</p>
                    
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th>Feldname</th>
                                <th>Feldtyp</th>
                                <th>Erforderlich</th>
                                <th>Hinweise</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>door_number</code></td>
                                <td>Number</td>
                                <td>❌ Nein</td>
                                <td>Türchen-Nummer (1-24 oder 1-25) - wird automatisch gesetzt</td>
                            </tr>
                            <tr>
                                <td><code>release_date</code></td>
                                <td>Date Picker</td>
                                <td>✅ Ja</td>
                                <td>Format: DD/MM/YYYY</td>
                            </tr>
                            <tr>
                                <td><code>door_content</code></td>
                                <td>Wysiwyg Editor</td>
                                <td>❌ Nein</td>
                                <td>Text-Beschreibung/Inhalt</td>
                            </tr>
                            <tr>
                                <td><code>door_media</code></td>
                                <td>File</td>
                                <td>❌ Nein</td>
                                <td>Bild ODER Video für Türchen-Inhalt</td>
                            </tr>
                            <tr>
                                <td><code>coupon_code</code></td>
                                <td>Text</td>
                                <td>❌ Nein</td>
                                <td>Gutschein-Code</td>
                            </tr>
                            <tr>
                                <td><code>form_enabled</code></td>
                                <td>True / False</td>
                                <td>❌ Nein</td>
                                <td>Gewinnspiel aktivieren</td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <p style="margin-top: 16px;">
                        <strong>Zuordnung:</strong> Post Type = adventstuerchen
                    </p>
                    
                    <p>
                        <a href="<?php echo admin_url('post.php?post=acf&action=edit'); ?>" class="button">
                            ⚙️ ACF-Feldgruppen bearbeiten
                        </a>
                    </p>
                </div>
                <?php endif; ?>
            </div>
            <?php
        }
    );
});