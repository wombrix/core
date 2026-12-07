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

### Rollen und Verantwortlichkeiten

Eine **Application** bietet Oberflächen oder Daten an. Bei einer Datenintegration beschreibt die **Data Source**, woher die Daten stammen. Der **Connector** übernimmt den Zugriff und die technische Anpassung für WomBrix. Der **Renderer** stellt die für ihn vorgesehenen Daten dar. Ein generischer Renderer kann dieselbe Darstellungsaufgabe für mehrere kompatible Datenquellen übernehmen.

Eine **Brix Definition** beschreibt einen wiederverwendbaren Brix-Typ und seine Konfigurationsmöglichkeiten. Jede **Brix Instance** trägt ihre eigene Konfiguration. Der **Workspace** fasst die Instanzen zu einer Arbeitsfläche zusammen. Beispielsweise können zwei Instanzen einer Listen-Definition mit demselben Renderer unterschiedliche Datenquellen anzeigen. Bei einer Link-Integration kann die Instanz direkt ein Linkziel verwenden.

### Verträge und Sicherheit

Integrationsprotokolle sollen versioniert werden, damit sich die Kompatibilität zwischen Plattform und Integrationen nachvollziehen lässt. SDKs oder Framework-Bibliotheken können später die Verwendung dieser Verträge vereinfachen. ADR-0001 nennt mögliche Artefakte für PHP, Symfony, JavaScript und Vue.

Externe Integration erfordert geklärte Vertrauensgrenzen. Dazu gehören die Herkunft eingebetteter Inhalte, Zugriff auf externe Daten, der Umgang mit Zugangsdaten und Berechtigungen sowie die Isolation von individuell entwickeltem Widget-Code. Die fachliche Verantwortung für extern verarbeitete Daten und Aktionen bleibt bei der jeweiligen Anwendung.

## Offene technische Alternativen

- **Ausführung und Isolation von Widgets.** Browser-Isolation durch einen separaten Einbettungskontext und Ausführung im Rendering-Kontext des Core sind zu prüfende Alternativen mit unterschiedlichen Vertrauensanforderungen.
- **Beschreibung von Integrationen.** Statische Metadaten und eine Abfrage bei der Anwendung sind mögliche Wege zur Bereitstellung von Angaben für Discovery. Transport, Formate und Kompatibilitätsregeln bleiben offen.

## Annahmen

- Die fachlichen Rollen können sich je nach Integrationsweg unterschiedlich zusammensetzen. Das Rollenmodell beschreibt Verantwortlichkeiten und lässt ihre technische Abbildung offen.
- Ein Integration Package wird hier als Bündel zur Einrichtung verstanden. Die Vision sieht installierbare Integration Packages vor. Offen bleiben Installationsform und unabhängige Veröffentlichung.

## Offene Fragen und ADR-Abgleich

- **Core und eingebaute Integrationen.** Die gemeinsame Ablage im Core-Repository ist mit dem anwendungsunabhängigen Core vereinbar. Wo verläuft bei konkreten Integrationen die Grenze zwischen Plattformfunktion, technischer Anbindung und externer Fachlogik?
- **Einrichtung und Katalog.** Wie greifen manuelle Konfiguration, Packages, Discovery und der in ADR-0001 genannte Widget-Katalog ineinander? Welche Angaben liefert welcher Weg?
- **Brix und Widget.** Welche Arten von Widgets im Sinne des ADR entsprechen einer Brix Definition? Welche Widgets dienen als eingebundener Inhalt oder Darstellung?
- **Verträge und Veröffentlichung.** Welcher konkrete Verbraucher benötigt zuerst einen versionierten Vertrag? Welche Kompatibilität muss er bieten, und wann rechtfertigt er ein SDK oder eine Framework-Bibliothek?
- **Vertrauen und Zugriff.** Wer darf Integrationen einrichten? Welche externen Inhalte, Datenzugriffe und Aktionen benötigen welche Berechtigungen und Schutzmaßnahmen?
