# WomBrix betreiben

Symfony verarbeitet `GET /` und `GET /health`. Vite baut die Vue-Startseite und ihre statischen Assets für das Container-Image. Der Healthcheck antwortet mit HTTP 200 und `{"status":"ok","version":"<SemVer>"}`. Der Docker-Build übergibt dieselbe Anwendungsversion an PHP für den Healthcheck und über `VITE_WOMBRIX_VERSION` an Vite für den Tooltip am Logo. Die Anwendung importiert das Logo aus `frontend/src/assets/logo.png`, auf das auch die Repository-README verweist.

## Qualitätsprüfungen

Die Lockfiles legen die PHP- und JavaScript-Abhängigkeiten fest. Der Workflow **Quality** prüft PHP 8.2, Node.js 22 und das Image auf einem GitHub-gehosteten ARM64-Runner. Dieselben Kommandos stehen in [quality.yml](../../.github/workflows/quality.yml).

- PHPUnit und Xdebug erfassen die C1-Zweigabdeckung in `app/src/`. Der HTTP-Smoke-Test führt den Frontcontroller in `app/public/index.php` mit dem gebauten Frontend im Image aus.
- Vitest und V8 messen C1 in `frontend/src/`, einschließlich der Vue-Quelldateien und des Browser-Einstiegspunkts. Testdateien sind ausgeschlossen. Beide C1-Prüfungen vergleichen absolute Zweigzahlen.
- Infection mutiert `app/src/`. Stryker untersucht die JavaScript- und Vue-Quellen unter `frontend/src/`. Die Berichte zeigen auch überlebende oder ungetestete Mutanten. Enthält eine Quelle keine mutierbaren Anweisungen, gibt es dafür keinen MSI.
- Die ARM64-Prüfung validiert `deploy/compose.yaml`, startet das Image damit und ruft Healthcheck, Startseite und Browser-Asset ab. Dieselbe Datei wird beim Release veröffentlicht.

## GitHub und Releases

Schütze `main` unter **Settings → Rules → Rulesets** mit verpflichtendem PR und den GitHub-Actions-Pflichtchecks `Backend C1`, `Frontend C1` und `ARM64 Compose smoke`. Verwende für den regulären Ablauf ein aktives Ruleset ohne Bypass. Aktiviere **Allow auto-merge** unter **Settings → General → Pull Requests**. Verwende Squash-Merges mit konventionellen Titeln, etwa `fix:` oder `feat:`. Inkompatible Änderungen tragen `!` im Titel oder `BREAKING CHANGE:` im Commit-Text.

Eine auf `wombrix/core` installierte GitHub App erhält **Contents: Read and write** und **Pull requests: Read and write**. Hinterlege ihre App-ID als Repository-Variable `RELEASE_APP_ID` und den privaten Schlüssel als Actions-Secret `RELEASE_APP_PRIVATE_KEY`. Release Please benötigt einen App-Token, damit der automatisch erzeugte Release-PR reguläre PR-Checks auslöst und den vorgesehenen Auto-Merge aktiviert.

Der Release-PR pflegt SemVer-Version und Changelog. Der Release-Workflow baut aus dem Merge-Commit ein ARM64-Image, prüft es mit Compose und veröffentlicht das Image in GHCR. Erst nach Digest-Smoke-Test und Upload von `compose.yaml` und `deployment.json` veröffentlicht der Workflow das GitHub Release. Nach der Veröffentlichung entfernt der Workflow das Label `autorelease: pending` vom zugehörigen Release-PR, damit Release Please den nächsten Release-PR anlegen kann. Das Manifest enthält Version, Commit, Image-Referenz und Compose-Prüfsumme. Der Tag `v<SemVer>` verweist auf den getesteten Commit.

## Raspberry Pi 5 einrichten

Der Pi benötigt Docker Engine mit Compose v2, Python 3 und systemd. Der Pi-Admin führt die Einrichtung aus einer geprüften Fassung dieses Repositories aus. `wombrix-dev` bleibt ein normaler Benutzer. Prüfe vor dem Anlegen, ob Projektname, Zielverzeichnis und Port frei sind.

```bash
sudo docker ps -a --filter label=com.docker.compose.project=wombrix
sudo ls -ld /usr/docker/images/wombrix
sudo ss -ltn 'sport = :8082'
```

Der Updater liest öffentliche Release-Assets. Stelle das GHCR-Paket nach dem ersten Push unter **Package settings → Change visibility** öffentlich, oder hinterlege beim Pi-Admin mit `docker login ghcr.io` Zugangsdaten mit `read:packages`. Repository- oder Paket-Token gehören in die Zugangsdatenverwaltung des Betreibers.

```bash
sudo install -d -o root -g root -m 0755 /usr/docker/images/wombrix
sudo install -d -o root -g root -m 0755 /usr/docker/images/wombrix/data /usr/local/lib/wombrix
sudo sh -c 'umask 077; set -C; printf "%s\n" "WOMBRIX_PORT=8082" "WOMBRIX_DATA_DIR=./data" > /usr/docker/images/wombrix/.env'
sudo install -o root -g root -m 0755 deploy/update.py /usr/local/lib/wombrix/update.py
sudo install -o root -g root -m 0644 deploy/wombrix-update.{service,timer} /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now wombrix-update.timer
```

`WOMBRIX_PORT` ist der HTTP-Port auf dem Pi und hat den Standardwert `8082`. `WOMBRIX_DATA_DIR` bestimmt den Bind-Mount für dauerhafte Daten. Der Standard `./data` bezieht sich auf `/usr/docker/images/wombrix/`. Die Erstinstallation legt `.env` nur an, wenn sie fehlt. Der Updater erhält diese Datei und den Datenpfad bei weiteren Releases. Passe vorhandene Werte mit `sudoedit /usr/docker/images/wombrix/.env` an.

## Status und Wiederherstellung

```bash
systemctl list-timers wombrix-update.timer
sudo journalctl -u wombrix-update.service --no-pager -n 50
curl -fsS http://127.0.0.1:8082/health
sudo cat /usr/docker/images/wombrix/.deployment/installed.json
```

Der Timer läuft alle fünf Minuten. Der Dienst validiert und lädt jedes neue Release vor dem Wechsel. Die Compose-Aufrufe setzen Projektname und Projektverzeichnis ausdrücklich. Nach dem Wechsel prüft der Dienst Healthcheck und Digest und schreibt dann den bestätigten Stand in `.deployment/installed.json`. Scheitert ein Update, verwendet der Dienst die hinterlegte Compose-Datei mit dem vorherigen Digest, prüft die wiederhergestellte Version und meldet das gescheiterte Update im Journal. Beim nächsten Lauf wird auch ein unterbrochener Wechsel behandelt.

Bei wiederholtem Fehler kannst du den Timer mit `sudo systemctl stop wombrix-update.timer` anhalten, die Meldungen und die lokale Konfiguration prüfen und mit `sudo systemctl start wombrix-update.service` erneut prüfen. Aktiviere danach den Timer wieder mit `sudo systemctl start wombrix-update.timer`. Sichere das Datenverzeichnis und die lokale Konfiguration vor Änderungen durch den Betreiber.

## Desktop-Zugriff einrichten

Der Desktop erwartet HTTPS. Hinter einem TLS-Reverse-Proxy setze in der beim Update erhaltenen lokalen .env-Datei für Compose den Wert für WOMBRIX_TRUSTED_PROXY auf die konkrete Quell-IP des Proxys aus Sicht des Containers. Der Proxy muss X-Forwarded-Proto selbst setzen und eingehende Client-Werte überschreiben. Beschränke den direkten Zugriff auf den Backend-Port auf den Proxy und die vorgesehenen Betriebschecks.

Das Betreiberkonto heißt `operator` und verwendet den vorhandenen Passwort-Hash aus `password.hash` im gemounteten Datenverzeichnis. Für eine Neuinstallation erzeuge den Hash mit PHP `password_hash` und `PASSWORD_DEFAULT`. Ein gültiger Betreiber-Hash ist Voraussetzung für den Desktop-Zugriff. Die Sitzungen laufen über sichere, HTTP-only Cookies und werden beim Containerwechsel neu aufgebaut. GET /health bleibt ohne Anmeldung für den Updater verfügbar.

### Weitere lokale Konten verwalten

1. Erzeuge für jedes Konto einen eigenen Passwort-Hash mit PHP `password_hash` und `PASSWORD_DEFAULT`.
2. Hinterlege die Namen und zugehörigen Passwort-Hashes als JSON-Objekt in `accounts.json` im Datenverzeichnis. Der Aufbau ist beispielsweise `{"ella":"<Passwort-Hash von Ella>"}`. Benutzernamen beginnen mit einem ASCII-Kleinbuchstaben, haben höchstens 32 Zeichen und dürfen danach auch Ziffern, Bindestriche und Unterstriche enthalten. Der Name `operator` ist reserviert. Ungültige Einträge werden übersprungen.
3. Lege für jedes zusätzliche Konto den Ordner `accounts/<benutzername>` im Datenverzeichnis an. Der Apache-Benutzer des Containers benötigt Zugriff auf den übergeordneten Ordner und exklusive Lese- und Schreibrechte im jeweiligen Kontoordner. Gib ihm Leserechte für `password.hash` und `accounts.json`. Beschränke den Zugriff anderer Systembenutzer auf die Dateien und Ordner.

Die Konfiguration wird pro Request gelesen. Entfernst du einen Eintrag, verliert das Konto den Zugriff auf den Desktop und seine Daten. Sichere oder entferne den zugehörigen Ordner vor einer Wiederverwendung desselben Namens. Eine Änderung am Passwort-Hash macht vorhandene Sitzungen dieses Kontos ungültig. Die Sitzungskennung wird bei der Anmeldung erneuert. Sitzungen aus älteren Versionen müssen sich erneut anmelden. Das Betriebsmodell ist in [ADR-0006](../architecture/adr-0006-lokale-benutzerkonten.md) festgehalten.

## Workspace-Daten

Der Workspace des Betreiberkontos liegt weiterhin in `workspace/state.json`. Lege bei einer Neuinstallation den Ordner `workspace` im gemounteten Datenverzeichnis an und erlaube dem Apache-Benutzer des Containers, ihn exklusiv zu lesen und zu beschreiben. Weitere Konten verwenden jeweils die Datei `accounts/<benutzername>/state.json` und starten mit einem leeren Inhaltstab. Sichere beide Verzeichnisse zusammen mit dem Datenverzeichnis.

GET /api/workspace liest den Workspace des angemeldeten Kontos. PUT /api/workspace erwartet die geladene Revision und den CSRF-Header. Der Server bestimmt den Eigentümer über die Sitzung. GET und PUT verwenden das JSON-Dokument `{"revision":0,"tabs":[{"id":"workspace","title":"Workspace","brix":[]}]}`. Die Listen geben die Reihenfolge der Tabs und ihrer Brix vor. Tab-IDs sind pro Workspace eindeutig, ebenso Brix-IDs über alle Tabs hinweg. Jeder Tab hat einen Namen. Der Server prüft die Dokumentstruktur, Brix-Typen und deren Konfiguration. Er ersetzt `state.json` unter exklusiver Schreibsperre. Eine veraltete Revision ergibt HTTP 409. Ein Dokument ohne Tab oder ein Tab-Wechsel mit verlorenen Brix beim Löschen ergibt HTTP 422.

Beim Lesen eines älteren Dokuments mit `revision` und einer flachen `brix`-Liste übernimmt der Server alle Einträge in den ersten Tab `Workspace`. Revision, Reihenfolge, Konfiguration und Maße bleiben bis zur nächsten Änderung erhalten. Der nächste erfolgreiche Schreibvorgang speichert das Dokument mit `tabs`. PUT akzeptiert das Tab-Dokument.

Das optionale Objekt `settings` gehört zum Workspace-Dokument. `settings.title` enthält den benutzerdefinierten Titel als nicht leere Zeichenkette. Ohne Titel zeigt die Oberfläche **WomBrix**. Schreibvorgänge ohne das Feld `settings` übernehmen die bereits gespeicherten Einstellungen unter derselben Revisionsprüfung und Schreibsperre. Der System-Tab **Einstellungen** ist Teil der Tab-Navigation im Bearbeitungsmodus. Die Auswahl des System-Tabs gilt für die aktuelle Ansicht im Browser.

Die Vue-Komponente `Workspace` startet bei jedem Aufruf im Ansichtsmodus und verwaltet den Modus, den aktiven Editor, den Brix-Katalog und die Layoutaktionen. `WorkspaceTabs` rendert die Tabs und ihre Verwaltungsaktionen. Beim Öffnen wählt der Browser den ersten Tab. Dieselbe Komponenteninstanz rendert die Brix-Inhalte in beiden Modi. Jede Brix rendert ihr Formular bei Bedarf und verwaltet einen lokalen Entwurf. Nach einer erfolgreichen Formularspeicherung schließt der Editor, bei HTTP 422 bleibt der Entwurf erhalten. Beim Verlassen eines geänderten Entwurfs fragt der Workspace nach Bestätigung. Die gemeinsamen Icon-Aktionen haben zugängliche Namen und verwenden beim Logout dieselben Fokus- und Touch-Ziel-Stile. Die Auswahl des aktiven Tabs, der Modus und Entwürfe gelten für die geöffnete Workspace-Ansicht im Browser. Die serverseitige Sitzungs-, CSRF- und Revisionsprüfung gilt weiterhin für alle Schreiboperationen.

CSS positioniert die maximierte Brix über dem Raster und blendet beim Einklappen den Inhalt aus. Die Brix-Komponente samt iframe bleibt dabei eingehängt. `collapsedByDefault` ist ein optionaler boolescher Startwert und fehlt bei älteren Brix. Manuelles Klappen überschreibt den Startwert für die offene Ansicht im Browser. Eingeklappte Brix belegen eine Rasterzeile ohne die Mindesthöhe für geöffnete Inhalte. Die impliziten CSS-Zeilen passen sich dem Platzbedarf der Brix an.

Der optionale Wert `settings.theme` enthält die Hex-Farben `background`, `tileBackground` und `tileText`. Der Server prüft erlaubte Farbfelder und das Format `#RRGGBB`. Der Browser ergänzt fehlende Werte aus der mitgelieferten Palette und reicht die Standardfarben über CSS-Eigenschaften an die Brix weiter. Das Zurücksetzen speichert eine leere Palette für den angemeldeten Workspace.

Der optionale Wert `settings.backgroundImage` speichert ein PNG-, JPEG- oder WebP-Bild bis 2 MiB als geprüfte Base64-Daten-URL. Die Servervalidierung prüft Kodierung, Größe und den erkannten Bildtyp. Die Revision bindet Bild und Einstellungen an denselben atomaren Schreibvorgang im Datenverzeichnis des angemeldeten Kontos. `null` entfernt das Bild. Externe Bild-URLs werden abgewiesen.

Das optionale Objekt `brix.appearance` speichert `background`, `text` und `image` im revisionsgeschützten Workspace. Ein fehlender oder auf `null` gesetzter Farbwert erbt die Workspace-Palette. Das Hintergrundbild wird nur bei gesetztem `image` gerendert. Die Validierung teilt sich die Farb- und Bildprüfungen mit den Workspace-Einstellungen. Styles werden an der Brix gesetzt und greifen nur bis zur Grenze eines eingebetteten Dokuments.

Das Workspace-Raster speichert `columns` des Tabs sowie `width` und `rowSpan` der Brix als positive, in JavaScript exakt darstellbare ganze Zahlen. Bei fehlenden Feldern gelten zwei Tab-Spalten sowie je eine Einheit Brix-Breite und Zeilenspanne. `height` bleibt die bisherige Inhaltshöhe mit den Werten 1 (kompakt) und 2 (hoch). Das Raster platziert die Brix der Reihenfolge nach über die Spalten und Zeilen. PUT lehnt ungültige Werte mit HTTP 422 ab.

Die Rasterbreite berücksichtigt alle konfigurierten Spalten. Angelegt werden nur CSS-Grid-Spuren, die vorhandene Brix belegen können. Bei weniger Platz scrollt der Tab horizontal. Ist eine Brix nach einem Tabwechsel oder einer Änderung der Spaltenzahl breiter als der Tab, begrenzt die Oberfläche sowohl die sichtbare Spaltenbelegung als auch den angezeigten Feldwert. Erst das explizite Speichern der Breite überschreibt den Wunschwert. Tab-Spalten und Brix-Breite teilen dieselbe numerische Formular-Komponente.

Pro Brix rendert `BrixPanel` eine Steuerleiste. Die Brix-Komponenten rendern ihre Felder und die gemeinsamen Brix-Einstellungen im Editorbereich oberhalb des weiterhin angezeigten Inhalts. Brix-Gestaltung und Formularfarben bleiben dadurch unabhängig. `IconButton` nutzt den zugänglichen Aktionsnamen auch für den Tooltip bei Hover und sichtbarem Tastaturfokus.

Der Markdown-Typ speichert `title` und `content` als Titel und Markdown-Quelltext im Workspace. Die Vue-Komponente rendert den gespeicherten Inhalt mit markdown-it bei deaktiviertem HTML- und Bild-Rendering. Die Bibliothek filtert unsichere Linkprotokolle. Der visuelle Editor verwendet ProseMirror mit denselben Markdown-Tokens, wobei er Linkziele auch bei der Eingabe und beim Einfügen aus der Zwischenablage prüft.

Der Quelltext bleibt der lokale Entwurf. Der Wechsel zur visuellen Bearbeitung setzt voraus, dass die Rückkonvertierung denselben Quelltext ergibt. Ein abschließender Zeilenumbruch ist optional und bleibt beim bloßen Wechsel erhalten. Syntax außerhalb dieses Bereichs bleibt im Quelltextmodus verfügbar. Änderungen am visuellen Dokument werden als Markdown in den Entwurf geschrieben.

Die Markdown-Modi teilen sich den Schreibbereich mit eigener Scrollfläche sowie die Titel- und Speicherzeile. Die Formatleiste behält beim Moduswechsel ihre Maße. In der Quelltextansicht bleibt sie unsichtbar und aus der Tastatur- und Assistenznavigation entfernt. Ein Moduswechsel löst keinen PUT aus. Die optionale CSS-Variable `--markdown-writing-height` bestimmt die Höhe für beide Modi.

Die visuelle Formatleiste verwendet `IconButton` mit lokal begrenzten Abmessungen. ProseMirror meldet Formatänderungen und Auswahlwechsel an die Leiste. Die Linkmaske liegt über der Schreibfläche. Beim Wechsel in die Linkadresse behält ProseMirror die Auswahl, die beim Übernehmen als Linktext verwendet wird.

### Sprachkataloge

Deutsch und Englisch stehen als Übersetzungskataloge in `app/src/UiLanguage.php` und `frontend/src/messages.{de,en}.json`. Weitere Frontend-Sprachen werden in `frontend/src/i18n.js` registriert. Die Emoji-Auswahl verwendet die lokal gebündelten Sprachdaten von EmojiBase. Der jeweilige Katalog enthält feste Schlüssel für WomBrix-Texte. Das Frontend setzt Platzhalter ein und verwendet die Pluralregeln der jeweiligen Sprache. Das Dokument führt `lang` und `dir`; Formulare und Bedienelemente verwenden logische CSS-Richtungen als Grundlage für eine spätere RTL-Sprache.

Die Sprachauswahl liegt als `settings.locale` im persönlichen Workspace des angemeldeten Kontos. Ohne Auswahl gilt `de`. Der Transfer lässt die Sprache des Zielkontos bestehen. Inhalte sowie YAML- und API-Schlüssel behalten ihre Form. Das öffentliche Anmeldeformular hat eine eigene Sprachauswahl ohne Kontozuordnung. Die Qualitätsprüfung vergleicht die Sprachschlüssel.

Brix mit Zeilenspanne größer eins können intern scrollen. Ihre Inhaltslänge fließt dabei nicht in die Höhe der belegten Rasterzeilen ein. Auf diese Weise richtet sich die nächste Zeile nach den Brix mit einfacher Zeilenspanne. Maximierte Brix verwenden weiterhin den gesamten verfügbaren Bereich.

### Workspace-Transferformat

`GET /api/workspace/export` liefert ein ZIP mit `workspace.yaml` in der Wurzel. Die YAML-Datei enthält `version: 1`, die optionalen `settings` und die geordnete Liste `tabs` mit ihren geordneten `brix`. Brix-Konfiguration und Rasterfelder verwenden dieselben Schlüssel wie das Workspace-Dokument. `settings.backgroundImage` und `brix.appearance.image` referenzieren mitgelieferte Dateien relativ, etwa `assets/<sha256>.png`. Identische Bilder werden einmal abgelegt.

```yaml
version: 1
settings:
  title: Mein Workspace
tabs:
  - id: arbeit
    title: Arbeit
    columns: 3
    brix:
      - id: notiz
        type: markdown
        width: 1
        rowSpan: 2
        collapsedByDefault: true
        config:
          title: Notiz
          content: Ein Beispiel
```

`POST /api/workspace/import` erwartet `multipart/form-data` mit `archive` und der aktuellen `revision` sowie den CSRF-Header. Der Server validiert das gesamte ZIP, YAML, Brix-Struktur und Bildverweise vor der atomaren Übernahme unter Revisionsprüfung. Das ZIP enthält keine Anmeldedaten, Revision oder persönlichen iFrame-Freigaben. Der Import erzeugt neue Brix-IDs und leert die persönlichen Freigaben, damit auch frühere einmalige Freigaben keine neuen Inhalte autorisieren. Anordnung und Tab-IDs werden aus der Datei übernommen. Die Zielinstanz prüft Einbettungen beim Anzeigen anhand ihrer eigenen Richtlinie.

Ein ZIP darf höchstens 20 MiB und 512 Einträge enthalten. YAML und einzelne Bilder dürfen jeweils höchstens 2 MiB groß sein. Die entpackten Assets dürfen zusammen höchstens 24 MiB belegen. Dasselbe Limit gilt für alle Bildverweise im Workspace, wobei jeder Verweis mitzählt. Der Container konfiguriert PHP mit 20 MiB Upload-Limit und ausreichend Platz für die Multipart-Hülle. Der Archivtransfer dekodiert Bilder mit GD. Pro Bild sind höchstens 12 Millionen Pixel und 8192 Pixel pro Seite zulässig. Ein ungültiges oder unvollständiges Paket wird als Ganzes abgewiesen.

### Browserseitige Anwendungseinbettung betreiben

Neue Installationen erlauben Self-Service. Die Werte werden aus der lokalen Compose-`.env` an den Container übergeben. Änderungen der Betreiberkonfiguration erfordern eine Neuerstellung des Containers. Nutzerfreigaben wirken beim Speichern im Workspace.

| Konfiguration | Wirkung |
| --- | --- |
| `WOMBRIX_IFRAME_MODE` und `WOMBRIX_EMBEDDED_URLS` fehlen | Self-Service für gültige HTTPS-Ziele |
| `WOMBRIX_IFRAME_MODE=self-service` | Self-Service, auch beim bewussten Wechsel von einer alten Beschränkung |
| `WOMBRIX_IFRAME_MODE=managed` | Nur Ursprünge aus `WOMBRIX_IFRAME_ORIGINS`, zum Beispiel `https://apps.example.org,https://pimcore.example.org:8443`. Die Liste enthält Ursprünge ohne Zielpfad. Fehlt sie oder ist sie leer, sind alle externen Ziele gesperrt. |
| Modus fehlt und `WOMBRIX_EMBEDDED_URLS` ist gesetzt | Beim Upgrade gilt die bisherige Liste vollständiger HTTPS-Adressen weiter. Eine ausdrücklich leere Liste sperrt alle Ziele. |

Ein leerer Moduswert entspricht einem fehlenden Wert. Unbekannte Moduswerte sperren externe Ziele. Der HTTPS-Standardport 443 gehört zum selben Ursprung wie die Adresse ohne Portangabe. Ein anderer Port ist ein eigener Ursprung. Beim Wechsel von einer alten URL-Liste in den verwalteten Modus prüfe, ob du künftig alle Pfade eines freigegebenen Ursprungs zulassen willst.

Der Server ordnet Workspace und Freigaben aus der authentifizierten Kontositzung zu. Die Workspace-API und die Frame-Endpunkte liefern personalisierte Antworten mit `Cache-Control: no-store`. Ein beabsichtigtes einmaliges Laden benötigt eine aktuelle Freigabeaktion für die konkrete Brix. Die Desktop-CSP erlaubt nur Frames vom eigenen WomBrix-Ursprung. Der Frame-Endpunkt akzeptiert nur gleichursprüngliche iframe-Navigationen, die der Browser mit Fetch Metadata kennzeichnet. Dessen Antwort beschränkt den verschachtelten, unverändert sandboxierten iframe auf den geprüften Zielursprung. Der Server ruft die Zieladresse nicht ab. Der Zielserver und das Netz des Browsers bestimmen weiterhin, ob die Einbettung tatsächlich funktioniert. Wenn die letzte Brix eines Ursprungs entfällt, entfernt der Core auch die zugehörige dauerhafte Freigabe. Verwende für IPv6-Ziele einen DNS-Namen. Chromium kann einen IPv6-Literalhost als einzelnen CSP-Quellausdruck ablehnen.

API-Tabellen verwenden eine operatorverwaltete Datei api-sources.json im Datenverzeichnis. Ein Eintrag sieht etwa so aus: `{"orders":{"url":"https://api.example.org/orders","ip":"192.168.2.100"}}`. Verwende einen bekannten TLS-Hostnamen und seine ausdrücklich freigegebene IPv4-Adresse. Die Anwendung bindet die Verbindung an diese IP, prüft das TLS-Zertifikat und folgt keinen Weiterleitungen. Der interne Endpunkt GET /api/table lädt ausschließlich per registrierter Quell-ID. Er erwartet ein JSON-Array von Objekten mit skalaren Feldern. Das Zeitlimit beträgt drei Sekunden, die maximale Antwortgröße 256 KiB. Der Tabellenvertrag erlaubt bis zu 100 Zeilen und insgesamt höchstens 20 unterschiedliche Spalten. Der erste Anwendungsfall verwendet lesende Quellen ohne Zugangsdaten.

## Link-Sammlungen

Die Emoji-Auswahl verwendet die im Build enthaltenen deutschen Unicode-Emoji-17-Daten aus `emojibase-data`. Die Anwendung lädt die Daten beim Öffnen der Auswahl von WomBrix. Es gibt keine Abhängigkeit von einem externen Bilderdienst. Die Suche verwendet deutsche Namen und Stichwörter. Hauttöne und kombinierte Varianten bleiben als vollständige Unicode-Sequenzen erhalten. Die Lizenzhinweise liegen unter `frontend/emoji-data-NOTICE.txt`.

Der Link-Sammlungstyp speichert das Symbol eines Links im bestehenden Feld `links[].icon`. Die eingebauten Kennungen mit dem Präfix `icon:` für Link, Ordner, Stern, Buch, Kalender, Brief, Haus und Globus rendert die Vue-Komponente als mitgelieferte SVG-Pfade. Andere Zeichenfolgen, einschließlich gespeicherter Symbole und Emojis, werden als Text ausgegeben. Ein leerer Wert blendet das Symbol aus. Das Symbolfeld ist in der Workspace-Schnittstelle auf 64 UTF-8-Bytes begrenzt.

## Bearbeitungsoberflächen

Der System-Tab rendert drei feste `SettingsCard`-Abschnitte außerhalb der gespeicherten Brix-Liste. Ab 664 px Inhaltsbreite stehen zwei, ab 1060 px drei Bereiche nebeneinander. Die isolierte Designvorschau blendet den Transfer weiter aus.

`Workspace` speichert Titel und Sprache gemeinsam. `WorkspaceColors` hält den Entwurf für Design, Farbabweichungen und Bild. Beide übergeben nur geänderte Felder an `saveSettings`, das sie mit den gespeicherten Einstellungen zusammenführt. Eine erfolgreiche Speicherung lässt den jeweils anderen Entwurf bestehen. `SettingsActions` zeigt den Zustand an. `usePendingEdit` registriert offene Tabnamen und Rasterwerte bis zum Zurücksetzen oder Aushängen. Brix-Farben und Bilder behalten ihre direkten Schreibvorgänge.

`FileUpload` reicht die erste Datei aus Auswahl oder Drop weiter. `WorkspaceImage` prüft Typ, Größe und Dekodierung. `WorkspaceTransfer` zeigt den gespeicherten Zielnamen in einem modalen HTML-Dialog mit initialem Fokus auf Abbrechen. Nur die Bestätigung löst den bestehenden [Import](#workspace-transferformat) aus.

Für im Core gerenderte Erweiterungen verwende den Container `.brix-editor`, beschriftete Eingaben, `.title-field` und `.control-row`. `IconButton` erwartet einen Icon-Namen und eine übersetzte Beschriftung. Die CSS-Regeln in `frontend/src/editing.css` verwenden `--panel`, `--ink`, `--line`, `--accent`, `--danger`, `--radius`, `--field-size`, `--space` und `--inset`. Die Stile gelten im Core-Dokument. Externe iFrames gestalten ihren Inhalt selbst. Komponenten bleiben gemäß ADR-0001 im Core.

[Visueller Vergleich der Bearbeitungsoberflächen](../images/editing/README.md)

## Persönliches Workspace-Design

`settings.design` speichert die stabile Design-ID im revisionsgeschützten Workspace-Dokument des angemeldeten Kontos. Die vorhandene API akzeptiert Zeichenketten. Das Frontend löst unbekannte oder fehlende IDs zu `wombrix` auf. Ältere Clients dürfen das Feld beim Schreiben weglassen. ZIP-Export und -Import behandeln das Design wie die persönliche Sprache. Beim Import bleibt die Wahl des Zielkontos erhalten.

Die Designregistrierung in `frontend/src/workspaceDesigns.js` liefert die Optionen, Übersetzungsschlüssel und Grundfarben. `workspace-design.css` definiert die CSS-Variablen für Oberflächen, Tabs, Fokus, Abstände und Rahmen. Explizite Workspace-Farben überschreiben die Grundfarben, explizite Brix-Farben überschreiben die Workspace-Vorgaben für die jeweilige Brix. Hintergrundbilder werden am jeweiligen Element gesetzt. Workspace und Auswahlvorschauen verwenden `BrixPanel.vue` und die SVG-Symbole aus `UiIcon.vue`.

Ergänze für ein weiteres Design einen Registry-Eintrag mit einer stabilen ID, den Namen in beiden Nachrichtenkatalogen und die visuellen Variablen unter `[data-design="…"]`. Die Auswahl rendert den Eintrag und seine Brix-Vorschau automatisch. Prüfe anschließend Farben, Tastaturfokus und aktive Tabs in beiden Workspace-Modi.

Vite bündelt das offizielle `@tabler/core` über `frontend/src/tabler.css`. Verwende für neue Komponenten die dokumentierte Struktur und die Tabler-Klassen, etwa `btn btn-primary` für eine Aktion oder `form-select` für eine Auswahl. Binde den Zustand und Tastaturinteraktionen über Vue wie in `WorkspaceTabs.vue` und `WorkspaceDesignPicker.vue`. Die CSS-Schicht `tabler` gibt den WomBrix-Stilen und ihren Variablen Vorrang. [Tabler UI](https://docs.tabler.io/ui/)

## Workspace-Designvorschau

Starte im Repository unter `frontend/` den separaten Vite-Einstieg:

```bash
npm ci
npm exec vite -- --host 127.0.0.1 --port 4173 --strictPort
```

- [Variante A](http://127.0.0.1:4173/preview/?variant=a)
- [Variante B](http://127.0.0.1:4173/preview/?variant=b)

Läuft Vite auf dem Pi, öffne auf deinem Rechner einen SSH-Tunnel mit
`ssh -N -L 4173:127.0.0.1:4173 pi5` und verwende dieselben URLs.

Die Vorschau verwendet die Workspace-, Tab-, Brix- und Einstellungs-Komponenten
des Frontends und lädt dieselben Design- und Tabler-Stile. Die Beispieldaten
liegen im Arbeitsspeicher der Seite. Das Abmelden beendet die Vorschau und
weder Kontositzungen noch persönliche Workspace-Daten sind beteiligt. ZIP-Transfer,
API-Tabellen und das Laden echter Einbettungen sind in der Vorschau deaktiviert.
Die Vorschau vergibt ihre temporären IDs innerhalb der Sitzung, damit sich Tabs
und Brix auch über einen HTTP-Aufruf im LAN anlegen lassen. Der reguläre
Workspace verwendet weiterhin Browser-UUIDs.

Die Referenzbilder für [Desktop und Smartphone](../images/workspace-design)
zeigen die Startansicht beider Varianten in Chromium.
