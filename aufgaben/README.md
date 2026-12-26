# Aufgaben als JSON

Jede Datei enthält eine Kategorie mit beliebig vielen Aufgaben oder eine Liste mehrerer Kategorien (`[{…}, {…}]`).

Admins laden solche Dateien unter **Verwaltung → Import und Export** hoch und herunter. Auf der Kommandozeile geht es im Projektordner, einzeln oder alle auf einmal:

```sh
php artisan app:import-tasks aufgaben/2-karte.json
php artisan app:import-tasks aufgaben/*.json
```

- Kategorien werden am Namen erkannt, Aufgaben am Titel innerhalb der Kategorie. **Was es schon gibt, bleibt unverändert**, auch wenn in der Datei etwas anderes steht.
- Ist ein Eintrag fehlerhaft, wird aus dieser Datei nichts übernommen und der Fehler genannt.
- `php artisan db:seed` spielt alle Dateien aus diesem Ordner ein.
- Die Dateien 1 bis 4 enthalten je eine Kategorie rund um Rotenburg, 5 bis 8 je einen weiteren Ort, verteilt auf dieselben Kategorien.
- Die Dateien enthalten die Lösungen. In einem öffentlichen Repository kann sie jeder lesen.

## Aufbau

```json
{
    "category": {
        "name": "Karte",
        "description": "Maßstab, Entfernungen, Höhen und Kartenzeichen.",
        "picture": "map",
        "position": 2
    },
    "tasks": [
        {
            "title": "Höhenunterschied",
            "location": "Rotenburg",
            "description": "Wie viele Höhenmeter liegen zwischen 256 m und 549 m?",
            "explanation": "549 m − 256 m = 293 m",
            "type": "number",
            "config": { "value": 293, "tolerance": 0, "unit": "m" },
            "points": 5,
            "penalty": 2,
            "is_published": true
        }
    ]
}
```

| Feld | Bedeutung |
| --- | --- |
| `title`, `description` | Titel und Aufgabenstellung |
| `location` | Ort, nach dem Benutzer filtern können, optional. Weglassen, wenn er die Lösung verraten würde |
| `explanation` | Erklärung nach dem Lösen, optional |
| `type`, `config` | Aufgabentyp und Lösung, siehe unten |
| `points`, `penalty` | Punkte und Abzug je Fehlversuch |
| `is_published` | `true` = sichtbar. Fehlt die Angabe, wird die Aufgabe als Entwurf angelegt |
| `position` | Reihenfolge, optional. Sonst kommt die Aufgabe ans Ende der Kategorie |

## Aufgabentypen

| `type` | Felder in `config` |
| --- | --- |
| `choice` (Auswahlfrage) | `options` (2 bis 6 Antworten), `correct` (Nummer der richtigen Antwort, **gezählt ab 0**) |
| `number` (Zahl eingeben) | `value`, `tolerance`, `unit` (optional). Mit Karte und Lineal zusätzlich `show_map: true`, `grid`, `scale` (10000, 25000, 50000 oder 100000), `from_lat`, `from_lng`, `to_lat`, `to_lng` |
| `coordinates` (Koordinaten ablesen) | `grid`, `lat`, `lng`, `tolerance` in Metern, `view_lat`, `view_lng`, `view_zoom` |
| `map_point` (Punkt auf der Karte setzen) | wie `coordinates` |
| `bearing` (Peilung mit dem Kompass) | `grid`, `from_lat`, `from_lng`, `to_lat`, `to_lng`, `tolerance` in Grad |
| `field` (Ziel im Gelände finden) | wie `coordinates`, dazu `mode` und `show_map` |

- `grid` ist `utmref` oder `geo` (Grad und Minuten).
- Positionen stehen immer in Dezimalgrad, zum Beispiel `50.99518` und `9.72887`.
- `view_…` legt Mitte und Zoomstufe des Kartenausschnitts beim Öffnen fest.
- Bei `field` ist `mode` entweder `coordinate` (Zielkoordinate) oder `bearing` (Ausgangspunkt, Marschrichtung und Entfernung). Für `bearing` kommen `from_lat`, `from_lng` und `declination` (Missweisung in Grad, Ost positiv) in `config` dazu, und neben `points` steht `hint_cost`, der Preis der Lösungshilfe.
