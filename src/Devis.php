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

    public static function dateEstValide($demande, ?string $dateJour = null): string | null{
        $dateArrivee = Dates::lire($demande['arrivee']);
        $dateDepart = Dates::lire($demande['depart']);
        $today = Dates::lire($dateJour ?? date('Y-m-d'));

        $dateEstValide = $dateArrivee != null && $dateDepart != null;

        if(!$dateEstValide){
            return "Le format de date incorrect";
        }

        if($dateArrivee >= $dateDepart){
            return "La date d'arrivée doit être strictement avant la date de départ";
        }

        if($dateArrivee < $today){
            return "la date d'arrivée ne doit pas être dans le passé";
        }

        return null;
    }

    public static function getCapacite($demande): int | string{
        $db = Base::ouvrir();

        $query = $db->prepare("SELECT * FROM bungalow WHERE id = :id_bungalow");

        $query->execute([
            ':id_bungalow' => $demande['id_bungalow']
        ]);

        $bungalow = $query->fetch(PDO::FETCH_ASSOC);

        if(!$bungalow){
           return "Aucun bungalow ne correspond à cet identifiant";
        }

        $adulte = (int) $demande['adultes'];
        $enfants = (int) $demande['enfants'];

        if($adulte < 0 || $enfants < 0){
            return "Le nombre d'adulte ou enfant doit être positif";
        }

        $capacite = (int) ceil(($adulte + $enfants) / 2);

        if($capacite > $bungalow['capacite']){
            return "Le nombre de personne est supérieur au capacité du bungalow";
        }

        return $capacite;
    }

    public static function sejourEstValide($demande): string | null {
        $adulte = (int) $demande['adultes'];
        $jourMax = 30;

        if(($sejour = Dates::ecartJours($demande['arrivee'], $demande['depart'])) > $jourMax){
            return "Le durée max d'un sejour est de ". $jourMax . " jours, vous avez choisi ".$sejour;
        }
        
        if($adulte == 0){
            return "Il faut un adulte pour un séjour";
        }
        
        return null;
    }

    public static function getRemise(array $saisie): array
    {
        $arrivee = Dates::lire((string) ($saisie['arrivee'] ?? ''));
        $depart = Dates::lire((string) ($saisie['depart'] ?? ''));

        if ($arrivee === null || $depart === null || $depart <= $arrivee) {
            return [];
        }

        $nombreNuits = Dates::ecartJours(
            $arrivee->format('Y-m-d'),
            $depart->format('Y-m-d')
        );

        $sql = "
            SELECT r.*
            FROM remise r
            INNER JOIN type_remise tr
                ON tr.id = r.id_type_remise
            WHERE tr.libelle = 'LONGUE_DUREE'
            AND r.seuil <= :nuit
            ORDER BY r.seuil DESC
            LIMIT 1
        ";

        $db = Base::ouvrir();
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nuit' => $nombreNuits
        ]);
        $remise = $stmt->fetch(PDO::FETCH_ASSOC);

        return $remise ?: [];
    }

    public static function compterSejoursTermines(string $email, string $dateJour): int
    {
        if (Dates::lire($dateJour) === null) {
            return 0;
        }

        $sql = "
            SELECT COUNT(*)
            FROM reservation
            WHERE statut = 'CONFIRMEE'
              AND depart <= :date_jour
              AND LOWER(TRIM(email)) = LOWER(TRIM(:email))
        ";

        $stmt = Base::ouvrir()->prepare($sql);
        $stmt->execute([
            ':date_jour' => $dateJour,
            ':email' => $email,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public static function contientUneNuitDeHauteSaison(array $saisie): bool
    {
        $arrivee = Dates::lire((string) ($saisie['arrivee'] ?? ''));
        $depart = Dates::lire((string) ($saisie['depart'] ?? ''));
        if ($arrivee === null || $depart === null || $depart <= $arrivee) {
            return false;
        }
        foreach (Dates::nuits($arrivee->format('Y-m-d'), $depart->format('Y-m-d')) as $nuit) {
            $moisJour = substr($nuit, 5);
            if (
                ($moisJour >= '07-15' && $moisJour <= '09-15')
                || $moisJour >= '12-15'
                || $moisJour <= '01-05'
            ) {
                return true;
            }
        }

        return false;
    }

    public static function getRemiseFidelite(array $saisie, string $dateJour): array
    {
        if (self::contientUneNuitDeHauteSaison($saisie)) {
            return [];
        }
        $nombreSejours = self::compterSejoursTermines(
            (string) ($saisie['email'] ?? ''),
            $dateJour
        );
        if ($nombreSejours < 2) {
            return [];
        }

        $sql = "
            SELECT r.*
            FROM remise r
            INNER JOIN type_remise tr ON tr.id = r.id_type_remise
            WHERE tr.libelle = 'FIDELITE'
              AND r.seuil <= :nombre_sejours
            ORDER BY r.seuil DESC
            LIMIT 1
        ";

        $stmt = Base::ouvrir()->prepare($sql);
        $stmt->execute([':nombre_sejours' => $nombreSejours]);
        $remise = $stmt->fetch(PDO::FETCH_ASSOC);

        return $remise ?: [];
    }
    public static function choisirRemise($saisie, $dateJour, $sousTotal): array {
        $longueDuree = self::getRemise($saisie);
        $fidelite = self::getRemiseFidelite($saisie, $dateJour);

        $pourcentageLongueDuree = (int) ($longueDuree['pourcentage'] ?? 0);
        $pourcentageFidelite = (int) ($fidelite['pourcentage'] ?? 0);

        if ($pourcentageFidelite > $pourcentageLongueDuree) {
            $type = 'fidélité';
            $pourcentage = $pourcentageFidelite;
        } elseif ($pourcentageLongueDuree > 0) {
            $type = 'longue durée';
            $pourcentage = $pourcentageLongueDuree;
        } else {
            $type = 'aucune';
            $pourcentage = 0;
        }
        $montant = $pourcentage === 0
            ? 0
            : intdiv($sousTotal * $pourcentage + 50, 100);

        return [
            'type' => $type,
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }
    
    public static function calculerTaxeSejour(array $saisie): int
    {
        $arrivee = Dates::lire((string) ($saisie['arrivee'] ?? ''));
        $depart = Dates::lire((string) ($saisie['depart'] ?? ''));

        if ($arrivee === null || $depart === null || $depart <= $arrivee) {
            return 0;
        }

        $nombreNuits = Dates::ecartJours(
            $arrivee->format('Y-m-d'),
            $depart->format('Y-m-d')
        );
        $nuitsTaxees = min($nombreNuits, 7);
        $nombreAdultes = max(0, (int) ($saisie['adultes'] ?? 0));

        return 2000 * $nombreAdultes * $nuitsTaxees;
    }

    /**
     * R12 : acompte = 30 % du net, arrondi au millier supérieur.
     * Si l'arrivée est dans moins de 7 jours, le net entier est exigé.
     */
    public static function calculerAcompte(
        array $saisie,
        string $dateJour,
        int $net
    ): int {
        $net = max(0, $net);
        if ($net === 0) {
            return 0;
        }

        $arrivee = Dates::lire((string) ($saisie['arrivee'] ?? ''));
        $jour = Dates::lire($dateJour);

        if ($arrivee === null || $jour === null) {
            return 0;
        }

        $joursAvantArrivee = Dates::ecartJours(
            $jour->format('Y-m-d'),
            $arrivee->format('Y-m-d')
        );

        if ($joursAvantArrivee >= 0 && $joursAvantArrivee < 7) {
            return $net;
        }

        $acompte = intdiv($net * 30, 100);
        if (($net * 30) % 100 !== 0) {
            $acompte++;
        }

        $acompte = intdiv($acompte + 999, 1000) * 1000;

        return min($acompte, $net);
    }
}
