# Qualitätsstandard für PHP, Symfony und Vue

Version 1.0. Dieser Standard gilt für den selbst entwickelten Produktivcode der im Repository eingesetzten Technologien. Das Projekt hält Quellverzeichnisse, Werkzeugversionen, Prüfbefehle und Handbuchpfade in seiner versionierten Konfiguration oder Entwicklungsdokumentation fest.

## 1. Verbindlich: 100 % C1-Zweigabdeckung

- Führe für jede Entscheidung jeden vom Coverage-Werkzeug erfassten Zweig mindestens einmal aus. Prüfe dabei mit aussagekräftigen Assertions das erwartete Verhalten. Bei einer Grenze wie `anzahl >= limit` teste insbesondere Gleichheit sowie Werte unmittelbar unter und über der Grenze.
- Erfasse Backend und Frontend getrennt. Beziehe auch Produktivdateien ein, die kein Test lädt. Berücksichtige in Vue Komponenten, Composables und eigene JS-/TS-Module. Ordne die Messung über Source Maps den Quelldateien zu.
- Die CI akzeptiert den C1-Nachweis, wenn im vereinbarten Messbereich exakt **null Zweige ungetestet** sind. Vergleiche die absoluten Zähler. Ein gerundeter Prozentwert, reine Zeilenabdeckung oder ein Lauf ohne verwertbaren Report genügen dafür nicht. Enthält ein Bereich tatsächlich keine messbaren Zweige, kennzeichne ihn gesondert.
- Für PHP eignen sich PHPUnit und Xdebug mit aktivierter Branch-/Path-Erfassung. Prüfe die **Branch-Zähler** im erzeugten Bericht. PCOV liefert Zeilenabdeckung. Für Vue eignet sich Vitest mit einem zur Projektversion passenden Coverage-Provider und einer expliziten Auswahl der Produktivquellen.
- Dokumentiere begründete Ausschlüsse zentral, etwa für Fremdcode oder generierte Dateien. Bestehende Lücken in übernommenen Projekten bleiben als solche sichtbar. Berichte einen Teillauf über geänderte Dateien ausdrücklich als Teillauf.

## 2. Qualitätsziel: möglichst 100 % im Mutationstest

Erreiche möglichst alle erzeugten Mutanten mit Tests und erkenne möglichst jede fachlich wirksame Mutation. Halte die beiden Kennzahlen auseinander:

| Kennzahl | Frage | Ziel |
|---|---|---|
| Mutation Coverage | Erreicht mindestens ein Test den mutierten Code? | Möglichst 100 % |
| Mutation Score | Welchen Anteil der bewertbaren Mutanten erkennt die Testsuite laut Werkzeug, einschließlich ungetesteter Mutanten im Nenner? | Möglichst 100 % |

- Nutze für PHP beispielsweise Infection und für unterstützte Vue-/JS-/TS-Quellen StrykerJS. Bei Infection berichte **Mutation Code Coverage** und den gesamten **MSI**. Der zusätzliche *Covered Code MSI* betrachtet nur erreichte Mutanten. Bei Stryker berichte den gesamten *Mutation Score* und die Anzahl *NoCoverage*. Benenne die tatsächlich mutierten Quellen, insbesondere bei Vue-Single-File-Components.
- Untersuche jeden neuen überlebenden Mutanten. Überlebt etwa die Änderung von `>=` zu `>`, prüfe, ob ein Test für den exakten Grenzwert das Ergebnis absichert. Ist die Mutation im zulässigen Wertebereich nachweislich äquivalent, begründe das konkret.
- Halte überlebende und ungetestete Mutanten sowie Timeouts oder Werkzeugfehler getrennt sichtbar. Fehlen verwertbare Mutanten oder ein vollständiger Lauf, kennzeichne das Ergebnis entsprechend.
- Verwende den projektspezifisch vereinbarten Mindestscore als CI-Schwelle. Das Entwicklungsziel bleibt 100 %. Senke Schwellen oder beschränke Mutatoren und Messbereich nur aufgrund einer dokumentierten fachlichen Entscheidung.

## 3. Entwurf und Testpraxis

- Wende SOLID und besonders Separation of Concerns an. Halte in Symfony HTTP-Verarbeitung, fachliche Entscheidungen und Persistenz getrennt, wenn sie sich unabhängig ändern. Trenne in Vue Darstellung, Zustandsverwaltung und externe Zugriffe dort, wo die Trennung Verhalten verständlicher oder testbarer macht.
- Setze Design Patterns ein, wenn sie ein konkretes Problem vereinfachen. Eine Strategy lohnt sich beispielsweise, wenn mehrere fachlich unterschiedliche Verfahren denselben Vertrag erfüllen.
- Teste Fachregeln mit schnellen Unit-Tests, Symfony-Verdrahtung und Datenbankverhalten mit passenden Integrationstests sowie Vue-Interaktionen über sichtbare Ergebnisse und Ereignisse. Sichere Bugfixes mit einem Regressionstest ab, der am fehlerhaften Stand scheitert.
- Führe die im Projekt vorgesehenen Prüfungen für Coding-Standard, statische Analyse, Typen und Architekturgrenzen aus. Nutze die vorhandenen Composer- und Paketmanager-Skripte, damit lokal und in der CI dieselben Regeln gelten.

## 4. Dokumentation und Abnahme

- Prüfe bei jedem Feature und Bugfix das technische Handbuch und das Benutzerhandbuch. Pflege betroffene Abschnitte im selben PR. Erkläre im Benutzerhandbuch Bedienung und sichtbares Verhalten. Beschreibe im technischen Handbuch geänderte Verträge, Konfiguration, Architektur und Betrieb. Hat die Änderung für eine Zielgruppe keine Auswirkung, genügt im PR eine kurze Begründung.
- Berichte pro betroffenem Stack die ausgeführten Checks, abgedeckte und gesamte Zweige sowie Mutationsergebnis und offene Befunde. Verlinke die CI-Berichte und geänderten Handbuchabschnitte. Fehlende Messungen bleiben als offen gekennzeichnet.

## Referenzen

[PHPUnit: Code Coverage](https://docs.phpunit.de/en/12.5/code-coverage.html) · [Vitest: Coverage](https://vitest.dev/guide/coverage.html) · [Infection: CI und Metriken](https://infection.github.io/guide/using-with-ci.html) · [Stryker: Mutantenstatus und Metriken](https://stryker-mutator.io/docs/mutation-testing-elements/mutant-states-and-metrics/)
