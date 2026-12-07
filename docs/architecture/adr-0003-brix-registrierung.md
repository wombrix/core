# ADR-0003 – Gemeinsame Brix-Registrierung

**Status:** Proposed

## Kontext

Standard-Brix, manuell eingerichtete Integrationen, Packages und Discovery liefern Definitionen aus unterschiedlichen Quellen.

## Vorgeschlagene Entscheidung

Alle Quellen führen in ein gemeinsames internes Registrierungsmodell. Die Brix Registry verwaltet Definitionen. Der Brix Catalog bietet eine einheitliche Benutzersicht auf die jeweils zulässigen Definitionen. Bei der Auswahl und Konfiguration entsteht eine Brix Instance im Workspace.

## Folgen

Quellenspezifische Metadaten werden an der Registrierungsgrenze eingeordnet. Identität, Aktualisierung und Konfliktbehandlung bleiben technische Entscheidungen. Dieses Modell setzt keinen öffentlichen Marketplace voraus. Die Repository-Zuordnung aus [ADR-0001](adr-0001-artefakte-und-repositories.md) bleibt maßgeblich.
