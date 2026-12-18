<?php

declare(strict_types=1);

namespace App;

use DateTime;

/**
 * Petites fonctions sur les dates AAAA-MM-JJ (T1/T2/T6 : étudiant A).
 * Aucune lecture de l'horloge du serveur : toutes les dates viennent du formulaire.
 */
final class Dates
{
    /** Vrai si le texte est une date AAAA-MM-JJ qui existe vraiment (2026-02-30 : faux). */
    public static function valide(string $texte): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);

        return $d !== false && $d->format('Y-m-d') === $texte;
    }

    /** Nombre de jours de $debut à $fin, premier et dernier jour compris. */
    public static function nbJours(string $debut, string $fin): int
    {
        return self::ecart($debut, $fin) + 1;
    }

    /** Écart en jours entre deux dates (négatif si la seconde est avant la première). */
    public static function ecart(string $de, string $a): int
    {
        return (int) (new DateTime($de))->diff(new DateTime($a))->format('%r%a');
    }
}