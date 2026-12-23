# AgriLoop

AgriLoop est un projet web PHP/MySQL developpe en equipe par quatre membres.

## Modules

- Ilyes Mami : categories et offres
- Amri Med Yassine : utilisateurs communs, associations et dons
- Belhoula Firas : avis et signalements
- Aziz Sassi : parcelles et consommations d'eau

Les modules sont reunis dans le meme site d'equipe. La branche de travail des
dons et associations part du socle commun; les liens **Offres** et **Avis** sont
les autres modules deja integres par l'equipe, pas une autre copie de votre
espace.

## Acces aux metiers

- Acheteur : **Associations** pour voir les partenaires actifs, puis **Mes
  associations** apres connexion pour deposer une demande, declarer un produit
  recherche, definir besoin/capacite et suivre la validation.
  Il peut modifier ou supprimer uniquement ses propres associations; les
  associations liees a des dons ne peuvent pas etre supprimees physiquement.
- Agriculteur : **Dons** pour proposer un produit demande, puis **Mes dons**
  apres connexion pour filtrer l'historique, modifier/supprimer une proposition
  en attente et exporter son rapport.
  L'agriculteur ne peut plus modifier ni supprimer un don apres confirmation.
- Administrateur : **Back-office** pour valider/supprimer les associations,
  accepter/suivre ou supprimer les dons, gerer les offres et moderer les avis.
  Il peut uniquement desactiver ou supprimer les comptes; la suppression d'un
  compte lie a des dons est bloquee pour conserver l'historique.
- Profil : les utilisateurs peuvent consulter et modifier leurs informations,
  ajouter une photo ou un PDF, et les acheteurs/agriculteurs peuvent desactiver
  leur compte. Les dons confirmes ne sont plus modifiables par leur auteur.
- Classement : les agriculteurs et acheteurs voient les meilleurs donateurs.
  Le score sur 100 combine 60 % de la note moyenne des associations et 40 %
  du volume remis, normalise par rapport au premier donateur. Seuls les retraits
  termines sont comptes; une association peut noter apres le retrait.
- Carte : un agriculteur ou acheteur peut partager sa position GPS avec son
  accord. Seul l'acheteur proprietaire de l'association voit la position du don
  correspondant. La distance indiquee est a vol d'oiseau; OpenStreetMap ouvre
  l'itineraire routier. Les coordonnees necessaires a l'affichage ou a
  l'itineraire sont transmises au service OpenStreetMap.

## Socle commun deja present

- template AgriCulture, applique a l'ensemble des interfaces Front Office et Back Office
- fond GettyImages-2228011090
- connexion PDO
- table utilisateur
- inscription, authentification et deconnexion
- roles agriculteur, acheteur et administrateur
- configuration XAMPP MySQL
- fichiers SQL de creation et reinitialisation
- controles HTML, JavaScript et PHP
- gestion des comptes par l'administrateur (desactivation et suppression)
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

1. Placer le projet dans `C:\xampp\htdocs\agriloop`.
2. Demarrer Apache et MySQL dans XAMPP.
3. Pour une nouvelle installation, executer la reinitialisation :

```powershell
cd C:\xampp\htdocs\agriloop
C:\xampp\php\php.exe database\reset.php
```

Le script demande de taper `RESET` et supprime puis recree toute la base
`agriloop`. Ne l'executez pas si vous devez conserver les donnees existantes.
L'installation initialise aussi les tables `parcelles` et `consommations_eau`
depuis `schema.sql`. Pour une base existante, importez ce fichier apres avoir
selectionne `agriloop` dans phpMyAdmin; il cree les tables manquantes sans
effacer les donnees.

Si une ancienne table `parcelles` existe deja sans les limites cartographiques
ou le budget d'eau, verifiez d'abord ses colonnes puis executez uniquement la
migration correspondante dans `migrations/`. Ces scripts ajoutent des colonnes
et ne doivent pas etre relances si celles-ci existent deja.

Si la base contient une ancienne table `utilisateur` et que ses lignes doivent
etre conservees, ne lancez pas `reset.php`. Executez d'abord cette migration :

```powershell
cd C:\xampp\htdocs\agriloop
C:\xampp\php\php.exe database\migrate_utilisateur.php
```

Les anciennes lignes utilisateur sont conservees mais desactivees. Comme elles
n'avaient pas d'email ni de mot de passe, la migration leur attribue des
identifiants de remplacement; elles ne peuvent pas servir a se connecter.

Pour une ancienne base, appliquez aussi la migration suivante pour completer le
schema sans effacer les lignes existantes :

```powershell
cd C:\xampp\htdocs\agriloop
C:\xampp\php\php.exe database\migrate_dynamic_content.php
```

Cette migration cree egalement les tables `association` et `don` si elles
manquent, ainsi que les tables de commentaires et reactions.

Pour ajouter les positions GPS et integrer les anciennes evaluations des
donateurs dans les lignes correspondantes de `don` sans perdre les notes,
executez egalement :

```powershell
cd C:\xampp\htdocs\agriloop
C:\xampp\php\php.exe database\migrate_donor_map_and_ratings.php
```

La migration copie les evaluations de l'ancienne table `don_rating` vers les
colonnes d'evaluation de `don`, verifie la copie puis supprime cette ancienne
table. Faites une sauvegarde de la base avant l'execution.

Pour activer les photos d'associations sur une base existante, appliquez cette
migration non destructive :

```powershell
cd C:\xampp\htdocs\agriloop
C:\xampp\php\php.exe database\migrate_association_images.php
```

Les photos d'association acceptent les formats JPG, PNG et WEBP jusqu'a 5 Mo.
Elles peuvent etre ajoutees ou remplacees depuis la creation ou la modification
de l'association.

Pour activer les photos et documents PDF de profil sur une base existante,
executez la migration non destructive :

```powershell
cd C:\xampp\htdocs\agriloop
C:\xampp\php\php.exe database\migrate_profile_files.php
```

Les profils acceptent les images JPG, PNG, WEBP et les documents PDF jusqu'a
5 Mo. Les PDF sont telecharges en piece jointe plutot qu'affiches directement.

4. Ouvrir l'accueil :

```text
http://localhost/agriloop/
```

Pages principales :

```text
Connexion      http://localhost/agriloop/views/frontoffice/login.php
Inscription    http://localhost/agriloop/views/frontoffice/register.php
Avis           http://localhost/agriloop/avis.php
Signalement    http://localhost/agriloop/signalement.php
Offres         http://localhost/agriloop/offres.php
Gestion offres http://localhost/agriloop/views/backoffice/offres.php
Moderation     http://localhost/agriloop/views/backoffice/signalements.php
Tableau admin  http://localhost/agriloop/views/backoffice/dashboard.php
Mes associations http://localhost/agriloop/views/backoffice/associations-acheteur.php
Mes dons       http://localhost/agriloop/views/backoffice/dons-agriculteur.php
```

### Recuperation du mot de passe

La page de connexion contient le lien **Mot de passe oublie ?**. Le lien email
est a usage unique, expire apres une heure et son jeton est stocke sous forme
hachée en base. Apres la reinitialisation, l'utilisateur doit se reconnecter.
Appliquez la migration sur une base existante :

```powershell
cd C:\xampp\htdocs\agriloop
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
AGRILOOP_BASE_URL=http://localhost/agriloop
```

`AGRILOOP_SMTP_SECURITY` accepte `tls` (STARTTLS, habituellement port 587) ou
`ssl` (TLS direct, habituellement port 465). Pour un compte SMTP sans
authentification, les variables `AGRILOOP_SMTP_USERNAME` et
`AGRILOOP_SMTP_PASSWORD` peuvent etre omises. Pour une base locale sans SMTP,
le compte peut etre recupere directement sur le serveur avec la commande
ci-dessous; elle est CLI uniquement et demande confirmation avant de changer
le mot de passe :

```powershell
cd C:\xampp\htdocs\agriloop
C:\xampp\php\php.exe database\reset_password.php
```

S'il n'existe encore aucun administrateur, creez le premier depuis la ligne de
commande (le script ne supprime ni ne reinitialise aucune donnee) :

```powershell
cd C:\xampp\htdocs\agriloop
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

### Scénario de démonstration Associations et Dons

1. Connectez-vous comme acheteur et créez une association en renseignant son
   produit recherché, son besoin et sa capacité mensuelle. La demande commence
   en attente de validation.
2. Connectez-vous comme administrateur, consultez la demande puis activez-la.
   Vérifiez les informations de l'association et ses besoins.
3. Connectez-vous comme agriculteur et proposez un don lié à cette association.
   Le produit doit correspondre au besoin et la quantité ne peut pas dépasser
   le besoin restant ni la capacité disponible. Consultez ensuite le don dans
   votre historique et modifiez ou annulez-le tant qu'il est en attente.
4. Depuis le Back Office, consultez le don avec les informations liées de
   l'association et de l'agriculteur, puis confirmez-le. Après le retrait,
   clôturez-le comme terminé.
5. Comme acheteur propriétaire de l'association, consultez le don terminé et
   notez l'agriculteur. L'annulation dans les espaces utilisateur conserve
   l'historique métier; la suppression définitive est réservée à
   l'administration.

Les contrôles métier des associations et des dons sont vérifiés côté serveur
dans les contrôleurs PHP; les contraintes HTML5 seules ne remplacent pas cette
validation. Les jointures Association–Don–Utilisateur alimentent les listes et
les historiques des deux espaces.

### Cycle de vie des dons

Un don en attente peut etre confirme ou annule. Un don confirme peut etre
annule ou marque comme retire; les dons en attente dont la date de retrait est
passee expirent automatiquement lorsqu'un administrateur consulte le tableau
de bord ou la gestion des dons. Les retraits confirmes dont la date est passee
restent visibles comme etant en retard afin qu'ils puissent etre clotures ou
annules. Les dates de retrait passees ne sont pas acceptees pour les nouvelles
propositions.

Apres mise a jour du code sur une base existante, demarrer MySQL puis executer
la migration non destructive qui ajoute les statuts de don necessaires :

```powershell
cd C:\xampp\htdocs\agriloop
C:\xampp\php\php.exe database\migrate_donation_features.php
```

Le traitement d'expiration peut egalement etre execute periodiquement en CLI :

```powershell
cd C:\xampp\htdocs\agriloop
C:\xampp\php\php.exe database\expire_pending_donations.php
```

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
