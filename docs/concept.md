# Produktkonzept

**Status:** Diskussionsentwurf zur gemeinsamen Freigabe

## Festgelegte Produktprinzipien

Die [Produktvision](vision.md) hält die Produktprinzipien fest. Die folgenden Rollen und Integrationswege konkretisieren sie auf fachlicher Ebene. Die Begriffe sind im [Glossar](glossary.md) definiert.

## Akzeptierte Architekturentscheidungen

[ADR-0001](architecture/adr-0001-artefakte-und-repositories.md) ordnet die Hauptanwendung, eingebaute Integrationen und den Widget-Katalog zum Projektstart `wombrix/core` zu. Ein konkreter externer Verbraucher begründet die Prüfung einer unabhängigen Veröffentlichung. Veröffentlichungsziel, Quell-Repository und Versionierung werden dabei getrennt entschieden.

## Konzeptionelle Vorschläge

### Integrationswege

| Integrationsweg | Zweck |
|---|---|
| Link Integration | Eine externe Anwendung oder Ansicht aus dem Workspace öffnen. |
| Embedded Application Integration | Eine von der externen Anwendung bereitgestellte Oberfläche im Workspace anzeigen. |
| Data and API Integration | Daten über eine externe Schnittstelle beziehen und mit einem passenden Renderer darstellen. |
| Custom Widget Integration | Eine individuell entwickelte Widget-Oberfläche in einen Workspace einbinden. |

Die Einrichtung ist eine eigene Dimension. Bei manueller Konfiguration hinterlegt der Nutzer die benötigten Angaben selbst. Ein Integration Package bündelt vorbereitete Angaben für eine wiederholbare Einrichtung und soll installierbar sein. Bei nativer Application Discovery stellt eine Anwendung Angaben über ihre Integrationsmöglichkeiten zur Erkennung durch WomBrix bereit. Diese Wege können sich ergänzen.

### Brix und Darstellung

Ein Brix ist der fachliche Workspace-Baustein. Eine Brix Definition beschreibt den verfügbaren Baustein und seine Konfigurationsmöglichkeiten. Jede Brix Instance ist eine unabhängig konfigurierte Verwendung dieser Definition. Ein Renderer übernimmt die Darstellung. Ein External Widget kann der eingebettete Inhalt eines Brix sein. Beide erfüllen eigenständige technische Aufgaben.

Beispiel: Die Definition **Upcoming Events** verwendet CoCa als Datenquelle. Eine Instanz zeigt private Termine für sieben Tage als Liste, eine zweite berufliche Termine für 30 Tage als Tabelle. Kalender, Zeitraum und Renderer sind in diesem Beispiel konfigurierbar.

### Einrichtung und Auswahl

Standard-Brix und die über manuelle Einrichtung, Integration Packages oder Application Discovery bereitgestellten Definitionen sollen in einer gemeinsamen Brix Registry verfügbar sein. Der Brix Catalog zeigt dem Benutzer die für ihn zulässigen Definitionen. Durch Auswahl und Konfiguration entsteht eine Instanz im eigenen Workspace. Ein öffentlicher Marketplace gehört zu einem möglichen späteren Ausbau.

| Angabe | Manuell | Package | Discovery |
|---|---|---|---|
| Anwendungsname | Benutzer | Vorgegeben | Anwendung |
| Anwendungs-URL | Benutzer | Benutzer | Ausgangspunkt der Discovery |
| Authentifizierungsverfahren | Benutzer | Vorgegeben | Von der Anwendung beschrieben |
| Zugangsdaten | Benutzer | Benutzer | Benutzer oder Autorisierungsprozess |
| Brix und Datenquellen | Benutzer definiert | Vorgegeben | Anwendung beschreibt sie |
| Renderer | Benutzer wählt | Vorgegeben oder auswählbar | Anwendung beschreibt unterstützte Renderer |
| Konfigurationsmöglichkeiten | Generisch | Spezifisch | Von der Anwendung beschrieben |

Der [ADR-Entwurf zur Registrierung](architecture/adr-0003-brix-registrierung.md) beschreibt das gemeinsame Modell. Die Katalogoberfläche bleibt konzeptionell, einschließlich Kategorien, Filtern und Darstellung.

### Vorschläge zur Architektur

- [Core, Integration Layer und externe Anwendungen](architecture/adr-0002-integrationsgrenzen.md) beschreibt Verantwortlichkeiten und Abhängigkeitsrichtung.
- [Brix Registry und Brix Catalog](architecture/adr-0003-brix-registrierung.md) beschreibt die gemeinsame Registrierung und die Benutzersicht.
- [Integrationsverträge](architecture/adr-0004-integrationsvertraege.md) beschreibt Vertragsgrenzen und den bedarfsgerechten Übergang zu öffentlichen Verträgen.
- [Vertrauen und Zugriff](architecture/adr-0005-vertrauen-und-zugriff.md) beschreibt Mehrbenutzerfähigkeit, Vertrauensgrenzen und die vorgeschlagenen Verantwortlichkeiten.

### Vision, Architektur und Implementierungsbedarf

Die Vision beschreibt, was WomBrix langfristig ermöglichen soll. Die Architektur soll die dafür nötigen Erweiterungsmöglichkeiten offenhalten. Die Implementierung folgt dem konkreten, beauftragten Bedarf. Discovery, Integration Packages, externe Renderer und SDKs sind daher Gegenstand der Konzeption. Ihr Umfang und Zeitpunkt ergeben sich aus konkreten Anwendungsfällen.

## Annahmen

- Die fachlichen Rollen können sich je nach Integrationsweg unterschiedlich zusammensetzen.
- Beispiele mit CoCa und anderen Anwendungen illustrieren Verantwortlichkeiten und Konfiguration. Die Auswahl der ersten Integration bleibt offen.

## Verbleibende offene Fragen

- Wie werden Definitionen aus unterschiedlichen Quellen identifiziert, aktualisiert und bei Konflikten behandelt? Wie wirken Änderungen auf vorhandene Instanzen?
- Welche Anwendung ist der erste konkrete Verbraucher eines Discovery-Vertrags? Welche Daten und Fähigkeiten muss dieser Anwendungsfall beschreiben?
- Welche Kompatibilitätszusagen benötigen unabhängig veröffentlichte Komponenten? Welche Teile einer ersten eigenen Integration sind tatsächlich wiederverwendbar?
- Wie werden administrative Zuständigkeiten, Sichtbarkeit im Katalog und der Geltungsbereich von Zugangsdaten je Benutzer oder Integration konkret abgebildet?
- Welche technischen Mechanismen erfüllen die Schutzanforderungen für API-Zugriffe, Discovery, iFrames und externe Widgets?
