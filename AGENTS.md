# AGENTS.md – Habaneando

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

- **Branch:** Arbeite auf `feature/abo-flow`, nie direkt auf dem Hauptbranch.
  Vor dem Start prüfen, auf welchem Branch du bist.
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
  Preise, Startdatum, Verlängerung und Kündigung. Neue Tests kommen nach `tests/Agents/`
  (siehe „Agent-Tests“).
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

## Git & Abnahme

- Agenten dürfen **Branches anlegen** und **veröffentlichen** (`git push -u` eines Branches),
  aber **niemals committen**, mergen, rebasen, Pull Requests mergen oder deployen. Committen macht nur Jenny
  nach eigener Durchsicht.
- Nichts verwerfen: kein `git reset --hard`, `git checkout -- …`, `git clean`, `git stash` ohne Rückfrage.
- Am Ende jedes Arbeitspakets:
  1. Übersicht aller geänderten/neuen Dateien mit je einem Satz, was und warum
  2. Was getestet wurde und mit welchem Ergebnis
  3. **Vorschlag für die Commit-Nachricht** (Deutsch, erste Zeile ≤ 72 Zeichen, darunter Stichpunkte)
  4. Dann **anhalten und auf Jennys Freigabe warten**
- Ein Arbeitspaket gilt erst als fertig, wenn Jenny es abgenommen hat.

## Was Agenten selbst dürfen und was nicht

🟢 **Ohne Rückfrage**
- Code auf dem vereinbarten Feature-Branch schreiben und ändern
- Lokal in Docker arbeiten: Migrationen auf der **lokalen** DB, Seeder, `php artisan test`, Stripe-**Sandbox**,
  Mailpit, Stripe-Testkarten, `stripe listen` lokal
- Eigene Tests schreiben und ausführen (siehe „Agent-Tests“)
- Erkenntnisse in den Briefing-Dateien unter `docs/` nachtragen (Checkboxen, Ist-Stand, Änderungslog)

🟡 **Erst fragen**
- Neue Pakete (`composer require`, `npm install <paket>`) oder Versionsänderungen
- Migrationen, die **bestehende** Tabellen ändern oder Daten umschreiben (neue Tabellen anlegen ist 🟢)
- Änderungen an Login, Rechten/Policies, Zahlungs- oder Preislogik, die vom Briefing abweichen
- Änderungen an gemeinsamem Buchungscode für Events, Einzelkurse oder Probestunde
- Alles, wo das Briefing unklar ist oder sich widerspricht – nicht raten
- Wenn ein Schritt deutlich länger dauert als gedacht oder ein Umbau größer wird als geplant

🔴 **Niemals**
- committen, mergen, deployen, Befehle gegen Prod-Server oder Prod-Datenbank
- `.env`-Dateien ändern oder Secrets/Keys lesen, ausgeben oder in Code, Markdown, Logs, Tests schreiben
  (fehlt ein Wert in `.env`: Jenny sagen, welche Variable sie eintragen muss)
- Stripe **Live**-Modus oder echte E-Mail-Versender verwenden
- Dateien außerhalb dieses Projektordners anfassen
- Bestehende Tests löschen oder abschwächen, damit sie grün werden

## Sicherheit (Pflicht bei allem rund um Zahlung, Konto und Abo)

- **Stripe-Webhooks** prüfen immer die Signatur (`STRIPE_WEBHOOK_SECRET`) und sind **idempotent**
  (dasselbe Event darf nichts doppelt anlegen; Event-ID oder Unique-Index speichern).
- Buchung/Mitgliedschaft wird erst durch den **verifizierten Webhook** bestätigt, nicht durch den Aufruf einer Success-Seite.
- **Preise und Tarife kommen nur vom Server** (DB/Config), nie aus Formularwerten oder Query-Parametern.
- **Keine Secrets im Frontend oder im Repo.** Im Browser darf höchstens der Publishable Key (`pk_…`) landen.
  Stripe-Keys über `config/services.php` lesen, nicht per `env()` im Code.
- **Keine IBAN/Kontodaten im Klartext** in unserer Datenbank. Bankdaten erfasst Stripe (SEPA-Lastschrift über Stripe).
- Jeder Kunde sieht und ändert **nur seine eigenen** Daten, Abos und Buchungen (Policies/Abfragen auf den eingeloggten Kunden einschränken).
- Formulare mit CSRF-Schutz und serverseitiger Validierung; Rate-Limit auf Anmelde-/Buchungs-Endpunkte, wo sinnvoll.
- Fehlermeldungen zeigen Kunden keine technischen Details (Stacktraces, Stripe-Fehlertexte 1:1).

## Agent-Tests

- Agenten legen eigene Tests **nur** unter **`tests/Agents/`** ab (Namespace `Tests\Agents`).
- Der Ordner steht in `.gitignore` und wird nie committet.
- Ausführen mit `php artisan test tests/Agents` (gehört nicht zu den Standard-Testsuites in `phpunit.xml`).
- Bestehende Tests unter `tests/Feature` und `tests/Unit` bleiben, wie sie sind; dort nur nach Rückfrage etwas ergänzen.
- Diese Regel gilt ab jetzt. Bereits committete Tests (z. B. `tests/Feature/AboAnmeldungTest.php`
  auf `feature/abo-flow`) nicht verschieben, ohne zu fragen.
