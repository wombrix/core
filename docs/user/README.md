# WomBrix benutzen

Öffne die vom Betreiber angegebene HTTP-Adresse im Heimnetz. Die Startseite zeigt den WomBrix-Desktop. Unten auf der Startseite zeigt der Footer die laufende Version. Vergleiche die Nummer mit dem GitHub Release, etwa `Version 1.1.0` mit dem Tag `v1.1.0`. Unter `/health` kannst du dieselbe Version und die Erreichbarkeit als JSON prüfen.

## Geschützter Desktop

Öffne die vom Betreiber angegebene HTTPS-Adresse. Gib auf der Anmeldeseite dein Passwort ein. Mit **Abmelden** beendest du die Sitzung. Der Healthcheck bleibt separat erreichbar.

## Workspace ansehen und bearbeiten

Nach der Anmeldung öffnet sich der Workspace in der Ansicht mit dem ersten Inhaltstab. Wähle einen Tab unter **Workspace**, um seine Brix anzuzeigen. Bei fokussierter Tab-Leiste wechselst du mit Pfeil links und rechts zwischen den Tabs. Pos1 und Ende wählen den ersten beziehungsweise letzten Tab. Deine bereits gespeicherten Brix erscheinen nach dem Update mit ihrem bisherigen Layout im Tab **Workspace**.

Mit **Workspace bearbeiten** wechselst du zur Bearbeitung. Du kannst Tabs hinzufügen, umbenennen und nach links oder rechts schieben. Ein neuer Tab öffnet sich beim Speichern. Unter **Brix hinzufügen** findest du die Typen, die du im gerade geöffneten Tab anlegen kannst. An jeder Brix öffnet **Bearbeiten** das zugehörige Formular. Breite und Höhe stellst du direkt an der Brix ein. Mit **Nach oben** und **Nach unten** änderst du die Reihenfolge. Bei mehreren Tabs kannst du an der Brix unter **Tab wechseln** einen Zieltab wählen. Die Brix wird am Ende des Zieltabs eingefügt und behält ihre Größe und Konfiguration. **Brix entfernen** entfernt die Instanz aus dem Workspace.

Mit **Tab entfernen** entfernst du den geöffneten Tab. Enthält er Brix, wähle zuerst einen Zieltab und bestätige mit **Brix verschieben und Tab entfernen**. Die Brix werden in ihrer bisherigen Reihenfolge an den Zieltab angehängt. Der Workspace behält mindestens einen Inhaltstab.

Hinzufügen und Layoutänderungen werden unmittelbar gespeichert. Im Formular speicherst du Änderungen mit der dortigen Speichern-Schaltfläche. Nach erfolgreichem Speichern kannst du im Bearbeitungsmodus weiterarbeiten. Bei ungültigen Eingaben bleiben das Formular und deine Änderungen geöffnet.

Mit **Fertig** kehrst du zur Ansicht zurück. Falls du ein Formular geändert hast, fragt WomBrix vor dem Verlassen oder dem Wechsel zu einem anderen Formular oder Tab, ob du die ungespeicherten Eingaben verwerfen willst.

## Workspace-Titel ändern

Öffne **Workspace bearbeiten** und wähle den System-Tab **Einstellungen** am Ende der Tab-Leiste. Gib unter **Workspace-Titel** den gewünschten Namen ein und wähle **Titel speichern**. Der Name erscheint als Überschrift und bleibt beim nächsten Öffnen deines Workspace erhalten. Der Standardtitel lautet **WomBrix**. Mit **Fertig** verlässt du die Einstellungen und kehrst zu deinem zuletzt geöffneten Inhaltstab zurück.

## Workspace-Farben

Unter **Einstellungen** stellst du den Workspace-Hintergrund sowie Standardwerte für Kachelhintergrund und Kacheltext ein. Die Vorschau zeigt die gewählten Farben. Wähle **Farben speichern**, um die Änderung zu übernehmen. **Standardfarben wiederherstellen** setzt die Farbwahl zurück. Kacheln ohne individuelle Farbe übernehmen die Standardfarben.

## Workspace-Hintergrundbild

Im Bearbeitungsmodus unter **Einstellungen** kannst du ein PNG-, JPEG- oder WebP-Bild bis 2 MiB auswählen. Die Auswahl ersetzt ein vorhandenes Bild. Mit **Bild entfernen** erscheint wieder die gespeicherte Hintergrundfarbe.

## Einzelne Kachel gestalten

Öffne im Bearbeitungsmodus **Kachelgestaltung** an der gewünschten Brix. Wähle Farben oder ein Hintergrundbild. Die Änderung gilt nur für diese Kachel. Mit **Kachelhintergrund erben** und **Kacheltext erben** gelten wieder die Standardfarben. **Bild entfernen** zeigt wieder den Kachelhintergrund. Die Gestaltung betrifft den Rahmen und Inhalt von WomBrix. Eine eingebettete Anwendung gestaltet ihre Oberfläche selbst.

## Link-Sammlungen

Wähle unter **Brix hinzufügen** die Aktion **Link-Sammlung hinzufügen**. Mit **Bearbeiten** kannst du den Namen der Sammlung, Linktitel, HTTP- oder HTTPS-Adressen und Symbole ändern. Mehrere Sammlungen behalten ihre eigenen Einstellungen.

## Text und Markdown

Wähle im Brix-Katalog **Text und Markdown hinzufügen**. Unter **Bearbeiten** kannst du Titel und Inhalt pflegen. Markdown unterstützt unter anderem Listen, Hervorhebungen und Links. Eingebettetes HTML erscheint als Text.

## Freigegebene Anwendung einbetten

Wähle **Eingebettete Anwendung hinzufügen** und öffne **Bearbeiten**. Speichere Titel und die vom Betreiber freigegebene HTTPS-Adresse. Manche Anwendungen verweigern die Einbettung oder benötigen Browserfunktionen, die im eingebetteten Fenster gesperrt sind. Wähle dann **Anwendung direkt öffnen**.

## API-Tabelle

Wähle **API-Tabelle hinzufügen** und gib unter **Bearbeiten** die vom Betreiber genannte Quell-ID an. Beim Öffnen des Workspace lädt WomBrix die Daten. Eine leere Antwort und ein Ladefehler erscheinen getrennt.
