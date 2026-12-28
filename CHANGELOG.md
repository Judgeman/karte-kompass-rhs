# Release Notes

## 0.6.0 (28.12.2026)

- Geländeaufgaben: Auf der Karte lässt sich ein Fähnchen setzen, um sich die Zielstelle zu merken. Es bleibt mitsamt dem Kartenausschnitt auf dem Gerät gespeichert
- Geländeaufgaben: Hinweis am Knopf „Ich bin am Ziel“, beim Bestimmen des Standorts stehen zu bleiben und zu warten
- Freie Karte: Auch hier lässt sich ein Fähnchen einblenden, das beim nächsten Besuch noch da ist

## 0.5.0 (27.12.2026)

### Für alle

- Foliensätze lassen sich als PDF herunterladen, auch am Handy
- Bestenlisten, die ein Admin teilt: der Aufstieg mit einer Fahne für die ersten drei, dazu Platz, Punkte und Anzahl der Abzeichen

### Für Admins

- Bestenlisten unter „Verwaltung → Bestenlisten“ anlegen: Personen auswählen und den Link weitergeben. Er funktioniert ohne Anmeldung oder nur für angemeldete Benutzer und lässt sich jederzeit ausschalten. Auf Wunsch steht dabei, auf welchem Platz die Personen unter allen Teilnehmern sind
- Rangliste aller Benutzer unter „Verwaltung → Benutzer“: wer die meisten Punkte hat und welche Abzeichen schon gesammelt sind
- Der PDF-Download lässt sich pro Foliensatz ausschalten

### Behoben

- Am Handy ließen sich Seiten mit Tabellen in der Verwaltung seitlich verschieben

## 0.4.0 (26.12.2026)

### Für alle

- Abzeichen: Für jeden erreichten Gipfel gibt es ein eigenes Bild samt Geschichte zum Berg, zu sehen unter „Abzeichen“. Wer schon Gipfel erreicht hat, bekommt sie rückwirkend. Alle anderen bleiben bis zum Gipfel geheim
- Ein neues Abzeichen wird einmal im Vollbild gefeiert
- Freie Karte: Statt „Ergebnis überprüfen“ steht dort jetzt „Details einblenden“

### Für Admins

- Updates als Zip-Paket unter „Verwaltung → Update und Sicherung“ hochladen. Die App prüft das Paket, zeigt die Änderungen und tauscht nur die Programmdateien aus, Daten und Einstellungen bleiben unberührt
- Geht bei einem Update etwas schief, kommt die vorherige Version samt Datenbank zurück
- Sicherungen von Datenbank und Folienbildern anlegen, herunterladen und wiederherstellen. Vor jedem Update entsteht automatisch eine
- Kommen mit einem Update neue Aufgaben, zeigt die Verwaltung einen Hinweis mit einem Knopf zum Einspielen
- QR-Code zu jedem Einmal-Code, zum Scannen mit dem Handy
- Druckblatt für Einmal-Codes: Kärtchen mit QR-Code zum Ausschneiden, 8 pro A4-Seite

### Behoben

- Bei Tablet-Breite verdeckte der Punktestand den Link „Abmelden“
- Nach einem Update per SFTP konnte beim Öffnen einer Aufgabe ein Fehler 500 erscheinen, weil der Server noch die alte Seite benutzte

## 0.3.0 (26.12.2026)

### Folien

- Foliensätze zum Nachlesen: blättern mit Knöpfen, Pfeiltasten oder Wischen, am Computer auch im Vollbild, auf dem Handy als gut lesbarer Text
- Admins bearbeiten sie unter „Verwaltung → Folien“: Folien hinzufügen, umsortieren, kopieren und löschen, Texte mit Vorschau ändern, Bilder hinzufügen und entfernen
- Ganze Foliensätze duplizieren, veröffentlichen oder als Entwurf behalten, als Datei herunterladen und einspielen

### Aufgaben

- 18 neue Aufgaben für Rotenburg, das HKZ, das Wildgehege und Lispenhausen, drei davon im Gelände und als Entwurf. In einer bestehenden Installation unter „Import und Export“ einspielen
- Freie Karte zum Üben: Maßstab 1:25.000 oder 1:50.000 wählen oder frei zoomen, Lineal und Kompass einblenden und die eigenen Ergebnisse überprüfen
- „Mein Standort“ auf der freien Karte zeigt die eigene Position samt Genauigkeit und führt sie beim Gehen nach, auf Wunsch wandert die Karte mit
- Bewegte Bilder auch für die Kategorien Karte und Im Gelände, auf dem Handy beim Scrollen

### Für Admins

- Punkte und Antworten eines Benutzers unter „Benutzer“ zurücksetzen, damit alle Aufgaben wieder offen sind. Vorher ist eine Bestätigung nötig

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
