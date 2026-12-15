# Visuelle Prüfung der Bearbeitung

Playwright mit Chromium, Vite-Einstiegspunkt `/`, lokaler Beispieldatensatz über eine abgefangene Workspace-Antwort. Die Aufnahmen zeigen die Anwendungsoberfläche ohne serverseitiges Logout-Formular. Der Browserlauf schreibt keine Produktivdaten.

Jeweils 1920, 1440, 1280, 1024, 768 und 390 px bei 900 px Höhe, Kompakt und WomBrix, Deutsch und Englisch. Pro Kombination wurden Tabformular, Katalog, Link-Editor mit Brix-Einstellungen, Markdown und Workspace-Einstellungen aufgenommen. Verglichen wurden die Scroll- und Innenbreiten von Dokument, Editor, Werkzeugleiste und Einstellungen. Vorher beanspruchten die Einstellungen bei 390 px auf Deutsch 446 px und auf Englisch 415 px. Nachher trat in diesen Messungen kein horizontaler Überlauf auf.

| Ansicht | WomBrix DE 1440 px | Kompakt EN 390 px |
| --- | --- | --- |
| Einstellungen | [Vorher](before-wombrix-de-1440-settings.png) · [Nachher](after-wombrix-de-1440-settings.png) | [Vorher](before-compact-en-390-settings.png) · [Nachher](after-compact-en-390-settings.png) |
| Tabs, Katalog und Links | [Vorher](before-wombrix-de-1440-editor.png) · [Nachher](after-wombrix-de-1440-editor.png) | [Vorher](before-compact-en-390-editor.png) · [Nachher](after-compact-en-390-editor.png) |
| Brix-Layout und Markdown | [Vorher](before-wombrix-de-1440-markdown.png) · [Nachher](after-wombrix-de-1440-markdown.png) | [Vorher](before-compact-en-390-markdown.png) · [Nachher](after-compact-en-390-markdown.png) |

Zusätzlich bei 390 px in beiden Sprachen und Designs geprüft wurden die Auswahl durch Klick in die Designvorschau, Verwerfen, ZIP-Auswahl, der initiale Fokus auf Abbrechen und Escape im [Importdialog](confirm.png). Der eigentliche Import einschließlich Fehlerfällen ist separat durch die automatisierten Tests abgedeckt.
