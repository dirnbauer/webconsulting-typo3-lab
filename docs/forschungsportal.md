# Forschungsatlas im Desiderio-Lab

Die deutsche Seite liegt unter [TYPO3-Tools → Forschungsatlas in TYPO3 → Forschungsatlas](https://webconsulting-typo3-lab.ddev.site/de/extensions/forschungsdatenbank/forschungsatlas/). Sie verwendet den Content Block `sitepackage_research`. Das Lab-Beispiel ist für Suchmaschinen auf `noindex` gesetzt.

Der Forschungsatlas und die Anleitung sind auf Deutsch, Englisch, Ungarisch und Chinesisch verfügbar. Der Seed verschiebt die bestehende Atlas-Seite mit ihren Übersetzungen unter die Anleitung. Die früheren Adressen `/resources/forschungsatlas/` und `/resources/forschungsportal/` leiten mit HTTP 301 auf die jeweilige Sprachfassung weiter. Suchfilter und Detail-IDs bleiben erhalten. Die Oberfläche verwendet die TYPO3-Sprachdateien der Domain `site_package.research` mit ICU für Trefferzahlen und Seitenangaben.

## Redaktion

### Beiträge auf anderen Seiten einbinden

Legen Sie unter **Neues Inhaltselement → Plugins → Forschungsatlas – manuelle Auswahl** eine Liste an. Die Überschrift ist optional. Wählen Sie im Reiter **Plugin** unter **Forschungsbeiträge** einen oder mehrere Beiträge aus. Mit den Pfeilen können Sie die Auswahl sortieren. Diese Reihenfolge gilt nur für das aktuelle Inhaltselement und ist unabhängig von den „Top Picks“ im Atlas.

Jede Zeile öffnet die Detailseite in der aktuellen Seitensprache. Einträge mit externer Quelladresse stehen nicht zur Auswahl. Ausgeblendete oder gelöschte Beiträge verschwinden aus der Liste. Ein Beispiel steht unter dem Transkript der [Videoanleitung](https://webconsulting-typo3-lab.ddev.site/de/extensions/forschungsdatenbank/).

### Beiträge anlegen und importieren

Die [Videoanleitung unter Website-Tools](https://webconsulting-typo3-lab.ddev.site/de/extensions/forschungsdatenbank/) zeigt den Import am Beispiel der Universität Wien und eines Crossref-Projekts. Der Film verwendet die Lab-Stimme George und die Hintergrundmusik „calm“. Er startet auf Wunsch und hat deutsche, englische, ungarische und chinesische Untertitel sowie ein Transkript.

Unter **Inhalt → Forschungsatlas** können Administratoren im Live-Arbeitsbereich recherchieren. Die Vorschau schreibt noch keine Daten. Erst **Übernehmen** legt den gewählten Datensatz auf der Portalseite an. Beiträge werden damit öffentlich. Die Quelladresse dient zur Dublettenprüfung. Prüfen Sie beim Import die thematische Zuordnung, die Titelsprache und gegebenenfalls die zugehörige Einrichtung.

1. In ROR eine Einrichtung suchen, etwa „University of Vienna“. **Themen der Einrichtung laden** fragt die zugehörigen Forschungsfelder bei OpenAlex über die ROR-ID ab. Einzelne Themen auswählen und übernehmen. Die Einrichtung selbst kann separat gespeichert werden.
2. Für eine direkte Themensuche OpenAlex oder für deutsche Schlagwörter Wikidata wählen. Im Datensatz einen kurzen deutschen Titel, einen passenden Desiderio-Icon-Namen und englische Suchwörter für die internationale Suche hinterlegen. Die englischen Suchwörter werden an OpenAlex übermittelt.
3. Über Crossref nach Forschungsprojekten oder Zeitschriftenbeiträgen suchen. DataCite liefert Metadaten zu Texten. Ergänzen Sie vor der Übernahme den Pflicht-Leadtext in eigenen Worten. Auch der Titel ist ein Pflichtfeld. Nur Treffer mit tagesgenauem Projektbeginn bzw. Publikationsdatum werden angeboten.
4. Über **Stammdaten und Beiträge bearbeiten oder neu anlegen** lassen sich auch vollständig eigene Themen, Einrichtungen und Beiträge erstellen. Bei „Top Picks“ zieht eine positive Zahl den Beitrag nach vorne. 1 kommt zuerst, 0 bedeutet normale Reihenfolge. Die übrigen Einträge folgen nach Datum. Beispiele bleiben als fiktiv markiert.

Die Titel bleiben in der Originalsprache. Wenn die Quelle selbst einen Titel in der Seitensprache liefert, kann dieser angezeigt werden. Das gilt für weitere sprachlich gekennzeichnete Projekttitel bei Crossref und ausdrücklich übersetzte Titel bei DataCite. Titel und redaktionelle Texte haben getrennte Sprachfelder. Prüfen Sie beim Import beide Angaben. Bei unbekannter Sprache steht `und` für „unbestimmt“.

Themen liegen in `tx_sitepackage_researchtopic`. Das Feld `topic` verweist auf den Datensatz mit Titel, Sprache, Symbol und Suchbegriffen. Nur für die sechs unveränderten redaktionellen Startthemen gibt es übersetzte Bezeichnungen. Die Themenmarke auf der Karte und der Detailseite nutzt dasselbe Symbol wie der Filter.

Titel und Leadtext des Portals lassen sich am Inhaltselement bearbeiten. Bei den Treffern führt der Titel direkt zur hinterlegten HTTPS-Adresse. „Extern“ und der Hostname kennzeichnen das Ziel vor dem Klick. Bei einem DOI steht dort der Dienst doi.org, der zur jeweiligen Veröffentlichung weiterleitet. Ohne gültigen externen Link zeigt das Portal eine eigene Seite mit Titel, Leadtext, Datum, Thema und dem optionalen ausführlichen Text. Ausgeblendete, gelöschte oder externe Einträge erhalten keine interne Detailansicht.

### Interne Beiträge

Die Redaktion kann die Forschungsfrage, die Methode und den praktischen Nutzen getrennt pflegen. Die sechs Symbole der Startthemen haben je eine Themenillustration. Solr findet zwei weitere Beiträge desselben Themas. Der Rücklink am Seitenanfang erhält Filter, Suchtext, Sortierung und Seite der vorigen Suche.

Das optionale Feld **Datenvergleich** enthält in der ersten Zeile die Messgröße mit Einheit und die Bezeichnungen der Spalten. Je Vergleichsgruppe folgt eine Zeile mit gleich vielen Spalten. Verwenden Sie nichtnegative Zahlen mit Punkt oder Komma als Dezimalzeichen.

```text
Oberflächentemperatur in °C | 9 Uhr | 12 Uhr | 15 Uhr
Unter dem Baum | 21 | 26 | 28
Unter dem Sonnensegel | 22 | 30 | 34
Offener Asphalt | 24 | 45 | 49
```

Der Vergleich verwendet für alle Spalten dieselbe Skala ab null. Alle Werte sind zusätzlich als Tabelle verfügbar. Unvollständige oder ungültige Tabellen werden ausgeblendet. Die Daten im Beispiel sind frei erfunden.

## Konzept und Bestand

Das [Referenzportal](https://www.ages.at/forschung/forschungsportal) trennt Projekte und Publikationen und filtert unter anderem nach Themenbereich, Forschungsfrage, Start- bzw. Erscheinungsdatum und Förderung. Im Lab beginnt der Einstieg mit dem Nutzen der Forschung und der redaktionellen Auswahl. Sechs konkrete Themen verbinden mehrere Fachrichtungen. Ihre deutschen Namen sind redaktionell gewählte Bezeichnungen. Die zugeordneten OpenAlex-IDs verweisen auf fachlich verwandte Themen.

Die Startdaten umfassen 60 Förderprojekte und 180 Zeitschriftenbeiträge von Crossref sowie 60 eigenständig formulierte Beispiele. Die Abfragen für die sechs Bereiche verwendeten „urban heat“, „drinking water“, „pollinators“, „food waste“, „soil carbon“ und „air pollution“. Der Stand vom 20.12.2026 liegt als reproduzierbarer Auszug in [crossref.json](../packages/site_package/Resources/Private/Data/Research/crossref.json). Jede Zeile enthält Themenindex, Projektkennzeichen, ISO-Datum, Originaltitel und DOI. Die [Beispiele](../packages/site_package/Resources/Private/Data/Research/examples.yaml) enthalten keine übernommenen AGES-Texte. Die deutschen [Leadtexte](../packages/site_package/Resources/Private/Data/Research/leads.json) für externe Einträge beziehen sich auf die Originaltitel. Die [internen Beiträge](../packages/site_package/Resources/Private/Data/Research/stories.json) haben zusätzlich einen ausführlicheren Text. Externe Titel sind als Quellen verlinkt. Aus ihrer Aufnahme lässt sich keine Beteiligung der Portalbetreiber ableiten.

Der Content Block verwendet EXT:solr und Solarium im deutschen Core mit eigener Kennung. Er nutzt die Desiderio-Komponenten für Vorschläge, Facetten, Hervorhebungen, Trefferkarten und Navigation. Die Abfrage ist auf Forschungsdaten beschränkt. Ab drei Zeichen erscheinen bis zu fünf Vorschläge. Die Trefferliste zeigt wahlweise 10, 20 oder 50 Einträge je Seite. Suchwörter werden kombiniert, Titel stärker gewichtet. Die Auswahl innerhalb einer Facette ist eine ODER-Verknüpfung, zwischen Facetten gilt UND. Die Trefferzahlen jeder Facette berücksichtigen die anderen Filter. Beide Datumsgrenzen sind eingeschlossen. Mit JavaScript aktualisieren Suche, Filter, Sortierung und Seitenwechsel die Treffer und Facetten über Fetch. Bei Änderungen an Beitragsart, Thema und Zeitraum aktualisiert sich die Liste automatisch. Die Filter bleiben geöffnet, der Tastaturfokus bleibt am Feld und eine Statusmeldung gibt die Trefferzahl aus. Die Suchleiste bleibt dabei erhalten. Die URL bildet den Zustand für die Browsernavigation ab. Das Formular und die Seitennavigation funktionieren auch ohne JavaScript.

## Quellen und Nutzungsgrenzen

| Quelle | Verwendete Daten | Grundlage |
| --- | --- | --- |
| Crossref | Titel, DOI, Projektbeginn oder Publikationsdatum | [Bibliografische Fakten sind frei nachnutzbar. Abstracts können geschützt sein.](https://www.crossref.org/documentation/retrieve-metadata/rest-api/rest-api-metadata-license-information) |
| DataCite | Titel, DOI und Datum aus „Issued“ | [CC0 für DOI-Metadaten einschließlich REST API](https://datacite.org/blog/announcing-datacites-first-public-data-file/) |
| OpenAlex | Themen, IDs, aktuelle Publikationstitel und Einrichtungsnamen | [CC0 für Daten und separate API-Kontingente](https://help.openalex.org/api/authentication/) |
| ROR | Namen und Kennungen von Einrichtungen | [CC0 für Registerdaten](https://ror.org/about/terms/) |
| Wikidata | Strukturierte Bezeichnungen und Kennungen | [CC0 für strukturierte Daten](https://www.wikidata.org/wiki/Wikidata:Licensing) |

Es werden keine fremden Abstracts, Volltexte, Logos oder Bilder veröffentlicht. Die Nachnutzung der verlinkten Werke ist separat zu klären. Der Quellencheck dokumentiert die Anbieterangaben für diesen Umfang und ist keine Einzelfallfreigabe. Neue Quellen benötigen eine Prüfung ihrer Bedingungen und einen Adapter in der Klasse `Sources`. Die Endpunkte sind fest vorgegeben.

## Betrieb und Prüfung

```sh
ddev typo3 cache:flush
ddev typo3 extension:setup -e site_package
ddev typo3 sitepackage:research --seed
ddev typo3 sitepackage:films:seed --film=research
guide=$(ddev mysql -N -e "SELECT uid FROM pages WHERE pid=1068 AND slug='/extensions/forschungsdatenbank' AND sys_language_uid=0 AND deleted=0")
atlas=$(ddev mysql -N -e "SELECT uid FROM pages WHERE slug='/extensions/forschungsdatenbank/forschungsatlas' AND sys_language_uid=0 AND deleted=0")
ddev typo3 sitepackage:content:translate --site=505 --pages="$atlas,$guide" --fail-on-missing
ddev typo3 cache:flush -g pages
ddev typo3 sitepackage:research --refresh-related
ddev typo3 mcp:tool ability_research_search --param q=Wasser --plain
npx playwright test Tests/E2E/research.spec.js
```

Für den Umzug einer bestehenden Installation genügt `ddev typo3 sitepackage:research --move`. Der Befehl erhält die Seiten-IDs, aktualisiert die Weiterleitungen und leert den Seitencache. Die Beiträge und der Solr-Index bleiben unverändert. In Production erfordern `--move` und `--seed` zusätzlich `--allow-production`. Der Seed legt bei Bedarf zuerst die Anleitung unter TYPO3-Tools und dann das Portal als Unterseite an. Bei bestehendem Portal ergänzt er leere Texte der bekannten Beispiele und die ursprüngliche Einführung. Der Film-Seed synchronisiert Video und Transkript aus dem Filmverzeichnis. Die Übersetzung aktualisiert danach die lokalisierten Seiten und Dateiverweise. Änderungen über TYPO3 stoßen den Indexaufbau an. Nach einem vollständigen Core-Reset oder einem direkten Datenbankimport baut `ddev typo3 sitepackage:research` den Portalindex wieder auf.

Der internationale Vergleich zeigt bis zu drei verschiedene Einrichtungen anhand der ersten Autorenzuordnung aktueller Veröffentlichungen zum Thema des ersten Treffers. Die Abfrage umfasst die vergangenen zwölf Monate und schließt zurückgezogene Arbeiten aus. Sie ist eine Stichprobe. Der Browser sendet nur die Themen-ID an TYPO3. Die Suche wartet nicht auf OpenAlex. Für höhere Kontingente kann serverseitig `OPENALEX_API_KEY` gesetzt werden.

Die Website aktualisiert den lokalen Stand bei Aufruf nach 15 Minuten. Bei Ausfall ist ein gekennzeichneter Rückgriff auf Daten bis zu 24 Stunden möglich. Die Lab-Richtlinie verbietet MCP-Abilities externe Netzwerkzugriffe. `ability_research_search` liest deshalb Solr und den gespeicherten Stand samt Abrufzeit. Bei fehlendem oder abgelaufenem Stand gibt es keine internationalen Treffer. Für eine von Seitenaufrufen unabhängige Aktualisierung kann der Befehl mit `--refresh-related` regelmäßig ausgeführt werden.

Die Playwright-Tests erwarten den initialen Datenbestand. Sie prüfen Tastaturbedienung, Paginierung, Datumsgrenzen, Ergebniszustände, Farbwechsel und Reflow mit axe-core. Für einen vollständigen Nachweis nach [WCAG 2.2 AA](https://www.w3.org/TR/WCAG22/) stehen insbesondere manuelle Prüfungen mit assistiven Technologien und eine redaktionelle Prüfung der Inhalte aus.
