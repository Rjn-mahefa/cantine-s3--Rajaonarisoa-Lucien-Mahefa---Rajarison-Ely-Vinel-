<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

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

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    // Récupération des données
    $client = trim($_POST['client'] ?? '');
    $couverts = $_POST['couverts'] ?? '';
    $menuCode = $_POST['menu'] ?? '';
    $dateDebut = $_POST['date_debut'] ?? '';
    $dateFin = $_POST['date_fin'] ?? '';
    $dateJour = $_POST['date_jour'] ?? '';

    $message = null;
    $type = 'succes';

    // R1 : Vérification du client
    if ($client === '' || mb_strlen($client) > 40) {
        $message = 'R1 : Le nom doit contenir entre 1 et 40 caractères.';
    }

    // R1 : Vérification des couverts
    elseif (
        filter_var($couverts, FILTER_VALIDATE_INT) === false
        || $couverts < 1
        || $couverts > 50
    ) {
        $message = 'R1 : Le nombre de couverts doit être un entier entre 1 et 50.';
    }

    // R1 : Vérification du menu
    else {
        $stmt = $pdo->prepare('SELECT code FROM menus WHERE code = ?');
        $stmt->execute([$menuCode]);

        if (!$stmt->fetch()) {
            $message = 'R1 : Le menu sélectionné est invalide.';
        }
    }

    // R2 : Vérification des dates
    if ($message === null) {

        // Vérifier la date de début
        $dateDebutObj = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);
        $erreursDebut = DateTimeImmutable::getLastErrors();

        if (
            !$dateDebutObj
            || $dateDebutObj->format('Y-m-d') !== $dateDebut
            || ($erreursDebut !== false && (
                $erreursDebut['warning_count'] > 0
                || $erreursDebut['error_count'] > 0
            ))
        ) {
            $message = 'R2 : La date de début est invalide.';
        }

        // Vérifier la date de fin
        if ($message === null) {
            $dateFinObj = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin);
            $erreursFin = DateTimeImmutable::getLastErrors();

            if (
                !$dateFinObj
                || $dateFinObj->format('Y-m-d') !== $dateFin
                || ($erreursFin !== false && (
                    $erreursFin['warning_count'] > 0
                    || $erreursFin['error_count'] > 0
                ))
            ) {
                $message = 'R2 : La date de fin est invalide.';
            }
        }

        // Vérifier que la date de fin >= date de début
        if ($message === null && $dateFinObj < $dateDebutObj) {
            $message = 'R2 : La date de fin doit être supérieure ou égale à la date de début.';
        }

        // Vérifier que la réservation ne dépasse pas 5 jours
        if ($message === null) {
            $nombreJours = $dateDebutObj->diff($dateFinObj)->days + 1;

            if ($nombreJours > 5) {
                $message = 'R2 : La réservation ne peut pas dépasser 5 jours.';
            }
        }
    }

    // Déterminer le type du message
    if ($message !== null) {
        $type = 'erreur';
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $_POST,
        'dateJour' => $dateJour,
    ]);
});


// R2 : Vérification du format et de la validité des dates
$dateDebutObj = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);
$dateFinObj = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin);

$erreursDebut = DateTimeImmutable::getLastErrors();

if (
    !$dateDebutObj
    || $dateDebutObj->format('Y-m-d') !== $dateDebut
    || ($erreursDebut !== false && ($erreursDebut['warning_count'] > 0 || $erreursDebut['error_count'] > 0))
) {
    $message = 'R2 : La date de début est invalide.';
}

$erreursFin = DateTimeImmutable::getLastErrors();

if (
    $message === null
    && (
        !$dateFinObj
        || $dateFinObj->format('Y-m-d') !== $dateFin
        || ($erreursFin !== false && ($erreursFin['warning_count'] > 0 || $erreursFin['error_count'] > 0))
    )
) {
    $message = 'R2 : La date de fin est invalide.';
}

// R2 : La date de fin doit être supérieure ou égale au début
if (
    $message === null
    && $dateFinObj < $dateDebutObj
) {
    $message = 'R2 : La date de fin doit être supérieure ou égale à la date de début.';
}

// R2 : La réservation ne doit pas dépasser 5 jours
if ($message === null) {
    $nombreJours = $dateDebutObj->diff($dateFinObj)->days + 1;

    if ($nombreJours > 5) {
        $message = 'R2 : La réservation ne peut pas dépasser 5 jours.';
    }
}

// Déterminer le type du message
if ($message !== null) {
    $type = 'erreur';
}


// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
