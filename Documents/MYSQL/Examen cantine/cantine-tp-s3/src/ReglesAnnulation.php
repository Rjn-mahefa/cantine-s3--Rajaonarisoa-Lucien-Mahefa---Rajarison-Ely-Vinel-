<?php

declare(strict_types=1);

namespace App;

use PDO;
use DateTimeImmutable;

class ReglesAnnulation
{
    // R8 : annuler une réservation et calculer le remboursement
    public static function annuler(
        PDO $pdo,
        int $id,
        string $dateJour
    ): array {

        // Rechercher la réservation
        $requete = $pdo->prepare(
            "SELECT * FROM reservations WHERE id = :id"
        );

        $requete->execute([
            ':id' => $id
        ]);

        $reservation = $requete->fetch(PDO::FETCH_ASSOC);

        // Vérifier si la réservation existe
        if (!$reservation) {
            return [
                'erreur' => 'R8 : Réservation introuvable.'
            ];
        }

        // Vérifier si elle est déjà annulée
        if ($reservation['statut'] === 'annulee') {
            return [
                'erreur' => 'R8 : Cette réservation est déjà annulée.'
            ];
        }

        // Calculer l'écart entre la date du jour et le début
        $jour = new DateTimeImmutable($dateJour);
        $debut = new DateTimeImmutable($reservation['date_debut']);

        $ecart = (int) $jour->diff($debut)->format('%r%a');

        // Refuser si la réservation a déjà commencé
        if ($ecart < 0) {
            return [
                'erreur' => 'R8 : Cette réservation a déjà commencé.'
            ];
        }

        // Déterminer le pourcentage de remboursement
        if ($ecart >= 7) {
            $pourcentage = 100;
        } elseif ($ecart >= 3) {
            $pourcentage = 50;
        } else {
            $pourcentage = 0;
        }

        // Calculer le montant du remboursement
        $remboursement = intdiv(
            (int) $reservation['montant'] * $pourcentage,
            100
        );

        // Enregistrer l'annulation
        $requete = $pdo->prepare(
            "UPDATE reservations
             SET statut = 'annulee',
                 date_annulation = :date,
                 remboursement = :remboursement
             WHERE id = :id"
        );

        $requete->execute([
            ':date' => $dateJour,
            ':remboursement' => $remboursement,
            ':id' => $id
        ]);

        return [
            'remboursement' => $remboursement,
            'pourcentage' => $pourcentage
        ];
    }
}
