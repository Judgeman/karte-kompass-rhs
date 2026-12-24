# Karte Kompass RHS

Web-App zum Üben von Koordinaten, Karte und Kompass. Benutzer melden sich an, lösen Aufgaben in verschiedenen Kategorien und sammeln Punkte. Admins verwalten Kategorien und Aufgaben im Browser.

## Aufgabentypen

| Typ | Was Benutzer tun |
| --- | --- |
| Auswahlfrage | Eine von bis zu sechs Antworten wählen |
| Zahl eingeben | Zum Beispiel eine Entfernung aus dem Maßstab berechnen |
| Koordinaten ablesen | Koordinaten eines markierten Punkts eintippen (Dezimalgrad, Grad/Minuten oder Grad/Minuten/Sekunden) |
| Punkt auf der Karte setzen | Einen gesuchten Punkt auf der Karte anklicken |
| Peilung mit dem Kompass | Kompass auf der Karte drehen und die Marschrichtungszahl ablesen |

Punkte gibt es pro Aufgabe einmal, bei der ersten richtigen Lösung. Fehlversuche kosten nichts. Ändert ein Admin später die Punktzahl, bleiben bereits gesammelte Punkte unverändert.

## Einrichten

Voraussetzungen: PHP 8.3 oder neuer mit `pdo_sqlite` oder `pdo_mysql`, dazu Composer. Node.js wird nicht gebraucht.

```sh
composer setup               # Abhängigkeiten, .env, Schlüssel, Datenbank
php artisan db:seed          # optional: Beispielkategorien und -aufgaben
composer dev                 # http://localhost:8000
```

### Admin werden

Zuerst auf der Webseite registrieren, dann:

```sh
php artisan app:make-admin deine@adresse.de
```

Danach erscheint in der Navigation der Punkt „Verwaltung“.

### Tests

```sh
composer test
```

## Auf einem Server betreiben

- Das Webverzeichnis muss auf `public/` zeigen, nicht auf das Projektverzeichnis.
- In `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…` und `SESSION_SECURE_COOKIE=true`.
- Für MySQL oder MariaDB `DB_CONNECTION=mysql` und die `DB_…`-Werte setzen, dann `php artisan migrate --force`.

### Karten

Die Kartenbilder lädt der Browser der Benutzer direkt von OpenStreetMap, dabei wird ihre IP-Adresse dorthin übertragen (für die Datenschutzerklärung wichtig). Ein anderer Anbieter lässt sich in `.env` über `MAP_TILE_URL`, `MAP_ATTRIBUTION` und `MAP_MAX_ZOOM` eintragen. Es gelten die [Nutzungsregeln von OpenStreetMap](https://operations.osmfoundation.org/policies/tiles/).

## Noch nicht enthalten

- Passwort vergessen und E-Mail-Bestätigung (braucht einen Mailserver)
- UTM/MGRS-Koordinaten
- Missweisung: Peilungen beziehen sich auf geografisch Nord
