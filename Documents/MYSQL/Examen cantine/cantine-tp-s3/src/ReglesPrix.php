<?php

declare(strict_types=1);

namespace App;

use PDO;
use DateTime;

class ReglesPrix
{
    // R5 : calculer le prix de base et la majoration express
    public static function calculerPrixBase(
        PDO $pdo,
        string $menu,
        int $couverts,
        string $dateJour,
        string $dateDebut,
        string $dateFin
    ): int {

        // Récupérer le prix du menu
        $requete = $pdo->prepare(
            "SELECT prix FROM menus WHERE code = :menu"
        );

        $requete->execute([
            ':menu' => $menu
        ]);

        $prixCouvert = (int) $requete->fetchColumn();

        // Calculer le nombre de jours
        $debut = new DateTime($dateDebut);
        $fin = new DateTime($dateFin);

        $nombreJours = $debut->diff($fin)->days + 1;

        // Calculer le nombre de repas
        $repas = $couverts * $nombreJours;

        // Calculer le prix de base
        $prixBase = $repas * $prixCouvert;

        // Calculer l'écart entre aujourd'hui et le début
        $jour = new DateTime($dateJour);
        $ecart = $jour->diff($debut)->days;

        // Appliquer la majoration de 10 % si l'écart est de 2 à 4 jours
        if ($ecart >= 2 && $ecart <= 4) {
            $prixBase = $prixBase + intdiv($prixBase * 10, 100);
        }

        return $prixBase;
    }
}
