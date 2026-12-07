# ADR-0002 – Grenzen der Integrationsarchitektur

**Status:** Proposed

## Kontext

[ADR-0001](adr-0001-artefakte-und-repositories.md) ordnet eingebaute Integrationen dem Core-Repository zu. Die fachliche Grenze ergibt sich aus der Richtung der Abhängigkeiten.

## Vorgeschlagene Entscheidung

| Bereich | Verantwortung |
|---|---|
| WomBrix Core | Workspace und Window Management, Brix und Application Registry, Credential und Integration Management, Standard-Renderer, generische Infrastruktur und Extension Points. |
| Integration Layer | Anwendungsspezifische technische Anbindung, etwa für CoCa, Nextcloud, Portainer, GitHub oder Vikunja. |
| External Applications | Fachlogik, Datenhaltung und fachliche Berechtigungen. |

Anwendungsspezifische Integrationen nutzen die vorgesehenen Erweiterungsverträge. Das Core-Modul hängt von keiner konkreten Integration ab. Ein Connector kann als eigenes Modul im Core-Repository entstehen. Eine physische Auslagerung erfolgt erst bei nachgewiesenem Bedarf gemäß ADR-0001.

Ein generischer HTTP-Client und ein Tabellen-Renderer können im Core liegen. Der Nextcloud-Connector authentifiziert API-Zugriffe. Die Integration passt Daten an das Tabellenformat an. Nextcloud entscheidet über Dateifreigaben. Die externe Haushaltsanwendung berechnet ihr Budget, dessen Darstellung ein Standard- oder ein spezialisierter Renderer übernehmen kann.

## Folgen

Die erste benötigte Integration kann die Modulgrenze im gemeinsamen Repository belegen. Die technische Durchsetzung dieser Grenze und ein möglicher Paketbedarf werden bei konkreter Beauftragung geklärt.
