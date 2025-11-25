/**
 * Gutschein-Funktionen für Adventskalender
 * Globale Funktionen für Kopieren, Verwendung und PDF-Download
 */

(function() {
    'use strict';

    /**
     * Gutscheincode kopieren
     */
    window.gutscheinKopieren = function(postId) {
        const input = document.getElementById('gutschein-code-' + postId);
        const meldung = document.getElementById('kopiert-meldung-' + postId);
        
        if (!input) {
            console.error('Gutschein-Code Input nicht gefunden:', postId);
            return;
        }
        
        // Moderne Clipboard API verwenden (falls verfügbar)
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).then(function() {
                zeigeMeldung(meldung);
                gutscheinTracking(postId, 'kopiert');
            }).catch(function(err) {
                console.error('Clipboard API fehlgeschlagen:', err);
                // Fallback zur alten Methode
                kopierenFallback(input, meldung, postId);
            });
        } else {
            // Fallback für ältere Browser oder unsichere Kontexte
            kopierenFallback(input, meldung, postId);
        }
    };

    /**
     * Fallback-Kopiermethode für ältere Browser
     */
    function kopierenFallback(input, meldung, postId) {
        input.select();
        input.setSelectionRange(0, 99999); // Für mobile Geräte
        
        try {
            document.execCommand('copy');
            zeigeMeldung(meldung);
            gutscheinTracking(postId, 'kopiert');
        } catch (err) {
            console.error('Kopieren fehlgeschlagen:', err);
            alert('Kopieren fehlgeschlagen. Bitte manuell kopieren: ' + input.value);
        }
    }

    /**
     * Erfolgsmeldung anzeigen
     */
    function zeigeMeldung(meldung) {
        if (meldung) {
            meldung.style.display = 'block';
            setTimeout(function() {
                meldung.style.display = 'none';
            }, 2000);
        }
    }

    /**
     * Gutschein-Verwendung tracken (AJAX)
     */
    window.gutscheinVerwendung = function(postId) {
        // AJAX-Call um Verwendung zu tracken
        if (typeof ajax_object !== 'undefined') {
            fetch(ajax_object.ajax_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=gutschein_verwendet&post_id=' + postId + '&nonce=' + ajax_object.nonce
            }).then(function(response) {
                return response.json();
            }).then(function(data) {
                console.log('Gutschein-Verwendung getrackt:', data);
            }).catch(function(error) {
                console.error('Tracking fehlgeschlagen:', error);
            });
        }
        
        gutscheinTracking(postId, 'verwendet');
    };

    /**
     * Analytics-Tracking (optional)
     */
    window.gutscheinTracking = function(postId, aktion) {
        // Google Analytics
        if (typeof gtag !== 'undefined') {
            gtag('event', 'gutschein_' + aktion, {
                'event_category': 'Adventskalender',
                'event_label': 'Türchen ' + postId
            });
        }
        
        // Matomo Analytics
        if (typeof _paq !== 'undefined') {
            _paq.push(['trackEvent', 'Adventskalender', 'gutschein_' + aktion, 'Türchen ' + postId]);
        }
        
        console.log('Gutschein-Tracking:', postId, aktion);
    };

    /**
     * Gutschein als PDF herunterladen
     */
    window.downloadGutscheinPDF = function(postId, code, wert, beschreibung, link, gueltigBis, bedingungen) {
        console.log('PDF-Download gestartet - Alle Parameter:');
        console.log('postId:', postId);
        console.log('code:', code);
        console.log('wert:', wert);
        console.log('beschreibung:', beschreibung);
        console.log('link:', link);
        console.log('gueltigBis:', gueltigBis);
        console.log('bedingungen:', bedingungen);
        
        // Prüfe ob html2pdf verfügbar ist
        if (typeof html2pdf === 'undefined') {
            console.error('html2pdf ist nicht geladen!');
            alert('PDF-Bibliothek ist nicht verfügbar. Bitte laden Sie die Seite neu.');
            return;
        }
        
        // Normalisiere die Parameter - konvertiere null/undefined zu leeren Strings
        link = link || '';
        gueltigBis = gueltigBis || '';
        bedingungen = bedingungen || '';
        beschreibung = beschreibung || '';
        
        // Gültig-bis formatieren (falls vorhanden)
        let gueltigBisText = '';
        if (gueltigBis && gueltigBis.trim() !== '') {
            const dateParts = gueltigBis.split('-');
            if (dateParts.length === 3) {
                gueltigBisText = `Gültig bis: ${dateParts[2]}.${dateParts[1]}.${dateParts[0]}`;
            }
        }
        
        // Link-Text vorbereiten
        let linkText = 'Vielen Dank für Ihre Teilnahme am Adventskalender!';
        
        // Prüfe ob Link vorhanden und nicht leer
        if (link && link.trim() !== '' && link !== 'null' && link !== 'undefined') {
            console.log('Link gefunden, verarbeite:', link);
            // Extrahiere Domain aus Link für schönere Anzeige
            try {
                const url = new URL(link);
                const hostname = url.hostname.replace('www.', '');
                linkText += '<br>Einlösbar unter: ' + hostname;
                console.log('Link erfolgreich verarbeitet:', hostname);
            } catch (e) {
                console.log('URL-Parsing fehlgeschlagen, nutze direkten Link:', e);
                // Fallback: Nutze den Link direkt (falls kein gültiges URL-Format)
                linkText += '<br>Einlösbar unter: ' + link;
            }
        } else {
            console.warn('Kein gültiger Link vorhanden. Link-Wert:', link);
        }
        
        console.log('Finaler linkText:', linkText);
        
        // Erstelle HTML für PDF
        const pdfContent = `
            <div style="padding: 40px; font-family: Arial, sans-serif; text-align: center;">
                <h1 style="color: #667eea; margin-bottom: 20px; font-size: 36px;">🎁 Gutschein</h1>
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                            color: white; padding: 40px; border-radius: 15px; margin: 30px 0;">
                    <p style="font-size: 28px; margin: 15px 0; font-weight: bold;">${wert}</p>
                    ${beschreibung && beschreibung.trim() !== '' ? '<p style="font-size: 18px; margin: 15px 0; opacity: 0.9;">' + beschreibung + '</p>' : ''}
                    <div style="background: white; color: #667eea; padding: 30px; 
                                border-radius: 10px; margin: 30px 0; font-size: 36px; 
                                font-weight: bold; letter-spacing: 5px; font-family: monospace;">
                        ${code}
                    </div>
                    ${gueltigBisText ? '<p style="font-size: 16px; margin: 10px 0; opacity: 0.9;">⏰ ' + gueltigBisText + '</p>' : ''}
                </div>
                ${bedingungen && bedingungen.trim() !== '' ? '<p style="color: #666; font-size: 12px; font-style: italic; margin: 20px 0;">' + bedingungen + '</p>' : ''}
                <p style="color: #666; font-size: 14px; margin-top: 40px;">
                    ${linkText}
                </p>
            </div>
        `;
        
        console.log('PDF-Inhalt erstellt');
        
        // PDF-Optionen
        const opt = {
            margin: 10,
            filename: 'Gutschein-' + code + '.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { 
                scale: 2,
                useCORS: true,
                logging: false
            },
            jsPDF: { 
                unit: 'mm', 
                format: 'a4', 
                orientation: 'portrait' 
            }
        };
        
        // PDF erstellen und herunterladen
        html2pdf()
            .set(opt)
            .from(pdfContent)
            .save()
            .then(function() {
                console.log('PDF erfolgreich erstellt');
                gutscheinTracking(postId, 'pdf_download');
            })
            .catch(function(error) {
                console.error('PDF-Erstellung fehlgeschlagen:', error);
                alert('PDF konnte nicht erstellt werden. Bitte versuchen Sie es erneut.');
            });
    };

    // Initialisierung wenn DOM bereit ist
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    function init() {
        console.log('✅ Gutschein-Funktionen erfolgreich geladen');
        console.log('✅ downloadGutscheinPDF ist verfügbar:', typeof window.downloadGutscheinPDF);
        
        // Prüfe ob html2pdf verfügbar ist
        if (typeof html2pdf === 'undefined') {
            console.error('❌ html2pdf ist NICHT verfügbar! PDF-Download wird nicht funktionieren.');
        } else {
            console.log('✅ html2pdf ist verfügbar');
        }
    }

})();
