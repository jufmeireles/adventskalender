<?php
// === Admin-Einstellungen für Adventskalender ===

// Menüpunkt im Backend hinzufügen
add_action('admin_menu', 'adventskalender_add_admin_menu');
add_action('admin_init', 'adventskalender_settings_init');

function adventskalender_add_admin_menu() {
    add_options_page(
        'Adventskalender Einstellungen',
        'Adventskalender',
        'manage_options',
        'adventskalender',
        'adventskalender_options_page'
    );
}

function adventskalender_settings_init() {
    register_setting('adventskalender', 'adventskalender_linksbild');
    register_setting('adventskalender', 'adventskalender_rechtsbild');
    register_setting('adventskalender', 'adventskalender_layout_typ');
    register_setting('adventskalender', 'adventskalender_seite_url');
    
    // PDF-Dokumente registrieren
    register_setting('adventskalender', 'adventskalender_teilnahme_pdf');
    register_setting('adventskalender', 'adventskalender_datenschutz_pdf');

    add_settings_section(
        'adventskalender_section',
        __('Deko-Bilder für den Adventskalender', 'adventskalender'),
        null,
        'adventskalender'
    );
    
    // PDF-Dokumente Sektion
    add_settings_section(
        'adventskalender_pdf_section',
        __('📄 PDF-Dokumente für Gewinnspiel', 'adventskalender'),
        function() {
            echo '<p>Laden Sie hier Ihre PDF-Dokumente hoch. Diese werden beim Klick auf die Links direkt geöffnet (kein Modal).</p>';
        },
        'adventskalender'
    );

    add_settings_field(
        'adventskalender_layout_typ',
        __('Layout-Typ', 'adventskalender'),
        'adventskalender_layout_typ_render',
        'adventskalender',
        'adventskalender_section'
    );

    add_settings_field(
        'adventskalender_seite_url',
        __('Adventskalender-Seiten-URL', 'adventskalender'),
        'adventskalender_seite_url_render',
        'adventskalender',
        'adventskalender_section'
    );

    add_settings_field(
        'adventskalender_linksbild',
        __('Linkes Deko-Bild', 'adventskalender'),
        'adventskalender_linksbild_render',
        'adventskalender',
        'adventskalender_section'
    );

    add_settings_field(
        'adventskalender_rechtsbild',
        __('Rechtes Deko-Bild', 'adventskalender'),
        'adventskalender_rechtsbild_render',
        'adventskalender',
        'adventskalender_section'
    );
    
    // PDF-Felder
    add_settings_field(
        'adventskalender_teilnahme_pdf',
        __('📄 Teilnahmebedingungen (PDF)', 'adventskalender'),
        'adventskalender_teilnahme_pdf_render',
        'adventskalender',
        'adventskalender_pdf_section'
    );
    
    add_settings_field(
        'adventskalender_datenschutz_pdf',
        __('📄 Datenschutzerklärung (PDF)', 'adventskalender'),
        'adventskalender_datenschutz_pdf_render',
        'adventskalender',
        'adventskalender_pdf_section'
    );
}

function adventskalender_layout_typ_render() {
    $wert = get_option('adventskalender_layout_typ', '24');
    ?>
    <select name="adventskalender_layout_typ" id="adventskalender_layout_typ">
        <option value="24" <?php selected($wert, '24'); ?>>Layout 1 - 24 Türchen (Individuelles Layout)</option>
        <option value="25" <?php selected($wert, '25'); ?>>Layout 2 - 25 Türchen (5x5 Grid)</option>
    </select>
    <p class="description">Wählen Sie das gewünschte Layout für Ihren Adventskalender.</p>
    <?php
}

function adventskalender_seite_url_render() {
    $wert = get_option('adventskalender_seite_url', '');
    
    // Automatische Erkennung
    global $wpdb;
    $page = $wpdb->get_row(
        "SELECT ID, post_title FROM {$wpdb->posts} 
         WHERE post_content LIKE '%[adventskalender]%' 
         AND post_status = 'publish' 
         AND post_type = 'page' 
         LIMIT 1"
    );
    
    ?>
    <input type="url" name="adventskalender_seite_url" value="<?php echo esc_attr($wert); ?>" class="regular-text" placeholder="https://deine-website.de/adventskalender/">
    <p class="description">
        URL zur Seite mit dem Adventskalender-Shortcode [adventskalender].<br>
        <?php if ($page): ?>
            <strong style="color: green;">✅ Automatisch erkannt:</strong> 
            <a href="<?php echo get_permalink($page->ID); ?>" target="_blank">
                <?php echo esc_html($page->post_title); ?>
            </a>
            <br>
            <em>Leer lassen für automatische Erkennung oder URL manuell eingeben.</em>
        <?php else: ?>
            <strong style="color: orange;">⚠️ Keine Seite mit [adventskalender] Shortcode gefunden.</strong><br>
            <em>Bitte URL manuell eingeben oder Shortcode zu einer Seite hinzufügen.</em>
        <?php endif; ?>
    </p>
    <?php
}

function adventskalender_linksbild_render() {
    $wert = get_option('adventskalender_linksbild');
    echo '<input type="text" id="adventskalender_linksbild" name="adventskalender_linksbild" value="' . esc_attr($wert) . '" class="regular-text">';
    echo ' <button class="button adventskalender-upload" data-target="#adventskalender_linksbild">Bild auswählen</button>';
    if ($wert) {
        echo '<div style="margin-top:10px;"><img src="' . esc_url($wert) . '" style="max-width:150px; height:auto; border:1px solid #ccc;"/></div>';
    }
}

function adventskalender_rechtsbild_render() {
    $wert = get_option('adventskalender_rechtsbild');
    echo '<input type="text" id="adventskalender_rechtsbild" name="adventskalender_rechtsbild" value="' . esc_attr($wert) . '" class="regular-text">';
    echo ' <button class="button adventskalender-upload" data-target="#adventskalender_rechtsbild">Bild auswählen</button>';
    if ($wert) {
        echo '<div style="margin-top:10px;"><img src="' . esc_url($wert) . '" style="max-width:150px; height:auto; border:1px solid #ccc;"/></div>';
    }
}

function adventskalender_teilnahme_pdf_render() {
    $wert = get_option('adventskalender_teilnahme_pdf');
    echo '<input type="text" id="adventskalender_teilnahme_pdf" name="adventskalender_teilnahme_pdf" value="' . esc_attr($wert) . '" class="regular-text">';
    echo ' <button class="button adventskalender-pdf-upload" data-target="#adventskalender_teilnahme_pdf">PDF auswählen</button>';
    if ($wert) {
        echo '<div style="margin-top:10px;">';
        echo '<a href="' . esc_url($wert) . '" target="_blank" class="button button-small">📄 PDF ansehen</a>';
        echo '</div>';
    }
    echo '<p class="description">Laden Sie Ihre Teilnahmebedingungen als PDF hoch. Diese wird direkt beim Klick geöffnet.</p>';
}

function adventskalender_datenschutz_pdf_render() {
    $wert = get_option('adventskalender_datenschutz_pdf');
    echo '<input type="text" id="adventskalender_datenschutz_pdf" name="adventskalender_datenschutz_pdf" value="' . esc_attr($wert) . '" class="regular-text">';
    echo ' <button class="button adventskalender-pdf-upload" data-target="#adventskalender_datenschutz_pdf">PDF auswählen</button>';
    if ($wert) {
        echo '<div style="margin-top:10px;">';
        echo '<a href="' . esc_url($wert) . '" target="_blank" class="button button-small">📄 PDF ansehen</a>';
        echo '</div>';
    }
    echo '<p class="description">Laden Sie Ihre Datenschutzerklärung als PDF hoch. Diese wird direkt beim Klick geöffnet.</p>';
}

function adventskalender_options_page() {
    ?>
    <div class="wrap">
        <h1>Adventskalender Einstellungen</h1>
        <form action="options.php" method="post">
            <?php
            settings_fields('adventskalender');
            do_settings_sections('adventskalender');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// Medien-Uploader für Bildauswahl aktivieren 
add_action('admin_enqueue_scripts', function($hook) {
    if ($hook !== 'settings_page_adventskalender') return;
    wp_enqueue_media();
    wp_add_inline_script('jquery-core', "
        jQuery(document).ready(function($){
            // Bild-Upload
            $('.adventskalender-upload').on('click', function(e){
                e.preventDefault();
                var input = $($(this).data('target'));
                var custom_uploader = wp.media({
                    title: 'Bild auswählen',
                    button: { text: 'Verwenden' },
                    multiple: false
                }).on('select', function(){
                    var attachment = custom_uploader.state().get('selection').first().toJSON();
                    input.val(attachment.url);
                    // Vorschau aktualisieren
                    var preview = input.closest('td').find('img');
                    if (preview.length) {
                        preview.attr('src', attachment.url);
                    } else {
                        input.closest('td').append('<div style=\"margin-top:10px;\"><img src=\"'+attachment.url+'\" style=\"max-width:150px; height:auto; border:1px solid #ccc;\"/></div>');
                    }
                }).open();
            });
            
            // PDF-Upload
            $('.adventskalender-pdf-upload').on('click', function(e){
                e.preventDefault();
                var input = $($(this).data('target'));
                var pdf_uploader = wp.media({
                    title: 'PDF auswählen',
                    button: { text: 'Verwenden' },
                    library: { type: 'application/pdf' },
                    multiple: false
                }).on('select', function(){
                    var attachment = pdf_uploader.state().get('selection').first().toJSON();
                    input.val(attachment.url);
                    // Button anzeigen/aktualisieren
                    var btnContainer = input.closest('td').find('div');
                    if (btnContainer.length) {
                        btnContainer.html('<a href=\"'+attachment.url+'\" target=\"_blank\" class=\"button button-small\">📄 PDF ansehen</a>');
                    } else {
                        input.closest('td').append('<div style=\"margin-top:10px;\"><a href=\"'+attachment.url+'\" target=\"_blank\" class=\"button button-small\">📄 PDF ansehen</a></div>');
                    }
                }).open();
            });
        });
    ");
});

// AJAX-Handler: Speicherung im Frontend 
add_action('wp_ajax_save_adventsbilder', 'save_adventsbilder_callback');
function save_adventsbilder_callback() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Keine Berechtigung');
    }

    if (isset($_POST['linksbild'])) {
        update_option('adventskalender_linksbild', esc_url_raw($_POST['linksbild']));
    }
    if (isset($_POST['rechtsbild'])) {
        update_option('adventskalender_rechtsbild', esc_url_raw($_POST['rechtsbild']));
    }

    wp_send_json_success('Bilder wurden gespeichert');
}
