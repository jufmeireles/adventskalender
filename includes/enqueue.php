<?php
// CSS-Stile laden (Tailwind + DaisyUI)
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('tailwind', 'https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css');
    wp_enqueue_style('daisyui', 'https://cdn.jsdelivr.net/npm/daisyui@2.51.5/dist/full.css');
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'adventskalender-modal-animation',
        plugin_dir_url(__FILE__) . '../assets/css/modal-animation.css',
        [],
        '1.0'
    );
});

//CSS - Style für Container 
function adventskalender_enqueue_styles() {
    wp_enqueue_style('adventskalender-styles', plugin_dir_url(__FILE__) . '../assets/css/style.css', [], '1.0');
}
add_action('wp_enqueue_scripts', 'adventskalender_enqueue_styles');


// JS-Skripte +  (advent.js + modal.js + Ajax-URL)
function mein_plugin_scripts() {
    // jQuery und jQuery UI Sortable laden
    wp_enqueue_script('jquery');
    wp_enqueue_script('jquery-ui-sortable');
    
    wp_enqueue_script(
        'advent-js',
        plugin_dir_url(__FILE__) . '../assets/js/advent.js',
        ['jquery'],
        null,
        true
    );

     wp_enqueue_script(
        'modal-js',
        plugin_dir_url(__FILE__) . '../assets/js/modal-fixed.js',
        ['jquery'],
        '1.0',
        true
    );

    // html2pdf Bibliothek laden (für PDF-Download)
    wp_enqueue_script(
        'html2pdf',
        'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js',
        [],
        '0.10.1',
        true
    );

    // Gutschein-JavaScript laden
    wp_enqueue_script(
        'gutschein-js',
        plugin_dir_url(__FILE__) . '../assets/js/gutschein.js',
        ['jquery', 'html2pdf'],
        '1.0',
        true
    );

    // Ajax-URL für JS zugänglich machen
    wp_localize_script('advent-js', 'ajax_object', [
        'ajax_url' => admin_url('admin-ajax.php'),
    ]);

    // Ajax-URL und Nonce für Gutschein-Funktionen
    wp_localize_script('gutschein-js', 'ajax_object', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('gutschein_tracking'),
    ]);
}
add_action('wp_enqueue_scripts', 'mein_plugin_scripts');

// === JavaScript für Admin-Container im Frontend ===
add_action('wp_enqueue_scripts', function() {
    if ( current_user_can('manage_options') ) {
        wp_enqueue_media();

        wp_add_inline_script('jquery-core', "
            var adventskalender_ajax = { ajaxurl: '" . admin_url('admin-ajax.php') . "' };
        ");

        wp_add_inline_script('jquery-core', "
            jQuery(document).ready(function($){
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
                        var preview = input.closest('div').find('img');
                        if (preview.length) {
                            preview.attr('src', attachment.url);
                        } else {
                            input.before('<img src=\"'+attachment.url+'\" style=\"max-width:150px; height:auto; border:1px solid #ccc; margin-bottom:10px; display:block;\"/>');
                        }
                    }).open();
                });

                $('#save-adventskalender-bilder').on('click', function(){
                    $.post(adventskalender_ajax.ajaxurl, {
                        action: 'save_adventsbilder',
                        linksbild: $('#adventskalender_linksbild').val(),
                        rechtsbild: $('#adventskalender_rechtsbild').val()
                    }, function(response){
                        alert(response.data);
                    });
                });
            });
        ");
    }
});


// Ajax - Gewinnspiel
add_action('admin_post_nopriv_gewinnspiel_absenden', 'gewinnspiel_formular_verarbeiten');
add_action('admin_post_gewinnspiel_absenden', 'gewinnspiel_formular_verarbeiten');


//  Ajax-Handler registrieren
add_action('wp_ajax_get_tuerchen_content', 'handle_get_tuerchen_content');
add_action('wp_ajax_nopriv_get_tuerchen_content', 'handle_get_tuerchen_content');

if (!function_exists('handle_get_tuerchen_content')) {
    function handle_get_tuerchen_content() {
    $post_id = intval($_POST['post_id'] ?? 0);

    if ($post_id > 0) {
        $post = get_post($post_id);

        if ($post && $post->post_type === 'adventstuerchen') {

        //Prüfen, ob schon geöffnet
        if (has_opened_today($post_id)) {
        echo '<div class="p-4 bg-red-100 text-center rounded">
        Du hast dieses Türchen heute schon geöffnet. Komm morgen wieder!
        </div>';
        wp_die();
        }

            // ACF-Felder abrufen (falls ACF installiert)
            $media = function_exists('get_field') ? get_field('door_media', $post_id) : null;
            $text  = function_exists('get_field') ? get_field('door_content', $post_id) : null;
            $acf_coupon = function_exists('get_field') ? get_field('coupon_code', $post_id) : null;
            $form_enabled = function_exists('get_field') ? get_field('form_enabled', $post_id) : null;
            
            // Native Gutschein-Felder prüfen (PRIORITÄT vor ACF)
            $native_gutschein_aktiv = get_post_meta($post_id, '_gutschein_aktiv', true);


            // NEU: PDF-Links abrufen
            $teilnahme_pdf = get_option('adventskalender_teilnahme_pdf', '');
            $datenschutz_pdf = get_option('adventskalender_datenschutz_pdf', '');

            echo '<div class="space-y-4 text-gray-800">';
            
            
            if ($media) {
            // Ermitteln, ob $media Array, ID oder URL ist
            if (is_array($media) && isset($media['url'])) {
            $url = $media['url'];
            } elseif (is_numeric($media)) {
            $url = wp_get_attachment_url($media);
            } else {
                $url = $media;
            }

            $ext = pathinfo($url, PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['mp4', 'mov', 'webm'])) {
                echo '<video controls autoplay muted playsinline class="w-full rounded shadow-md">
                        <source src="' . esc_url($url) . '" type="video/mp4">
                    </video>';
            } else {
                echo '<img src="' . esc_url($url) . '" alt="" class="rounded shadow-md mx-auto">';
            }
            }



            if ($text) {
                echo wpautop($text);
            }

            // === GUTSCHEIN-ANZEIGE (Native Felder haben Priorität) ===
            if ($native_gutschein_aktiv === '1') {
                // Native Gutschein-System verwenden
                gutschein_render_modal_content($post_id);
            } elseif ($acf_coupon) {
                // Fallback: ACF Gutscheincode (alte Methode)
                echo '<div class="bg-yellow-100 p-4 rounded text-center font-bold text-xl shadow"> Gutschein-Code: ' . esc_html($acf_coupon) . '</div>';
            }

             // Gewinnspielformular anzeigen, wenn aktiviert
                if ($form_enabled) {
                    // Einfache fortlaufende Teilnehmer-ID generieren
                    $teilnehmer_count = intval(get_option('adventskalender_teilnehmer_count', 0)) + 1;
                    $teilnehmer_id = $teilnehmer_count;
                    
                    echo '<div class="bg-blue-100 p-4 rounded text-center shadow">';
                    echo '<p class="font-semibold mb-2">🎁 Gewinnspiel aktiv! Jetzt teilnehmen:</p>';

                   echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="space-y-4 text-left">';
                    echo '<input type="hidden" name="action" value="gewinnspiel_absenden">';
                    echo wp_nonce_field('gewinnspiel_nonce_action', 'gewinnspiel_nonce', true, false);
                    echo '<input type="hidden" name="redirect_to" value="' . esc_url(home_url('/danke/')) . '">';
                    echo '<input type="hidden" name="teilnehmer_id" value="' . esc_attr($teilnehmer_id) . '">';
                    echo '<input type="hidden" name="tuerchen_id" value="' . esc_attr($post_id) . '">';
                    
                    // Honeypot-Feld für Spam-Schutz
                    gewinnspiel_render_honeypot();

                    echo '<input type="text" name="name" placeholder="Dein Name" class="input input-bordered w-full" style="background-color: #ffffff !important; color: #000000 !important; border: 1px solid #d1d5db !important;" required>';
                    echo '<input type="email" name="email" placeholder="Deine E-Mail" class="input input-bordered w-full" style="background-color: #ffffff !important; color: #000000 !important; border: 1px solid #d1d5db !important;" required>';

                    // PDF-URLs aus WordPress-Einstellungen holen
                    $teilnahme_pdf = get_option('adventskalender_teilnahme_pdf');
                    $datenschutz_pdf = get_option('adventskalender_datenschutz_pdf');
                    
                    // Fallback: Standard-PDFs aus Plugin-Verzeichnis
                    if (empty($teilnahme_pdf)) {
                        $teilnahme_pdf = plugin_dir_url(__FILE__) . '../assets/Teilnahmebedingungen.pdf';
                    }
                    if (empty($datenschutz_pdf)) {
                        $datenschutz_pdf = plugin_dir_url(__FILE__) . '../assets/Datenschutzerklaerung.pdf';
                    }
                    
                    // Teilnahme-Einwilligung (mit Checkbox - Pflicht)
                    echo '<label class="flex items-start space-x-2">';
                    echo '<input type="checkbox" name="teilnahme_einwilligung" value="ja" required class="mt-1">';
                    echo '<span class="text-sm">';
                    echo 'Ich stimme den <a href="' . esc_url($teilnahme_pdf) . '" target="_blank" class="underline text-blue-600 hover:text-blue-800">📄 Teilnahmebedingungen</a> zu. (Pflichtfeld)';
                    echo '</span>';
                    echo '</label>';

                    // DSGVO-konforme Datenschutzinformation (OHNE Checkbox)
                    echo '<div class="p-3 bg-gray-50 rounded border border-gray-200">';
                    echo '<p class="text-sm text-gray-700">';
                    echo 'Es gelten die Bestimmungen der <a href="' . esc_url($datenschutz_pdf) . '" target="_blank" class="underline text-blue-600 hover:text-blue-800">📄 Datenschutzerklärung</a>.';
                    echo '</p>';
                    echo '</div>';

                    // Werbeeinwilligung (Optional)
                    echo '<label class="flex items-start space-x-2">';
                    echo '<input type="checkbox" name="werbeeinwilligung" value="ja" class="mt-1">';
                    echo '<span class="text-sm">Ich möchte per E-Mail über Angebote und Aktionen informiert werden. (Optional)</span>';
                    echo '</label>';

                    echo '<button type="submit" class="btn btn-primary w-full">🎁 Jetzt am Gewinnspiel teilnehmen</button>';
                    echo '</form>';
            
                    // Hinweis für Benutzer
                    echo '<div class="mt-3 p-2 bg-blue-50 rounded text-xs text-gray-600 text-left">';
                    echo '💡 <strong>Tipp:</strong> Klicken Sie auf die Links, um die Dokumente zu lesen oder als PDF herunterzuladen.';
                    echo '</div>';
                    
                    echo '</div>'; // .bg-blue-100
                }

                echo '</div>'; // .space-y-4

            // Ende markieren, dass geöffnet wurde
            mark_opened_today($post_id);
            
            } else {
                echo 'Ungültiges Türchen.';
            }
        } else {
            echo 'Kein Türchen ausgewählt.';
        }
        wp_die();
    }
}

