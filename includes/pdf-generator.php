<?php
/**
 * PDF-Generator für Teilnahmebedingungen und Datenschutz
 * Einfache Upload-Verwaltung über WordPress Media Library
 */

// Admin-Menü für PDF-Uploads
add_action('admin_menu', function() {
    add_submenu_page(
        'edit.php?post_type=adventstuerchen',
        'PDF-Dokumente',
        '📄 PDF-Dokumente',
        'manage_options',
        'adventskalender-pdfs',
        'adventskalender_render_pdf_page'
    );
});

function adventskalender_render_pdf_page() {
    // Handle PDF-Upload
    if (isset($_POST['save_pdfs']) && check_admin_referer('save_pdfs_action')) {
        $teilnahme_pdf = sanitize_text_field($_POST['teilnahme_pdf']);
        $datenschutz_pdf = sanitize_text_field($_POST['datenschutz_pdf']);
        
        update_option('adventskalender_teilnahme_pdf', $teilnahme_pdf);
        update_option('adventskalender_datenschutz_pdf', $datenschutz_pdf);
        
        echo '<div class="notice notice-success is-dismissible"><p>✅ PDF-Links erfolgreich gespeichert!</p></div>';
    }
    
    $teilnahme_pdf = get_option('adventskalender_teilnahme_pdf', '');
    $datenschutz_pdf = get_option('adventskalender_datenschutz_pdf', '');
    
    ?>
    <div class="wrap">
        <h1>📄 PDF-Dokumente verwalten</h1>
        <p>Laden Sie hier PDFs für Teilnahmebedingungen und Datenschutzerklärung hoch. Diese werden in den Modals als Download-Links angezeigt.</p>
        
        <form method="post" class="pdf-upload-form">
            <?php wp_nonce_field('save_pdfs_action'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="teilnahme_pdf">Teilnahmebedingungen PDF</label>
                    </th>
                    <td>
                        <input type="text" name="teilnahme_pdf" id="teilnahme_pdf" 
                               value="<?php echo esc_attr($teilnahme_pdf); ?>" 
                               class="regular-text" 
                               placeholder="https://example.com/teilnahmebedingungen.pdf" />
                        <button type="button" class="button upload-pdf-button" 
                                data-target="#teilnahme_pdf">
                            📁 PDF hochladen
                        </button>
                        <?php if ($teilnahme_pdf): ?>
                            <br><small>
                                <a href="<?php echo esc_url($teilnahme_pdf); ?>" target="_blank">
                                    🔗 Vorschau öffnen
                                </a>
                            </small>
                        <?php endif; ?>
                        <p class="description">Laden Sie hier die PDF für die Teilnahmebedingungen hoch.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="datenschutz_pdf">Datenschutzerklärung PDF</label>
                    </th>
                    <td>
                        <input type="text" name="datenschutz_pdf" id="datenschutz_pdf" 
                               value="<?php echo esc_attr($datenschutz_pdf); ?>" 
                               class="regular-text" 
                               placeholder="https://example.com/datenschutz.pdf" />
                        <button type="button" class="button upload-pdf-button" 
                                data-target="#datenschutz_pdf">
                            📁 PDF hochladen
                        </button>
                        <?php if ($datenschutz_pdf): ?>
                            <br><small>
                                <a href="<?php echo esc_url($datenschutz_pdf); ?>" target="_blank">
                                    🔗 Vorschau öffnen
                                </a>
                            </small>
                        <?php endif; ?>
                        <p class="description">Laden Sie hier die PDF für die Datenschutzerklärung hoch.</p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" name="save_pdfs" class="button button-primary button-large">
                    💾 PDF-Links speichern
                </button>
            </p>
        </form>
        
        <div class="card" style="margin-top: 30px;">
            <h2>ℹ️ Hinweise</h2>
            <ul>
                <li>Die PDFs werden in der WordPress-Mediathek gespeichert</li>
                <li>Die Download-Links erscheinen automatisch in den Modals für Teilnahmebedingungen und Datenschutz</li>
                <li>Stellen Sie sicher, dass die PDFs für alle Benutzer zugänglich sind</li>
                <li>Empfohlene Dateigröße: Maximal 5 MB pro PDF</li>
            </ul>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        // PDF-Upload-Button Handler
        $('.upload-pdf-button').on('click', function(e) {
            e.preventDefault();
            var button = $(this);
            var target = $(button.data('target'));
            
            // WordPress Media Frame
            var frame = wp.media({
                title: 'PDF-Dokument auswählen',
                button: {
                    text: 'Dieses PDF verwenden'
                },
                multiple: false,
                library: {
                    type: 'application/pdf'
                }
            });
            
            // Wenn PDF ausgewählt wurde
            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                target.val(attachment.url);
                
                // Zeige Vorschau-Link an
                var previewLink = target.next('.button').next('br').next('small');
                if (previewLink.length === 0) {
                    target.next('.button').after('<br><small><a href="' + attachment.url + '" target="_blank">🔗 Vorschau öffnen</a></small>');
                } else {
                    previewLink.find('a').attr('href', attachment.url);
                }
            });
            
            frame.open();
        });
    });
    </script>
    
    <style>
    .pdf-upload-form .form-table th {
        width: 200px;
    }
    .pdf-upload-form .regular-text {
        width: 100%;
        max-width: 500px;
    }
    .upload-pdf-button {
        margin-left: 10px;
    }
    </style>
    <?php
}

// Enqueue Media Uploader im Admin
add_action('admin_enqueue_scripts', function($hook) {
    // Nur auf der PDF-Seite laden
    if ($hook === 'adventstuerchen_page_adventskalender-pdfs') {
        wp_enqueue_media();
    }
});
