jQuery(document).ready(function($) {

    // =======================
    // Toggle Editor Panel
    // =======================
    $('#toggle-editor').on('click', function() {
        const content = $('.editor-content');
        const openIcon = $(this).find('.open-icon');
        const closeIcon = $(this).find('.close-icon');
        content.slideToggle(300);
        openIcon.toggle();
        closeIcon.toggle();
    });

    // =======================
    // Tab Switching
    // =======================
    $('.tab-btn').on('click', function() {
        const tab = $(this).data('tab');
        $('.tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.tab-content').removeClass('active');
        $(`.tab-content[data-tab="${tab}"]`).addClass('active');
    });

    // =======================
    // DESIGN TAB
    // =======================

    // Türchen Selector
    $('#tuerchen-selector').on('change', function() {
        const tuerchenNr = $(this).val();
        if (tuerchenNr) {
            $('#design-options').slideDown(300);
            loadTuerchenDesign(tuerchenNr);
        } else {
            $('#design-options').slideUp(300);
        }
    });

    // Load existing design
    function loadTuerchenDesign(tuerchenNr) {
        $.post(editorAjax.ajax_url, {
            action: 'get_tuerchen_design',
            nonce: editorAjax.nonce,
            tuerchen_nr: tuerchenNr
        }, function(response) {
            if (response.success && response.data) {
                const design = response.data;
                $('#bg-color').val(design.background || '#1D355D');
                $('#text-color').val(design.text_color || '#ffffff');
                $('#text-size').val(design.text_size || 'text-7xl');
                $('#pattern-type').val(design.pattern_type || 'none');
                $('#pattern-color').val(design.pattern_color || '#ffffff');
                $('#svg-url').val(design.svg_url || '');
                
                // SVG Preview
                if (design.svg_url) {
                    $('#svg-preview-img').attr('src', design.svg_url);
                    $('#svg-preview').show();
                    $('#remove-svg-btn').show();
                } else {
                    $('#svg-preview').hide();
                    $('#remove-svg-btn').hide();
                }
                
                // Pattern color section
                if (design.pattern_type && design.pattern_type !== 'none') {
                    $('#pattern-color-section').show();
                } else {
                    $('#pattern-color-section').hide();
                }
                
                updatePreview();
            }
        });
    }

    // Pattern Type Change
    $('#pattern-type').on('change', function() {
        const patternType = $(this).val();
        if (patternType && patternType !== 'none') {
            $('#pattern-color-section').slideDown();
        } else {
            $('#pattern-color-section').slideUp();
        }
        updatePreview();
    });

    // SVG Upload Button
    $('#upload-svg-btn').on('click', function(e) {
        e.preventDefault();
        
        var frame = wp.media({
            title: 'SVG auswählen',
            button: {
                text: 'Verwenden'
            },
            multiple: false,
            library: {
                type: 'image/svg+xml'
            }
        });
        
        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            $('#svg-url').val(attachment.url);
            $('#svg-preview-img').attr('src', attachment.url);
            $('#svg-preview').show();
            $('#remove-svg-btn').show();
            updatePreview();
        });
        
        frame.open();
    });

    // Remove SVG
    $('#remove-svg-btn').on('click', function(e) {
        e.preventDefault();
        $('#svg-url').val('');
        $('#svg-preview').hide();
        $('#remove-svg-btn').hide();
        updatePreview();
    });

    // Live Preview Update
    $('#bg-color, #text-color, #text-size, #pattern-color').on('input change', updatePreview);

    function updatePreview() {
        const bgColor = $('#bg-color').val();
        const textColor = $('#text-color').val();
        const textSize = $('#text-size').val();
        const patternType = $('#pattern-type').val();
        const patternColor = $('#pattern-color').val();
        const svgUrl = $('#svg-url').val();
        const tuerchenNr = $('#tuerchen-selector').val();
        const previewBox = $('#preview-box');

        previewBox.css('background', bgColor);
        previewBox.css('color', textColor);
        previewBox.removeClass('text-5xl text-6xl text-7xl text-8xl').addClass(textSize);
        
        // Remove old patterns
        previewBox.find('.pattern-overlay').remove();
        previewBox.find('img').remove();
        
        // Reset border
        previewBox.css('border', 'none');
        
        // Add pattern
        if (patternType && patternType !== 'none') {
            if (patternType === 'border') {
                previewBox.css('border', `4px solid ${patternColor}`);
            } else {
                let patternHTML = `<div class="pattern-overlay pattern-${patternType}" style="--pattern-color: ${patternColor};"></div>`;
                previewBox.prepend(patternHTML);
            }
        }

        // Add SVG or Number (always on top with z-index)
        if (svgUrl) {
            previewBox.append(`<img src="${svgUrl}" style="max-width: 80%; max-height: 80%; object-fit: contain; position: relative; z-index: 10;">`);
        } else {
            previewBox.append(`<span style="position: relative; z-index: 10;">${tuerchenNr || '?'}</span>`);
        }
    }

    // Save Design - FIX: Jetzt funktioniert es!
    $('#save-design').on('click', function() {
        const tuerchenNr = $('#tuerchen-selector').val();
        if (!tuerchenNr) {
            showMessage('design', 'Bitte wählen Sie ein Türchen aus', 'error');
            return;
        }

        const designData = {
            background: $('#bg-color').val(),
            text_color: $('#text-color').val(),
            text_size: $('#text-size').val(),
            pattern_type: $('#pattern-type').val(),
            pattern_color: $('#pattern-color').val(),
            svg_url: $('#svg-url').val()
        };

        console.log('Speichere Design:', designData);

        $(this).prop('disabled', true).text('💾 Speichert...');

        $.post(editorAjax.ajax_url, {
            action: 'save_tuerchen_design',
            nonce: editorAjax.nonce,
            tuerchen_id: tuerchenNr,
            design: designData
        }, function(response) {
            console.log('Response:', response);
            if (response.success) {
                showMessage('design', '✅ Design erfolgreich gespeichert! Seite wird neu geladen...', 'success');
                // Cache-Busting: Füge Timestamp hinzu
                setTimeout(() => {
                    window.location.href = window.location.href.split('?')[0] + '?refresh=' + Date.now();
                }, 1000);
            } else {
                $('#save-design').prop('disabled', false).text('💾 Design speichern');
                const errorMsg = response.data || 'Unbekannter Fehler';
                showMessage('design', '❌ Fehler: ' + errorMsg, 'error');
            }
        }).fail(function(xhr, status, error) {
            $('#save-design').prop('disabled', false).text('💾 Design speichern');
            console.error('AJAX Error:', error);
            showMessage('design', '❌ Netzwerkfehler: ' + error, 'error');
        });
    });

    // Reset Design
    $('#reset-design').on('click', function() {
        const tuerchenNr = $('#tuerchen-selector').val();
        if (!tuerchenNr) {
            showMessage('design', 'Bitte wählen Sie ein Türchen aus', 'error');
            return;
        }

        if (!confirm('Möchten Sie das Design wirklich zurücksetzen?')) return;

        $.post(editorAjax.ajax_url, {
            action: 'reset_tuerchen_design',
            nonce: editorAjax.nonce,
            tuerchen_id: tuerchenNr
        }, function(response) {
            if (response.success) {
                showMessage('design', response.data.message, 'success');
                const d = response.data.default_design;
                $('#bg-color').val(d.background);
                $('#text-color').val(d.text_color);
                $('#text-size').val(d.text_size);
                $('#pattern-type').val(d.pattern_type);
                $('#pattern-color').val(d.pattern_color);
                $('#svg-url').val(d.svg_url);
                $('#svg-preview').hide();
                $('#remove-svg-btn').hide();
                $('#pattern-color-section').hide();
                updatePreview();
                // Cache-Busting beim Reload
                setTimeout(() => {
                    window.location.href = window.location.href.split('?')[0] + '?refresh=' + Date.now();
                }, 1000);
            } else {
                showMessage('design', 'Fehler: ' + response.data, 'error');
            }
        });
    });

    // =======================
    // LAYOUT TAB - NEU mit automatischer Nummern-Anpassung
    // =======================
    
    $('#layout-sortable').sortable({
        handle: '.handle',
        cursor: 'move',
        placeholder: 'sortable-placeholder',
        tolerance: 'pointer',
        
        update: function(event, ui) {
            // Keine automatische Speicherung mehr
            console.log('Layout wurde geändert');
        }
    });

    // Layout Speichern Button
    $('#save-layout').on('click', function() {
        var selectedLayout = $('#adventskalender-layout-select').val();

        $.ajax({
            url: editorAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'save_layout_order', // Ajax-Handler
                nonce: editorAjax.nonce,
                layout_order: [selectedLayout] // nur 24 oder 25
            },
            success: function(response){
                if(response.success){
                    $('#layout-message').removeClass('error').addClass('success')
                        .text(response.data.message).show();
                    
                    // Seite nach kurzer Verzögerung neu laden
                    setTimeout(function(){
                        location.reload();
                    }, 1000);
                } else {
                    $('#layout-message').removeClass('success').addClass('error')
                        .text(response.data || 'Fehler beim Speichern').show();
                }
            },
            error: function(){
                $('#layout-message').removeClass('success').addClass('error')
                    .text('AJAX-Fehler').show();
            }
        });
    });

    // =======================
    // Helper Function: Show Message
    // =======================
    function showMessage(type, message, status) {
        const messageBox = $(`#${type}-message`);
        messageBox.removeClass('success error')
            .addClass(status)
            .text(message)
            .show();
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            messageBox.fadeOut();
        }, 5000);
    }
});