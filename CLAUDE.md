# CLAUDE.md – Habaneando

## Projekt

Website der Salsa-Tanzschule Habaneando (habaneando.com) in Speyer.
Laravel-App mit PostgreSQL und Stripe. Inhaberin und Ansprechpartnerin: Katy.
Betreut von AKENI GmbH (Jenny, Nils).

Kommunikation mit mir (Jenny) auf **Deutsch**. Ich bin keine Vollzeit-Entwicklerin:
Erklär Entscheidungen kurz und verständlich, bevor du größere Umbauten machst.

## Aktueller Schwerpunkt: Abomodell

Alles zum Abomodell (Club-Mitgliedschaft) steht in **`docs/abomodell/ABOMODELL.md`**.
Diese Datei ist die verbindliche Spezifikation und das Gedächtnis zwischen den Sitzungen.

- Zu Beginn jeder Sitzung `ABOMODELL.md` lesen, besonders Abschnitt 3 (Ist-Stand),
  9 (Offene Fragen) und 11 (Umsetzungsphasen).
- **R-xx** sind festgelegte Anforderungen. **Q-xx** sind offen – dort gilt die Standardannahme.
  Weicht etwas davon ab: nachfragen, nicht raten.
- Nach jedem erledigten Schritt: Checkbox in Abschnitt 11 abhaken, Erkenntnisse zum Code
  in Abschnitt 3 ergänzen, Eintrag im Änderungslog (Abschnitt 14).
- Immer nur **eine Phase pro Sitzung**. Am Ende kurz zusammenfassen, was erledigt ist und was als Nächstes kommt.
- Designvorlagen: `docs/abomodell/entwurf-website.jpg` (Ablauf der Buchungsstrecke) und
  `docs/abomodell/papierformular.jpg` (Preise, Felder). Optisch an den **bestehenden** Look der
  Website anpassen, nicht 1:1 nachbauen.

## Regeln

- **Branch:** Arbeite auf `feature/abomodell`, nie direkt auf dem Hauptbranch.
  Vor dem Start prüfen, auf welchem Branch du bist.
- **Commits:** Kleine Commits pro abgeschlossenem Schritt, Commit-Nachricht auf Deutsch.
  Nicht pushen, ohne dass ich es sage.
- **Produktion:** Niemals Befehle gegen die Prod-Datenbank oder den Prod-Server ausführen
  (kein `migrate`, kein Deployment). Migrationen nur lokal. Prod macht Jenny bzw. Nils.
- **Zugangsdaten:** Stripe-Keys und andere Secrets stehen nur in `.env`. Niemals in Code,
  Markdown, Commits oder Ausgaben schreiben. Nur Stripe-**Testmodus** verwenden.
- **Bestehende Funktionen:** Events, Workshops, Schnupperstunde und Einzelkurse laufen weiter über
  die bestehende Einmalzahlung. Diese Abläufe nicht kaputt machen; vor Änderungen an gemeinsamem
  Buchungscode prüfen, was alles darüber läuft.
- **Mitgliederrabatt auf Events:** nicht verändern, nur dokumentieren, was im Code existiert.
- **Migrationen:** Neue Migrationen nur, wenn nötig, mit sauberem `down()`.
  Die alte Migration `2024_01_09_105500_create_ticket_types_table` nicht anfassen, bis Q-12 geklärt ist.
- **Tests:** Vor dem Abschluss eines Schritts die vorhandenen Tests ausführen (Befehl aus
  `composer.json` / `phpunit.xml` ermitteln). Für neue Abo-Logik Tests ergänzen, vor allem für
  Preise, Startdatum, Verlängerung und Kündigung.
- Unklare Anforderung oder riskanter Eingriff (Datenverlust, Zahlungslogik): **erst fragen**.

## Lokale Umgebung

- Lokal und Prod laufen auf Postgres 18 (Prod-Upgrade am 27.11.2026). Lokal: `postgres:18-alpine`,
  Volume `pgdata18`. Dumps mit `pg_dump` 18 (Homebrew `postgresql@18`) erstellen.
- Prod-Dump einspielen: Schema leeren (`DROP SCHEMA public CASCADE; CREATE SCHEMA public …`),
  dann `pg_restore --no-owner --no-acl` im DB-Container. Kein Umweg über SQL mehr nötig,
  solange der Dump mit `pg_dump` ≤ 18 erstellt wurde.
- Migrationen auf Prod laufen nur als `doadmin` (der App-Nutzer darf keine Tabellen ändern).
- Stripe-Webhooks lokal über die Stripe CLI (`stripe listen --forward-to …`).
  Das Webhook-Secret kommt in `.env`.

## Weitere offene Punkte (nicht Teil des Abomodells)

Nur bei Bedarf anfassen, wenn ich es sage:
- Bug: Anmeldung beim Mittelstufe-Kurs (M2) funktioniert nicht
- Mehrfachanmeldungen (ClickUp-Ticket auf „Review“)
- Kursname statt Code in der Stripe-Beschreibung (ClickUp-Ticket auf „Review“)

Bug 1 und 2 betreffen denselben Buchungscode wie das Abomodell – wenn du dort etwas findest, sag Bescheid.
