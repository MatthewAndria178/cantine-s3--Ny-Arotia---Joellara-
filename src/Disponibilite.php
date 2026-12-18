<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

final class Disponibilite
{

    public const CAPACITE = 120;

    public const DELAI_MIN = 2;

    public static function delai(string $dateJour, string $dateDebut): ?string
    {
        if (Dates::ecart($dateJour, $dateDebut) < self::DELAI_MIN) {
            return 'R3 : la réservation doit commencer au moins ' . self::DELAI_MIN
                . ' jours après la date du jour.';
        }

        return null;
    }

    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
               AND date_debut <= :jour
               AND date_fin >= :jour"
        );
        $stmt->execute([':jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    public static function places(PDO $pdo, int $couverts, string $dateDebut, string $dateFin): ?string
    {
        $jour = new DateTime($dateDebut);
        $fin = new DateTime($dateFin);

        while ($jour <= $fin) {
            $texte = $jour->format('Y-m-d');
            $reserves = self::couvertsReserves($pdo, $texte);

            if ($reserves + $couverts > self::CAPACITE) {
                return 'R4 : plus assez de places le ' . $texte . ' ('
                    . $reserves . ' couverts déjà réservés, '
                    . $couverts . ' demandés, maximum ' . self::CAPACITE . ' par jour).';
            }

            $jour->modify('+1 day');
        }

        return null;
    }
}