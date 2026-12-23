# AgriLoop

AgriLoop est un projet web PHP/MySQL developpe en equipe par quatre membres.

## Modules

- Ilyes Mami : categories et offres
- Amri Med Yassine : utilisateurs communs, associations et dons
- Belhoula Firas : avis et signalements
- Aziz Sassi : parcelles et consommations d'eau

## Socle commun deja present

- template FreshCart
- fond GettyImages-2228011090
- connexion PDO
- table utilisateur
- inscription, authentification et deconnexion
- roles agriculteur, acheteur et administrateur
- configuration XAMPP MySQL
- fichiers SQL de creation et reinitialisation
- controles HTML, JavaScript et PHP
- gestion CRUD des utilisateurs dans le back-office
- gestion des rôles et controle serveur des autorisations
- gestion sécurisée des sessions, CSRF et en-têtes HTTP

## Structure du projet

```text
config/          connexion PDO
database/        scripts SQL, installation, reinitialisation et migrations
model/           classes metier
controller/      validations et traitements
views/frontoffice/ pages utilisateur
views/backoffice/  pages administrateur
views/assets/      template, images et JavaScript
api/avis.php     API des avis, commentaires et signalements
avis.php         page des avis
signalement.php  page de signalement d'un avis
avis.css         styles de la page des avis
signalement.css  styles de la page de signalement
```

## Installation locale

1. Placer le projet dans `C:\xampp\htdocs\agriloop-main`.
2. Demarrer Apache et MySQL dans XAMPP.
3. Pour une nouvelle installation, executer la reinitialisation :

```powershell
cd C:\xampp\htdocs\agriloop-main
C:\xampp\php\php.exe database\reset.php
```

Le script demande de taper `RESET` et supprime puis recree toute la base
`agriloop`. Ne l'executez pas si vous devez conserver les donnees existantes.

Si la base contient une ancienne table `utilisateur` et que ses lignes doivent
etre conservees, ne lancez pas `reset.php`. Executez d'abord cette migration :

```powershell
cd C:\xampp\htdocs\agriloop-main
C:\xampp\php\php.exe database\migrate_utilisateur.php
```

Les anciennes lignes utilisateur sont conservees mais desactivees. Comme elles
n'avaient pas d'email ni de mot de passe, la migration leur attribue des
identifiants de remplacement; elles ne peuvent pas servir a se connecter.

Pour une ancienne base, appliquez aussi la migration suivante pour completer le
schema sans effacer les lignes existantes :

```powershell
cd C:\xampp\htdocs\agriloop-main
C:\xampp\php\php.exe database\migrate_dynamic_content.php
```

Cette migration cree egalement les tables `association` et `don` si elles
manquent, ainsi que les tables de commentaires et reactions.

4. Ouvrir l'accueil :

```text
http://localhost/agriloop-main/
```

Pages principales :

```text
Connexion      http://localhost/agriloop-main/views/frontoffice/login.php
Inscription    http://localhost/agriloop-main/views/frontoffice/register.php
Avis           http://localhost/agriloop-main/avis.php
Signalement    http://localhost/agriloop-main/signalement.php
Offres         http://localhost/agriloop-main/offres.php
Gestion offres http://localhost/agriloop-main/views/backoffice/offres.php
Moderation     http://localhost/agriloop-main/views/backoffice/signalements.php
Tableau admin  http://localhost/agriloop-main/views/backoffice/dashboard.php
```

### Recuperation du mot de passe

La page de connexion contient le lien **Mot de passe oublie ?**. Le lien email
est a usage unique, expire apres une heure et son jeton est stocke sous forme
hachée en base. Apres la reinitialisation, l'utilisateur doit se reconnecter.
Appliquez la migration sur une base existante :

```powershell
cd C:\xampp\htdocs\agriloop-main
C:\xampp\php\php.exe database\migrate_password_reset.php
```

Pour l'envoi email, configurez le serveur SMTP dans l'environnement du processus
Apache (ne mettez jamais les identifiants dans le code ou dans Git), puis
redemarrez Apache :

```text
AGRILOOP_SMTP_HOST=smtp.example.com
AGRILOOP_SMTP_PORT=587
AGRILOOP_SMTP_SECURITY=tls
AGRILOOP_SMTP_USERNAME=compte-smtp
AGRILOOP_SMTP_PASSWORD=mot-de-passe-smtp
AGRILOOP_MAIL_FROM=no-reply@example.com
AGRILOOP_MAIL_FROM_NAME=AgriLoop
AGRILOOP_BASE_URL=http://localhost/agriloop-main
```

`AGRILOOP_SMTP_SECURITY` accepte `tls` (STARTTLS, habituellement port 587) ou
`ssl` (TLS direct, habituellement port 465). Pour un compte SMTP sans
authentification, les variables `AGRILOOP_SMTP_USERNAME` et
`AGRILOOP_SMTP_PASSWORD` peuvent etre omises. Pour une base locale sans SMTP,
le compte peut etre recupere directement sur le serveur avec la commande
ci-dessous; elle est CLI uniquement et demande confirmation avant de changer
le mot de passe :

```powershell
cd C:\xampp\htdocs\agriloop-main
C:\xampp\php\php.exe database\reset_password.php
```

S'il n'existe encore aucun administrateur, creez le premier depuis la ligne de
commande (le script ne supprime ni ne reinitialise aucune donnee) :

```powershell
cd C:\xampp\htdocs\agriloop-main
C:\xampp\php\php.exe database\create_admin.php
```

Le script demande les informations du compte, exige un mot de passe d'au moins
12 caracteres, et refuse de creer un autre compte administrateur s'il en existe
deja un. Connectez-vous ensuite sur la page Connexion; un compte administrateur
est redirige automatiquement vers le tableau de bord.

Depuis l'accueil, le lien **Avis** ouvre la page des avis. Depuis cette page,
les publications, commentaires, reactions et signalements sont lus/ecrits dans
MySQL. La consultation est publique; un compte actif est requis pour publier,
commenter, voter, aimer ou signaler. Les offres sont gerees par l'administrateur
dans le back-office; seules les offres actives apparaissent dans le formulaire.

Les operations CRUD sont disponibles dans les modules : les utilisateurs,
associations et dons sont geres dans le back-office; l'administrateur peut
creer, consulter, modifier et supprimer ces donnees. Les offres peuvent aussi
etre supprimees lorsqu'aucun avis ne les reference; sinon, elles peuvent etre
desactivees pour conserver l'historique. Un auteur peut modifier ou supprimer
ses avis, commentaires et signalements encore en attente. L'administrateur peut
gerer les avis et signalements depuis l'espace de moderation.
Le tableau de bord affiche les totaux des avis et signalements. Depuis l'espace
de moderation, l'administrateur peut bloquer le compte d'un auteur associe a un
avis, consulter tous les avis et supprimer un avis avec ses donnees associees.
La moderation permet de rechercher les avis et signalements par contenu, auteur
ou offre, puis de filtrer par statut. Un utilisateur actif ne peut pas signaler
son propre avis ni signaler plusieurs fois le meme avis. L’administrateur peut
exporter en CSV les resultats filtres des avis ou des signalements. Le formulaire
d’avis propose le glisser-deposer d’une image avec apercu et retrait avant envoi;
le signalement peut etre envoye dans une fenetre integree a l’avis.
Depuis la page Avis, un utilisateur connecte peut bloquer un auteur, masquer ses
avis et commentaires pour son propre compte, puis consulter sa liste de blocage
et debloquer une personne. Il peut aussi enregistrer les avis et les retrouver
dans la liste **Enregistrements** a cote de sa liste de blocage. Pour une base
existante, executez les migrations `database/migrate_user_blocks.php` et
`database/migrate_saved_reviews.php` apres `migrate_dynamic_content.php`.
La suppression de l'historique complet est disponible uniquement sur la page
administrateur **Avis et signalements** et supprime aussi les avis masques.
Depuis la modération, l’administrateur peut ouvrir la fiche claire d’un auteur
et l’imprimer ou l’enregistrer en PDF; elle affiche ses coordonnées, son rôle
et l’état du compte sans identifiant technique ni données de montant.
Les avis acceptent une image JPG, PNG ou WEBP de 5 Mo maximum. La migration
`database/migrate_dynamic_content.php` ajoute la colonne de stockage si necessaire.

Pour importer les anciens avis, commentaires et signalements d'un navigateur,
connectez-vous avec un compte actif puis ouvrez `avis.php` ou `signalement.php`
dans le meme navigateur. L'import conserve les noms affiches des avis et
commentaires historiques sans les rattacher au compte qui lance l'import, et ne
supprime le stockage local qu'apres une importation reussie. Les associations
et les dons utilisent deja les tables MySQL `association` et `don`.

phpMyAdmin :

```text
http://localhost/phpmyadmin
```

## Comptes de demonstration

Ces comptes sont crees uniquement par `database\reset.php` :

```text
Agriculteur
Email : agriculteur@agriloop.tn
Mot de passe : Farmer123!

Acheteur
Email : acheteur@agriloop.tn
Mot de passe : Acheteur123!

Administrateur
Email : admin.agriloop@agriloop.tn
Mot de passe : AgriloopAdmin2026!
```

## Regles d'acces

- L'agriculteur peut proposer un don.
- L'acheteur peut proposer une association.
- L'administrateur peut accepter, modifier ou supprimer les associations.
- L'administrateur peut confirmer, annuler, modifier ou supprimer les dons.

## Organisation Git

`main` contient uniquement le socle commun valide :

- template
- connexion PDO
- utilisateur
- authentification
- navigation commune
- scripts de base

Chaque membre travaille dans sa branche personnelle :

```text
ilyes-mami-offres
med-yassine-amri-dons-associations
belhoula-firas-avis-signalements
aziz-sassi-parcelles-eau
```

Avant de commencer :

```powershell
git switch main
git pull origin main
git switch -c NOM-ET-NOMDUMODULE
```

Chaque membre ne doit modifier que son module, sauf pour un fichier commun
coordonne avec toute l'equipe.

Avant un merge :

```powershell
C:\xampp\php\php.exe -l fichier.php
git diff
git status
git add .
git commit -m "Description claire"
git push -u origin NOM-ET-NOMDUMODULE
```

Ne jamais modifier directement `main`.
