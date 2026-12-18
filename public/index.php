<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Annulation;
use App\Database;
use App\Dates;
use App\Disponibilite;
use App\Prix;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// Réaffiche la page avec un message (mêmes clés que la route GET /).
function afficher(?string $message, string $type, array $saisie, string $dateJour): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

// T1 : réservation.
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();
    $pdo = Database::connexion();

    $dateJour = (string) ($donnees['date_jour'] ?? '2026-03-02');
    $saisie = [
        'client' => (string) ($donnees['client'] ?? ''),
        'menu' => (string) ($donnees['menu'] ?? ''),
        'couverts' => (string) ($donnees['couverts'] ?? ''),
        'date_debut' => (string) ($donnees['date_debut'] ?? ''),
        'date_fin' => (string) ($donnees['date_fin'] ?? ''),
    ];

        // T2 : R1 et R2
    $erreur = Validation::controler($pdo, $donnees);
    // T3 : R3 (délai) puis R4 (disponibilité), seulement si R1 et R2 sont respectées
    if ($erreur === null) {
        $erreur = Disponibilite::delai($dateJour, $saisie['date_debut']);
    }
    if ($erreur === null) {
        $erreur = Disponibilite::places($pdo, (int) $saisie['couverts'], $saisie['date_debut'], $saisie['date_fin']);
    }
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);

        return;
    }

    // T5 : le calcul du montant viendra ici (pour l'instant : 0)
    $montant = 0;

    // T1 : enregistrement
    $stmt = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
    );
    $stmt->execute([
        ':client' => trim($saisie['client']),
        ':menu' => $saisie['menu'],
        ':couverts' => (int) $saisie['couverts'],
        ':debut' => $saisie['date_debut'],
        ':fin' => $saisie['date_fin'],
        ':montant' => $montant,
        ':jour' => $dateJour,
    ]);

    afficher(
        'Réservation n° ' . $pdo->lastInsertId() . ' enregistrée. Montant : ' . number_format($montant, 0, '', ' ') . ' Ar.',
        'succes',
        [],
        $dateJour
    );
});

// T6 : la route d'annulation viendra ici.

Flight::start();