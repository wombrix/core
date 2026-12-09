# ADR-0008 – Portabler Transfer persönlicher Workspaces

**Status:** Accepted

## Kontext

Ein persönlicher Workspace besteht aus geordneten Tabs, Brix-Konfigurationen und Bildern. Bilder liegen im revisionsgeschützten Workspace als geprüfte Daten-URLs. [ADR-0006](adr-0006-lokale-benutzerkonten.md) bindet den Workspace an das angemeldete Konto. [ADR-0007](adr-0007-persoenliche-iframe-freigaben.md) bindet iFrame-Freigaben an diese Umgebung.

## Entscheidung

Der Core exportiert ein versioniertes YAML-Dokument und seine Bilder gemeinsam als ZIP. Das YAML verweist auf relative Pfade im Paket. Kontozuordnung, Revision und Ladefreigaben bleiben außerhalb des Transferformats. Das Paket wird vollständig validiert, bevor der Core den Workspace des angemeldeten Kontos unter exklusiver Sperre und Revisionsprüfung ersetzt. Bilder werden bei diesem Vorgang in das Workspace-Dokument übernommen.

Für importierte Einbettungen gelten die Richtlinie und Freigabewege der Zielinstanz. Der Austausch erzeugt neue Brix-Kennungen. Damit adressieren frühere einmalige Frame-Tickets keine importierten Brix.

## Folgen

Das Paket lässt sich lokal lesen und auf einer anderen Instanz verwenden. Der Nutzer bestätigt das Ersetzen des benannten Workspace. Ungültige Pakete und Konflikte lassen den bisherigen Workspace nutzbar. Format und Betriebsgrenzen sind im [technischen Handbuch](../technical/README.md#workspace-transferformat) dokumentiert.
