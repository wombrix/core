# ADR-0006 – Lokale Benutzerkonten

**Status:** Accepted

## Kontext

WomBrix soll persönliche Workspace-Daten getrennt pro Benutzer speichern. Bestehende Installationen haben einen passwortgeschützten Desktop und einen vorhandenen Workspace. [ADR-0005](adr-0005-vertrauen-und-zugriff.md) beschreibt die vorgeschlagenen Verantwortlichkeiten.

## Entscheidung

Der Betreiber verwaltet lokale Benutzerkonten mit Benutzernamen und individuellen Passwort-Hashes im Datenverzeichnis. Der Trusted Core prüft die Anmeldedaten und hält die Identität des angemeldeten Kontos in der serverseitigen Sitzung. Für persönliche Workspace-Daten verwendet er das Verzeichnis des angemeldeten Kontos. Bei künftigen persönlichen Medien gilt dieselbe Eigentümergrenze.

Das reservierte Konto `operator` übernimmt den bisherigen Passwort-Hash und den vorhandenen Workspace am bisherigen Speicherort. Eine Passwortanmeldung ohne Benutzernamen wird als Anmeldung für `operator` behandelt. Das Betreiberkonto ist für die Anmeldung eingerichtet, sobald ein gültiger Betreiber-Hash vorliegt. Die Einrichtung weiterer Konten erfolgt über die Dateikonfiguration. Die Entscheidung betrifft die lokale Anmeldung und persönliche Daten. Das weiterführende Rollenmodell bleibt offen.

## Folgen

Bei einer Aktualisierung kann der Betreiber die bestehende Konfiguration weiterverwenden. Zusätzliche Konten beginnen mit eigenen leeren Workspaces. Der Betreiber provisioniert und sichert die getrennten Datenverzeichnisse und schützt die zentralen Passwort-Hashes. Das [technische Handbuch](../technical/README.md#desktop-zugriff-einrichten) beschreibt die Einrichtung.
