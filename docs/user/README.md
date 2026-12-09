# WomBrix benutzen

Öffne die vom Betreiber angegebene HTTPS-Adresse. Der Workspace-Titel steht links im Kopf und das feste WomBrix-Logo rechts. Unter dem Kopf steht die laufende Version. Vergleiche die Nummer mit dem GitHub Release, etwa `WomBrix 1.1.0` mit dem Tag `v1.1.0`. Unter `/health` kannst du dieselbe Version und die Erreichbarkeit als JSON prüfen.

## Geschützter Desktop

Gib auf der Anmeldeseite den Benutzernamen und das Passwort ein, die du vom Betreiber erhalten hast. Nutzt du das bisherige Betreiberpasswort, verwende den vorbelegten Benutzernamen `operator`. Der bestehende Workspace ist weiterhin über dieses Konto verfügbar. Mit dem Logout-Symbol **Abmelden** beendest du die Sitzung.

## Workspace ansehen und bearbeiten

Nach der Anmeldung öffnet sich dein eigener Workspace in der Ansicht mit dem ersten Inhaltstab. Ein neu eingerichtetes Konto startet mit einem leeren Inhaltstab. Wähle einen Tab unter **Workspace**, um seine Brix anzuzeigen. Bei fokussierter Tab-Leiste wechselst du mit Pfeil links und rechts zwischen den Tabs. Pos1 und Ende wählen den ersten beziehungsweise letzten Tab. Deine bereits gespeicherten Brix erscheinen nach dem Update mit ihrem bisherigen Layout im Tab **Workspace**.

Mit dem Stift **Workspace bearbeiten** wechselst du zur Bearbeitung. Du kannst Tabs hinzufügen, umbenennen und nach links oder rechts schieben. Ein neuer Tab öffnet sich beim Speichern. Über das Plus **Brix hinzufügen** findest du die Typen, die du im gerade geöffneten Tab anlegen kannst. An jeder Brix öffnet der Stift **Brix bearbeiten** das zugehörige Formular. Breite und Höhe stellst du unter **Kacheleinstellungen** an der Brix ein. Mit **Brix nach oben verschieben** und **Brix nach unten verschieben** änderst du die Reihenfolge. Bei mehreren Tabs kannst du an der Brix unter **Tab wechseln** einen Zieltab wählen. Die Brix wird am Ende des Zieltabs eingefügt und behält ihre gespeicherte Größe und Konfiguration. **Brix entfernen** entfernt die Instanz aus dem Workspace.

Mit **Tab entfernen** entfernst du den geöffneten Tab. Enthält er Brix, wähle zuerst einen Zieltab und bestätige mit **Brix verschieben und Tab entfernen**. Die Brix werden in ihrer bisherigen Reihenfolge an den Zieltab angehängt. Der Workspace behält mindestens einen Inhaltstab.

Hinzufügen und Layoutänderungen werden unmittelbar gespeichert. Im Formular speicherst du Änderungen mit der dortigen Speichern-Schaltfläche. Nach erfolgreichem Speichern kannst du im Bearbeitungsmodus weiterarbeiten. Bei ungültigen Eingaben bleiben das Formular und deine Änderungen geöffnet.

Mit dem Haken **Fertig** kehrst du zur Ansicht zurück. Falls du ein Formular geändert hast, fragt WomBrix vor dem Verlassen oder dem Wechsel zu einem anderen Formular oder Tab, ob du die ungespeicherten Eingaben verwerfen willst.

## Kachelansicht ändern

Die Symbole oben an einer Brix maximieren oder klappen die Kachel ein. Maximiert füllt sie das App-Fenster. Mit dem Wiederherstellen-Symbol oder **Escape** (bei Fokus in WomBrix) kehrst du zur Rasteransicht zurück. Im eingeklappten Zustand bleiben Titel und Ansichtsaktionen erreichbar. Wenn alle Kacheln einer Zeile eingeklappt sind, rückt die nächste Zeile bis auf den normalen Kachelabstand nach. Unter **Kacheleinstellungen** kannst du **Standardmäßig eingeklappt** aktivieren. Klappe eine Kachel bei Bedarf auf, um die Einstellung zu erreichen. Manuelles Klappen wirkt nur in der geöffneten Ansicht.

Im Bearbeitungsmodus änderst du mit **Spalten** und **Spalten speichern** die Spaltenzahl des aktuellen Tabs. Ältere Tabs ohne Einstellung und neu angelegte Tabs beginnen mit zwei Spalten. Bei wenig Platz kannst du im Tab horizontal scrollen. Unter **Kacheleinstellungen** legst du mit **Breite in Spalten** und dem Speichern-Symbol fest, wie viele Spalten die Kachel belegt. Mit **Höhe in Rasterzeilen** und **Rasterhöhe speichern** legst du fest, wie viele Zeilen die aufgeklappte Kachel belegt. Die separate **Inhaltshöhe** bestimmt ihre Mindesthöhe in der aufgeklappten Ansicht. Kacheln ohne bisher eingestellte Zeilenspanne belegen eine Zeile. Die Zahlenfelder lassen sich direkt oder mit den Pfeilen bedienen. Verkleinerst du den Tab oder verschiebst die Kachel in einen schmaleren Tab, zeigen Zahlenfeld und Raster die dort mögliche Breite. Die gespeicherte Wunschbreite bleibt erhalten, bis du eine neue Breite speicherst.

## Workspace exportieren und importieren

Öffne im Bearbeitungsmodus das Zahnrad **Workspace-Einstellungen**. Unter **Workspace-Transfer** lädt **Workspace als ZIP exportieren** deinen Workspace mitsamt Kacheln, Tabs, Gestaltung und Bildern herunter. Für den Import wählst du eine ZIP-Datei und anschließend **Workspace ersetzen**. WomBrix nennt deinen aktuellen Workspace und fragt nach Bestätigung. Der Import ersetzt dessen gesamten Inhalt. Bei einer fehlerhaften Datei bleiben deine bisherigen Inhalte und Bilder verfügbar.

Für ein eigenes Paket entpackst du beide ZIP-Dateien lokal und öffnest `workspace.yaml` in einem Texteditor. Übernimm die gewünschten Tabs aus der Liste `tabs` in der gewünschten Reihenfolge. Wenn du Kacheln in einem Tab zusammenführst, sortiere die Liste `brix` entsprechend. Vergib bei doppelten Tab- oder Brix-IDs eindeutige IDs. Entscheide, welche `settings` für den ganzen Workspace gelten sollen. Kopiere alle referenzierten Bilddateien in den gemeinsamen Ordner `assets/`. Packe `workspace.yaml` und `assets/` direkt in die ZIP-Wurzel. Unter Linux kannst du aus dem Paketordner `zip -X ../workspace.zip workspace.yaml assets/*` ausführen. Für einen Workspace ohne Bilder lässt du `assets/*` weg.

Persönliche iFrame-Freigaben werden beim Import neu entschieden. Importierte Einbettungen zeigen ihren Zielursprung und die Freigabeoptionen, sofern die Zielinstanz den Ursprung erlaubt. API-Tabellen benötigen auf der Zielinstanz die entsprechende Quell-ID.

## Workspace-Titel ändern

Öffne **Workspace bearbeiten** und wähle das Zahnrad **Workspace-Einstellungen** am Ende der Tab-Leiste. Gib unter **Workspace-Titel** den gewünschten Namen ein und wähle **Titel speichern**. Der Name erscheint als Überschrift und bleibt beim nächsten Öffnen deines Workspace erhalten. Der Standardtitel lautet **WomBrix**. Mit **Fertig** verlässt du die Einstellungen und kehrst zu deinem zuletzt geöffneten Inhaltstab zurück.

## Workspace-Farben

Unter **Einstellungen** stellst du den Workspace-Hintergrund sowie Standardwerte für Kachelhintergrund und Kacheltext ein. Die Vorschau zeigt die gewählten Farben. Wähle **Farben speichern**, um die Änderung zu übernehmen. **Standardfarben wiederherstellen** setzt die Farbwahl zurück. Kacheln ohne individuelle Farbe übernehmen die Standardfarben.

## Workspace-Hintergrundbild

Im Bearbeitungsmodus unter **Einstellungen** kannst du ein PNG-, JPEG- oder WebP-Bild bis 2 MiB auswählen. Die Auswahl ersetzt ein vorhandenes Bild. Mit **Bild entfernen** erscheint wieder die gespeicherte Hintergrundfarbe.

## Einzelne Kachel gestalten

Öffne im Bearbeitungsmodus **Kacheleinstellungen** an der gewünschten Brix. Die weiße Steuerleiste bündelt die verfügbaren Kachelaktionen. Das weiße Formular bleibt auch bei dunklem oder bebildertem Kachelinhalt lesbar. Wähle Farben oder ein Hintergrundbild. Die Änderung gilt nur für diese Kachel. Mit **Kachelhintergrund erben** und **Kacheltext erben** gelten wieder die Standardfarben. **Bild entfernen** zeigt wieder den Kachelhintergrund. Die Gestaltung betrifft den Rahmen und Inhalt von WomBrix. Eine eingebettete Anwendung gestaltet ihre Oberfläche selbst.

## Link-Sammlungen

Wähle unter **Brix hinzufügen** die Aktion **Link-Sammlung hinzufügen**. Mit **Brix bearbeiten** öffnest du die Einstellungen für den Namen der Sammlung, Linktitel und HTTP- oder HTTPS-Adressen. Mit dem Plus fügst du einen Link hinzu. Über den Papierkorb am Link löschst du ihn aus dem Entwurf. Über **Symbol wählen** oder **Ändern** öffnest du die Emoji-Auswahl. Suche etwa nach **Haus** oder wähle eine Kategorie. Im Raster bewegst du dich mit den Pfeiltasten und wählst mit der Eingabetaste. Bei Emojis mit Hauttönen öffnet die Auswahl zunächst die Varianten. Mit **Kein Symbol** entfernst du das Symbol. Bereits gespeicherte Icons bleiben sichtbar, bis du sie änderst. Mit **Sammlung speichern** übernimmst du die Änderungen. Mehrere Sammlungen behalten ihre eigenen Einstellungen.

## Text und Markdown

Wähle im Brix-Katalog **Text und Markdown hinzufügen** und öffne **Brix bearbeiten**. Titel und **Text speichern** stehen oben. In **Visuell** schreibst du direkt im formatierten Text. Wähle **Absatz**, **Überschrift 1** oder **Überschrift 2** im Feld für das Blockformat. Die Symbole daneben steuern Fett, Kursiv, Aufzählung, Nummerierung, Inline-Code und Codeblock. Aktive Formate sind hervorgehoben. Zeige mit der Maus auf ein Symbol oder fokussiere es mit der Tastatur, um seine Beschriftung zu sehen.

Markiere für einen Link den gewünschten Text und wähle das Linksymbol. Gib im eingeblendeten Feld die Adresse ein und wähle **Übernehmen** oder drücke die Eingabetaste. Bei leerer Auswahl fügt der Editor die Adresse als Linktext ein. Mit **Abbrechen** oder Escape kehrst du zur Schreibfläche zurück.

Unter **Markdown** bearbeitest du den Quelltext in Festbreitenschrift. In beiden Modi nutzt die Schreibfläche die Breite der Kachel und scrollt bei langen Notizen in sich. Beim Moduswechsel bleibt der Entwurf erhalten. Referenzlinks, Tabellen und andere Schreibweisen, die sich visuell nicht genau zurückschreiben lassen, bleiben im Quelltextmodus bearbeitbar. Erst **Text speichern** übernimmt Titel und Inhalt. Eingebettetes HTML erscheint in der Ansicht als Text.

## Anwendung einbetten

Wähle **Eingebettete Anwendung hinzufügen** und öffne **Brix bearbeiten**. Gib Titel und die HTTPS-Adresse ein. Der Editor zeigt dir den Ursprung, also HTTPS, Host und bei Bedarf den abweichenden Port. Beim Speichern einer neuen Zieladresse mit einem neuen Ursprung stimmst du dem automatischen Laden in deinem Workspace zu. Änderungen am Titel, Raster oder Pfad ändern die Freigabe nicht.

Bei älteren Einbettungen ohne zuordenbare Freigabe zeigt die Kachel zunächst den Zielursprung an. Mit **Einmal laden** lädst du diese Kachel in der aktuellen Ansicht. Nach dem Neuladen erscheint der Platzhalter wieder. Mit **In diesem Workspace immer laden** erlaubst du den Ursprung dauerhaft für dein Konto in diesem Workspace. **Persönliche Freigabe widerrufen** beendet das automatische Laden dieses Ursprungs. Wenn du die letzte Kachel für einen Ursprung entfernst, entfällt auch die Freigabe.

Die Meldung **Die Instanzrichtlinie sperrt diese Einbettung** erscheint, wenn dein Betreiber das Ziel eingeschränkt hat. Ein gesperrtes Ziel kann über die persönliche Freigabe nicht geladen werden. Die Kontrolle gilt für Einbettungen. Normale Einträge in Link-Sammlungen öffnen sich weiterhin auf Klick.

Manche Anwendungen verweigern die Einbettung oder benötigen Browserfunktionen, die im eingebetteten Fenster gesperrt sind. Bei einem geladenen Ziel kannst du **Anwendung direkt öffnen** wählen.

## API-Tabelle

Wähle **API-Tabelle hinzufügen** und gib unter **Brix bearbeiten** die vom Betreiber genannte Quell-ID an. Beim Öffnen des Workspace lädt WomBrix die Daten. Eine leere Antwort und ein Ladefehler erscheinen getrennt.
