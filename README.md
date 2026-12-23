# Agriloop — Parcelles

## Accès

Dans XAMPP, ouvrir `http://localhost/agriloop/index.php`.

## Base de données

Créer la base et un compte dédié dans MySQL/phpMyAdmin :

```sql
CREATE DATABASE agriloop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'agriloop_app'@'127.0.0.1' IDENTIFIED BY 'REMPLACER_PAR_UN_SECRET';
GRANT SELECT, INSERT, UPDATE, DELETE ON agriloop.* TO 'agriloop_app'@'127.0.0.1';
```

Importer `schema.sql` dans `agriloop`. Placer les variables dans la configuration Apache, puis redémarrer Apache (ne pas mettre le mot de passe dans le code du projet ou dans `.htaccess`) :

```apache
<Directory "C:/xampp/htdocs/agriloop">
    SetEnv AGRILOOP_DB_HOST 127.0.0.1
    SetEnv AGRILOOP_DB_NAME agriloop
    SetEnv AGRILOOP_DB_USER agriloop_app
    SetEnv AGRILOOP_DB_PASSWORD "REMPLACER_PAR_LE_MEME_SECRET"
</Directory>
```

Pour une base déjà créée, appliquer une seule fois `migrations/20261222_add_parcel_water_budget.sql` puis `migrations/20261222_add_parcel_boundaries.sql` dans phpMyAdmin.

Le module ne gère pas les comptes utilisateurs : les parcelles et les consommations forment un jeu de données commun. La session PHP reste utilisée pour les jetons CSRF.

## Organisation

- `controller/ParcelleController.php` et `controller/ConsommationEauController.php` : routes et validation des deux fonctionnalités.
- `model/ParcelleModel.php` et `model/ConsommationEauModel.php` : requêtes PDO correspondant aux tables du schéma.
- `views/frontoffice/parcelles.php` : liste des parcelles ; `views/frontoffice/ajouter-parcelle.html` et `views/frontoffice/saisir-consommation-eau.html` : formulaires HTML du front-office, alimentés par les contrôleurs.
- `views/frontoffice/assets/` : photographies agricoles et illustration vectorielle locale utilisées par le thème.
- `database.php` : connexion PDO ; `bootstrap.php` : session, CSRF et rendu.
- `index.php` : point d’entrée et routage des pages.
- `schema.sql` : schéma MySQL.

## CRUD

- Parcelles : `parcelles` (consultation), `parcelle.create` (ajout), `parcelle.edit&id=...` (modification) et `parcelle.delete&id=...` (suppression par POST).
- Consommations d’eau : `consommations` (consultation et ajout), `consommation.edit&id=...` (modification) et `consommation.delete&id=...` (suppression par POST).
- Espace de gestion : routes distinctes préfixées par `backoffice.` (par exemple `backoffice.parcelles` et `backoffice.consommations`).

Dans le formulaire de consommation, le champ Parcelle est saisissable et propose les parcelles existantes. Les noms en double sont différenciés par la localisation et l’identifiant; une saisie libre n’est acceptée que si le nom correspond à une seule parcelle.

Les formulaires valident les données côté client et côté serveur et utilisent un jeton CSRF. Le CRUD des parcelles et des consommations opère sur les données communes. Supprimer une parcelle supprime aussi ses consommations associées.

## Suivi hydrique

Lors de l’ajout ou de la modification d’une parcelle, il est possible de saisir un objectif mensuel local en m³/ha. Le formulaire calcule le budget total selon la superficie; le bilan compare ensuite les consommations réelles à cet objectif. Le champ est facultatif afin de ne pas appliquer de référence agronomique arbitraire.

La page Consommations d’eau présente, pour chaque parcelle, le volume du mois courant et son intensité en m³/ha, puis les compare à l’objectif local et au mois précédent. Une hausse supérieure à 20 % par hectare est signalée pour examen; il s’agit d’un indicateur de variation, pas d’un seuil agronomique universel. Les parcelles sans objectif restent visibles et les calculs sont automatiquement actualisés après chaque création, modification ou suppression d’une consommation.

Le formulaire de parcelle propose aussi une carte OpenStreetMap : recherchez la localité, dessinez le contour de la parcelle et l’application estime sa superficie en hectares. Le contour est conservé pour le recharger lors d’une modification. La carte et la recherche d’adresse nécessitent Internet; la recherche transmet l’adresse saisie à OpenStreetMap Nominatim.
