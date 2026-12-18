<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Dates;
use Exception;
use InvalidArgumentException;
use PDO;

class Devis
{
    public static function countChevauchement(): int
    {
        $db = Base::ouvrir();
        $saisie = demande();

        $arrivee = new \DateTimeImmutable($saisie['arrivee']);
        $depart = new \DateTimeImmutable($saisie['depart']);

        $params = [
            ':id_bungalow' => $saisie['id_bungalow'],
            ':arrivee' => $arrivee->format('Y-m-d'),
            ':depart' => $depart->format('Y-m-d')
        ];

        $sqlReservation = "
            SELECT COUNT(*)
            FROM reservation r
            WHERE r.id_bungalow = :id_bungalow
              AND r.statut = 'CONFIRMEE'
              AND r.depart > :arrivee
              AND r.arrivee < :depart
        ";

        $stmtReservation = $db->prepare($sqlReservation);

        $stmtReservation->execute($params);
        $reservations = (int) $stmtReservation->fetchColumn();

        $sqlFermeture = "
            SELECT COUNT(*)
            FROM fermeture f
            WHERE f.id_bungalow = :id_bungalow
              AND f.fin > :arrivee
              AND f.debut < :depart
        ";

        $stmtFermeture = $db->prepare($sqlFermeture);
        $stmtFermeture->execute($params);

        $fermetures = (int) $stmtFermeture->fetchColumn();

        return $reservations + $fermetures;
    }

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

    public static function getCapacite($demande): int{
        $db = Base::ouvrir();

        $query = $db->prepare("SELECT * FROM bungalow WHERE id = :id_bungalow");

        $query->execute([
            ':id_bungalow' => $demande['id_bungalow']
        ]);

        $bungalow = $query->fetch(PDO::FETCH_ASSOC);

        if(!$bungalow){
            throw new Exception("Aucun bungalow ne correspond à cet identifiant");
        }

        $adulte = (int) $demande['adultes'];
        $enfants = (int) $demande['enfants'];

        if($adulte <= 0 || $enfants <= 0){
            throw new InvalidArgumentException("Le nombre d'adulte ou enfant doit être positif");
        }

        $capacite = (int) ceil(($adulte + $enfants) / 2);

        if($capacite > $bungalow['capacite']){
            throw new Exception("Le nombre de personne est supérieur au capacité du bungalow");
        }

        return $capacite;
    }
}
