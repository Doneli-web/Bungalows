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

    public static function coefficientSaison(string $nuit): int
    {
        $moisJour = substr($nuit, 5);

        if (
            ($moisJour >= '07-15' && $moisJour <= '09-15')
            || $moisJour >= '12-15'
            || $moisJour <= '01-05'
        ) {
            return 150;
        }

        if (
            ($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')
        ) {
            return 120;
        }

        return 100;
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

    public static function calculerDevisComplet(array $saisie, string $dateJour): array
    {
        $db = Base::ouvrir();
        $stmt = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => (int) ($saisie['id_bungalow'] ?? 0)]);
        $prixBase = (int) $stmt->fetchColumn();

        $arrivee = Dates::lire((string) ($saisie['arrivee'] ?? ''));
        $depart = Dates::lire((string) ($saisie['depart'] ?? ''));

        if ($prixBase <= 0 || $arrivee === null || $depart === null || $depart <= $arrivee) {
            return [
                'detail' => [],
                'sous_total' => 0,
                'remise' => ['type' => 'aucune', 'pourcentage' => 0, 'montant' => 0],
                'net' => 0,
                'taxe' => 0,
                'total' => 0,
                'acompte' => 0,
            ];
        }

        $detail = [];
        $sousTotal = 0;

        foreach (Dates::nuits($arrivee->format('Y-m-d'), $depart->format('Y-m-d')) as $nuit) {
            $coefficientSaison = self::coefficientSaison($nuit);
            $jourSemaine = (int) Dates::lire($nuit)->format('N');
            $coefficientWeekEnd = ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;
            $prixNuit = intdiv(
                $prixBase * $coefficientSaison * $coefficientWeekEnd + 5000,
                10000
            );

            $detail[] = [$nuit, $prixNuit];
            $sousTotal += $prixNuit;
        }

        $remise = self::choisirRemise($saisie, $dateJour, $sousTotal);
        $net = $sousTotal - $remise['montant'];
        $taxe = self::calculerTaxeSejour($saisie);
        $total = $net + $taxe;
        $acompte = self::calculerAcompte($saisie, $dateJour, $net);

        return [
            'detail' => $detail,
            'sous_total' => $sousTotal,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }

    public static function reserverSecurisee($saisie, $dateJour, $net, $taxe, $verse): int {
        $db = Base::ouvrir();
        $enTransaction = false;

        try {
            $db->exec('BEGIN IMMEDIATE');
            $enTransaction = true;

            $params = [
                ':id_reservation' => (int) ($saisie['id_bungalow'] ?? 0),
                ':arrivee_reservation' => (string) ($saisie['arrivee'] ?? ''),
                ':depart_reservation' => (string) ($saisie['depart'] ?? ''),
                ':id_fermeture' => (int) ($saisie['id_bungalow'] ?? 0),
                ':arrivee_fermeture' => (string) ($saisie['arrivee'] ?? ''),
                ':depart_fermeture' => (string) ($saisie['depart'] ?? ''),
            ];

            $stmt = $db->prepare("
                SELECT
                    (
                        SELECT COUNT(*)
                        FROM reservation r
                        WHERE r.id_bungalow = :id_reservation
                          AND r.statut = 'CONFIRMEE'
                          AND r.depart > :arrivee_reservation
                          AND r.arrivee < :depart_reservation
                    )
                    +
                    (
                        SELECT COUNT(*)
                        FROM fermeture f
                        WHERE f.id_bungalow = :id_fermeture
                          AND f.fin > :arrivee_fermeture
                          AND f.debut < :depart_fermeture
                    )
            ");
            $stmt->execute($params);

            if ((int) $stmt->fetchColumn() > 0) {
                throw new InvalidArgumentException(
                    'Chevauchement détecté : le bungalow est indisponible.'
                );
            }

            $insert = $db->prepare("
                INSERT INTO reservation (
                    id_bungalow,
                    nom_client,
                    email,
                    arrivee,
                    depart,
                    adultes,
                    enfants,
                    statut,
                    net,
                    taxe,
                    verse,
                    cree_le
                ) VALUES (
                    :id_bungalow,
                    :nom_client,
                    :email,
                    :arrivee,
                    :depart,
                    :adultes,
                    :enfants,
                    'CONFIRMEE',
                    :net,
                    :taxe,
                    :verse,
                    :cree_le
                )
            ");

            $insert->execute([
                ':id_bungalow' => (int) ($saisie['id_bungalow'] ?? 0),
                ':nom_client' => trim((string) ($saisie['nom_client'] ?? '')),
                ':email' => trim((string) ($saisie['email'] ?? '')),
                ':arrivee' => (string) ($saisie['arrivee'] ?? ''),
                ':depart' => (string) ($saisie['depart'] ?? ''),
                ':adultes' => (int) ($saisie['adultes'] ?? 0),
                ':enfants' => max(0, (int) ($saisie['enfants'] ?? 0)),
                ':net' => max(0, $net),
                ':taxe' => max(0, $taxe),
                ':verse' => max(0, $verse),
                ':cree_le' => $dateJour,
            ]);

            $id = (int) $db->lastInsertId();
            $db->commit();
            $enTransaction = false;

            return $id;
        } catch (\Throwable $e) {
            if ($enTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function reserver($saisie, $dateJour, $net, $taxe, $verse): int {
        return self::reserverSecurisee($saisie, $dateJour, $net, $taxe, $verse);
    }
}
