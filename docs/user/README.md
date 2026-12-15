# WomBrix benutzen

Öffne die vom Betreiber angegebene HTTPS-Adresse. Der Workspace-Titel steht links und das WomBrix-Logo rechts. Am Logo siehst du die laufende Version per Mauszeiger, Tastaturfokus oder Antippen. Vergleiche die Nummer mit dem GitHub Release, etwa `WomBrix 1.1.0` mit dem Tag `v1.1.0`. Unter `/health` kannst du dieselbe Version und die Erreichbarkeit als JSON prüfen.

## Geschützter Desktop

Gib auf der Anmeldeseite den Benutzernamen und das Passwort ein, die du vom Betreiber erhalten hast. Nutzt du das bisherige Betreiberpasswort, verwende den vorbelegten Benutzernamen `operator`. Der bestehende Workspace ist weiterhin über dieses Konto verfügbar. Mit dem Logout-Symbol **Abmelden** beendest du die Sitzung.

## Workspace ansehen und bearbeiten

Nach der Anmeldung öffnet sich dein eigener Workspace in der Ansicht mit dem ersten Inhaltstab. Ein neu eingerichtetes Konto startet mit einem leeren Inhaltstab. Wähle einen Tab unter **Workspace**, um seine Brix anzuzeigen. Bei fokussierter Tab-Leiste wechselst du mit Pfeil links und rechts zwischen den Tabs. Pos1 und Ende wählen den ersten beziehungsweise letzten Tab. Deine bereits gespeicherten Brix erscheinen nach dem Update mit ihrem bisherigen Layout im Tab **Workspace**.

Mit dem Stift **Workspace bearbeiten** wechselst du zur Bearbeitung. Du kannst Tabs hinzufügen, umbenennen und nach links oder rechts schieben. Ein neuer Tab öffnet sich beim Speichern. Über das Plus **Brix hinzufügen** findest du die Typen, die du im gerade geöffneten Tab anlegen kannst. An jeder Brix öffnet der Stift **Brix bearbeiten** das zugehörige Formular. Breite und Höhe stellst du unter **Brix-Einstellungen** an der Brix ein. Mit **Brix nach oben verschieben** und **Brix nach unten verschieben** änderst du die Reihenfolge. Bei mehreren Tabs kannst du an der Brix unter **Tab wechseln** einen Zieltab wählen. Die Brix wird am Ende des Zieltabs eingefügt und behält ihre gespeicherte Größe und Konfiguration. **Brix entfernen** entfernt die Instanz aus dem Workspace.

Mit **Tab entfernen** entfernst du den geöffneten Tab. Enthält er Brix, wähle zuerst einen Zieltab und bestätige mit **Brix verschieben und Tab entfernen**. Die Brix werden in ihrer bisherigen Reihenfolge an den Zieltab angehängt. Der Workspace behält mindestens einen Inhaltstab.

Hinzufügen und Layoutänderungen werden unmittelbar gespeichert. Im Formular speicherst du Änderungen mit der dortigen Speichern-Schaltfläche. Nach erfolgreichem Speichern kannst du im Bearbeitungsmodus weiterarbeiten. Bei ungültigen Eingaben bleiben das Formular und deine Änderungen geöffnet.

Mit dem Haken **Fertig** kehrst du zur Ansicht zurück. Falls du ein Formular geändert hast, fragt WomBrix vor dem Verlassen oder dem Wechsel zu einem anderen Formular oder Tab, ob du die ungespeicherten Eingaben verwerfen willst.

## Brix-Ansicht ändern

Die Symbole oben an einer Brix maximieren oder klappen die Brix ein. Maximiert füllt sie das App-Fenster. Mit dem Wiederherstellen-Symbol oder **Escape** (bei Fokus in WomBrix) kehrst du zur Rasteransicht zurück. Im eingeklappten Zustand bleiben Titel und Ansichtsaktionen erreichbar. Wenn alle Brix einer Zeile eingeklappt sind, rückt die nächste Zeile bis auf den normalen Brix-Abstand nach. Unter **Brix-Einstellungen** kannst du **Standardmäßig eingeklappt** aktivieren. Klappe eine Brix bei Bedarf auf, um die Einstellung zu erreichen. Manuelles Klappen wirkt nur in der geöffneten Ansicht.

Im Bearbeitungsmodus änderst du mit **Spalten** und **Spalten speichern** die Spaltenzahl des aktuellen Tabs. Ältere Tabs ohne Einstellung und neu angelegte Tabs beginnen mit zwei Spalten. Auf schmalen Bildschirmen werden die Brix für die aktuelle Ansicht untereinander angezeigt. Unter **Brix-Einstellungen** legst du mit **Breite in Spalten** und dem Speichern-Symbol fest, wie viele Spalten die Brix belegt. Mit **Höhe in Rasterzeilen** und **Rasterhöhe speichern** legst du fest, wie viele Zeilen die aufgeklappte Brix belegt. Die separate **Inhaltshöhe** bestimmt ihre Mindesthöhe in der aufgeklappten Ansicht. Brix ohne bisher eingestellte Zeilenspanne belegen eine Zeile. Die Zahlenfelder lassen sich direkt oder mit den Pfeilen bedienen. Verkleinerst du den Tab oder verschiebst die Brix in einen schmaleren Tab, zeigen Zahlenfeld und Raster die dort mögliche Breite. Die gespeicherte Wunschbreite bleibt erhalten, bis du eine neue Breite speicherst.

### Brix über zwei Rasterzeilen platzieren

Stelle den Tab auf drei Spalten und ordne die Brix im Bearbeitungsmodus von oben nach unten als **Private Links**, **Meine Links**, **Langer Text**, **Anwendung**. Speichere unter **Brix-Einstellungen** für **Langer Text** die Breite eins und **Höhe in Rasterzeilen** zwei. Stelle für **Anwendung** die Breite zwei und die Rasterhöhe eins ein. Die beiden Link-Brix behalten je eine Spalte und eine Zeile. Beende die Bearbeitung über **Fertig**. Die Anwendung beginnt unter den beiden Links. Weiterer Text bleibt im rechten Brix scrollbar. [Gespeichertes Beispiel ansehen](../images/vier-brix-raster.png)

## Workspace exportieren und importieren

Öffne im Bearbeitungsmodus das Zahnrad **Workspace-Einstellungen**. Unter **Import & Export** sichert **ZIP herunterladen** den zuletzt gespeicherten Stand mit Brix, Tabs, Gestaltung und Bildern.

Wähle über **ZIP-Datei auswählen** ein Archiv oder ziehe es in das Feld. Prüfe Dateiname und Ziel-Workspace. Über das Kreuz entfernst du die Auswahl. **Workspace importieren** öffnet die Rückfrage. Mit **Escape** oder **Abbrechen** kehrst du ohne Änderung zurück. Erst die rote Aktion **Workspace ersetzen** überschreibt den gesamten Inhalt einschließlich offener Entwürfe. Bei einer fehlerhaften Datei bleiben deine bisherigen Inhalte und Bilder verfügbar.

Für ein eigenes Paket entpackst du beide ZIP-Dateien lokal und öffnest `workspace.yaml` in einem Texteditor. Übernimm die gewünschten Tabs aus der Liste `tabs` in der gewünschten Reihenfolge. Wenn du Brix in einem Tab zusammenführst, sortiere die Liste `brix` entsprechend. Vergib bei doppelten Tab- oder Brix-IDs eindeutige IDs. Entscheide, welche `settings` für den ganzen Workspace gelten sollen. Kopiere alle referenzierten Bilddateien in den gemeinsamen Ordner `assets/`. Packe `workspace.yaml` und `assets/` direkt in die ZIP-Wurzel. Unter Linux kannst du aus dem Paketordner `zip -X ../workspace.zip workspace.yaml assets/*` ausführen. Für einen Workspace ohne Bilder lässt du `assets/*` weg.

Persönliche iFrame-Freigaben werden beim Import neu entschieden. Importierte Einbettungen zeigen ihren Zielursprung und die Freigabeoptionen, sofern die Zielinstanz den Ursprung erlaubt. API-Tabellen benötigen auf der Zielinstanz die entsprechende Quell-ID.

## Workspace-Titel ändern

Öffne **Workspace bearbeiten** und wähle das Zahnrad **Workspace-Einstellungen** am Ende der Tab-Leiste. Gib unter **Benutzereinstellungen** den Workspace-Titel ein. **Speichern** übernimmt Titel und Sprache zusammen. Das Kreuz neben der Speicheraktion verwirft die Änderungen dieses Bereichs. Der Name erscheint als Überschrift und bleibt beim nächsten Öffnen deines Workspace erhalten. Der Standardtitel lautet **WomBrix**. Mit **Fertig** verlässt du die Einstellungen und kehrst zu deinem zuletzt geöffneten Inhaltstab zurück.

## Sprache wählen

Öffne im Bearbeitungsmodus **Workspace-Einstellungen**. Unter **Sprache** wählst du **Deutsch** oder **English** und speicherst. Die Oberfläche wechselt direkt und merkt sich die Auswahl für dein Konto. Beim Anmelden kannst du die Sprache des Anmeldeformulars unabhängig auswählen. Persönliche Texte behalten ihren Wortlaut.

## Persönliches Design wählen

Öffne **Workspace bearbeiten → Workspace-Einstellungen → Design & Farben**. Unter **Design** siehst du dieselbe Beispiel-Brix im Design **Kompakt** und im Design **WomBrix** mit den Logofarben. Klicke auf eine Vorschau oder wechsle mit den Pfeiltasten. **Speichern** übernimmt Design, Farben und Bild zusammen. Mit dem Kreuz neben **Speichern** verwirfst du diesen Entwurf. Der Workspace übernimmt die Auswahl sofort. Sie gilt für dein Konto, auch nach erneuter Anmeldung und auf anderen Geräten. Ohne verfügbare gespeicherte Auswahl erscheint **WomBrix**.

Individuelle Workspace- und Brix-Farben sowie Hintergrundbilder behalten ihren Vorrang. Anordnung, Größen und Klappzustände bleiben beim Designwechsel erhalten. Mit **Standardfarben wiederherstellen** kannst du die Workspace-Farbvorgaben des aktuellen Designs wieder übernehmen. ZIP-Transfer übernimmt die Gestaltung des Workspace, während deine Designauswahl beim Konto bleibt.

## Workspace-Farben

Unter **Design & Farben** stellst du den Workspace-Hintergrund sowie Standardwerte für Brix-Hintergrund und Brix-Text ein. Klicke auf die Farbflächen. Die Brix-Vorschau zeigt sofort die Wirkung der Farben auf dem gewählten Hintergrund. Wähle **Speichern**, um die Änderung zu übernehmen. **Standardfarben wiederherstellen** setzt die Farbwahl zurück. Brix ohne individuelle Farbe übernehmen die Standardfarben.

## Workspace-Hintergrundbild

Unter **Design & Farben** kannst du ein PNG-, JPEG- oder WebP-Bild bis 2 MiB auswählen oder auf das Upload-Feld ziehen. Die Vorschau zeigt dir das neue Bild. Mit **Bild entfernen** erscheint wieder die Hintergrundfarbe. Übernimm den Entwurf mit **Speichern**.

## Einzelne Brix gestalten

Öffne im Bearbeitungsmodus **Brix-Einstellungen** an der gewünschten Brix. Die Kopfzeile bündelt die Brix-Aktionen. Das Editorformular übernimmt die Farben des gewählten Designs. Wähle Farben oder ein Hintergrundbild. Die Änderung gilt nur für diese Brix. Mit **Brix-Hintergrund erben** und **Brix-Text erben** gelten wieder die Standardfarben. **Bild entfernen** zeigt wieder den Brix-Hintergrund. Die Gestaltung betrifft den Rahmen und Inhalt von WomBrix. Eine eingebettete Anwendung gestaltet ihre Oberfläche selbst.

## Link-Sammlungen

Wähle unter **Brix hinzufügen** die Aktion **Link-Sammlung hinzufügen**. Mit **Brix bearbeiten** öffnest du die Einstellungen für den Namen der Sammlung, Linktitel und HTTP- oder HTTPS-Adressen. Mit dem Plus fügst du einen Link hinzu. Über den Papierkorb am Link löschst du ihn aus dem Entwurf. Über **Symbol wählen** oder **Ändern** öffnest du die Emoji-Auswahl. Suche etwa nach **Haus** oder wähle eine Kategorie. Im Raster bewegst du dich mit den Pfeiltasten und wählst mit der Eingabetaste. Bei Emojis mit Hauttönen öffnet die Auswahl zunächst die Varianten. Mit **Kein Symbol** entfernst du das Symbol. Bereits gespeicherte Icons bleiben sichtbar, bis du sie änderst. Mit **Sammlung speichern** übernimmst du die Änderungen. Mehrere Sammlungen behalten ihre eigenen Einstellungen.

## Text und Markdown

Wähle im Brix-Katalog **Text und Markdown hinzufügen** und öffne **Brix bearbeiten**. Titel und **Text speichern** stehen oben. In **Visuell** schreibst du direkt im formatierten Text. Wähle **Absatz**, **Überschrift 1** oder **Überschrift 2** im Feld für das Blockformat. Die Symbole daneben steuern Fett, Kursiv, Aufzählung, Nummerierung, Inline-Code und Codeblock. Aktive Formate sind hervorgehoben. Zeige mit der Maus auf ein Symbol oder fokussiere es mit der Tastatur, um seine Beschriftung zu sehen.

Markiere für einen Link den gewünschten Text und wähle das Linksymbol. Gib im eingeblendeten Feld die Adresse ein und wähle **Übernehmen** oder drücke die Eingabetaste. Bei leerer Auswahl fügt der Editor die Adresse als Linktext ein. Mit **Abbrechen** oder Escape kehrst du zur Schreibfläche zurück.

Unter **Markdown** bearbeitest du den Quelltext in Festbreitenschrift. In beiden Modi nutzt die Schreibfläche die Breite der Brix und scrollt bei langen Notizen in sich. Beim Moduswechsel bleibt der Entwurf erhalten. Referenzlinks, Tabellen und andere Schreibweisen, die sich visuell nicht genau zurückschreiben lassen, bleiben im Quelltextmodus bearbeitbar. Erst **Text speichern** übernimmt Titel und Inhalt. Eingebettetes HTML erscheint in der Ansicht als Text.

## Anwendung einbetten

Wähle **Eingebettete Anwendung hinzufügen** und öffne **Brix bearbeiten**. Gib Titel und die HTTPS-Adresse ein. Der Editor zeigt dir den Ursprung, also HTTPS, Host und bei Bedarf den abweichenden Port. Beim Speichern einer neuen Zieladresse mit einem neuen Ursprung stimmst du dem automatischen Laden in deinem Workspace zu. Änderungen am Titel, Raster oder Pfad ändern die Freigabe nicht.

Bei älteren Einbettungen ohne zuordenbare Freigabe zeigt die Brix zunächst den Zielursprung an. Mit **Einmal laden** lädst du diese Brix in der aktuellen Ansicht. Nach dem Neuladen erscheint der Platzhalter wieder. Mit **In diesem Workspace immer laden** erlaubst du den Ursprung dauerhaft für dein Konto in diesem Workspace. **Persönliche Freigabe widerrufen** beendet das automatische Laden dieses Ursprungs. Wenn du die letzte Brix für einen Ursprung entfernst, entfällt auch die Freigabe.

Die Meldung **Die Instanzrichtlinie sperrt diese Einbettung** erscheint, wenn dein Betreiber das Ziel eingeschränkt hat. Ein gesperrtes Ziel kann über die persönliche Freigabe nicht geladen werden. Die Kontrolle gilt für Einbettungen. Normale Einträge in Link-Sammlungen öffnen sich weiterhin auf Klick.

Manche Anwendungen verweigern die Einbettung oder benötigen Browserfunktionen, die im eingebetteten Fenster gesperrt sind. Bei einem geladenen Ziel kannst du **Anwendung direkt öffnen** wählen.

## API-Tabelle

Wähle **API-Tabelle hinzufügen** und gib unter **Brix bearbeiten** die vom Betreiber genannte Quell-ID an. Beim Öffnen des Workspace lädt WomBrix die Daten. Eine leere Antwort und ein Ladefehler erscheinen getrennt.

## Workspace-Designvergleich

In der separaten [Designvorschau](../technical/README.md#workspace-designvorschau)
wechselst du über **A** und **B** zwischen den beiden Entwürfen. Der Beispieldatensatz
öffnet **Team Neusta**. Beim Wechsel bleiben der aktive Tab, die Positionen und
geöffnete Brix erhalten. Unter **Bearbeiten → Workspace-Einstellungen** kannst du
Sprache, Farben und Hintergrundbild ausprobieren. Ein Neuladen stellt die
Beispieldaten wieder her.

Auf der **Startseite** kannst du eine Beispiel-Link-Sammlung öffnen und bearbeiten.
Schalte **Bearbeiten** ein. Mit **Brix hinzufügen** direkt unter den Tabs fügst
du dem aktiven Tab eine Sammlung hinzu. Im neuen Brix öffnest du den Editor
über **Brix bearbeiten**. Dort stehen **Link hinzufügen** und **Sammlung
speichern**. Mit **Fertig** kehrst du zur Ansicht zurück.
