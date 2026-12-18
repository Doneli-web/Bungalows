<?php
declare(strict_types=1);

namespace Bungalows;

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
}
