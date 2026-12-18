<?php
declare(strict_types=1);

namespace Bungalows;

use DomainException;
use InvalidArgumentException;
use PDO;

final class Reservation
{
    /**
     * Annule une réservation en conservant sa ligne et en calculant les montants dus.
     *
     * @return array{penalite: int, remboursement: int, reste_du: int, pourcentage: int}
     */
    public static function annuler(PDO $db, int $id, string $dateAnnulation): array
    {
        $date = Dates::lire($dateAnnulation);
        if ($date === null) {
            throw new InvalidArgumentException("La date d'annulation est invalide.");
        }

        $requete = $db->prepare(
            'SELECT arrivee, depart, statut, net, verse
             FROM reservation
             WHERE id = :id'
        );
        $requete->execute([':id' => $id]);
        $reservation = $requete->fetch(PDO::FETCH_ASSOC);

        if ($reservation === false) {
            throw new DomainException("La réservation demandée n'existe pas.");
        }
        if ($reservation['statut'] !== 'CONFIRMEE') {
            throw new DomainException('Cette réservation est déjà annulée.');
        }
        $arrivee = Dates::lire((string) $reservation['arrivee']);
        $depart = Dates::lire((string) $reservation['depart']);
        if ($arrivee === null || $depart === null || $depart <= $arrivee) {
            throw new DomainException('Les dates enregistrées pour cette réservation sont invalides.');
        }
        if ($date >= $depart) {
            throw new DomainException("Le séjour est terminé : cette réservation ne peut plus être annulée.");
        }

        $joursAvantArrivee = Dates::ecartJours(
            $date->format('Y-m-d'),
            $arrivee->format('Y-m-d')
        );
        $requeteSaison = $db->prepare(
            'SELECT p.pourcentage
             FROM saison s
             INNER JOIN pourcentage p ON p.id = s.pourcentage_id
             WHERE :arrivee BETWEEN s.date_arrivee AND s.date_depart
             ORDER BY s.id ASC
             LIMIT 1'
        );
        $requeteSaison->execute([':arrivee' => $arrivee->format('Y-m-d')]);
        $coefficient = $requeteSaison->fetchColumn();
        $hauteSaison = $coefficient !== false && (float) $coefficient === 150.0;

        $pourcentage = self::determinerPourcentagePenalite($joursAvantArrivee, $hauteSaison);
        $net = max(0, (int) $reservation['net']);
        $penalite = intdiv($net * $pourcentage + 50, 100);
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $resteDu = max(0, $penalite - (int) $reservation['verse']);

        $miseAJour = $db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE',
                 penalite = :penalite,
                 remboursement = :remboursement,
                 annulee_le = :annulee_le
             WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $miseAJour->execute([
            ':penalite' => $penalite,
            ':remboursement' => $remboursement,
            ':annulee_le' => $dateAnnulation,
            ':id' => $id,
        ]);

        if ($miseAJour->rowCount() !== 1) {
            throw new DomainException('Cette réservation a déjà été annulée.');
        }

        return [
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
            'pourcentage' => $pourcentage,
        ];
    }

    private static function determinerPourcentagePenalite(int $joursAvantArrivee, bool $hauteSaison): int
    {
        $seuilSansPenalite = $hauteSaison ? 28 : 14;
        $seuilTrentePourCent = $hauteSaison ? 14 : 7;
        $seuilSoixanteDixPourCent = $hauteSaison ? 4 : 2;

        if ($joursAvantArrivee >= $seuilSansPenalite) {
            return 0;
        }
        if ($joursAvantArrivee >= $seuilTrentePourCent) {
            return 30;
        }
        if ($joursAvantArrivee >= $seuilSoixanteDixPourCent) {
            return 70;
        }

        return 100;
    }
}
