# Release Notes

## Unveröffentlicht

### Aufgaben

- Freie Karte zum Üben: Maßstab 1:25.000 oder 1:50.000 wählen oder frei zoomen, Lineal und Kompass einblenden und die eigenen Ergebnisse überprüfen
- Bewegte Bilder auch für die Kategorien Karte und Im Gelände, auf dem Handy beim Scrollen

## 0.2.0 (26.12.2026)

### Neue Oberfläche

- Jeder Punkt ist ein Höhenmeter: Der Weg führt von der Fulda über den Alheimer bis zur Wasserkuppe
- Eine kleine Feier für jede gelöste Aufgabe und eine große für jeden erreichten Gipfel
- Gezeichnete Bilder für die Kategorien, und Aufgaben als Stationen auf einem Weg

### Aufgaben

- Neuer Aufgabentyp „Ziel im Gelände finden“: mit Koordinate oder Marschrichtung zum Zielpunkt gehen, geprüft wird per GPS mit dem Smartphone
- Lösungshilfe für die Missweisung bei Marschrichtungen im Gelände, sie kostet Punkte
- Karte mit digitalem Lineal: Strecken in Zentimetern messen wie auf einer gedruckten Karte 1:25.000 oder 1:50.000
- Aufgaben nach Ort filtern: alle Aufgaben eines Orts auf einer Seite, mit Fortschritt
- Neue Aufgaben rund um Lispenhausen, Bebra, Ronshausen und Bad Hersfeld

### Für Admins

- Knopf „Datenbank aktualisieren“ nach dem Hochladen einer neuen Version, mit automatischer Sicherung
- Import und Export: Aufgaben als JSON-Dateien hochladen und herunterladen. Die neuen Beispiele liegen im Ordner `aufgaben`, die vier Geländeaufgaben sind Entwürfe
- Bild einer Kategorie auswählen

### Behoben

- Melden sich viele gleichzeitig an oder antworten im selben Moment, bricht das nicht mehr mit einem Fehler ab
- Eine Gruppe im selben WLAN kann sich gemeinsam anmelden, bis zu 60 Anmeldungen pro Minute

## 0.1.0 (24.12.2026)

Die erste Version.

### Aufgaben

- Aufgaben in Kategorien mit Fortschrittsanzeige
- Fünf Aufgabentypen: Auswahlfrage, Zahl eingeben, Koordinaten ablesen, Punkt auf der Karte setzen und Peilung mit dem Kompass
- Karten von OpenStreetMap mit Gitter in UTMREF oder in Grad und Minuten
- Punkte für gelöste Aufgaben, Fehlversuche senken die möglichen Punkte
- Erklärung zur Lösung, sobald eine Aufgabe gelöst ist

### Zugang

- Registrierung mit Einmal-Code oder über die Freigabeliste
- Neues Passwort per E-Mail anfordern

### Für Admins

- Admin-Konto beim ersten Aufruf der Seite anlegen
- Kategorien und Aufgaben verwalten, Aufgaben als Entwurf vorbereiten
- Einmal-Codes erstellen, Anfragen freigeben oder ablehnen, Punktestände ansehen
- SMTP-Server einrichten und testen
- E-Mail an alle Admins bei neuen Einträgen auf der Freigabeliste
- Zehn Beispielaufgaben rund um Rotenburg an der Fulda
