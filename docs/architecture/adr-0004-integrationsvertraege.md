# ADR-0004 – Bedarfsgerechte Integrationsverträge

**Status:** Proposed

## Vorgeschlagene Entscheidung

Definiere Verträge an den Erweiterungsgrenzen, sobald ein konkreter Verbraucher sie benötigt.

| Vertrag | Verbraucher |
|---|---|
| Brix Definition Contract | WomBrix Core |
| Renderer Contract | Renderer-Entwickler |
| Data Source Contract | Datenquellen und Renderer |
| Connector Contract | Integrationsentwickler |
| Discovery Protocol | Externe Anwendungen |
| External Widget Contract | Externe Widget-Entwickler |

Interne Verträge werden zunächst mit dem Core-Release versioniert. Sobald unabhängig veröffentlichte Komponenten oder externe Anwendungen von einem Vertrag abhängen, braucht er explizite Kompatibilitätsregeln. Der erste externe Discovery-Vertrag entsteht aus dem Bedarf einer konkreten Anwendung. Erfahrungen mit mehreren unabhängigen Anwendungen fließen in eine stabile öffentliche Spezifikation ein.

## Folgen

Wiederkehrende Implementierungsaufgaben können später in ein SDK oder eine Framework-Bibliothek einfließen. Ein Symfony-Bundle kommt infrage, sobald eine erste eigene Integration funktioniert und wiederverwendbare Teile erkennbar sind. Für Auslagerung und Veröffentlichung gilt [ADR-0001](adr-0001-artefakte-und-repositories.md). Eine konkrete Anwendung und ein öffentlicher Vertragsumfang sind noch offen.
