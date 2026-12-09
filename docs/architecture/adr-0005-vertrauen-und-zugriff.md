# ADR-0005 – Vertrauensgrenzen und administrative Freigabe

**Status:** Proposed

## Vorgeschlagene Entscheidung

WomBrix berücksichtigt mehrere Benutzer von Anfang an. Die folgenden Aufgaben beschreiben konzeptionelle Verantwortlichkeiten. Das konkrete Rollen- und Berechtigungsmodell bleibt offen.

| Verantwortung | Vorgeschlagene Zuständigkeit |
|---|---|
| Eigene Links und Workspaces verwalten, Brix konfigurieren und freigegebene Anwendungen verwenden | User |
| Externe Anwendungen registrieren und serverseitige API-Verbindungen einrichten | Integration Administrator |
| Plattform betreiben, Sicherheit konfigurieren, Packages und ausführbaren Erweiterungscode installieren | Platform Administrator |

Der Trusted Core verantwortet Benutzerverwaltung, Workspaces und Plattformberechtigungen. Das Integration Gateway steht konzeptionell für kontrollierte API-Zugriffe und geschützte Zugangsdaten. Content Isolation begrenzt den Zugriff eingebetteter Inhalte. Externe APIs, iFrames, Widgets und Discovery-Metadaten liegen außerhalb der Vertrauensgrenze.

## Schutzanforderungen

- Zugangsdaten geschützt serverseitig speichern. Zieladressen für API-Zugriffe kontrollieren und serverseitige Request-Forgery verhindern.
- iFrames isolieren und Freigaben einschließlich CSP kontrollieren. Fremden Widget-Code nur unter definierten Ausführungsgrenzen zulassen.
- Externe Discovery-Metadaten als nicht vertrauenswürdig behandeln. Schreibende API-Zugriffe ausdrücklich autorisieren.
- Benutzerbezogene Daten gegen unbeabsichtigte Weitergabe schützen. Die externe Anwendung entscheidet weiterhin über ihre fachlichen Berechtigungen.

## Folgen

Workspace-Gestaltung bleibt eine Benutzeraufgabe. Sicherheitsrelevante Integrationen erfordern administrative Freigabe. Gateway und Isolation bezeichnen Verantwortlichkeiten. Ihre Laufzeitstruktur und die konkreten Schutzmechanismen bleiben offen.

Das erste Betriebsmodell für lokale Benutzerkonten ist in [ADR-0006](adr-0006-lokale-benutzerkonten.md) festgelegt. Für browserseitige Einbettungen konkretisiert [ADR-0007](adr-0007-persoenliche-iframe-freigaben.md) die Freigabe.
