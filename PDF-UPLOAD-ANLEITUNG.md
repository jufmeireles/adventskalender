#  PDF-Upload Funktion - Anleitung

##  So funktioniert es

### 1. PDFs im WordPress Admin hochladen

1. Gehen Sie zu: **Einstellungen > Adventskalender**
2. Scrollen Sie zum Bereich **"📄 PDF-Dokumente für Gewinnspiel"**
3. Klicken Sie auf **"PDF auswählen"** 
4. Laden Sie Ihre PDFs hoch:
   - Teilnahmebedingungen.pdf
   - Datenschutzerklärung.pdf
5. Klicken Sie auf **"Änderungen speichern"**

### 2. Was passiert beim Benutzer

Wenn ein Besucher am Gewinnspiel teilnimmt:

1. Klick auf **"📄 Teilnahmebedingungen"** → PDF öffnet sich direkt in neuem Tab
2. Klick auf **"📄 Datenschutzerklärung"** → PDF öffnet sich direkt in neuem Tab

**Kein Modal mehr!** Die PDFs werden sofort geöffnet.

---

## 📋 Für mehrere Websites verwenden

Das Plugin ist jetzt **perfekt für mehrere Websites**, weil:

### Methode 1: PDFs im Admin hochladen (EMPFOHLEN)
1. Plugin auf Website installieren
2. In **Einstellungen > Adventskalender** die PDFs für diese Website hochladen
3. Fertig! Jede Website hat ihre eigenen PDFs

### Methode 2: Standard-PDFs verwenden
Wenn Sie **KEINE** PDFs im Admin hochladen, verwendet das Plugin automatisch die Standard-PDFs aus dem `assets/` Ordner:
- `assets/Teilnahmebedingungen.pdf`
- `assets/Datenschutzerklaerung.pdf`

---

##  Technische Details

### Fallback-System:
```
1. Prüfe: Ist PDF im Admin hochgeladen?
   ✅ JA → Verwende hochgeladene PDF
   ❌ NEIN → Verwende Standard-PDF aus assets/
```

### Vorteile:
- ✅ Einfach zu verwalten (WordPress Media Library)
- ✅ Keine Code-Änderungen nötig
- ✅ Sofortiges Öffnen der PDFs
- ✅ Professionelle, vollständige Dokumente
- ✅ Wiederverwendbar für jede Website

---

## 📝 Standard-PDFs ersetzen

Wenn Sie die Standard-PDFs im Plugin ändern möchten:

1. Öffnen Sie den Plugin-Ordner
2. Gehen Sie zu `assets/`
3. Ersetzen Sie:
   - `Teilnahmebedingungen.pdf`
   - `Datenschutzerklaerung.pdf`
4. Wichtig: **Gleicher Dateiname** verwenden!

