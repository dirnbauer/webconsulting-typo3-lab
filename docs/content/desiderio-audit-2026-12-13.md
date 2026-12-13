# Desiderio-Templates im TYPO3 Lab, 13. Dezember 2026

**Alle 244 Inhaltselemente verwenden Atome oder Moleküle.** In 242 Templates kommt daneben eigenes HTML vor. Das ist bei Strukturelementen, Diagrammen und nativen Steuerelementen sinnvoll. Die beiden Ausnahmen sind `cta-card` und `feedback-form`. Nur sie kommen innerhalb der Fluid-Hülle ganz ohne eigene HTML-Tags aus.

[Einzelbefunde für alle 244 Templates als CSV](desiderio-templates-2026-12-13.csv) · [Frühere Frontend-Prüfung](../content-elements-review-2026-10-12.md)

## Was sich geändert hat

Verglichen wurden die Frontend-Templates in Desiderio 4.41.0 (`d718a76d4`) und im direkten Vorgänger (`238698b70`). Die Tabelle zählt Templates, in denen ein Aufruf mindestens einmal vorkommt. Die CSV zählt die Aufrufe im Quelltext. Schleifen, bedingte Varianten und intern aufgerufene Komponenten werden nicht ausmultipliziert. Kommentare und die äußere HTML-Hülle sind ausgenommen.

| Merkmal | Vorher | Jetzt |
|---|---:|---:|
| Mindestens ein Atom oder Molekül | 243 | 244 |
| Direkter Aufruf eines Atoms | 234 | 236 |
| Direkter Aufruf eines Moleküls | 130 | 131 |
| Direkter Aufruf eines Layouts | 243 | 243 |
| Direktes Fluid-Bild mit `f:image` | 77 | 0 |
| Aufruf von `atom.image` | 0 | 77 |
| Aufruf von `atom.file` | 0 | 4 |
| Aufruf von `atom.typolink` | 0 | 4 |
| Eigene HTML-Links | 15 | 7 |
| Eigene HTML-Buttons | 9 | 7 |
| Eigene HTML-Eingabefelder | 4 | 2 |

Die Bibliothek hat 67 Komponenten, davon 20 Atome, 39 Moleküle, 4 Organismen und 4 Layouts. Acht Templates zeichnen Daten direkt mit SVG. Diese Ausnahmen sind in der Prüfliste begründet.

## Prioritäten

1. **Galerie und Kontaktlinks.** Die Galerie erzeugt den Link des Hauptbilds weiterhin mit `f:uri.typolink`. Vor einer Umstellung auf `atom.typolink` den Wechsel des aktiven Bilds mit Ziel, Titel und zusätzlichen Attributen testen. Fünf Templates bauen E-Mail- oder Telefonlinks selbst auf. Hier lohnt sich eine gemeinsame Formatierung. Die Sprungmarke von `nav-toc` ist ein lokaler Anker.
2. **Interaktive Komponenten.** Die Buttons von `back-to-top`, `code-block`, `content-carousel`, `gallery`, `navbar-mobile`, `pricing-slider` und `product-gallery` steuern unterschiedliche Funktionen. Wiederkehrende Fokus- und Tastaturzustände zuerst gemeinsam testen. Den Schieberegler und die Einwilligungs-Checkbox nativ belassen.
3. **Bild und wiederholte Kartenstruktur.** Das einzige direkte `img` ist eine externe Avatar-URL in `leaderboard`. Fallback bei defekter URL mit dem Avatar-Atom abgleichen. Neun Templates wiederholen `flex flex-col gap-1.5 min-w-0`, unter anderem `article-grid`, `benefit-cards` und `timeline`. Vor einer neuen Komponente klären, welche davon dieselbe inhaltliche Aufgabe erfüllen.
4. **Prüfhinweise.** Im Blog-Partial `Comments/Comment.html` ist der Namespace `di` unbenutzt. Die OpenStreetMap-Einbettung löst eine Meldung der CSP im Report-only-Modus aus. Vor einer verbindlichen Richtlinie die gewünschte Kartenquelle festlegen. Die Prüfung hat die Richtlinie unverändert gelassen.

## Messungen und Grenzen

- Der strenge Fluid-Linter prüfte 776 Dateien ohne Fehler oder ausgelassene Dateien. Die einzige Warnung betrifft den Blog-Namespace. Der Quelltext-Audit für Felder, Fixtures, CSS und Templates ergab bei 244 Elementen keine Regelverstöße.
- 1.600 Desiderio-Unit-Tests und 13 funktionale Template-Tests bestanden. Von 92 funktionalen Komponententests liefen 89 erfolgreich. Figure, Pagination und FormRenderer sind im isolierten Test wegen fehlender FAL-, Extbase- bzw. Frontend-Kontexte ausgenommen. Die Testkonfiguration meldete ein veraltetes PHPUnit-Attribut.
- Chromium prüfte im Basispreset je 390, 768 und 1.440 Pixel in Hell und Dunkel. 240 Bibliotheksbeispiele und vier separat in DDEV angelegte und wieder entfernte Video-Beispiele ergaben 1.464 Durchläufe. 243 Elemente blieben ohne Befund. Alle acht automatischen Meldungen betrafen dieselbe CSP-Meldung bei `map-embed`. Die Nachprüfung bestätigte in allen sechs Fällen HTTP 200, die gerenderte Karte und keinen horizontalen Überlauf.
- Bei 7.950 Farbprüfungen in 15 Presets und beiden Modi bestanden alle Pflichtprüfungen. 89 Hinweise betreffen Diagrammfarben (46), Rahmen (30), Fokus auf Eingabefeldern (11) und die Seitenleiste (2). Die 284 geprüften SVG-Icons verwenden die vorgesehenen Farbtokens. Das ist keine Zertifizierung der Barrierefreiheit jeder Seite.
- In den 184 Prüfungen von Sammlungen und Dateifeldern fiel ein einzelner Schritt auf der Qwen-Seite in vier Sprachen auf. Die Anleitung trennt jetzt die Ollama-Prüfung vom Modellstart. Die erneute Prüfung in DDEV ergab null Verstöße.

## Erneut prüfen

Im Lab mit installiertem Desiderio-Paket und laufendem DDEV ausführen. Die Bibliotheksliste enthält die standardmäßig ausgesparten vier Video-Beispiele nur in einer entsprechend eingerichteten Testbibliothek.

```sh
ddev typo3 desiderio:templates:lint --strict --format=json
ddev exec php packages/desiderio/scripts/audit-content-elements.php
ddev exec php packages/desiderio/Build/Scripts/report-atomic-usage.php --json
ddev exec php packages/desiderio/Build/Scripts/audit-collection-limits.php
ddev exec php packages/desiderio/Build/Scripts/audit-theme-contrast.php
ddev exec php packages/desiderio/Build/Scripts/audit-icon-contrast.php
ddev typo3 desiderio:library:urls --site=desiderio --json > /tmp/lab-previews.json
node packages/desiderio/Build/VisualQa/run.mjs --urls /tmp/lab-previews.json --only desiderio_ --tier t1
```
