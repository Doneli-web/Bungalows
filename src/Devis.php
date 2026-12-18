<?php

use Bungalows\Dates;

class Devis{
    public static function calculDevis(){
        $demande = demande();

        $dateArrivee = Dates::lire($demande['arrivee']);
        $dateDebut = Dates::lire($demande['depart']);

        $dateEstValide = $dateArrivee != null && $dateDebut != null;

        if(!$dateEstValide){
            Flight::json("Le format de la date envoyée est invalide", 400);
            return;
        }
    }
}