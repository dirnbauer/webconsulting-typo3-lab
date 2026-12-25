# Desiderio-Templates im TYPO3 Lab, 13. Dezember 2026

**Alle 244 Inhaltselemente verwenden Atome oder Moleküle.** In 242 Templates kommt daneben eigenes HTML vor. Das ist bei Strukturelementen, Diagrammen und nativen Steuerelementen sinnvoll. Die beiden Ausnahmen sind `cta-card` und `feedback-form`. Nur sie kommen innerhalb der Fluid-Hülle ganz ohne eigene HTML-Tags aus.

[Einzelbefunde für alle 244 Templates als CSV](desiderio-templates-2026-12-13.csv) · [Frühere Frontend-Prüfung](../content-elements-review-2026-10-12.md)

## Was sich geändert hat

Verglichen wurden die Frontend-Templates in Desiderio 4.41.1 (`eb566a804`) und in 4.40.0 (`238698b70`). Die Tabelle zählt Templates, in denen ein Aufruf mindestens einmal vorkommt. Die CSV zählt die Aufrufe im Quelltext. Schleifen, bedingte Varianten und intern aufgerufene Komponenten werden nicht ausmultipliziert. Kommentare und die äußere HTML-Hülle sind ausgenommen.

| Merkmal | Vorher | Jetzt |
|---|---:|---:|
| Mindestens ein Atom oder Molekül | 243 | 244 |
| Direkter Aufruf eines Atoms | 234 | 236 |
| Direkter Aufruf eines Moleküls | 130 | 131 |
| Direkter Aufruf eines Layouts | 243 | 243 |
| Direktes Fluid-Bild mit `f:image` | 77 | 0 |
| Aufruf von `atom.image` | 0 | 77 |
| Aufruf von `atom.file` | 0 | 4 |
| Aufruf von `atom.typolink` | 0 | 5 |
| Eigene HTML-Links | 15 | 0 |
| Eigene HTML-Buttons | 9 | 0 |
| Eigene HTML-Eingabefelder | 4 | 2 |

Die Bibliothek hat 67 Komponenten, davon 20 Atome, 39 Moleküle, 4 Organismen und 4 Layouts. Acht Templates zeichnen Daten direkt mit SVG. Diese Ausnahmen sind in der Prüfliste begründet.

## Links und Buttons in 4.41.1

Alle 244 Frontend-Templates verwenden für Links und Buttons die Komponentenbibliothek. Ein Regressionstest prüft diese Regel. In 4.41.0 enthielten jeweils sieben Templates direkte Links beziehungsweise Buttons. Die Galerie gehörte zu beiden Gruppen.

- **Kontakt und Navigation.** Fünf Templates nutzen die Varianten für E-Mail und Telefon. Telefonnummern bleiben im Text lesbar. Das Linkziel enthält keine Leerzeichen. Das Inhaltsverzeichnis nutzt lokale Sprungmarken.
- **Galerie.** TYPO3 rendert den vollständigen Link pro Bild. Im Browser wurde der Wechsel von einem Link mit neuem Fenster zu einem Bild ohne Link, dann zu einem anderen Ziel und wieder zurück geprüft.
- **Bedienung.** Die Buttons von `back-to-top`, `code-block`, `content-carousel`, `gallery`, `navbar-mobile`, `pricing-slider` und `product-gallery` wurden mit der Tastatur geprüft. Die Komponenten geben weiterhin native Buttons aus. Schieberegler und Einwilligungs-Checkbox bleiben native Eingabefelder.

## Messungen und Grenzen

- Der strenge Fluid-Linter prüfte 776 Dateien ohne Fehler, Warnungen oder ausgelassene Dateien. Der Quelltext-Audit für Felder, Fixtures, CSS und Templates ergab bei 244 Elementen keine Regelverstöße.
- 1.600 Desiderio- und 750 Lab-Unit-Tests bestanden. 103 funktionale Tests bestanden. Figure, Pagination und FormRenderer sind im isolierten Test wegen fehlender FAL-, Extbase- bzw. Frontend-Kontexte ausgenommen. Die veraltete PHPUnit-Einstellung wurde ersetzt.
- Chromium prüfte im Basispreset je 390, 768 und 1.440 Pixel in Hell und Dunkel. 240 Bibliotheksbeispiele und vier temporäre Video-Beispiele in DDEV ergaben 1.464 Durchläufe ohne Befund. Die CSP der Lab-Site erlaubt die Einbettung von `https://www.openstreetmap.org` in Frames.
- Alle Pflichtprüfungen der 7.950 Farbtests bestanden. Nach Anpassung von Diagrammfarben, Fokusringen und Seitenleisten in 15 Presets bleiben 30 der 89 optionalen Hinweise. Sie betreffen die dekorative Trennlinie `--border` in beiden Modi. Diese bleibt bewusst dezent. Für Eingabefelder gilt ein eigener Kontrastwert. Die 284 geprüften SVG-Icons verwenden die vorgesehenen Farbtokens.
- Offen für die nächste Prüfung sind der Ausfall externer Avatar-Bilder in `leaderboard` und wiederholte Kartenstrukturen. Die automatisierten Tests ersetzen keine vollständige Prüfung der Barrierefreiheit.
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
