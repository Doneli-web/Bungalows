<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Dates;

class Devis{
    public static function dateEstValide($demande): string | null{
        $dateArrivee = Dates::lire($demande['arrivee']);
        $dateDebut = Dates::lire($demande['depart']);
        $today = Dates::lire(date('Y-m-d'));

        $dateEstValide = $dateArrivee != null && $dateDebut != null;

        if(!$dateEstValide){
            return "Le format de date incorrect";
        }

        if($dateArrivee > $dateDebut){
            return "La date d'arrivée doit être inférieur à la date de départ";
        }

        if($dateArrivee < $today){
            return "la date d'arrivée ne doit pas être dans le passé";
        }

        return null;
    }
}