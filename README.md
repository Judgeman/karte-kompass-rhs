# Karte Kompass RHS

Web-App zum Üben von Koordinaten, Karte und Kompass. Benutzer melden sich an, lösen Aufgaben in verschiedenen Kategorien und sammeln Punkte. Admins verwalten Kategorien, Aufgaben, Zugänge und den E-Mail-Versand im Browser.

## Aufgabentypen

| Typ | Was Benutzer tun |
| --- | --- |
| Auswahlfrage | Eine von bis zu sechs Antworten wählen |
| Zahl eingeben | Zum Beispiel eine Entfernung aus dem Maßstab berechnen, auf Wunsch mit Karte und digitalem Lineal |
| Koordinaten ablesen | Koordinate eines markierten Punkts eintippen, als UTMREF oder in Grad |
| Punkt auf der Karte setzen | Einen gesuchten Punkt auf der Karte anklicken |
| Peilung mit dem Kompass | Kompass auf der Karte drehen und die Marschrichtungszahl ablesen |
| Ziel im Gelände finden | Mit dem Smartphone zum Zielpunkt gehen, die App prüft per GPS |

### Geländeaufgaben

Benutzer bekommen entweder eine Zielkoordinate oder einen Ausgangspunkt mit Marschrichtung und Entfernung. Am Ziel tippen sie auf „Ich bin am Ziel“. Weder das Ziel noch der eigene Standort erscheinen auf der Karte. Die Zielstelle können sich Benutzer mit einem Fähnchen merken. Es bleibt samt Kartenausschnitt nur im Browser gespeichert, und die App verrät nicht, ob es richtig steht.

- Die Standortabfrage funktioniert nur über **HTTPS** (Vorgabe der Browser).
- Gespeichert wird nur der Abstand zum Ziel, nicht der Standort.
- Ist das GPS ungenauer als die erlaubte Abweichung (mindestens 25 m), zählt der Versuch nicht. Auch fehlender Empfang kostet keine Punkte.
- Marschrichtungen beziehen sich auf geografisch Nord. Die Missweisung zu berücksichtigen gehört zur Übung. Eine Lösungshilfe zeigt die umgerechnete Kompasszahl und kostet Punkte. Missweisung und Preis stehen in der Aufgabe. Den aktuellen Wert für andere Orte liefert der [Rechner der NOAA](https://www.ngdc.noaa.gov/geomag/calculators/magcalc.shtml).
- Wer es darauf anlegt, kann dem Browser einen falschen Standort vorgeben. Das lässt sich in einer Web-App nicht verhindern.

Bei Kartenaufgaben wählt der Admin das Gitter: UTMREF (Standard) oder Grad und Minuten.

### Punkte

Punkte gibt es pro Aufgabe einmal, bei der ersten richtigen Lösung. Jeder Fehlversuch senkt die Punkte, die für diese Aufgabe noch möglich sind, um den eingestellten Abzug, höchstens bis 0. Punkte aus anderen Aufgaben bleiben unberührt. Dieselbe falsche Antwort kostet nur einmal, unlesbare Eingaben kosten nichts. Ändert ein Admin später die Punktzahl, bleiben bereits gesammelte Punkte unverändert.

Unter „Verwaltung → Benutzer“ zeigt eine Rangliste, wer die meisten Punkte hat und welche Abzeichen dazugehören. Nur Admins sehen sie. Dort setzt ein Admin auch Punkte, Antworten und genutzte Lösungshilfen eines Benutzers nach einer Bestätigung zurück. Danach sind alle Aufgaben wieder offen.

### Bestenlisten

Unter „Verwaltung → Bestenlisten“ wählt ein Admin Personen aus und bekommt einen Link zum Teilen. Wer ihn kennt, sieht ohne Anmeldung Namen, Punkte und Anzahl der Abzeichen dieser Personen (für die Datenschutzerklärung wichtig). Mit „Nur für angemeldete Benutzer“ braucht man zusätzlich ein Konto. Auf Wunsch steht dabei, auf welchem Platz sie unter allen freigegebenen Konten sind. Von den übrigen Benutzern verrät die Seite nur die Anzahl. Der Link lässt sich jederzeit aus- und wieder einschalten.

### Zugang

- **Mit Einmal-Code:** Unter „Verwaltung → Benutzer“ Codes erstellen und weitergeben, auch als Link, QR-Code oder gedrucktes Kärtchen. Das Konto ist sofort aktiv.
- **Ohne Code:** Wer sich ohne Code einträgt, kommt auf die Freigabeliste und kann sich anmelden, sobald ein Admin die Anfrage freigibt. Ist der E-Mail-Versand eingerichtet, bekommen die Admins eine Nachricht über die Anfrage und die Person eine über die Freigabe.

## Ausprobieren ohne Installation

[In GitHub Codespaces öffnen](https://codespaces.new/Judgeman/karte-kompass-rhs) startet die App samt Beispielaufgaben in der Cloud. Der erste Start dauert ein paar Minuten, danach öffnet sich die Seite zur Einrichtung. Die Adresse steht auch im Reiter „Ports“ und funktioniert auf dem Smartphone, solange du dort mit demselben GitHub-Konto angemeldet bist.

Das ist nur zum Testen gedacht: Löschst du den Codespace unter [github.com/codespaces](https://github.com/codespaces), sind auch alle Daten darin weg.

## Einrichten

Voraussetzungen: PHP 8.3 oder neuer mit `pdo_sqlite` oder `pdo_mysql`, dazu Composer. Node.js wird nicht gebraucht.

```sh
composer setup               # Abhängigkeiten, .env, Schlüssel, Datenbank
php artisan db:seed          # optional: Beispielaufgaben rund um Rotenburg an der Fulda
composer dev                 # http://localhost:8000
```

Beim ersten Aufruf führt die Seite zur Einrichtung, dort legst du dein Admin-Konto an. Sobald es einen Admin gibt, ist die Einrichtung gesperrt.

Weitere Admins ernennst du auf der Kommandozeile. Das Konto muss es schon geben:

```sh
php artisan app:make-admin name@example.com
```

### Tests

```sh
composer test
```

### Aufgaben einspielen

Die Beispielaufgaben liegen als JSON-Dateien im Ordner [`aufgaben/`](aufgaben/README.md), dort ist auch das Format beschrieben. Eigene Dateien lädst du unter **Verwaltung → Import und Export** hoch, dort kannst du auch alle Aufgaben als JSON herunterladen. Auf der Kommandozeile geht es so:

```sh
php artisan app:import-tasks aufgaben/2-karte.json
```

`db:seed` spielt alle Dateien aus dem Ordner ein. Beides lässt sich jederzeit wiederholen: Es ergänzt nur, was fehlt, und ändert oder löscht nichts.

Kommen mit einem Update neue Aufgaben in den Ordner, zeigt die Verwaltung einen Hinweis mit einem Knopf zum Einspielen. Jede Aufgabe wird dort nur einmal angeboten: Was du gelöscht, umbenannt oder ausgeblendet hast, erscheint nicht noch einmal.

## Auf dem eigenen Server betreiben

Beispiel für Debian oder Ubuntu mit nginx, PHP 8.3 und SQLite.

```sh
sudo apt install nginx git composer unzip php8.3-fpm php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl

sudo git clone https://github.com/Judgeman/karte-kompass-rhs /var/www/karte-kompass-rhs
cd /var/www/karte-kompass-rhs
sudo chown -R www-data:www-data .
sudo -u www-data COMPOSER_HOME=/tmp/composer composer install --no-dev --optimize-autoloader
sudo -u www-data cp .env.example .env
sudo -u www-data chmod 600 .env
```

In `.env` anpassen:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://karte.example.com
SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning
```

Dann einrichten:

```sh
sudo -u www-data php artisan key:generate --force
sudo -u www-data touch database/database.sqlite
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan db:seed --force      # optional: Beispielaufgaben
sudo -u www-data php artisan optimize

sudo cp deploy/nginx.conf /etc/nginx/sites-available/karte-kompass-rhs   # server_name anpassen
sudo ln -s /etc/nginx/sites-available/karte-kompass-rhs /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d karte.example.com         # HTTPS, Paket python3-certbot-nginx
```

**Rufe die Seite danach sofort auf und lege dein Admin-Konto an.** Bis dahin könnte das jeder tun, der die Adresse kennt.

### Nur SFTP, keine Kommandozeile auf dem Server

Der Server braucht PHP 8.3 oder neuer mit `pdo_sqlite` und `mbstring`, HTTPS und bei Apache `mod_rewrite`. Die Domain oder Subdomain muss auf den Unterordner **`public`** zeigen, sonst wären `.env` und Datenbank öffentlich abrufbar.

Auf dem eigenen Rechner (PHP und Composer nötig) vorbereiten:

```sh
git clone https://github.com/Judgeman/karte-kompass-rhs.git karte-upload
cd karte-upload
composer install --no-dev --optimize-autoloader
cp .env.example .env
```

In `.env` die Werte von oben eintragen, dann:

```sh
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force      # optional: Beispielaufgaben
```

`php artisan optimize` hier nicht ausführen, es würde Pfade des eigenen Rechners festschreiben.

Dann den ganzen Ordner außer `.git` und `tests` hochladen, auch versteckte Dateien wie `public/.htaccess`. **Die `.env` kommt zuletzt**: Ohne sie läuft die App nicht, und niemand kann dir beim Anlegen des Admin-Kontos zuvorkommen. PHP muss in `storage`, `bootstrap/cache` und `database` schreiben dürfen.

### Aktualisieren mit Update-Paket

Ab Version 0.4.0 geht das im Browser unter **„Verwaltung → Update und Sicherung“**:

1. Zip-Datei hochladen. Die App prüft sie und zeigt, was sich ändert. Große Pakete schickt der Browser in kleinen Teilen, das Upload-Limit des Servers spielt deshalb keine Rolle.
2. Mit dem eigenen Passwort bestätigen. Die App legt eine Sicherung an, tauscht die Programmdateien aus und passt die Datenbank an. Alle anderen sehen solange eine Hinweisseite.

`.env`, Datenbank, `storage` und `bootstrap/cache` fasst ein Paket nie an. Hast du seit dem letzten Paket Programmdateien auf dem Server von Hand geändert, nennt die App sie vor dem Update.

Schlägt etwas fehl, kommt die vorherige Version samt Datenbank von selbst zurück, auch wenn die neue gar nicht startet. Wird das Browserfenster mittendrin geschlossen, geschieht das beim nächsten Aufruf der Seite nach 10 Minuten. Mit MySQL oder MariaDB kommen nur die Dateien zurück, die Datenbank sicherst du dort selbst.

**Voraussetzung:** PHP muss alle Programmdateien ersetzen dürfen. Fehlt das Recht, zeigt die App den passenden Befehl. Der Preis dafür ist, dass eine Sicherheitslücke in der App dann auch deren Dateien ändern könnte. Ein Paket kann beliebigen Code enthalten, jeder Admin kann also den Server verändern. Ernenne nur Personen, denen du das zutraust.

Ein Paket aus dem letzten Commit baust du so (braucht git, Composer und die PHP-Erweiterung `zip` auf dem eigenen Rechner):

```sh
php deploy/paket-bauen.php ~/Downloads
```

Hochladen im Browser klappt nicht? Leg das Paket per SFTP als `storage/app/updates/paket.zip` ab und öffne die Seite.

### Sicherungen

Auf derselben Seite legst du Sicherungen an, lädst sie herunter und spielst sie zurück. Sie enthalten die SQLite-Datenbank und die Bilder der Folien, aber nicht die `.env`. Sie liegen in `storage/app/backups`. Um eine heruntergeladene Sicherung zu benutzen, legst du sie per SFTP unter ihrem ursprünglichen Namen wieder dorthin.

Vor jedem Update und jeder Wiederherstellung entsteht automatisch eine, die letzten 10 davon bleiben erhalten. **Gegen einen Ausfall des Servers helfen nur Sicherungen, die du herunterlädst.**

### Aktualisieren per SFTP

1. Ein Update-Paket auf dem eigenen Rechner entpacken und den Inhalt über die Installation hochladen. Es enthält weder `.env` noch Datenbank noch `storage`, es kann also nichts davon überschreiben.
2. Die Seite als Admin öffnen. Passt die Datenbank noch nicht zur neuen Version, erscheint der Knopf **„Datenbank aktualisieren“**. Bis dahin sehen alle anderen eine Hinweisseite.
3. Hast du auf dem Server schon einmal `php artisan optimize` ausgeführt, lösche dort alle `.php`-Dateien in `bootstrap/cache`. Sonst fehlen neue Seiten. Ein Update-Paket erledigt das selbst.

### E-Mail einrichten

Trage unter „Verwaltung → E-Mail“ deinen SMTP-Server ein und schick dir dort eine Testnachricht. Die App nutzt ihn für „Passwort vergessen“, für die Nachricht bei einer Freigabe und um alle Admins über neue Einträge auf der Freigabeliste zu informieren (höchstens zehn Nachrichten pro Stunde).

Die Zugangsdaten liegen verschlüsselt in der Datenbank. Der Schlüssel dazu ist `APP_KEY` in der `.env`: Geht er verloren, musst du die Einstellungen neu eingeben. Sichere die `.env` deshalb getrennt vom Datenbank-Backup.

Alternativ kannst du die üblichen `MAIL_…`-Werte in der `.env` setzen. Sie gelten nur, solange in der Verwaltung nichts gespeichert ist. Auf der Kommandozeile testest du mit `sudo -u www-data php artisan app:test-mail deine@adresse.de`.

Die Links in den E-Mails beginnen mit `APP_URL`, der Wert muss also stimmen.

### Version und Release Notes

Die Fußzeile zeigt die laufende Version, angemeldete Benutzer kommen von dort zu den Release Notes. Beides wird nur bei einer Veröffentlichung geändert, dazwischen sammeln sich Änderungen:

1. Jede Änderung bekommt eine Zeile unter „Unveröffentlicht“ in `CHANGELOG.md`. In der App ist dieser Abschnitt nicht zu sehen.
2. Zur Veröffentlichung kommen die Zeilen unter eine neue Überschrift wie `## 0.2.0 (31.01.2027)`, und `version` in `config/app.php` bekommt dieselbe Nummer. Ein Test prüft, dass beide übereinstimmen.

### Aktualisieren mit Kommandozeile

Nur für Installationen mit `git clone`. Bleib bei einem Weg: Nach einem Update-Paket meldet `git pull` geänderte Dateien.

```sh
cd /var/www/karte-kompass-rhs
sudo cp database/database.sqlite /var/backups/karte-kompass-$(date +%F).sqlite
sudo -u www-data git pull
sudo -u www-data COMPOSER_HOME=/tmp/composer composer install --no-dev --optimize-autoloader
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize
```

Alle Daten liegen in `database/database.sqlite`, nur die Bilder der Folien in `storage/app/private/folien`. Beides gehört in dein regelmäßiges Backup. Für MySQL oder MariaDB stattdessen `php8.3-mysql` installieren und in `.env` `DB_CONNECTION=mysql` und die `DB_…`-Werte setzen.

### Karten

Die Kartenbilder lädt der Browser der Benutzer direkt von OpenStreetMap, dabei wird ihre IP-Adresse dorthin übertragen (für die Datenschutzerklärung wichtig). Ein anderer Anbieter lässt sich in `.env` über `MAP_TILE_URL`, `MAP_ATTRIBUTION` und `MAP_MAX_ZOOM` eintragen. Es gelten die [Nutzungsregeln von OpenStreetMap](https://operations.osmfoundation.org/policies/tiles/).

## Noch nicht enthalten

- Missweisung und Gitternord: Peilungen beziehen sich auf geografisch Nord. In Deutschland weicht Gitternord bis zu etwa 2,5° davon ab
- UTMREF-Sonderzonen um Südnorwegen und Spitzbergen

## Folien

Unter „Verwaltung → Folien“ legen Admins Foliensätze an, ändern Texte und Bilder und sortieren die Folien. Benutzer sehen einen Foliensatz erst, wenn er veröffentlicht ist. Der Menüpunkt „Folien“ erscheint, sobald es einen gibt.

Wer einen Foliensatz sieht, kann ihn als PDF herunterladen. Das lässt sich pro Foliensatz unter „Titel und Einstellungen“ ausschalten, dann sehen den Knopf nur noch Admins. Die Datei baut der Browser selbst aus den angezeigten Folien (`public/js/slides-pdf.js` mit [jsPDF](https://github.com/parallax/jsPDF), MIT-Lizenz), sie enthält also immer den aktuellen Stand. Der Server braucht dafür keine Programme oder PHP-Erweiterungen.

Ein Foliensatz lässt sich samt Bildern als JSON-Datei herunterladen und einspielen. Ist die Datei zu groß für einen Upload, legst du sie per SFTP in `storage/app/folien-import`, dann erscheint sie auf derselben Seite. Nach dem Einspielen kannst du sie dort löschen.

Die Bilder liegen in `storage/app/private/folien` und sind in den [Sicherungen](#sicherungen) enthalten.

## Freie Karte

Unter „Freie Karte“ üben Benutzer ohne Aufgabe mit Lineal, Kompass und einem Fähnchen zum Merken einer Stelle. Der Startpunkt steht in `config/map.php`. Der Maßstab geht von 96 Pixeln je Zoll aus und ist auf dem Bildschirm deshalb nur ungefähr, das Lineal rechnet immer mit dem angezeigten Wert.

„Mein Standort“ zeigt die eigene Position und braucht wie die Aufgaben im Gelände HTTPS. Die App schickt den Standort nicht an deinen Server. Die Kartenbilder für den angezeigten Ausschnitt kommen wie immer von OpenStreetMap.

## Gestaltung

- Die Bilder der Kategorien liegen als SVG in `resources/views/components/picture`. Ein neues braucht zusätzlich einen Eintrag in `Category::PICTURES`.
- Die Gipfel und ihre Höhen stehen in `app/Support/Ascent.php`. Ein Punkt entspricht einem Höhenmeter, gestartet wird an der Fulda bei 185 m. Zu jedem Gipfel gehört ein Abzeichen: Titel und Geschichte stehen in `app/Support/Badges.php`, das Bild liegt in `resources/views/components/badge`.
- Die Schrift [Barlow](https://github.com/jpt/barlow) liegt in `public/fonts` und steht unter der SIL Open Font License.
- Die Höhenlinien in `public/img/hoehenlinien.svg` zeigen die Gegend zwischen Rotenburg und dem Alheimer. Erstellt mit Daten und Informationen von Copernicus, finanziert von der Europäischen Union (EU-DEM).
