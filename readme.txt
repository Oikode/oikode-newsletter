=== Oikode Newsletter ===
Contributors: oikode
Tags: newsletter, subscribers, campaigns, double opt-in
Requires at least: 6.4
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv3 or later

Newsletter-Verwaltung: Abonnenten mit Double-Opt-in, Gruppen, Mail-Vorlagen, Kampagnen mit Versand-Queue und Tracking.

== Description ==

* Abonnenten mit Double-Opt-in (Token-Bestätigung), Gruppen (öffentlich/privat)
* Mail-Vorlagen und Kampagnen mit Versand-Queue (Cron, Batch-Größe einstellbar)
* Geplante Kampagnen, Open-/Click-Tracking, Bounce-Handling
* Shortcodes [oknl_subscribe] / [oknl_unsubscribe], Gutenberg-Block
* Integration mit oikode-forms (Anmelde-Checkbox, Gruppen-Zuordnung)
* Import: CSV/XLSX, MailPoet

== Installation ==

1. ZIP hochladen und aktivieren
2. Anmelde- und Abmeldeseite werden automatisch angelegt
3. Unter „Oikode Newsletter" Gruppen und Vorlagen anlegen

== Changelog ==

= 1.0.0 =
* Erstes stabiles Release.
* Fix: Klick-Tracking leitet jetzt korrekt auf externe URLs weiter.
* Fix: Kampagnen-Status berücksichtigt unklare Zustellungen (needs_review).

= 0.9.0 =
* Komplette deutsche Uebersetzung (325 Strings, de_DE + de_DE_formal)
* Betreff unterstuetzt Platzhalter ({{first_name}}, {{site_name}}, …) — Hinweise im UI
* Statistik-Spalte in der Newsletter-Uebersicht (geoeffnet/gesendet, Rate, Klicks, Bounces)
* Mediathek-Anhaenge pro Kampagne
* Editor-Vorschau: Blob-URL statt document.write, Fehleranzeige, Platzhalter werden aufgeloest
* Massenaktionen: Abonnenten (Status/Gruppen/loeschen), Gruppen, Vorlagen, Kampagnen, Verlauf
* Neue Seite „Oikode Plugins" (Familie, Status-Badges, Integrations-Uebersicht)
* Einheitlicher Seitenkopf + vereinheitlichte Menue-Reihenfolge

= 0.1.0 =
* Erste Version

Hinweis: Der Code wurde mit Hilfe von KI erstellt und wird vor dem Produktiveinsatz geprüft.
