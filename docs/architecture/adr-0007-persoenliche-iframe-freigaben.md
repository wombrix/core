# ADR-0007 – Persönliche iframe-Freigaben

**Status:** Accepted

## Kontext

[ADR-0006](adr-0006-lokale-benutzerkonten.md) bindet den privaten Workspace an das angemeldete Konto. Die bisherige zentrale URL-Liste verlangt für jede neue Einbettung eine Änderung der Containerkonfiguration.

## Entscheidung

Der Core erlaubt gültige HTTPS-Einbettungen im persönlichen Workspace standardmäßig im Self-Service. Eine neue, im Editor gewählte Herkunft gibt ihren Ursprung für dieses Konto und diesen Workspace frei. Bei fehlender Herkunftsentscheidung wartet der Workspace auf das einmalige Laden oder eine dauerhafte, widerrufbare Freigabe.

Die Instanzrichtlinie kann externe Ziele zentral begrenzen. Ein explizit konfiguriertes Altverhalten bleibt beim Upgrade als exakte URL-Beschränkung wirksam. Die Betreiberregel gilt vor jeder persönlichen Freigabe. Die Zieladresse bleibt eine Browserintegration. Workspaces bleiben privat und der Server führt für Einbettungen keine Zielabfragen aus.

## Folgen

Ein gleicher HTTPS-Ursprung umfasst alle Pfade auf demselben Host und effektiven Port. Das Lade- und Cacheverhalten hängt vom angemeldeten Konto und der wirksamen Instanzrichtlinie ab. Die Sandbox bleibt für die Zielframes aktiv. Die [Betriebsdokumentation](../technical/README.md#browserseitige-anwendungseinbettung-betreiben) beschreibt Konfiguration und Upgrade.
