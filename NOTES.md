# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | ANDRIAMITANTSOA Ny Arotia Matthew| ETU4663 | MatthewAndria178|
| Étudiant B | RAKOTOMAHANDRY Joellara| ETU4980 | rakotomahandryjoellara93-tech|

Adresse du dépôt public : https://github.com/MatthewAndria178/cantine.git

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

### Niveau 1

- **Où se trouve chaque règle.**
  - `public/index.php` : la route `POST /reserver` (T1). Elle lit le formulaire, appelle les contrôles dans l'ordre, enregistre avec `montant = 0` et réaffiche la page avec `afficher(...)`.
  - `src/Validation.php` : R1 (nom, couverts, menu) et R2 (dates, durée) (T2, Matthew).
  - `src/Disponibilite.php` : R3 (`delai()`), puis R4 (`couvertsReserves()` et `places()`) (T3, Joellara).
  - `src/Dates.php` : fonctions communes sur les dates (`valide()`, `nbJours()`, `ecart()`).
- **Un fichier par règle**, pour éviter les conflits Git et pour que chacun puisse tester la partie de l'autre.
- **Ordre des contrôles.** La route appelle R1 et R2, puis R3, puis R4, et s'arrête au premier refus. R3 et R4 ne sont appelées que si `$erreur === null`.
- **R4 jour par jour.** On parcourt chaque jour de la période et, pour chacun, on additionne en SQL les couverts des réservations `confirmee` qui contiennent ce jour. Un seul jour en dépassement refuse toute la demande.
- **Requêtes préparées** partout (`prepare` puis `execute`), jamais de variable collée dans le SQL.
- **Date du jour** : lue dans le champ `date_jour` du formulaire, jamais avec `date()` ni `time()`.
- **Difficultés du niveau 1.**
  - Une ligne `$erreur = null;` placée après `Validation::controler(...)` effaçait les refus de R1 et R2. Elle a été supprimée.
  - `src/Disponibilite.php` avait été poussé vide (commit `d649073`). Le code de R3 et R4 a été écrit ensuite.
  - Dans `vendor/`, l'autoload faisait pointer `App\` vers `app/` au lieu de `src/`. Solution : `composer dump-autoload`.
  - Le dossier `vendor/` a été poussé dans Git par erreur. À retirer avec un `.gitignore`.

---

## Réponses aux questions de réflexion

### Niveau 1

1. **Pourquoi ne pas compter seulement sur le navigateur ?** Les contrôles du navigateur (champ « nombre », champ « date ») se contournent facilement : on peut modifier la page avec les outils du navigateur, désactiver JavaScript, ou envoyer directement une requête `POST /reserver` avec `curl` ou un autre programme. Le serveur reçoit alors n'importe quel texte (« abc », « 12,5 », « 2026-02-30 »). De plus, un navigateur ne connaît pas nos règles (menus existants, 120 couverts par jour). Seul le serveur contrôle vraiment, donc le code PHP doit refuser les mauvaises valeurs avant d'enregistrer.

2. **Où les réservations annulées sont-elles exclues ?** Dans `Disponibilite::couvertsReserves()` (fichier `src/Disponibilite.php`), la requête SQL contient `WHERE statut = 'confirmee'`. Si on l'oubliait, les places libérées par une annulation resteraient comptées. Mme Hanta verrait des jours « complets » alors qu'il reste de la place. Exemple : le 2026-03-10, le Collège Andohalo a 80 couverts et la réservation n° 4 (annulée, 50 couverts) compterait aussi, soit 130. Même 1 couvert serait refusé. Le cas N1-22 (80 + 40 = 120, doit être accepté) échouerait.

3. **Pourquoi un ordre fixe ?** Si plusieurs règles sont violées, le site doit toujours afficher le même message, le premier de la liste : R1, R2, R3, puis R4. L'ordre a aussi un sens logique : R3 et R4 calculent avec les dates et les couverts, donc elles n'ont de sens que si R1 et R2 sont déjà valides. Sinon, `new DateTime('abc')` provoquerait une erreur. Exemple de saisie qui viole deux règles : du « 2026-03-03 » au « 2026-03-02 », date du jour 2026-03-02. La fin est avant le début (R2), et le début est demain, donc moins de 2 jours après la date du jour (R3). Le site affiche **R2**, puisqu'il est vérifié avant R3.

### Niveau 2

1. 
2. 
3. 