<?php
declare(strict_types=1);

namespace Bungalows;

class Devis
{
    public static function countChevauchement(): int
    {
        $db = Base::ouvrir();
        $saisie = demande();

        $sql = "
            SELECT COUNT(*)
            FROM reservation r
            WHERE r.id_bungalow = :id_bungalow
              AND r.statut = 'CONFIRMEE'
              AND r.depart > :arrivee
              AND r.arrivee < :depart
        ";

        $stmt = $db->prepare($sql);

        $arrivee = new \DateTimeImmutable($saisie['arrivee']);
        $depart = new \DateTimeImmutable($saisie['depart']);

        $stmt->execute([
            ':depart' => $depart->format('Y-m-d'),
            ':arrivee' => $arrivee->format('Y-m-d'),
            ':id_bungalow' => $saisie['id_bungalow']
        ]);

        return (int) $stmt->fetchColumn();
    }
}
