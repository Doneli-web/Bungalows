<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use Bungalows\Base;
use Bungalows\Devis;
use Bungalows\Reservation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

Flight::set('flight.debug', true);
Flight::set('flight.log_errors', true);

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 *   annulation: montants calculés par Reservation::annuler, ou null
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
        'annulation' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation

Flight::route('POST /annuler/@id', function ($id) {
    $jour = jourDuFormulaire();
    $annulation = null;

    try {
        $annulation = Reservation::annuler(Base::ouvrir(), (int) $id, $jour);
        $message = ['type' => 'ok', 'texte' => 'Annulation enregistrée.'];
    } catch (\DomainException | \InvalidArgumentException $e) {
        $message = ['type' => 'erreur', 'texte' => $e->getMessage()];
    }

    return page(['jour' => $jour, 'message' => $message, 'annulation' => $annulation]);
});

Flight::route('POST /devis', function () {

    $saisie = demande();
    $dateJour = jourDuFormulaire();

    $erreurs = [];
    $capacite = 0;
    $typeMessage = 'ok';
    $message = 'Dates et séjour valides.';

    $dateEstValide = Devis::dateEstValide($saisie, $dateJour);

    if ($dateEstValide !== null) {
        $erreurs[] = $dateEstValide;
    }
    if (empty($erreurs)) {
        try {
            $capacite = Devis::getCapacite($saisie);
            if (!is_int($capacite)) {
                $erreurs[] = $capacite;
            }

            $sejourErreur = Devis::sejourEstValide($saisie);

            if ($sejourErreur !== null) {
                $erreurs[] = $sejourErreur;
            }

        } catch (\Exception $e) {
            $erreurs[] = $e->getMessage();
        }
    }

    if (empty($erreurs)) {
        try {
            $chevauchement = Devis::countChevauchement();
            if ($chevauchement > 0) {
                $erreurs[] = 'Chevauchement détecté : le bungalow est indisponible.';
            }

        } catch (\Exception $e) {
            $erreurs[] = $e->getMessage();
        }
    }

    if (!empty($erreurs)) {
        $typeMessage = 'erreur';
        $message = 'Une ou plusieurs erreurs empêchent la réservation.';
    }

    $lignes = [];
    $devisComplet = null;
    if (empty($erreurs)) {
        $nombreNuits = \Bungalows\Dates::ecartJours($saisie['arrivee'], $saisie['depart']);
        $nombreSejoursTermines = Devis::compterSejoursTermines($saisie['email'], $dateJour);
        $devisComplet = Devis::calculerDevisComplet($saisie, $dateJour);
        $remiseRetenue = $devisComplet['remise'];
        $taxeSejour = $devisComplet['taxe'];

        $lignes[] = ['Nombre de nuits', $nombreNuits];
        $lignes[] = ['Sous-total', $devisComplet['sous_total']];
        $lignes[] = ['Séjours terminés du client', $nombreSejoursTermines];
        $lignes[] = [
            'Remise retenue',
            $remiseRetenue['type'] === 'aucune'
                ? 'aucune'
                : $remiseRetenue['type'] . ' — ' . $remiseRetenue['pourcentage'] . ' %'
        ];
        $lignes[] = ['Remise en ariary', $remiseRetenue['montant']];
        $lignes[] = ['Net', $devisComplet['net']];
        $lignes[] = ['Taxe de séjour', $taxeSejour];
        $lignes[] = ['Total', $devisComplet['total']];
        $lignes[] = ['Acompte', $devisComplet['acompte']];
    }

    return page([
        'saisie' => $saisie,
        'capacite' => $capacite,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $devisComplet['detail'] ?? [],
            'reservable' => empty($erreurs),
            'net' => $devisComplet['net'] ?? 0,
            'verse' => $devisComplet['acompte'] ?? 0,
        ],
        'message' => [
            'type' => $typeMessage,
            'texte' => $message
        ]
    ]);
});

Flight::route('POST /reserver', function () {
    $saisie = demande();
    $dateJour = jourDuFormulaire();

    $erreurs = [];
    $dateEstValide = Devis::dateEstValide($saisie, $dateJour);
    if ($dateEstValide !== null) {
        $erreurs[] = $dateEstValide;
    }

    if (empty($erreurs)) {
        $capacite = Devis::getCapacite($saisie);
        if (!is_int($capacite)) {
            $erreurs[] = $capacite;
        }

        $sejourErreur = Devis::sejourEstValide($saisie);
        if ($sejourErreur !== null) {
            $erreurs[] = $sejourErreur;
        }
    }

    if (!empty($erreurs)) {
        return page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs, 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'La réservation a été refusée.'],
        ]);
    }

    $devisComplet = Devis::calculerDevisComplet($saisie, $dateJour);
    $taxe = $devisComplet['taxe'];
    $net = $devisComplet['net'];
    $verse = $devisComplet['acompte'];

    try {
        $id = Devis::reserverSecurisee($saisie, $dateJour, $net, $taxe, $verse);

        return page([
            'saisie' => $saisie,
            'resultat' => ['reservable' => false],
            'message' => [
                'type' => 'ok',
                'texte' => 'Réservation enregistrée sous le numéro ' . $id . '.',
            ],
        ]);
    } catch (\InvalidArgumentException $e) {
        return page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => [$e->getMessage()], 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'La réservation a été refusée.'],
        ]);
    } catch (\Throwable $e) {
        return page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => ['Erreur technique : ' . $e->getMessage()], 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'La réservation a été refusée.'],
        ]);
    }
});

Flight::start();