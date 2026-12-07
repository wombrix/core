# ADR-0001 – Artefakte, Quell-Repositories und Auslagerung

**Stand:** 7. Dezember 2026 · **Geltungsbereich:** WomBrix-Plattform · **Status:** Festlegung für den Projektstart

## Kontext und Entscheidung

WomBrix soll bestehende Webanwendungen über Links, eingebettete Ansichten und API-gestützte Widgets zugänglich machen. Beim Start entwickeln und veröffentlichen wir die Hauptanwendung aus einem Quell-Repository. So können Widget, Oberfläche, Tests und Anleitung gemeinsam in einem PR geändert und als eine funktionierende Version ausgeliefert werden.

Die folgende Tabelle ordnet Arbeit für den Projektstart zu. Vorgesehene Paketnamen beschreiben mögliche öffentliche Schnittstellen. Die Entscheidung über Veröffentlichung, Quell-Repository und Versionierung fällt, sobald ein konkreter Verbraucher sie benötigt.

| Gegenstand | Zuständigkeit beim Start | Anlass für eine neue Entscheidung |
|---|---|---|
| GitHub-Organisation `wombrix` | Michi verwaltet die Organisation über `mike4git`. Die Organisation ist Eigentümerin der Projekt-Repositories. | Ein weiteres Repository wird angelegt, wenn seine Aufgabe und Pflege im Rahmen einer Auslagerung vereinbart sind. |
| Hauptanwendung `wombrix/core` | Hier liegen Symfony-Backend, Vue-Frontend, eingebaute Integrationen, Tests, Issues, CI, Release- und Deployment-Dateien. | Eine konkret benannte externe Anwendung benötigt einen Teil unabhängig vom Core-Lebenszyklus. Die Hauptanwendung bleibt im Core. |
| Symfony-Bundle `wombrix/widget-bundle` (Composer) | Core-seitige Integration und erste Anwendungsfälle liegen im Core. Das Bundle ist als spätere Integrationshilfe für externe Symfony-Anwendungen vorgesehen. | Eine konkrete externe Symfony-Anwendung soll Widgets anbieten und benötigt installierbare Symfony-Verdrahtung, etwa für Konfiguration oder Services. |
| PHP-SDK `wombrix/sdk` (Composer) | PHP-Code für aktuelle Integrationen liegt im Core. | Mehrere PHP-Integrationen benötigen gemeinsame, frameworkunabhängige Logik. Ein Symfony-Bundle kann das SDK als Abhängigkeit verwenden. |
| JavaScript-SDK `@wombrix/sdk` (npm) | Der Core implementiert den jeweils benötigten JavaScript-Vertrag intern. | Ein unabhängig entwickeltes Widget benötigt eine dokumentierte, versionierte Schnittstelle zum Core. |
| Vue-Komponenten `@wombrix/ui` (npm) | Gemeinsam verwendete Vue-Komponenten gehören in das Core-Frontend. | Ein separat entwickeltes Widget soll dieselben Komponenten als installierbare Abhängigkeit nutzen. |
| Widget-Katalog `wombrix/widget-catalog` | Katalogeinträge, zugehörige Validierung und Darstellung werden im Core gepflegt. | Dritte sollen Einträge unabhängig von einem Core-Release veröffentlichen können. Dann wird entschieden, welche Katalogdaten und Prüfungen ausgelagert werden. |
| Container-Image `ghcr.io/wombrix/core` | Dockerfile, Build und Veröffentlichung gehören zu `wombrix/core`. GHCR ist das Veröffentlichungsziel. Der Pi bezieht das freigegebene ARM64-Image. | Ein neues Image mit eigener Betriebsaufgabe oder eigenem Releasezyklus erfordert eine Entscheidung über Zuständigkeit und Quelle. |
| Dokumentation und `docs.wombrix.dev` | README sowie Benutzer- und Technikdokumentation werden in `wombrix/core` gepflegt. Die Handbücher liegen unter `docs/`. | Sobald die Domain verfügbar ist, kann eine Website aus diesen Quellen veröffentlicht werden. Auch eine Wiki-Ansicht kann daraus entstehen. Die Wahl des Publikationskanals ändert die Zuständigkeit für den Inhalt nicht. |

## Anwendung auf konkrete Wünsche

- **„Baue einen Widget-Titel mit einem Aktionsmenü.“** Issue, Vue-Komponente, Tests und Anleitung gehören nach `wombrix/core`. Auch die Wiederverwendung in einem zweiten eingebauten Widget bleibt Core-Arbeit.
- **„Mein separat veröffentlichtes Widget soll euer Aktionsmenü importieren.“** Erfasse den Bedarf im Core-Issue. Kläre mit Michi, ob `@wombrix/ui` jetzt veröffentlicht werden soll, welche Komponenten öffentlich werden und wo der Quellcode gepflegt wird.
- **„Nimm eine neue App in den Katalog auf.“** Der Eintrag gehört heute in den Core. Erst der Wunsch nach einem unabhängigen Veröffentlichungsablauf für Einreichungen begründet die Auslagerungsentscheidung.

## Vorgehen bei einer Auslagerung

1. Benenne im Issue den konkreten Verbraucher, die benötigte Schnittstelle und den Grund für eine unabhängige Veröffentlichung.
2. Schlage den kleinsten sinnvollen Umfang vor. Halte Quell-Repository, Paketname oder anderes Veröffentlichungsziel, Zuständigkeit für Releases und Kompatibilität zum Core getrennt fest. Ein eigenständig versioniertes Paket kann je nach Entscheidung weiterhin aus dem Core-Repository gebaut werden.
3. Hole Michis Entscheidung über diese Grenze ein. Aktualisiere diese Zuordnung oder verweise auf ein nachfolgendes ADR. Lege neue Repositories, Paketgerüste und Veröffentlichungsworkflows erst auf dieser Grundlage an.
4. Überführe Implementierung, Tests und zugehörige Dokumentation gemeinsam. Verknüpfe Core- und Ziel-Issues und prüfe die Integration über die veröffentlichte Schnittstelle.

## Terminologie und weiterführende Entwürfe

Die Artefaktnamen und Veröffentlichungsgrenzen in diesem ADR behalten ihre Bedeutung. „Widget“ bezeichnet hier je nach Beispiel eine technische Integration oder einen darstellbaren Inhalt. Für Workspace-Bausteine gilt die Terminologie im [Glossar](../glossary.md). Der in diesem ADR genannte Widget-Katalog betrifft die Pflege und Veröffentlichung von Katalogeinträgen. Der [Entwurf zur Brix-Registrierung](adr-0003-brix-registrierung.md) beschreibt Registry und Benutzersicht. Der [Entwurf zu Integrationsgrenzen](adr-0002-integrationsgrenzen.md) ergänzt die Repository-Sicht um eine vorgeschlagene Modulgrenze.
