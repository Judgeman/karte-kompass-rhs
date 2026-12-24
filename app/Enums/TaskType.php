<?php

namespace App\Enums;

enum TaskType: string
{
    case Choice = 'choice';
    case Number = 'number';
    case Coordinates = 'coordinates';
    case MapPoint = 'map_point';
    case Bearing = 'bearing';
    case Field = 'field';

    public function label(): string
    {
        return match ($this) {
            self::Choice => 'Auswahlfrage',
            self::Number => 'Zahl eingeben',
            self::Coordinates => 'Koordinaten ablesen',
            self::MapPoint => 'Punkt auf der Karte setzen',
            self::Bearing => 'Peilung mit dem Kompass',
            self::Field => 'Ziel im Gelände finden',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Choice => 'Eine von mehreren Antworten ist richtig.',
            self::Number => 'Zum Beispiel eine Entfernung oder ein Höhenunterschied.',
            self::Coordinates => 'Auf der Karte steht ein Punkt, die Koordinaten werden abgelesen und eingetippt.',
            self::MapPoint => 'Koordinaten oder eine Beschreibung sind gegeben, der Punkt wird auf der Karte gesetzt.',
            self::Bearing => 'Standort und Ziel sind auf der Karte markiert, gesucht ist die Marschrichtungszahl in Grad.',
            self::Field => 'Die Benutzer gehen mit dem Smartphone zum Zielpunkt. Ob sie richtig sind, prüft die App per GPS.',
        };
    }

    public function usesMap(): bool
    {
        return in_array($this, [self::Coordinates, self::MapPoint, self::Bearing, self::Field], true);
    }
}
