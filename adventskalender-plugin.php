<?php
/**
 * Plugin Name: Adventskalender Plugin 
 * Description: Interaktiver Adventskalender mit Frontend-Editor, Auto-Erstellung und erweiterten Design-Optionen
 * Version: 1.1
 * Author: Juliana Franca Meireles
 * Text Domain: adventskalender
 */

if (!defined('ABSPATH')) {
    exit;
}

// KRITISCH: Session nur starten, wenn NICHT im REST-API-Kontext
// Dies verhindert die Blockierung von REST-API und Loopback-Anfragen
add_action('init', function() {
    // Prüfen, ob wir NICHT in einem REST-API-Request sind
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return; // Keine Session im REST-API-Kontext
    }
    
    // Prüfen, ob wir NICHT in einem AJAX-Request sind
    if (defined('DOING_AJAX') && DOING_AJAX) {
        return; // Keine Session bei AJAX-Requests
    }
    
    // Prüfen, ob wir NICHT in einem Cron-Job sind
    if (defined('DOING_CRON') && DOING_CRON) {
        return; // Keine Session bei Cron-Jobs
    }
    
    // Nur im Frontend eine Session starten
    if (!is_admin() && !session_id()) {
        session_start();
        
        // WICHTIG: Session vor HTTP-Requests schließen
        add_action('shutdown', function() {
            if (session_id()) {
                session_write_close();
            }
        }, 1);
    }
}, 1);

// Plugin-Konstanten
define('ADVENTSKALENDER_VERSION', '1.1');
define('ADVENTSKALENDER_PATH', plugin_dir_path(__FILE__));
define('ADVENTSKALENDER_URL', plugin_dir_url(__FILE__));

// Plugin-Dateien laden
require_once ADVENTSKALENDER_PATH . 'includes/post-type.php';
require_once ADVENTSKALENDER_PATH . 'includes/gewinnspiel-handler.php';
require_once ADVENTSKALENDER_PATH . 'includes/enqueue.php';
require_once ADVENTSKALENDER_PATH . 'includes/shortcode.php';
require_once ADVENTSKALENDER_PATH . 'includes/admin-settings.php';
require_once ADVENTSKALENDER_PATH . 'includes/session.php';
require_once ADVENTSKALENDER_PATH . 'includes/frontend-editor.php';
require_once ADVENTSKALENDER_PATH . 'includes/auto-create-tuerchen.php';
require_once ADVENTSKALENDER_PATH . 'includes/pdf-generator.php';
require_once ADVENTSKALENDER_PATH . 'includes/gewinner-ermittlung.php';
require_once ADVENTSKALENDER_PATH . 'includes/dsgvo-loeschung.php';
require_once ADVENTSKALENDER_PATH . 'includes/spam-protection.php';
require_once ADVENTSKALENDER_PATH . 'includes/gutschein-system.php';

// Fonts einbinden
function adventskalender_enqueue_fonts() {
    wp_enqueue_style('montserrat-google-font', 'https://fonts.googleapis.com/css2?family=Montserrat:wght@700&display=swap', array(), null);
    wp_enqueue_style('ptsans-google-font', 'https://fonts.googleapis.com/css2?family=PT+Sans:wght@400&display=swap', array(), null);
}
add_action('wp_enqueue_scripts', 'adventskalender_enqueue_fonts');

// Aktivierungs-Hook: Automatisch 24 Türchen erstellen
register_activation_hook(__FILE__, 'adventskalender_create_initial_tuerchen');

// Admin-Notices für fehlende Abhängigkeiten
add_action('admin_notices', function() {
    if (!function_exists('acf')) {
        echo '<div class="notice notice-warning is-dismissible">';
        echo '<p><strong>Adventskalender Plugin:</strong> Das Plugin "Advanced Custom Fields" (ACF) wird empfohlen für eine bessere Verwaltung der Türchen-Felder.</p>';
        echo '</div>';
    }
});