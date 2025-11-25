<?php
/**
 * Frontend-Editor für Marketingteam 
 * - Muster-Auswahl hinzugefügt
 * - SVG-Upload statt Code
 * - Layout mit automatischer Nummern-Anpassung
 * - Speichern funktioniert korrekt
 */

// SVG Upload erlauben
add_filter('upload_mimes', function($mimes) {
    $mimes['svg'] = 'image/svg+xml';
    return $mimes;
});

// Optional: WordPress meckert nicht beim Dateityp
add_filter('wp_check_filetype_and_ext', function($data, $file, $filename, $mimes) {
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    if ($ext === 'svg') {
        $data['ext'] = 'svg';
        $data['type'] = 'image/svg+xml';
    }
    return $data;
}, 10, 4);



// Styles und Scripts für Frontend-Editor laden
add_action('wp_enqueue_scripts', function() {
    if (!current_user_can('edit_posts')) {
        return;
    }
    
    // Media Uploader für SVG-Upload
    wp_enqueue_media();
    
    wp_enqueue_style('adventskalender-editor', plugin_dir_url(__FILE__) . '../assets/css/frontend-editor.css', [], '3.0');
    wp_enqueue_script('adventskalender-editor-js', plugin_dir_url(__FILE__) . '../assets/js/frontend-editor.js', ['jquery', 'jquery-ui-sortable'], '3.0', true);
    
    wp_localize_script('adventskalender-editor-js', 'editorAjax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('editor_nonce')
    ]);
});

// AJAX: Design-Einstellungen laden
add_action('wp_ajax_get_tuerchen_design', function() {
    check_ajax_referer('editor_nonce', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Keine Berechtigung');
    }
    
    $tuerchen_nr = intval($_POST['tuerchen_nr'] ?? 0);
    
    if ($tuerchen_nr > 0) {
        $posts = get_posts([
            'post_type' => 'adventstuerchen',
            'title' => (string)$tuerchen_nr,
            'posts_per_page' => 1,
            'post_status' => 'any'
        ]);
        
        if (!empty($posts)) {
            $post_id = $posts[0]->ID;
            $design = get_post_meta($post_id, 'custom_design', true);
            
            if (empty($design)) {
                $design = [
                    'background' => '#1D355D',
                    'text_color' => '#ffffff',
                    'text_size' => 'text-7xl',
                    'svg_url' => '',
                    'pattern_type' => 'none',
                    'pattern_color' => '#ffffff'
                ];
            }
            
            wp_send_json_success($design);
        }
    }
    
    wp_send_json_error('Türchen nicht gefunden');
});

// AJAX: Design-Einstellungen speichern - ÜBERARBEITET
add_action('wp_ajax_save_tuerchen_design', function() {
    check_ajax_referer('editor_nonce', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Keine Berechtigung');
    }
    
    $tuerchen_nr = intval($_POST['tuerchen_id'] ?? 0);
    $design_data = $_POST['design'] ?? [];
    
    error_log('=== Design Speichern ===');
    error_log('Türchen: ' . $tuerchen_nr);
    error_log('Design Data: ' . print_r($design_data, true));
    
    if ($tuerchen_nr > 0 && !empty($design_data)) {
        // Finde Post
        $posts = get_posts([
            'post_type' => 'adventstuerchen',
            'title' => (string)$tuerchen_nr,
            'posts_per_page' => 1,
            'post_status' => 'any'
        ]);
        
        if (!empty($posts)) {
            $post_id = $posts[0]->ID;
            
            // Design speichern
            $result = update_post_meta($post_id, 'custom_design', $design_data);
            
            error_log('Post ID: ' . $post_id);
            error_log('Update Result: ' . ($result ? 'Success' : 'Failed'));
            
            // Verifizieren
            $saved_design = get_post_meta($post_id, 'custom_design', true);
            error_log('Gespeichert: ' . print_r($saved_design, true));
            
            wp_send_json_success([
                'message' => 'Design erfolgreich gespeichert!',
                'post_id' => $post_id,
                'saved_design' => $saved_design
            ]);
        } else {
            error_log('Fehler: Türchen nicht gefunden');
            wp_send_json_error('Türchen mit Nummer ' . $tuerchen_nr . ' nicht gefunden');
        }
    }
    
    wp_send_json_error('Ungültige Daten');
});

// AJAX: Design zurücksetzen
add_action('wp_ajax_reset_tuerchen_design', function() {
    check_ajax_referer('editor_nonce', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Keine Berechtigung');
    }
    
    $tuerchen_nr = intval($_POST['tuerchen_id'] ?? 0);
    
    if ($tuerchen_nr > 0) {
        $posts = get_posts([
            'post_type' => 'adventstuerchen',
            'title' => (string)$tuerchen_nr,
            'posts_per_page' => 1,
            'post_status' => 'any'
        ]);
        
        if (!empty($posts)) {
            $post_id = $posts[0]->ID;
            
            // Meta-Daten löschen
            delete_post_meta($post_id, 'custom_design');
            
            $default_design = [
                'background' => '#1D355D',
                'text_color' => '#ffffff',
                'text_size' => 'text-7xl',
                'svg_url' => '',
                'pattern_type' => 'none',
                'pattern_color' => '#ffffff'
            ];
            
            wp_send_json_success([
                'message' => 'Design erfolgreich zurückgesetzt!',
                'default_design' => $default_design
            ]);
        }
    }
    
    wp_send_json_error('Türchen nicht gefunden');
});

// === NEU: Layout-Typ speichern (24 oder 25 Türchen) ===
add_action('wp_ajax_save_layout_order', function() {
    check_ajax_referer('editor_nonce', 'nonce');

    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Keine Berechtigung');
    }

    $layout_order = $_POST['layout_order'] ?? [];

    if (empty($layout_order)) {
        wp_send_json_error('Keine Daten erhalten');
    }

    // Nur das erste Element (24 oder 25)
    $layout_typ = $layout_order[0];

    // In der Option speichern
    update_option('adventskalender_layout_typ', $layout_typ);

    wp_send_json_success([
        'message' => 'Layout erfolgreich gespeichert (' . esc_html($layout_typ) . ' Türchen)! Seite wird neu geladen...',
        'layout_typ' => $layout_typ
    ]);
});


// AJAX: Layout-Reihenfolge speichern - ÜBERARBEITET für automatische Nummern-Anpassung
add_action('wp_ajax_save_layout_order', function() {
    check_ajax_referer('editor_nonce', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Keine Berechtigung');
    }
    
    $layout_order = $_POST['layout_order'] ?? [];
    
    error_log('=== Layout Speichern ===');
    error_log('Layout Order: ' . print_r($layout_order, true));
    
    if (empty($layout_order)) {
        wp_send_json_error('Keine Daten erhalten');
    }
    
    // Speichere die neue Container-Reihenfolge
    update_option('adventskalender_layout_order', $layout_order);
    
    wp_send_json_success([
        'message' => 'Layout erfolgreich gespeichert! Seite wird neu geladen...',
        'updated_count' => count($layout_order)
    ]);
});

// Frontend-Editor UI rendern
function render_frontend_editor_panel() {
    if (!current_user_can('edit_posts')) {
        return '';
    }
    
    ob_start();
    ?>
    <div id="adventskalender-editor-panel" class="editor-panel">
        <div class="editor-header">
            <h3>🎨 Adventskalender Editor</h3>
            <button id="toggle-editor" class="btn-toggle">
                <span class="open-icon">▼ Editor öffnen</span>
                <span class="close-icon" style="display:none;">▲ Editor schließen</span>
            </button>
        </div>
        
        <div class="editor-content" style="display:none;">
            <!-- Tab Navigation -->
            <div class="editor-tabs">
                <button class="tab-btn active" data-tab="design">🎨 Design</button>
                <button class="tab-btn" data-tab="layout">📐 Layout</button>
            </div>
            
            <!-- Design Tab -->
            <div class="tab-content active" data-tab="design">
                <div class="design-section">
                    <h4>Türchen auswählen:</h4>
                    <select id="tuerchen-selector" class="form-select">
                        <option value="">-- Türchen wählen --</option>
                        
                        <?php
                        $layout_typ = get_option('adventskalender_layout_typ', '24'); // Aktuelles Layout
                        $max_tuerchen = ($layout_typ == '25') ? 25 : 24;
                        ?>

                        <?php for($i = 1; $i <= $max_tuerchen; $i++): ?>
                            <option value="<?php echo $i; ?>">Türchen <?php echo $i; ?></option>
                        <?php endfor; ?>

                    </select>

                    <script>
jQuery(document).ready(function($){
    $('#adventskalender-layout-select').on('change', function(){
        var val = $(this).val();
        var max = (val == '25') ? 25 : 24;
        var select = $('#tuerchen-selector');
        var currentVal = select.val();
        select.empty().append('<option value="">-- Türchen wählen --</option>');
        for(var i=1; i<=max; i++){
            select.append('<option value="'+i+'">Türchen '+i+'</option>');
        }
        if(currentVal && currentVal <= max){
            select.val(currentVal);
        }
    });
});
</script>

                    
                    <div id="design-options" style="display:none; margin-top: 20px;">
                        <h4>Hintergrundfarbe:</h4>
                        <input type="color" id="bg-color" class="color-picker" value="#1D355D">
                        
                        <h4>Textfarbe:</h4>
                        <input type="color" id="text-color" class="color-picker" value="#ffffff">
                        
                        <h4>Textgröße:</h4>
                        <select id="text-size" class="form-select">
                            <option value="text-5xl">Klein</option>
                            <option value="text-6xl">Mittel</option>
                            <option value="text-7xl" selected>Groß</option>
                            <option value="text-8xl">Extra Groß</option>
                        </select>
                        
                        <!-- NEU: Muster-Auswahl -->
                        <h4>Muster:</h4>
                        <select id="pattern-type" class="form-select">
                            <option value="none">Kein Muster</option>
                            <option value="kugel">🔵 Kugeln</option>
                            <option value="stern">⭐ Sterne</option>
                            <option value="streifen">📏 Streifen</option>
                            <option value="dreieck">🔺 Dreiecke</option>
                            <option value="border">📦 Border</option>
                        </select>
                        
                        <div id="pattern-color-section" style="display:none; margin-top: 10px;">
                            <h4>Musterfarbe:</h4>
                            <input type="color" id="pattern-color" class="color-picker" value="#ffffff">
                        </div>
                        
                        <!-- NEU: SVG-Upload statt Code -->
                        <h4>Eigenes SVG hochladen:</h4>
                        <div class="svg-upload-section">
                            <input type="hidden" id="svg-url" value="">
                            <div id="svg-preview" style="display:none; margin-bottom: 10px; padding: 10px; border: 1px solid #ddd; background: #f9f9f9;">
                                <img id="svg-preview-img" src="" style="max-width: 100px; max-height: 100px;">
                            </div>
                            <button type="button" id="upload-svg-btn" class="btn-secondary">📁 SVG hochladen</button>
                            <button type="button" id="remove-svg-btn" class="btn-secondary" style="display:none;">❌ SVG entfernen</button>
                            <p class="text-xs text-gray-600 mt-2">💡 Nur SVG-Dateien werden akzeptiert</p>
                        </div>
                        
                        <div class="design-preview">
                            <h4>Vorschau:</h4>
                            <div id="preview-box" class="preview-tuerchen" style="background: #1D355D; color: #ffffff; width: 150px; height: 150px; display: flex; align-items: center; justify-content: center; border-radius: 8px; font-size: 3rem; font-weight: bold; position: relative; overflow: hidden;">
                                ?
                            </div>
                        </div>
                        
                        <div style="margin-top: 20px;">
                            <button id="save-design" class="btn-primary">💾 Design speichern</button>
                            <button id="reset-design" class="btn-secondary">🔄 Zurücksetzen</button>
                        </div>
                        
                        <div id="design-message" class="message-box" style="display:none; margin-top: 10px;"></div>
                    </div>
                </div>
            </div>
            
            <!-- Layout Tab - ÜBERARBEITET -->
        <div class="tab-content" data-tab="layout">
    <div class="layout-section">
        <h4>📐 Layout auswählen</h4>
        <div class="info-box" style="background: #e3f2fd; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <p><strong>⚠️ WICHTIG:</strong> Sie können nur zwischen Layout 1 (24 Türchen) und Layout 2 (25 Türchen) wählen.</p>
        </div>
        
        <select id="adventskalender-layout-select" class="form-select">
            <option value="24" <?php selected(get_option('adventskalender_layout_typ', '24'), '24'); ?>>Layout 1 – 24 Türchen</option>
            <option value="25" <?php selected(get_option('adventskalender_layout_typ', '24'), '25'); ?>>Layout 2 – 25 Türchen</option>
        </select>
        
        <div style="margin-top: 20px;">
            <button id="save-layout" class="btn-primary">💾 Layout speichern</button>
            <p class="text-xs text-gray-600 mt-2">⚠️ Nach dem Speichern wird die Seite neu geladen</p>
        </div>
        
        <div id="layout-message" class="message-box" style="display:none; margin-top: 10px;"></div>
    </div>
</div>
  
        </div>
    </div>
    
    <style>
    .editor-panel {
        background: white;
        border: 2px solid #1D355D;
        border-radius: 8px;
        margin: 20px auto;
        max-width: 1200px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    .editor-header {
        background: #1D355D;
        color: white;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-radius: 6px 6px 0 0;
    }
    .editor-header h3 {
        margin: 0;
        font-size: 1.2rem;
    }
    .btn-toggle {
        background: white;
        color: #1D355D;
        border: none;
        padding: 8px 15px;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
    }
    .btn-toggle:hover {
        background: #f0f0f0;
    }
    .editor-content {
        padding: 20px;
    }
    .editor-tabs {
        display: flex;
        gap: 10px;
        border-bottom: 2px solid #ddd;
        margin-bottom: 20px;
    }
    .tab-btn {
        padding: 10px 20px;
        background: none;
        border: none;
        cursor: pointer;
        border-bottom: 3px solid transparent;
        font-weight: bold;
    }
    .tab-btn.active {
        border-bottom-color: #1D355D;
        color: #1D355D;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
    .form-select, .color-picker, .form-textarea {
        width: 100%;
        padding: 8px;
        margin-bottom: 15px;
        border: 1px solid #ddd;
        border-radius: 5px;
    }
    .btn-primary, .btn-secondary {
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
        margin-right: 10px;
    }
    .btn-primary {
        background: #1D355D;
        color: white;
    }
    .btn-primary:hover {
        background: #152844;
    }
    .btn-secondary {
        background: #ddd;
        color: #333;
    }
    .btn-secondary:hover {
        background: #ccc;
    }
    .sortable-list {
        list-style: none;
        padding: 0;
    }
    .sortable-item {
        background: white;
        border: 1px solid #ddd;
        padding: 15px;
        margin-bottom: 10px;
        border-radius: 5px;
        cursor: move;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .sortable-item:hover {
        background: #f9f9f9;
        border-color: #1D355D;
    }
    .handle {
        font-size: 1.5rem;
        color: #666;
    }
    .message-box {
        padding: 10px;
        border-radius: 5px;
        font-weight: bold;
    }
    .message-box.success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .message-box.error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    .info-box {
        font-size: 0.9rem;
        line-height: 1.6;
    }
    .info-box ul {
        list-style: disc;
    }
    </style>
    <?php
    return ob_get_clean();
}
