<?php

declare(strict_types=1);

namespace App;

use PDO;
use DateTime;

class ReglesDisponibilite
{
    // R3 : vérifier le délai de réservation
    public static function verifierDelai(
        string $dateJour,
        string $dateDebut
    ): bool {

        $jour = new DateTime($dateJour);
        $debut = new DateTime($dateDebut);

        $jour->modify('+2 days');

        return $debut >= $jour;
    }


    // R4 : vérifier la disponibilité des couverts
    public static function verifierDisponibilite(
        PDO $pdo,
        int $couverts,
        string $dateDebut,
        string $dateFin
    ): ?string {

        $requete = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
             AND date_debut <= :jour
             AND date_fin >= :jour"
        );

        $jour = new DateTime($dateDebut);
        $fin = new DateTime($dateFin);

        while ($jour <= $fin) {

            $date = $jour->format('Y-m-d');

            $requete->execute([
                ':jour' => $date
            ]);

            $total = (int) $requete->fetchColumn();

            if ($total + $couverts > 120) {
                return "R4 : disponibilité insuffisante pour le $date.";
            }

            $jour->modify('+1 day');
        }

        return null;
    }
}
