<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;

/** Zu jedem Gipfel gibt es ein eigenes Abzeichen. Wer es hat, ergibt sich aus den Punkten. */
final class Badges
{
    /** Die Bilder liegen in resources/views/components/badge. */
    public const ALL = [
        'Emanuelsberg' => [
            'picture' => 'emanuelsberg',
            'title' => 'Krone des Landgrafen',
            'story' => 'Landgraf Karl Emanuel von Hessen-Rotenburg ließ hier um 1790 einen kleinen Bergpark anlegen. Nach ihm ist der Berg benannt.',
        ],
        'Herrnberg' => [
            'picture' => 'herrnberg',
            'title' => 'Schwindelfrei',
            'story' => 'Von hier führt der Highwalk hinüber zum Teufelsberg. Die Hängebrücke ist 617 Meter lang und schwebt fast 60 Meter über dem Kottenbachtal.',
        ],
        'Sahlberg' => [
            'picture' => 'sahlberg',
            'title' => 'Lindenzweig',
            'story' => 'Drei Lindenblätter über einem roten Berg: Die Motive stammen aus dem Rotenburger Stadtwappen.',
        ],
        'Teufelsberg' => [
            'picture' => 'teufelsberg',
            'title' => 'Teufelstraube',
            'story' => 'Am Teufelsberg wächst wieder Wein. Die Rotenburger Weinfreunde beleben hier seit 2009 den alten Weinbau.',
        ],
        'Alter Turm' => [
            'picture' => 'alter-turm',
            'title' => 'Burgwache',
            'story' => 'Hier oben stand die Burg Rodenberg, von der Rotenburg vermutlich seinen Namen hat. Geblieben sind Reste von Mauern, Wällen und Gräben.',
        ],
        'Kleiner Steinkopf' => [
            'picture' => 'kleiner-steinkopf',
            'title' => 'Baummarder',
            'story' => 'In den Wäldern des Stölzinger Gebirges lebt der Baummarder. Im Hochsommer lässt er sich manchmal sogar am Tag blicken.',
        ],
        'Alheimer' => [
            'picture' => 'alheimer',
            'title' => 'Turmsteiger',
            'story' => '111 Stufen führen auf den steinernen Alheimerturm. Bei klarer Sicht siehst du von dort die Wartburg, den Meißner und die Rhön.',
        ],
        'Knüllköpfchen' => [
            'picture' => 'knuellkoepfchen',
            'title' => 'Stier von Schwarzenborn',
            'story' => 'Schwarzenborn am Knüll ist für seine Streiche bekannt. Einmal wollten die Bürger ihren Stier am Seil auf die Stadtmauer ziehen, damit er dort oben das Gras abfrisst.',
        ],
        'Hoher Meißner' => [
            'picture' => 'hoher-meissner',
            'title' => 'Frau Holle',
            'story' => 'Der Sage nach wohnt Frau Holle hier am Meißner, in einem silbernen Schloss auf dem Grund ihres Teichs. Schüttelt sie die Betten aus, dann schneit es.',
        ],
        'Wasserkuppe' => [
            'picture' => 'wasserkuppe',
            'title' => 'Segelflieger',
            'story' => 'Hessens höchster Berg gilt als Wiege des Segelflugs. Die weiße Kugel auf dem Gipfel ist das Radom, eine Radarkuppel aus dem Kalten Krieg. Unten blüht die Silberdistel der Rhön.',
        ],
    ];

    /** @return array<string, Carbon> erreichte Gipfel mit dem Zeitpunkt, an dem die Punkte dafür zusammen waren */
    public static function earnedBy(User $user): array
    {
        $earned = [];
        $points = 0;
        foreach ($user->solutions()->oldest()->oldest('id')->get() as $solution) {
            $points += $solution->points;
            foreach ((new Ascent($points))->reached() as $peak => $height) {
                $earned[$peak] ??= $solution->created_at;
            }
        }

        return $earned;
    }
}
