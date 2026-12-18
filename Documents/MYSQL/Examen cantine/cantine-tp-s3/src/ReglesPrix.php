<?php

declare(strict_types=1);

namespace App;

use PDO;
use DateTime;

class ReglesPrix
{
    // R5, R6 et R7 : calcul complet du montant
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

        // R5 : Calculer le prix de base
        $montant = $repas * $prixCouvert;

        // R5 : Majoration de 10 % si l'écart est de 2 à 4 jours
        $jour = new DateTime($dateJour);
        $ecart = $jour->diff($debut)->days;

        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        // R6 : Remise de 10 % si le nombre de repas >= 100
        if ($repas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        // R7 : Arrondir à la centaine supérieure
        $montant = intdiv($montant + 99, 100) * 100;

        return $montant;
    }
}