<?php
/*
Template Name: Adventskalender
*/
?>

<?php
// Sicherstellen, dass die Funktion geladen ist
if (!function_exists('render_adventskalender_grid')) {
    include_once plugin_dir_path(__FILE__) . 'render-grid.php';
}

// Header und evtl. andere Wrapper einfügen
get_header();
?>

<div class="container mx-auto my-10">
    <?php
    // Die Ausgabe der Funktion übernehmen
    echo render_adventskalender_grid();
    ?>
</div>

<?php get_footer(); ?>
