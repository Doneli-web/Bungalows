<?php

use Bungalows\Dates;

class Devis{
    public static function dateEstValide($demande){
        $dateArrivee = Dates::lire($demande['arrivee']);
        $dateDebut = Dates::lire($demande['depart']);

        $dateEstValide = $dateArrivee != null && $dateDebut != null;

        if(!$dateEstValide){
            return false;
        }

        if($dateArrivee > $dateDebut){
            return false;
        }

        return true;
    }
}