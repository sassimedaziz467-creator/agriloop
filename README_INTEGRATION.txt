AGRILOOP - BRANCHE avis-signalement

Cette archive contient les fichiers propres au module Avis et Signalement.
Elle est a ajouter SUR UNE BRANCHE creee depuis la branche main.

Fichiers inclus :
- avis.php, avis.css, avis.html
- signalement.php, signalement.css, signalement.html
- api/avis.php
- config/ReviewImageStorage.php
- views/backoffice/signalements.php
- uploads/avis/.htaccess

Integration Git :
1. Aller sur GitHub et ouvrir le depot.
2. Creer la branche "avis-signalement" a partir de main.
3. Extraire cette archive.
4. Copier les fichiers/dossiers dans le projet en conservant exactement
   les chemins (ne pas remplacer tout le projet).
5. Commit : "Ajout du module avis et signalement".
6. Ouvrir une Pull Request de avis-signalement vers main.

DEPENDANCES :
Le module utilise la configuration de base, les sessions, les tables
avis / avis_commentaire / avis_reaction / signalement, les offres et les
utilisateurs deja presents dans la base commune. Le schema SQL et les
migrations du projet original contiennent deja ces tables.
