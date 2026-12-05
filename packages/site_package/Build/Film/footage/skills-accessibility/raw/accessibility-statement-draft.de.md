# Erklärung zur Barrierefreiheit — Entwurf

> **Entwurf, nicht ungeprüft veröffentlichen.** Diese Erklärung wurde aus automatisierten Tests, statischen Template-Prüfungen und konfigurierten Angaben erzeugt. Vor Veröffentlichung ist eine fachliche und rechtliche Endprüfung erforderlich.

[organisation: scratch draft, not for publication] ist bemüht, Film scratch page im Einklang mit den anwendbaren Barrierefreiheitsanforderungen barrierefrei zugänglich zu machen.

Diese Erklärung zur Barrierefreiheit gilt für:

- Website/App: Film scratch page
- URL: https://example.org/scratch
- Geltungsbereich: Website
- Angestrebter Standard: WCAG 2.2 AA
- Referenzrahmen: EN 301 549
- Rechtsprofil laut Projektkonfiguration: voluntary-wcag22aa
- Profilbeschreibung: Voluntary / contractual
- Jurisdiktion laut Projektkonfiguration: AT

## Rechtlicher Arbeitsrahmen laut Konfiguration

Dieses Profil wurde für die Entwurfserstellung ausgewählt: **Voluntary / contractual**.

Typische Referenzen laut Konfiguration:

- WCAG 2.2 AA
- Project contract / internal policy

Statement-Muster laut Konfiguration: Voluntary accessibility statement; avoid statutory claims unless reviewed

> Dieser Abschnitt ist ein Arbeitsrahmen. Der tatsächliche rechtliche Anwendungsbereich, die zuständige Stelle und die finale Formulierung müssen vor Veröffentlichung geprüft werden.


## Stand der Vereinbarkeit mit den Anforderungen

Diese Website ist nach der aktuellen, noch zu finalisierenden Prüfung **teilweise vereinbar** mit den oben genannten Anforderungen vereinbar.

Grundlage dieses Entwurfs:

- Automatisierte Prüfung mit Playwright und axe-core
- Statische Prüfung von TYPO3 Fluid Templates, SCSS und JavaScript
- Manuelle Stichprobenprüfung von Tastaturbedienung, Alternativtexten und ausgewählten Inhaltsseiten

Strukturierte Grundlage dieses Entwurfs: `.a11y/open-issues.yml` mit 64 offenen/zu prüfenden Einträgen plus dokumentierten Ausnahmen. Die Erklärung wird nicht frei formuliert, sondern aus dieser Liste abgeleitet.

Technische Zusammenfassung der letzten automatisierten Prüfung:

- Geprüfte URLs: 5
- Geprüfte Seitenzustände: 38
- Automatisierte axe-Problemtypen: 0
- Automatisierte axe-Vorkommen: 0
- Statische Template-/Code-Funde: 127

## Nicht barrierefreie Inhalte

Die nachstehend aufgeführten Inhalte sind aus folgenden Gründen noch nicht vollständig barrierefrei.

### a) Unvereinbarkeit mit den Barrierefreiheitsbestimmungen

- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Public/Css/rte-contents-classic.css:2
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Public/Css/desiderio.css:1
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Tailwind/desiderio.css:327
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/components-03-elements.css:227
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/components-03-elements.css:267
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/components-03-elements.css:326
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/components-02-controls.css:185
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/components-02-controls.css:264
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/components-01-base.css:157
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/23-blog.css:194
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/23-blog.css:356
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/23-blog.css:564
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/23-blog.css:674
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/23-blog.css:840
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/23-blog.css:1108
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/11-menu-elements.css:65
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/10-classic-content.css:635
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/10-classic-content.css:915
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/09-solr-search.css:126
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]
- **Focus outline removed. Ensure a visible replacement focus style exists.**
  Quelle: template-static, Auswirkung: serious
  Betroffen: packages/desiderio/Resources/Private/Css/desiderio/09-solr-search.css:136
  Öffentlich beschreibbarer Stand: [aus `.a11y/open-issues.yml` ergänzen]
  Geplante Maßnahme: [bitte geplante Maßnahme ergänzen]

### Weitere Prüfpunkte / manuell zu bewertende Punkte

- **Input appears to rely on placeholder without clear programmatic label. Check label association.** — template-static, warning, manuelle Prüfung erforderlich
- **Input appears to rely on placeholder without clear programmatic label. Check label association.** — template-static, warning, manuelle Prüfung erforderlich
- **Input appears to rely on placeholder without clear programmatic label. Check label association.** — template-static, warning, manuelle Prüfung erforderlich
- **Input appears to rely on placeholder without clear programmatic label. Check label association.** — template-static, warning, manuelle Prüfung erforderlich
- **Custom browser checks need review** — custom-browser-checks, moderate, manuelle Prüfung erforderlich
- **Custom browser checks need review** — custom-browser-checks, moderate, manuelle Prüfung erforderlich
- **Custom browser checks need review** — custom-browser-checks, moderate, manuelle Prüfung erforderlich
- **Custom browser checks need review** — custom-browser-checks, moderate, manuelle Prüfung erforderlich


### b) Unverhältnismäßige Belastung

[Bitte nur verwenden, wenn sachlich und rechtlich geprüft. Andernfalls diesen Abschnitt entfernen.]

### c) Inhalte außerhalb des Anwendungsbereichs

[Bitte prüfen und nicht zutreffende Inhalte entfernen. Beispiele können ältere Dateiformate, Drittinhalte oder Archivmaterial sein, abhängig vom Rechtsrahmen.]

## Erstellung dieser Erklärung zur Barrierefreiheit

Diese Erklärung wurde am 05/12/2026 erstellt.

Methode der Erstellung:

- Automatisierte Prüfung mit Playwright und axe-core
- Statische Prüfung von TYPO3 Fluid Templates, SCSS und JavaScript
- Manuelle Stichprobenprüfung von Tastaturbedienung, Alternativtexten und ausgewählten Inhaltsseiten

Letzte technische Generierung: 2026-12-05T13:43:35.208Z

Die Erklärung sollte zumindest jährlich und nach wesentlichen Änderungen an Website, Templates, Designsystem, Funktionen oder Rechtsrahmen überprüft werden.

## Feedback und Kontakt

Sind Ihnen Barrieren aufgefallen, die in dieser Erklärung nicht beschrieben sind? Bitte kontaktieren Sie uns:

- Zuständige Stelle: [Team / Stelle]
- E-Mail: accessibility@example.org



Bitte beschreiben Sie das Problem und führen Sie die URL der betroffenen Seite oder des betroffenen Dokuments an.

## Durchsetzungsverfahren

Wenn Sie mit der Antwort aus dem oben genannten Kontakt nicht zufrieden sind, können Sie sich an die zuständige Beschwerde- bzw. Durchsetzungsstelle wenden.

- Zuständige Stelle laut Projektkonfiguration: [zuständige Beschwerde-, Schlichtungs- oder Durchsetzungsstelle ergänzen]


## HITL-Freigabe vor Veröffentlichung

Vor Veröffentlichung bitte mindestens bestätigen:

- [ ] Alternativtexte fachlich prüfen
- [ ] Tastaturbedienung Hauptnavigation, Mobile Navigation, Suche, Formulare prüfen
- [ ] Screenreader Smoke Test mit VoiceOver oder NVDA
- [ ] PDFs, Videos, Karten und Drittanbieter-Embeds klassifizieren
- [ ] Rechtliche Formulierung, Anwendungsbereich und Veröffentlichungsstatus freigeben

- [ ] Rechtlicher Anwendungsbereich geprüft: voluntary-wcag22aa
- [ ] Statusformulierung geprüft: teilweise vereinbar
- [ ] Nicht zutreffende Platzhalter und Hinweise entfernt
