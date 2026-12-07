# Arbeiten an WomBrix Core

WomBrix ist ein selbst gehosteter Web-Desktop für bestehende Webanwendungen und Widgets. Dieses Repository enthält die Hauptanwendung und alles, was zu ihrem Testen, Dokumentieren und Ausliefern gehört.

## Product Vision and Architectural Alignment

WomBrix is developed according to its documented product vision, functional concepts and architectural principles.

Before proposing, planning or implementing changes, agents must consult the relevant project documentation:

- `docs/vision.md` — Product vision and fundamental product principles.
- `docs/concept.md` — Functional concepts and product capabilities.
- `docs/glossary.md` — Canonical project terminology.
- [`docs/architecture/`](docs/architecture/) — Architectural decision records.

Consult the architecture overview and roadmap once they exist.

All proposed changes must be consistent with the documented product vision and accepted architectural decisions.

Potential conflicts must be identified and explicitly addressed before implementation.

Agents must not silently redefine the product vision, introduce new architectural principles or invalidate accepted architectural decisions.

## Separation of Product Vision, Concept and Implementation

A documented product vision describes the intended direction of the product. It does not constitute an implementation request.

Documented concepts, ideas and potential capabilities must not automatically result in:

- Source code changes.
- New dependencies.
- Infrastructure changes.
- Database migrations.
- Implementation issues.
- Pull requests.
- Releases or deployments.

Feature planning and implementation each require an explicit mandate. A request to review or publish concept documentation authorizes the corresponding documentation review or pull request. It does not authorize feature planning or implementation.

During conceptual work, agents should focus on analysis, clarification, documentation, architectural alternatives and the identification of open questions.

## Decision Management

Clearly distinguish between:

- Established product principles.
- Accepted architectural decisions.
- Proposed architectural decisions.
- Conceptual ideas.
- Assumptions.
- Open questions.
- Implementation requirements.

Do not present proposals or assumptions as accepted decisions.

Significant architectural decisions must be documented using Architectural Decision Records.

## Documentation as a First-Class Artifact

Project documentation is an integral part of the product.

Documentation must be maintained alongside the implementation and remain consistent with the actual state of the application.

Avoid unnecessary duplication between documentation files. Reference authoritative documents instead.

The product vision must remain independent of specific implementation technologies wherever possible.

## Autonomous and Incremental Implementation

Once an implementation scope has been explicitly approved, agents are expected to proceed autonomously within that scope.

- Do not introduce redundant approval steps.
- Prefer working software over speculative conceptual completeness.
- Resolve reversible implementation decisions independently.
- Validate experimental questions through implementation.
- Defer questions that are irrelevant to the current increment.
- Continue independent work when individual tasks are blocked.
- Deliver small, usable and deployable increments as early as possible.
- Feed practical findings back into the project documentation and architecture.

An unresolved conceptual question is not an implementation blocker unless it prevents a correct, secure or reasonably reversible implementation.

Existing security requirements, repository policies, mandatory reviews and quality gates must not be bypassed.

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
