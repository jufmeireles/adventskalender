<?php
/**
 * Türchen-Template mit Custom-Design-Support
 * Unterstützt:
 * - Custom Hintergrundfarbe
 * - Custom Textfarbe
 * - Custom Textgröße
 * - Muster (Kugel, Stern, Streifen, Dreieck, Border)
 * - SVG-Upload
 */

$tuerchen_id = intval($tuerchen_nummer);
$post_id = $post->ID;

// Custom Design laden
$custom_design = get_post_meta($post_id, 'custom_design', true);

if ($custom_design && is_array($custom_design)) {
    // Custom Design verwenden
    $background = $custom_design['background'] ?? '#1D355D';
    $text_color = $custom_design['text_color'] ?? '#ffffff';
    $text_size = $custom_design['text_size'] ?? 'text-7xl';
    $pattern_type = $custom_design['pattern_type'] ?? 'none';
    $pattern_color = $custom_design['pattern_color'] ?? '#ffffff';
    $svg_url = $custom_design['svg_url'] ?? '';
    
    $use_custom = true;
} else {
    // Standard-Styles verwenden
    $styles = [
        [ // 1. Blau mit roten und weißen Kugeln
            'background' => '#1D355D',
            'text_color' => 'text-white font-bold text-7xl',
            'extra_html' => '
            <div class="absolute top-0 left-0 right-0 flex justify-between px-8 pt-2 pointer-events-none z-0" style="height: 30px;">
          <span class="w-6 h-6 bg-white rounded-full opacity-90" style="margin-top: 2px;"></span>
          <span class="w-5 h-5 bg-red-700 rounded-full opacity-85" style="margin-top: 6px;"></span>
          <span class="w-6 h-6 bg-white rounded-full opacity-80" style="margin-top: 4px;"></span>
          <span class="w-5 h-5 bg-red-700 rounded-full opacity-90" style="margin-top: 1px;"></span>
            </div>
            <div class="absolute bottom-0 left-0 right-0 flex justify-between px-8 pb-2 pointer-events-none z-0" style="height: 30px;">
          <span class="w-5 h-5 bg-white rounded-full opacity-85" style="margin-top: 5px;"></span>
          <span class="w-6 h-6 bg-red-700 rounded-full opacity-90" style="margin-top: 2px;"></span>
          <span class="w-5 h-5 bg-white rounded-full opacity-80" style="margin-top: 6px;"></span>
            </div> ',
        ],
        [ // 2. Weiß mit blauen Streifen
            'background' => 'repeating-linear-gradient(45deg, white 0 10px, #1D355D 15px 25px)',
            'text_color' => 'text-red-700 font-extrabold text-6xl',
            'extra_html' => '',
        ],
        [ // 3. Dunkelblau
            'background' => '#1D355D',
            'text_color' => 'text-white font-bold text-5xl',
            'extra_html' => '',
        ],
        [ // 4. Rot
            'background' => '#b91c1c',
            'text_color' => 'text-blue-900 font-bold text-7xl',
            'extra_html' => '',
        ],
        [ // 5. Weiß
            'background' => '#ffffff',
            'text_color' => 'text-blue-900 font-extrabold text-7xl',
            'extra_html' => '',
        ],
        [ // 6. Border
            'background' => '',
            'text_color' => 'text-red-700 font-extrabold text-7xl',
            'border' => 'border-4 border-red-700',
            'extra_html' => '',
        ],
        [ // 7. Rot mit Streifen
            'background' => 'repeating-linear-gradient(45deg, #921515 0 5px, #4A90E2 5px 10px)',
            'text_color' => 'text-white font-bold text-7xl',
            'extra_html' => '',
        ],
        [ // 8. Blau
            'background' => '#4A90E2',
            'text_color' => 'text-blue-900 font-extrabold text-6xl',
            'extra_html' => '',
        ],
        [ // 9. Rot mit Sternen
            'background' => '#b91c1c',
            'text_color' => 'text-blue-900 font-extrabold text-7xl',
            'extra_html' => '
                <div class="absolute top-2 bottom-2 left-2 z-10 flex flex-col justify-evenly items-start">
                    <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                        <polygon points="10,1 12,7 18,7 13,11 15,17 10,13 5,17 7,11 2,7 8,7" />
                    </svg>
                    <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                        <polygon points="10,1 12,7 18,7 13,11 15,17 10,13 5,17 7,11 2,7 8,7" />
                    </svg>
                </div> ',
        ],
        [ // 10. Rot mit Dreiecken
            'background' => '#b91c1c',
            'text_color' => 'text-white font-extrabold text-7xl',
            'extra_html' => '',
        ],
    ];
    
    $style = $styles[($tuerchen_id - 1) % count($styles)];
    $background = $style['background'];
    $text_color_class = $style['text_color'];
    $border_class = $style['border'] ?? '';
    $extra_html = $style['extra_html'] ?? '';
    
    $use_custom = false;
}
?>

<div class="<?php echo implode(' ', array_filter([
    'w-full',
    'h-full',
    'rounded-xl',
    
    'shadow-lg',
    'transition-transform',
    'hover:scale-105',
    'relative',
    'flex',
    'justify-center',
    'items-center',
    'text-center',
    $use_custom ? '' : ($border_class ?? '')
])); ?>"
    style="background: <?php echo $background; ?>; <?php if ($use_custom && $pattern_type === 'border') echo 'border: 4px solid ' . $pattern_color . ';'; ?> position: relative; overflow: hidden;">

    <?php if ($use_custom): ?>
        <!-- Custom Design -->
        
        <?php if ($pattern_type && $pattern_type !== 'none' && $pattern_type !== 'border'): ?>
            <div class="pattern-overlay pattern-<?php echo esc_attr($pattern_type); ?>" style="--pattern-color: <?php echo esc_attr($pattern_color); ?>;"></div>
        <?php endif; ?>
        
        <?php if ($svg_url): ?>
            <img src="<?php echo esc_url($svg_url); ?>" alt="Türchen <?php echo $tuerchen_nummer; ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;  position: relative;">
        <?php else: ?>
            <h3 class="<?php echo esc_attr($text_size); ?> select-none" style="font-family: 'Montserrat', sans-serif; color: <?php echo esc_attr($text_color); ?>; z-index: 10; position: relative;">
                <?php echo $tuerchen_nummer; ?>
            </h3>
        <?php endif; ?>
        
    <?php else: ?>
        <!-- Standard Design -->
        
        <?php echo $extra_html; ?>
        
        <h3 class="<?php echo $text_color_class; ?> select-none" style="font-family: 'Montserrat', sans-serif; z-index: 10; position: relative;">
            <?php echo $tuerchen_nummer; ?>
        </h3>
        
    <?php endif; ?>

</div>
