<?php
/**
 * Plugin-Komponente: Adventskalender Grid Renderer
 * Enthält Hauptfunktion und Hilfsfunktionen zur Ausgabe des Kalenders im Grid-Layout
 *
 * Verhalten:
 * - Layout 1  => 24 Türchen (standard)
 * - Layout 2  => 25 Türchen (falls Posts fehlen, werden Platzhalter gezeigt)
 *
 * Robustheit:
 * - geprüft wird auf falsche Datentypen (String vs Array)
 * - saved_layout_order wird bei Bedarf JSON-dekodiert (Item-weise)
 * - Posts werden nur verwendet, wenn es echte WP_Post-Objekte sind
 */

/**
 * FILTER: Numerische Sortierung nach Post-Titel
 * Wenn query->orderby == 'numeric_title' wird der post_title als Zahl gecastet und numerisch sortiert
 */
add_filter('posts_orderby', 'numerisch_nach_titel_sortieren', 10, 2);
function numerisch_nach_titel_sortieren($orderby, $query) {
    if ($query->get('orderby') === 'numeric_title') {
        global $wpdb;
        return "CAST({$wpdb->posts}.post_title AS UNSIGNED) ASC";
    }
    return $orderby;
}

/**
 * HAUPTFUNKTION: Adventskalender-Grid rendern
 * Gibt den kompletten HTML-Block des Kalenders zurück (ob_get_clean)
 */
function render_adventskalender_grid() {
    ob_start();

    // aktuelles Datum (WP Zeit)
    $heute = current_time('Y-m-d');

    // Layouttyp aus Option laden; möglich: '24' oder '25' (default '24')
    $layout_typ = get_option('adventskalender_layout_typ', '24');
    $anzahl_tuerchen = ($layout_typ === '25') ? 25 : 24;

    // Abfrage der Beiträge: posts_per_page = Anzahl erwarteter Türchen
    $args = [
        'post_type'      => 'adventstuerchen',
        'posts_per_page' => $anzahl_tuerchen,
        'orderby'        => 'numeric_title',
        'order'          => 'ASC',
    ];
    $query = new WP_Query($args);

    // Optionale Bilder (links/rechts)
    $linksbild  = get_option('adventskalender_linksbild');
    $rechtsbild = get_option('adventskalender_rechtsbild');

    // Wenn Beiträge gefunden wurden (oder auch wenn nicht, wir zeigen Platzhalter)
    // Wir bauen das Container-HTML unabhängig vom Post-Result auf
    echo '<div class="flex flex-col items-center bg-white rounded-xl p-4 gap-2 max-w-screen-xl mx-auto adventskalender-container">';
    echo '<div class="flex flex-col lg:flex-row w-full gap-4 items-start">';

        // Linksbild (Platzhalter bleibt immer sichtbar, auch wenn kein Bild vorhanden ist)
    echo '<div style="display:flex; flex-direction:column; align-items:center; margin-bottom:20px; width:250px; height:auto;">';
    if ($linksbild) {
        echo '<img src="' . esc_url($linksbild) . '" style="max-width:100%; max-height:100%; object-fit:contain;">';
    }
    // Upload-Buttons immer für Admins anzeigen
    if (current_user_can('manage_options')) {
        echo '<input type="text" id="adventskalender_linksbild" value="' . esc_attr($linksbild) . '" style="width:100%; margin-bottom:5px; text-align:center;">';
        echo '<button class="button adventskalender-upload" data-target="#adventskalender_linksbild">Bild auswählen</button>';
    }
    echo '</div>';

    /**
     * Beiträge in einem assoziativen Array sammeln $posts[number] => WP_Post
     * Wir erwarten, dass Beitragstitel numerisch sind (z. B. „1”, „2”, ...). Wenn Titel abweichen,
     * liefert intval() den Wert 0 und diese Beiträge werden ignoriert.
     */
    $posts = [];
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $titel = trim(get_the_title());
            $nummer = intval($titel);
            $post_obj = get_post();
            if ($nummer > 0 && $post_obj instanceof WP_Post) {
                $posts[$nummer] = $post_obj;
            }
        }
        // Wichtig: WP Loop beenden / Kontext wiederherstellen
        wp_reset_postdata();
    }

    // === Layout 2: 25-Türchen (5x5) ===
    if ($layout_typ === '25') {
        // Grid-Layout (5 Spalten)
        echo '<div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2 w-full">';
        
        // Wenn du weniger als 25 Posts hast, zeige Platzhalter für fehlende Türchen
        for ($i = 1; $i <= 25; $i++) {
            $post = $posts[$i] ?? null;
            if ($post instanceof WP_Post) {
                echo '<div class="w-full aspect-square">';
                echo render_tuerchen($post, $heute);
                echo '</div>';
            } else {
                // Platzhalter-Feld (kannst du stylen wie du willst)
                echo '<div class="w-full aspect-square bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
            }
        }
        echo '</div>'; // Ende Grid 5x5

    // === Layout 1: Individuelles 24-Türchen Layout ===
    } else {
        echo '<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 w-full" style="max-width: 800px; margin: 0 auto;">';

        // Default-Gruppen (Definition des Layouts)
        $default_gruppen = [
            ['ids' => [1], 'layout' => 'single', 'count' => 1],
            ['ids' => [2,3,4], 'layout' => 'three_horizontal', 'count' => 3],
            ['ids' => [5,6,7], 'layout' => 'three_horizontal_klein', 'count' => 3],
            ['ids' => [8,9], 'layout' => 'horizontal', 'count' => 2],
            ['ids' => [10,11], 'layout' => 'vertical', 'count' => 2],
            ['ids' => [12], 'layout' => 'single', 'count' => 1],
            ['ids' => [13,14,15], 'layout' => 'three_horizontal', 'count' => 3],
            ['ids' => [16], 'layout' => 'single', 'count' => 1],
            ['ids' => [17,18], 'layout' => 'horizontal', 'count' => 2],
            ['ids' => [19,20], 'layout' => 'vertical', 'count' => 2],
            ['ids' => [21], 'layout' => 'single', 'count' => 1],
            ['ids' => [22,23], 'layout' => 'horizontal', 'count' => 2],
            // Türchen 24 wird separat groß dargestellt unten
        ];

        // Gespeicherte Layout-Reihenfolge (Option kann Array oder JSON-String sein)
        $saved_layout_order = get_option('adventskalender_layout_order', []);

        // Wenn die Option als JSON-String gespeichert wurde, dekodieren wir sie
        if (is_string($saved_layout_order)) {
            $decoded = json_decode($saved_layout_order, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $saved_layout_order = $decoded;
            } else {
                // Ungültige Daten: leeren
                $saved_layout_order = [];
            }
        }

        // Wenn die Option ein Array ist, prüfen wir einzelne Items (könnten Strings sein)
        if (!is_array($saved_layout_order)) {
            $saved_layout_order = [];
        }

        // Falls gespeicherte Reihenfolge vorhanden: aus ihr Gruppen bauen
        if (!empty($saved_layout_order)) {
            // Debug-Log (kannst du entfernen)
            error_log('=== Layout wird aus gespeicherter Reihenfolge geladen ===');
            error_log('Saved Layout Order: ' . print_r($saved_layout_order, true));

            // Falls Items JSON-Strings enthalten, dekodieren wir diese einzeln
            $normalized_items = [];
            foreach ($saved_layout_order as $item) {
                if (is_string($item)) {
                    $maybe = json_decode($item, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($maybe)) {
                        $normalized_items[] = $maybe;
                        continue;
                    } else {
                        // ungültiges Item überspringen
                        continue;
                    }
                }
                if (is_array($item)) {
                    $normalized_items[] = $item;
                }
            }

            // Sortiere nach 'position' falls vorhanden
            usort($normalized_items, function($a, $b) {
                return ($a['position'] ?? 0) - ($b['position'] ?? 0);
            });

            // Erzeuge $gruppen basierend auf default_gruppen + neuen Nummern (new_numbers)
            $gruppen = [];
            foreach ($normalized_items as $order_item) {
                // Sicherstellen, dass 'group_id' und 'new_numbers' existieren und valide sind
                $group_id_raw = $order_item['group_id'] ?? null;
                $new_numbers_raw = $order_item['new_numbers'] ?? [];

                $group_id = intval($group_id_raw) - 1; // 0-indexed
                if (!is_array($new_numbers_raw)) {
                    // Falls new_numbers als JSON-String gespeichert war, versuchen wir zu dekodieren
                    if (is_string($new_numbers_raw)) {
                        $try = json_decode($new_numbers_raw, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($try)) {
                            $new_numbers_raw = $try;
                        } else {
                            $new_numbers_raw = [];
                        }
                    } else {
                        $new_numbers_raw = [];
                    }
                }

                if (isset($default_gruppen[$group_id])) {
                    $gruppe = $default_gruppen[$group_id];
                    // Nur numerische IDs behalten (Filter)
                    $filtered_ids = array_values(array_filter(array_map('intval', $new_numbers_raw), function($v){ return $v > 0; }));
                    $gruppe['ids'] = $filtered_ids;
                    $gruppen[] = $gruppe;
                    error_log('Gruppe ' . ($group_id + 1) . ' mit IDs: ' . implode(',', $gruppe['ids']));
                }
            }

            // Falls nach der Normalisierung keine gültigen Gruppen übrig sind, Fallback auf default
            if (empty($gruppen)) {
                $gruppen = $default_gruppen;
            }

        } else {
            // Keine gespeicherte Reihenfolge → Standard verwenden
            $gruppen = $default_gruppen;
            error_log('=== Verwende Standard-Layout ===');
        }

        // === Ausgabe der Gruppen ===
        foreach ($gruppen as $gruppe) {
            $ids = $gruppe['ids'] ?? [];
            $layout = $gruppe['layout'] ?? 'single';

            // Sicherheit: ids muss ein Array sein
            if (!is_array($ids) || empty($ids)) {
                continue;
            }

            // Kleine horizontale Gruppen: wir erkennen anhand exakter Liste
            $kleine_horizontal_gruppen = [
                [8,9],
                [17,18],
                [22,23],
            ];
            $is_kleine_horizontal = in_array($ids, $kleine_horizontal_gruppen, true);

            $container_class = $is_kleine_horizontal ? 'flex flex-row w-full gap-2' : 'flex flex-col sm:flex-row w-full gap-2';
            echo '<div class="' . esc_attr($container_class) . '">';

            // Unterschiedliche Layout-Arten verarbeiten
            if ($layout === 'single') {
                $id = intval($ids[0] ?? 0);
                $post = $posts[$id] ?? null;
                if ($post instanceof WP_Post) {
                    echo '<div class="w-full aspect-square">';
                    echo render_tuerchen($post, $heute);
                    echo '</div>';
                } else {
                    echo '<div class="w-full aspect-square bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                }

            } elseif ($layout === 'single_gross') {
                $id = intval($ids[0] ?? 0);
                $post = $posts[$id] ?? null;
                if ($post instanceof WP_Post) {
                    echo '<div class="w-full aspect-[5/2]">';
                    echo render_tuerchen($post, $heute);
                    echo '</div>';
                } else {
                    echo '<div class="w-full aspect-[5/2] bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                }

            } elseif ($layout === 'horizontal') {
                // zwei nebeneinander
                foreach ($ids as $id) {
                    $id = intval($id);
                    $post = $posts[$id] ?? null;
                    if ($post instanceof WP_Post) {
                        echo '<div class="w-1/2 aspect-square">';
                        echo render_tuerchen($post, $heute);
                        echo '</div>';
                    } else {
                        echo '<div class="w-1/2 aspect-square bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                    }
                }

            } elseif ($layout === 'vertical') {
                echo '<div class="flex flex-col w-full gap-2 aspect-square">';
                foreach ($ids as $id) {
                    $id = intval($id);
                    $post = $posts[$id] ?? null;
                    if ($post instanceof WP_Post) {
                        echo '<div class="w-full h-1/2">';
                        echo render_tuerchen($post, $heute);
                        echo '</div>';
                    } else {
                        echo '<div class="w-full h-1/2 bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                    }
                }
                echo '</div>';

            } elseif ($layout === 'three_horizontal') {
                // erste groß, zwei klein - alle passen in die Höhe eines single Türchens
                $a = intval($ids[0] ?? 0);
                $b = intval($ids[1] ?? 0);
                $c = intval($ids[2] ?? 0);

                $post_gross = $posts[$a] ?? null;
                $post_klein1 = $posts[$b] ?? null;
                $post_klein2 = $posts[$c] ?? null;

                echo '<div class="flex flex-col w-full gap-2 aspect-square">';
                if ($post_gross instanceof WP_Post) {
                    echo '<div class="w-full aspect-[2/1.2]">';
                    echo render_tuerchen($post_gross, $heute);
                    echo '</div>';
                } else {
                    echo '<div class="w-full aspect-[2/1.2] bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                }
                echo '<div class="flex gap-2 flex-1">';
                if ($post_klein1 instanceof WP_Post) {
                    echo '<div class="w-1/2 aspect-square">';
                    echo render_tuerchen($post_klein1, $heute);
                    echo '</div>';
                } else {
                    echo '<div class="w-1/2 aspect-square bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                }
                if ($post_klein2 instanceof WP_Post) {
                    echo '<div class="w-1/2 aspect-square">';
                    echo render_tuerchen($post_klein2, $heute);
                    echo '</div>';
                } else {
                    echo '<div class="w-1/2 aspect-square bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                }
                echo '</div></div>';

            } elseif ($layout === 'three_horizontal_klein') {
                // zwei klein oben, groß unten - alle passen in die Höhe eines single Türchens
                $a = intval($ids[0] ?? 0);
                $b = intval($ids[1] ?? 0);
                $c = intval($ids[2] ?? 0);

                $post_klein1 = $posts[$a] ?? null;
                $post_klein2 = $posts[$b] ?? null;
                $post_gross = $posts[$c] ?? null;

                echo '<div class="flex flex-col w-full gap-2 aspect-square">';
                echo '<div class="flex gap-2 flex-1">';
                if ($post_klein1 instanceof WP_Post) {
                    echo '<div class="w-1/2 aspect-square">';
                    echo render_tuerchen($post_klein1, $heute);
                    echo '</div>';
                } else {
                    echo '<div class="w-1/2 aspect-square bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                }
                if ($post_klein2 instanceof WP_Post) {
                    echo '<div class="w-1/2 aspect-square">';
                    echo render_tuerchen($post_klein2, $heute);
                    echo '</div>';
                } else {
                    echo '<div class="w-1/2 aspect-square bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                }
                echo '</div>';
                if ($post_gross instanceof WP_Post) {
                    echo '<div class="w-full aspect-[2/1.2]">';
                    echo render_tuerchen($post_gross, $heute);
                    echo '</div>';
                } else {
                    echo '<div class="w-full aspect-[2/1.2] bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">Fehlt</div>';
                }
                echo '</div>';
            }

            echo '</div>'; // Ende Gruppe-Container
        } // Ende foreach $gruppen

        // Türchen 24 separat groß darstellen (falls vorhanden)
        $post24 = $posts[24] ?? null;
        if ($post24 instanceof WP_Post) {
            echo '<div class="w-full col-span-full" style="aspect-ratio: 5/1; max-height: 150px;">';
            echo render_tuerchen($post24, $heute);
            echo '</div>';
        } else {
            // optional: Platzhalter, wenn 24 fehlt
            echo '<div class="w-full col-span-full bg-gray-100 rounded-lg flex items-center justify-center text-gray-400" style="aspect-ratio: 5/1; max-height: 150px;">Fehlt (24)</div>';
        }

        echo '</div>'; // Ende Grid Layout 1
    } // Ende if $layout_typ

    // Rechtsbild (Platzhalter bleibt immer sichtbar, auch wenn kein Bild vorhanden ist)
    echo '<div style="display:flex; flex-direction:column; align-items:center; margin-bottom:20px; width:250px; height:auto;">';
    if ($rechtsbild) {
        echo '<img src="' . esc_url($rechtsbild) . '" style="max-width:100%; max-height:100%; object-fit:contain;">';
    }
    // Upload-Buttons immer für Admins anzeigen
    if (current_user_can('manage_options')) {
        echo '<input type="text" id="adventskalender_rechtsbild" value="' . esc_attr($rechtsbild) . '" style="width:100%; margin-bottom:5px; text-align:center;">';
        echo '<button class="button adventskalender-upload mb-2" data-target="#adventskalender_rechtsbild">Bild auswählen</button>';
        echo '<button id="save-adventskalender-bilder" class="button button-primary">Speichern</button>';
    }
    echo '</div>';

    echo '</div>'; // Ende Flex-Container (innen)
    echo '</div>'; // Ende Hauptcontainer

    // Modal (für geöffnete Türchen)
    echo '<div id="modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg p-6 w-full max-w-2xl shadow-lg relative modal-scrollable" style="max-height: 90vh; overflow-y: auto;">
                <div id="modal-content"></div>
                <button onclick="document.getElementById(\'modal\').classList.add(\'hidden\')" class="absolute top-2 right-2 text-gray-500 hover:text-black">✖️</button>
            </div>
        </div>';

    return ob_get_clean();
}

/**
 * HILFSFUNKTION: Einzelnes Türchen rendern 
 * Erwartet ein WP_Post-Objekt und das heutige Datum 'Y-m-d'
 * Template: ../template/tuerchen-template.php
 */
function render_tuerchen($post, $heute) {
    // Sicherheit: Post-Objekt prüfen
    if (!($post instanceof WP_Post)) {
        return '<div class="w-full h-full bg-gray-100 flex items-center justify-center">Fehler</div>';
    }

    $tuerchen_nummer = get_the_title($post);
    $template_file = plugin_dir_path(__FILE__) . '../template/tuerchen-template.php';

    // ACF-Feld 'release_date' lesen (erwartetes Format: d/m/Y oder bereits Y-m-d)
    $freigabedatum = get_field('release_date', $post->ID);
    $datum_teile = is_string($freigabedatum) ? explode('/', $freigabedatum) : [];
    $freigabedatum_formatiert = count($datum_teile) === 3 ? $datum_teile[2] . '-' . $datum_teile[1] . '-' . $datum_teile[0] : $freigabedatum;
    $freigabedatum_ts = strtotime($freigabedatum_formatiert);
    $heute_ts = strtotime($heute);

    $status = ($freigabedatum_ts === $heute_ts) ? 'offen' : (($freigabedatum_ts < $heute_ts) ? 'vorbei' : 'zukuenftig');
    $wrapper_class = $status === 'vorbei' ? 'opacity-20' : ($status === 'zukuenftig' ? 'opacity-80' : '');
    $heute_klasse = ($status === 'offen') ? 'tuerchen-heute' : '';
    $clickable_class = ($status === 'offen') ? 'cursor-pointer tuerchen-card transform transition duration-300 hover:scale-105' : '';

    ob_start();
    ?>
    <div class="<?php echo esc_attr("$wrapper_class $heute_klasse flex flex-col justify-center items-center $clickable_class"); ?>"
         data-post-id="<?php echo esc_attr($post->ID); ?>" data-status="<?php echo esc_attr($status); ?>"
         style="width: 100%; height: 100%;">
        <?php
        if (file_exists($template_file)) {
            include $template_file;
        } else {
            // Fallback: einfache Darstellung, falls Template fehlt
            echo '<div class="w-full h-full rounded-xl shadow-lg transition-transform hover:scale-105 relative flex justify-center items-center text-center" style="background:#b91c1c; position:relative; overflow:hidden;">';
            echo '<h3 class="text-white font-bold text-7xl select-none" style="font-family: \'Montserrat\', sans-serif; z-index:10; position:relative;">';
            echo esc_html($tuerchen_nummer);
            echo '</h3>';
            echo '</div>';
        }
        ?>
    </div>
    <?php
    return ob_get_clean();
}