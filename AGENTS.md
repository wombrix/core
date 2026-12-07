# Arbeiten an WomBrix Core

WomBrix ist ein selbst gehosteter Web-Desktop für bestehende Webanwendungen und Widgets. Dieses Repository enthält die Hauptanwendung und alles, was zu ihrem Testen, Dokumentieren und Ausliefern gehört.

## Vor der Umsetzung

- Ordne jeden Featurewunsch anhand von [ADR-0001](docs/architecture/adr-0001-artefakte-und-repositories.md) einem Quell-Repository und einem betroffenen Artefakt zu. Das ADR ist maßgeblich für Paketgrenzen und Auslagerungen.
- Wende bei PHP-, Symfony- und Vue-Änderungen den [gemeinsamen Qualitätsstandard](docs/standards/php-symfony-vue.md) an. Verwende die Prüfbefehle und Werkzeugversionen des jeweiligen Checkouts.
- Prüfe, ob bereits ein passendes Issue existiert. Erfasse andernfalls den Wunsch als Issue mit Ziel, betroffenen Artefakten und überprüfbaren Akzeptanzkriterien. Teile größere Wünsche in unabhängig prüfbare Änderungen auf.

## Vom Issue bis zum Betrieb

- Implementiere Änderungen auf einem Branch und verknüpfe den PR über `Closes #<Nummer>` mit dem Issue. Prüfe bei Features und Bugfixes Benutzerhandbuch und technisches Handbuch. Aktualisiere die betroffenen Abschnitte im selben PR.
- Weise Testergebnisse und Coverage pro betroffenem Stack aus. Die verbindliche C1-Schwelle und der angestrebte Mutation Score ergeben sich aus dem gemeinsamen Standard. Verwende die vorgesehenen CI-Checks und verlinke deren Berichte.
- Nutze für reguläre Feature- und Release-PRs den eingerichteten Auto-Merge nach erfolgreichen Pflichtprüfungen. Kennzeichne Fehlerkorrekturen, neue Funktionen und inkompatible Änderungen gemäß der Commit-Konvention des Release-Workflows, damit SemVer und Release Notes das ausgelieferte Verhalten abbilden.
- Der Release-Workflow baut das ARM64-Image für den Raspberry Pi 5. Der Deployment-Dienst auf dem Pi übernimmt die freigegebene Version per Digest und prüft sie per HTTP. Unterscheide im Abschlussbericht zwischen veröffentlichtem Release und nachgewiesen erfolgreichem Deployment.

## Wann Michi entscheidet

Triff reversible technische Entscheidungen innerhalb der dokumentierten Architektur selbst. Nutze bestehende Berechtigungen für vereinbarte Routineoperationen. Frage Michi, wenn eine offene Produktentscheidung das Nutzerverhalten wesentlich verändert oder ein Auftrag eine neue Paket-, Repository- oder Veröffentlichungsgrenze erfordert. Halte in diesem Fall den Bedarf, die betroffenen Verbraucher und deine Empfehlung im Issue fest. Nach der Entscheidung aktualisiere das ADR, bevor du die Auslagerung umsetzt.
