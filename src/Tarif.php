<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

class Tarif
{
    public static function getPourcentageParIntervalle(array $demande): array
    {
        $db = Base::ouvrir();

        $arrivee = Dates::lire($demande['arrivee']);
        $depart = Dates::lire($demande['depart']);

        $sql = 'SELECT s.id AS saison_id, p.libelle, p.pourcentage
            FROM saison s
            INNER JOIN pourcentage p ON p.id = s.pourcentage_id
            WHERE :nuit BETWEEN s.date_arrivee AND s.date_depart
            ORDER BY s.id ASC
            LIMIT 1';

        $stmt = $db->prepare($sql);

        $pourcentages = [];
        $parNuit = [];

        for ($courante = $arrivee; $courante < $depart; $courante = $courante->modify('+1 day')) {
            $nuit = $courante->format('Y-m-d');
            $stmt->execute([':nuit' => $nuit]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row !== false) {
                $pct = (float) $row['pourcentage'];
                $pourcentages[] = $pct;
                $parNuit[] = [
                    'nuit' => $nuit,
                    'libelle' => (string) $row['libelle'],
                    'pourcentage' => $pct,
                    'saison_id' => (int) $row['saison_id'],
                ];
            } else {
                $pourcentages[] = null;
                $parNuit[] = [
                    'nuit' => $nuit,
                    'libelle' => null,
                    'pourcentage' => null,
                    'saison_id' => null,
                ];
            }
        }

        $uniques = array_values(array_unique(array_filter(
            $pourcentages,
            static fn(?float $v): bool => $v !== null
        )));

        return [
            'pourcentages' => $pourcentages,
            'par_nuit' => $parNuit,
            'uniques' => $uniques,
        ];
    }

    public static function getPourcentageParDate(string $date): float | null
    {
        $db = Base::ouvrir();

        $sql = 'SELECT p.pourcentage
            FROM saison s
            INNER JOIN pourcentage p ON p.id = s.pourcentage_id
            WHERE :date BETWEEN s.date_arrivee AND s.date_depart
            ORDER BY s.id ASC
            LIMIT 1';

        $stmt = $db->prepare($sql);
        $stmt->execute([':date' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return (float) $row['pourcentage'];
    }

    public static function getPrixParDate(string $date, float $tarifBase): int | null
    {
        $saisonPourcentage = self::getPourcentageParDate($date);

        if ($saisonPourcentage === null) {
            return null;
        }

        $dt = Dates::lire($date);
        $jourSemaine = (int) $dt->format('N'); // 5 = vendredi, 6 = samedi
        $weekendPourcentage = ($jourSemaine === 5 || $jourSemaine === 6) ? 120.0 : 100.0;

        $prixBrut = ($tarifBase * $saisonPourcentage * $weekendPourcentage) / 10000.0;

        return (int) round($prixBrut, 0, PHP_ROUND_HALF_UP);
    }

    public static function getSejourMinimal(array $demande): int
    {
        $intervalle = self::getPourcentageParIntervalle($demande);
        $parNuit = $intervalle['par_nuit'];

        $minNuits = 1;

        foreach ($parNuit as $ligne) {
            $nuit = $ligne['nuit'];
            $libelle = $ligne['libelle'];
            // $pourcentage = $ligne['pourcentage'];

            $estHauteSaison = ($libelle !== null && strtolower((string) $libelle) === 'haute');

            if ($estHauteSaison && $minNuits < 3) {
                $minNuits = 3;
            }
            // $minNuits = max($minNuits, 3);

            $mmdd = Dates::lire($nuit)->format('m-d');
            if ($mmdd >= '12-24' || $mmdd <= '01-01') {
                return 5;
            }
        }

        return $minNuits;
    }
}