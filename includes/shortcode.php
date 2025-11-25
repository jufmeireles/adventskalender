<?php

// Sicherstellen, dass die Funktion nur geladen wird, wenn sie noch nicht existiert
if (!function_exists('render_adventskalender_grid')) {
    include_once plugin_dir_path(__FILE__) . 'render-grid.php';
}

// Shortcode-Handler für das Grid mit Frontend-Editor
function adventskalender_shortcode() {
    $output = '';
    
    // WICHTIG: Frontend-Editor für eingeloggte Benutzer mit Berechtigung
    if (current_user_can('edit_posts') && function_exists('render_frontend_editor_panel')) {
        $output .= render_frontend_editor_panel();
    }
    
    // Adventskalender Grid
    $output .= render_adventskalender_grid();
    
    return $output;
}
add_shortcode('adventskalender', 'adventskalender_shortcode');

// Shortcode-Handler für den Dankesstatus
function danke_status_shortcode() {
    $status = $_GET['status'] ?? '';
    
    // Versuche die Adventskalender-URL zu finden
    $adventskalender_url = get_option('adventskalender_seite_url', '');
    
    // Fallback: Suche nach einer Seite mit dem Shortcode [adventskalender]
    if (empty($adventskalender_url)) {
        global $wpdb;
        $page = $wpdb->get_row(
            "SELECT ID FROM {$wpdb->posts} 
             WHERE post_content LIKE '%[adventskalender]%' 
             AND post_status = 'publish' 
             AND post_type = 'page' 
             LIMIT 1"
        );
        
        if ($page) {
            $adventskalender_url = get_permalink($page->ID);
        } else {
            // Letzter Fallback: Startseite
            $adventskalender_url = home_url();
        }
    }
    
    ob_start();
    ?>
    <div class="max-w-2xl mx-auto my-8 p-6">
        <?php if ($status === 'ok'): ?>
            <div class="bg-green-50 border-2 border-green-500 rounded-lg p-8 text-center">
                <div class="text-6xl mb-4">🎉</div>
                <h2 class="text-3xl font-bold text-green-700 mb-4">Vielen Dank für deine Teilnahme!</h2>
                <p class="text-lg text-green-600 mb-4">
                    Deine Daten wurden erfolgreich übermittelt.
                </p>
                <p class="text-gray-700 mb-6">
                    Wir haben dir eine Bestätigungs-E-Mail gesendet. Bitte überprüfe auch deinen Spam-Ordner.
                </p>
                <div class="bg-white p-4 rounded-lg shadow-sm mb-6">
                    <p class="text-sm text-gray-600">
                        <strong>Was passiert jetzt?</strong><br>
                        Die Gewinner werden nach Ende des Adventskalenders ermittelt und per E-Mail benachrichtigt.
                        Wir drücken dir die Daumen! 🍀
                    </p>
                </div>
                <a href="<?php echo esc_url($adventskalender_url); ?>" class="inline-block bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition">
                    Zurück zum Adventskalender
                </a>
            </div>
        <?php elseif ($status === 'fehler'): ?>
            <div class="bg-red-50 border-2 border-red-500 rounded-lg p-8 text-center">
                <div class="text-6xl mb-4">❌</div>
                <h2 class="text-3xl font-bold text-red-700 mb-4">Fehler beim Absenden</h2>
                <p class="text-lg text-red-600 mb-4">
                    Leider ist ein Fehler aufgetreten.
                </p>
                <p class="text-gray-700 mb-6">
                    Bitte überprüfe deine Eingaben und versuche es erneut.
                </p>
                <div class="bg-white p-4 rounded-lg shadow-sm mb-6">
                    <p class="text-sm text-gray-600">
                        <strong>Mögliche Ursachen:</strong>
                    </p>
                    <ul class="text-sm text-left text-gray-600 mt-2 space-y-1">
                        <li>• Name oder E-Mail-Adresse fehlt</li>
                        <li>• Teilnahmebedingungen nicht akzeptiert</li>
                        <li>• Ungültige E-Mail-Adresse</li>
                    </ul>
                </div>
                <a href="<?php echo esc_url($adventskalender_url); ?>" class="inline-block bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition">
                    Zurück und erneut versuchen
                </a>
            </div>
        <?php elseif ($status === 'spam'): ?>
            <div class="bg-yellow-50 border-2 border-yellow-500 rounded-lg p-8 text-center">
                <div class="text-6xl mb-4">⚠️</div>
                <h2 class="text-3xl font-bold text-yellow-700 mb-4">Verdächtige Aktivität erkannt</h2>
                <p class="text-lg text-yellow-600 mb-4">
                    Deine Teilnahme konnte aus Sicherheitsgründen nicht verarbeitet werden.
                </p>
                <p class="text-gray-700 mb-6">
                    Unser Spam-Schutz hat verdächtige Aktivitäten erkannt. Bitte versuche es später erneut.
                </p>
                <a href="<?php echo esc_url($adventskalender_url); ?>" class="inline-block bg-yellow-600 text-white px-6 py-3 rounded-lg hover:bg-yellow-700 transition">
                    Zurück zum Adventskalender
                </a>
            </div>
        <?php else: ?>
            <div class="bg-gray-50 border-2 border-gray-300 rounded-lg p-8 text-center">
                <div class="text-6xl mb-4">🎁</div>
                <h2 class="text-3xl font-bold text-gray-700 mb-4">Willkommen</h2>
                <p class="text-lg text-gray-600 mb-6">
                    Öffne ein Türchen im Adventskalender und nimm am Gewinnspiel teil!
                </p>
                <a href="<?php echo esc_url($adventskalender_url); ?>" class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                    Zum Adventskalender
                </a>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('danke_status', 'danke_status_shortcode');
