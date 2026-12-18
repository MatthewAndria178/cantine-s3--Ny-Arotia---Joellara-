<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * R1 (saisies) et R2 (dates) : T2, étudiant A.
 * Renvoie null si tout est correct, sinon le message d'erreur (qui commence par le numéro de la règle).
 */
final class Validation
{
    public static function controler(PDO $pdo, array $donnees): ?string
    {
        // ---------- R1 : saisies correctes ----------
        $client = trim((string) ($donnees['client'] ?? ''));
        if (mb_strlen($client) < 1 || mb_strlen($client) > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        $couverts = trim((string) ($donnees['couverts'] ?? ''));
        // ctype_digit refuse « abc », « 12,5 », « -3 » et le texte vide
        if (!ctype_digit($couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts par jour doit être un entier de 1 à 50.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => (string) ($donnees['menu'] ?? '')]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        // ---------- R2 : dates correctes ----------
        $debut = (string) ($donnees['date_debut'] ?? '');
        $fin = (string) ($donnees['date_fin'] ?? '');
        $jour = (string) ($donnees['date_jour'] ?? '');

        if (!Dates::valide($debut) || !Dates::valide($fin) || !Dates::valide($jour)) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister vraiment.';
        }
        if ($fin < $debut) { // les dates AAAA-MM-JJ se comparent comme du texte
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        if (Dates::nbJours($debut, $fin) > 5) {
            return 'R2 : la durée est d\'au plus 5 jours.';
        }

        return null;
    }
}