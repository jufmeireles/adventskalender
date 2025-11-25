/**
 * Modal-Funktionalität für Adventskalender
 */

// Hauptmodal für Türchen-Inhalte
(function($) {
    'use strict';
    
    window.AdventskalenderModal = {
        open: function(content) {
            const $modal = $('#modal');
            const $modalContent = $('#modal-content');
            
            if ($modal.length === 0) {
                console.error('Modal #modal nicht gefunden!');
                return;
            }
            
            $modalContent.html(content);
            $modal.removeClass('hidden').addClass('flex');
            $('body').css('overflow', 'hidden');
            
            setTimeout(function() {
                $modal.addClass('modal-active');
            }, 10);
        },
        
        close: function() {
            const $modal = $('#modal');
            $modal.removeClass('modal-active');
            
            setTimeout(function() {
                $modal.addClass('hidden').removeClass('flex');
                $('body').css('overflow', '');
            }, 300);
        }
    };
    
    $(document).ready(function() {
        $(document).on('click', '.close-modal', function(e) {
            e.preventDefault();
            window.AdventskalenderModal.close();
        });
        
        $(document).on('click', '#modal', function(e) {
            if (e.target === this) {
                window.AdventskalenderModal.close();
            }
        });
        
        $(document).on('keyup', function(e) {
            if (e.key === 'Escape') {
                const $modal = $('#modal');
                if ($modal.length && !$modal.hasClass('hidden')) {
                    window.AdventskalenderModal.close();
                }
            }
        });
        
        window.closeModal = function() {
            window.AdventskalenderModal.close();
        };
    });
    
})(jQuery);

// FIX: Click-Events für Einwilligungen
document.addEventListener("click", function(e) {
    if (e.target && (e.target.id === "openTeilnahme" || e.target.closest('#openTeilnahme'))) {
        e.preventDefault();
        document.getElementById("teilnahmeModal").classList.remove("hidden");
    }
    
    if (e.target && (e.target.id === "openDatenschutz" || e.target.closest('#openDatenschutz'))) {
        e.preventDefault();
        document.getElementById("datenschutzModal").classList.remove("hidden");
    }
    
    if (e.target && e.target.id === "closeTeilnahme") {
        document.getElementById("teilnahmeModal").classList.add("hidden");
    }
    
    if (e.target && e.target.id === "closeDatenschutz") {
        document.getElementById("datenschutzModal").classList.add("hidden");
    }
});
