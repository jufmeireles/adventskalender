<?php
// Adventstürchen Post Type registrieren
function advent_register_post_type() {
    register_post_type('adventstuerchen', [
        'labels' => [
            'name'          => 'Adventstürchen',
            'singular_name' => 'Adventstürchen',
            'add_new'       => 'Neues Türchen hinzufügen',
            'edit_item'     => 'Türchen bearbeiten',
            'new_item'      => 'Neues Türchen',
            'view_item'     => 'Türchen ansehen',
            'search_items'  => 'Türchen durchsuchen',
            'not_found'     => 'Keine Türchen gefunden',
            'all_items'     => 'Alle Türchen',
        ],
        'public'        => true,
        'has_archive'   => false,
        'show_in_rest'  => true, // Gutenberg-Unterstützung
        'supports'      => ['title', 'editor', 'thumbnail'],
        'menu_icon'     => 'dashicons-calendar',
    ]);
}
add_action('init', 'advent_register_post_type');

// Admin: Sortierung nach release_date
function advent_admin_sortierung($query) {
    if (!is_admin() || !$query->is_main_query()) return;

    global $pagenow;
    if ($pagenow === 'edit.php' && $query->get('post_type') === 'adventstuerchen') {
        $query->set('meta_key', 'release_date');
        $query->set('orderby', 'meta_value');
        $query->set('order', 'ASC');
    }
}
add_action('pre_get_posts', 'advent_admin_sortierung');

// Admin: Spalte für Freigabedatum
function advent_add_admin_columns($columns) {
    $columns['release_date'] = 'Freigabedatum';
    return $columns;
}
add_filter('manage_adventstuerchen_posts_columns', 'advent_add_admin_columns');

function advent_fill_admin_columns($column, $post_id) {
    if ($column === 'release_date') {
        $date = get_field('release_date', $post_id);
        echo $date ? esc_html($date) : '–';
    }
}
add_action('manage_adventstuerchen_posts_custom_column', 'advent_fill_admin_columns', 10, 2);

// Adventstürchen: Sortierbarkeit der Freigabedatum-Spalte aktivieren
function advent_sortable_columns($columns) {
    $columns['release_date'] = 'release_date';
    return $columns;
}
add_filter('manage_edit-adventstuerchen_sortable_columns', 'advent_sortable_columns');


// Gewinnspiel Teilnehmer Post Type registrieren
function gewinnspiel_teilnehmer_post_type() {
    $labels = [
        'name'          => 'Teilnehmer',
        'singular_name' => 'Teilnehmer',
        'menu_name'     => 'Gewinnspiel Teilnehmer',
    ];

    $args = [
        'labels'        => $labels,
        'public'        => false,
        'show_ui'       => true,
        'supports'      => ['title'],
        'menu_icon'     => 'dashicons-groups',
    ];

    register_post_type('gewinnteilnehmer', $args); 
}
add_action('init', 'gewinnspiel_teilnehmer_post_type');

// Admin: Spalten im Backend für Teilnehmer anzeigen
function teilnehmer_admin_columns($columns) {
    $new_columns = [];
    $new_columns['cb'] = $columns['cb'];
    $new_columns['title'] = $columns['title'];
    $new_columns['teilnehmer_id'] = '🆔 Teilnehmer-ID';
    $new_columns['email'] = '📧 E-Mail';
    $new_columns['tuerchen'] = '🎄 Türchen';
    $new_columns['werbeeinwilligung'] = '📬 Werbung';
    $new_columns['date'] = $columns['date'];
    return $new_columns;
}
add_filter('manage_gewinnteilnehmer_posts_columns', 'teilnehmer_admin_columns');

// Inhalte für benutzerdefinierte Spalten ausgeben
function teilnehmer_custom_column($column, $post_id) {
    if ($column === 'teilnehmer_id') {
        $id = get_post_meta($post_id, 'teilnehmer_id', true);
        if ($id) {
            echo '<code style="background: #f0f0f1; padding: 2px 6px; border-radius: 3px; font-size: 11px;">' . esc_html($id) . '</code>';
        } else {
            echo '<span style="color: #999;">–</span>';
        }
    } elseif ($column === 'email') {
        $email = get_post_meta($post_id, 'email', true);
        echo $email ? '<a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a>' : '–';
    } elseif ($column === 'tuerchen') {
        $tuerchen_id = get_post_meta($post_id, 'tuerchen_id', true);
        if ($tuerchen_id) {
            $tuerchen = get_post($tuerchen_id);
            if ($tuerchen) {
                echo '<strong>Türchen ' . esc_html($tuerchen->post_title) . '</strong>';
            } else {
                echo '–';
            }
        } else {
            echo '<span style="color: #999;">–</span>';
        }
    } elseif ($column === 'werbeeinwilligung') {
        $wert = get_post_meta($post_id, 'werbeeinwilligung', true);
        if ($wert === 'ja') {
            echo '<span style="color: green;">✅ Ja</span>';
        } else {
            echo '<span style="color: #999;">❌ Nein</span>';
        }
    }
}
add_action('manage_gewinnteilnehmer_posts_custom_column', 'teilnehmer_custom_column', 10, 2);

// Teilnehmer Metabox
function teilnehmer_meta_box() {
    add_meta_box(
        'teilnehmer_daten_box',
        'Teilnehmerdaten',
        'teilnehmer_meta_box_callback',
        'gewinnteilnehmer',
        'normal',
        'default'
    );
}
add_action('add_meta_boxes', 'teilnehmer_meta_box');

function teilnehmer_meta_box_callback($post) {
    wp_nonce_field('teilnehmer_daten_speichern', 'teilnehmer_daten_nonce');
    
    $teilnehmer_id = get_post_meta($post->ID, 'teilnehmer_id', true);
    $email = get_post_meta($post->ID, 'email', true);
    $werbeeinwilligung = get_post_meta($post->ID, 'werbeeinwilligung', true);
    $tuerchen_id = get_post_meta($post->ID, 'tuerchen_id', true);
    $ip_adresse = get_post_meta($post->ID, 'ip_adresse', true);
    $teilnahme_datum = get_post_meta($post->ID, 'teilnahme_datum', true);
    
    ?>
    <table class="form-table">
        <tr>
            <th><label>🆔 Teilnehmer-ID:</label></th>
            <td>
                <code style="background: #f0f0f1; padding: 5px 10px; border-radius: 4px; font-size: 14px;">
                    <?php echo esc_html($teilnehmer_id ?: 'Keine ID vorhanden'); ?>
                </code>
            </td>
        </tr>
        <tr>
            <th><label for="teilnehmer_email">📧 E-Mail:</label></th>
            <td>
                <input type="email" id="teilnehmer_email" name="teilnehmer_email" value="<?php echo esc_attr($email); ?>" class="regular-text">
            </td>
        </tr>
        <tr>
            <th><label>🎄 Türchen:</label></th>
            <td>
                <?php 
                if ($tuerchen_id) {
                    $tuerchen = get_post($tuerchen_id);
                    echo $tuerchen ? '<strong>Türchen ' . esc_html($tuerchen->post_title) . '</strong>' : 'Unbekannt';
                } else {
                    echo 'Nicht angegeben';
                }
                ?>
            </td>
        </tr>
        <tr>
            <th><label>🌐 IP-Adresse:</label></th>
            <td><code><?php echo esc_html($ip_adresse ?: 'Unbekannt'); ?></code></td>
        </tr>
        <tr>
            <th><label>📅 Teilnahme am:</label></th>
            <td><?php echo $teilnahme_datum ? date('d.m.Y H:i', strtotime($teilnahme_datum)) : 'Unbekannt'; ?></td>
        </tr>
        <tr>
            <th><label>📬 Werbeeinwilligung:</label></th>
            <td>
                <label>
                    <input type="checkbox" name="teilnehmer_werbeeinwilligung" value="ja" <?php checked($werbeeinwilligung, 'ja'); ?>>
                    Einwilligung zu Werbezwecken (DSGVO)
                </label>
            </td>
        </tr>
    </table>
    <?php
}

function teilnehmer_meta_speichern($post_id) {
    if (!isset($_POST['teilnehmer_daten_nonce']) || !wp_verify_nonce($_POST['teilnehmer_daten_nonce'], 'teilnehmer_daten_speichern')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    if (isset($_POST['teilnehmer_email'])) {
        update_post_meta($post_id, 'email', sanitize_email($_POST['teilnehmer_email']));
    }

    $werbeeinwilligung = isset($_POST['teilnehmer_werbeeinwilligung']) ? 'ja' : 'nein';
    update_post_meta($post_id, 'werbeeinwilligung', $werbeeinwilligung);
}
add_action('save_post_gewinnteilnehmer', 'teilnehmer_meta_speichern');
