# Sauvegarde et restauration

Hébergement OVH Canada mutualisé (offre Pro, SSH). Deux niveaux de protection :

| Niveau | Qui | Contenu | Rétention |
|---|---|---|---|
| 1. Sauvegardes OVH | automatique | fichiers (dont `www/uploads`) et base | fichiers : J-1, J-2, J-3, 1 semaine, 2 semaines ; base : quotidienne, 30 jours |
| 2. Copie sur le PC | manuelle, mensuelle | base + `www/uploads` | à gérer soi-même (6 mois conseillés) |

Les sauvegardes OVH sont « non contractuelles » et disparaissent avec le compte (piratage, résiliation, incident) : le niveau 2 est la seule copie indépendante.

## 1. Sauvegardes OVH

Espace client OVH → Web Cloud → Hébergements → `utilisateur.clusterXXX.hosting.ovh.net` :

- **Fichiers** : onglet **FTP-SSH** → **Restaurer une sauvegarde** → choisir la date.
- **Base** : onglet **Bases de données** → `…` à droite de `nom_de_la_base` → **Restaurer une sauvegarde**.

Toujours restaurer **les fichiers et la base à la même date**, sinon la base référence des photos absentes (ou l'inverse). Une restauration écrase définitivement l'état actuel : faire d'abord une copie de niveau 2.

## 2. Copie sur le PC (une fois par mois, et après chaque gros ajout de photos)

### Prérequis (une seule fois, déjà fait le 3 décembre 2026)

Sur le serveur, `~/.my.cnf` (droits `600`, hors du dossier web) contient les identifiants de la base, générés depuis le `.env` : `mysqldump` les lit sans qu'ils apparaissent dans une commande ou l'historique. À refaire seulement si le mot de passe de la base change :

```bash
cd ~/portfolio && (umask 077; php -r 'require "config/bootstrap.php"; file_put_contents(getenv("HOME") . "/.my.cnf", "[client]\nhost=" . $_ENV["DB_HOST"] . "\nuser=" . $_ENV["DB_USER"] . "\npassword=\"" . $_ENV["DB_PASSWORD"] . "\"\n\n[mysqldump]\nno-tablespaces\nsingle-transaction\n");') && ls -l ~/.my.cnf
```

### Lancer la copie (sur le PC, à la racine du projet)

```powershell
powershell -ExecutionPolicy Bypass -File bin\backup-prod.ps1
```

Le mot de passe SSH est demandé 3 fois (préparer, télécharger, nettoyer). Résultat : `Documents\Sauvegardes-cerotattoo\AAAA-MM-JJ\sauvegarde.tar.gz`, qui contient `sauvegarde-base.sql` et le dossier `uploads/`.

**Loi 25** : l'archive contient les messages de contact (renseignements personnels). La garder sur un poste protégé par mot de passe, jamais sur un support qui traîne, et supprimer les archives de plus de 6 mois.

## 3. Restauration à partir d'une copie du PC

Remplace la base et les photos de production par celles de l'archive. Faire d'abord une nouvelle copie (section 2) de l'état actuel.

1. Envoyer l'archive sur le serveur (sur le PC) :
   ```powershell
   scp "$HOME\Documents\Sauvegardes-cerotattoo\AAAA-MM-JJ\sauvegarde.tar.gz" utilisateur@ssh.clusterXXX.hosting.ovh.net:
   ```
2. Sur le serveur :
   ```bash
   cd ~ && umask 077 && mkdir restauration && tar xzf sauvegarde.tar.gz -C restauration
   mysql nom_de_la_base < restauration/sauvegarde-base.sql
   umask 022 && rm -rf ~/portfolio/www/uploads && cp -r restauration/uploads ~/portfolio/www/uploads
   find ~/portfolio/www/uploads -type d -exec chmod 755 {} + && find ~/portfolio/www/uploads -type f -exec chmod 644 {} +
   rm -rf restauration sauvegarde.tar.gz
   ```
3. Vérifier le site : galerie, présentation, connexion à l'admin.

Le `.htaccess` de `www/uploads` (aucune exécution PHP, pas de listing) est versionné dans Git : s'il manque après la copie, `cd ~/portfolio && git checkout -- www/uploads/.htaccess`.

## 4. Test de restauration

**3 décembre 2026**, première copie de production (102 Mo), restaurée dans une base séparée (`restore_test`) du Docker local :

- import sans erreur (dump MariaDB 10.3 du serveur → MySQL 8.0 local), 12 tables recréées ;
- 153 photos en ligne + 2 en corbeille, 19 migrations, 1 compte admin, 4 pages ;
- les 155 photos de la base ont leur image et leur miniature dans `uploads/` : aucun fichier manquant ;
- base de test et fichiers extraits supprimés ensuite.

Refaire ce test une fois par an, ou après un changement d'hébergement ou de version MySQL.
