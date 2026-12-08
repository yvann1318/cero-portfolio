# Déploiement continu (GitHub Actions → OVH)

Mis en place le 8 décembre 2026. Un `git push` sur `master` met la production à jour, une fois la CI au vert.

## Fonctionnement

1. `.github/workflows/ci.yml` : les jobs `php`, `islands` et `migrations` vérifient le code.
2. Tous au vert, sur un push vers `master`, avec la variable `DEPLOY_ENABLED` à `true` : le job `deploy` compile les îlots React (pas de Node.js sur OVH) et se connecte en SSH au serveur.
3. Sur le serveur, `bin/deploy.sh` :
   - reçoit les îlots compilés et vérifie que l'archive est complète ;
   - avance le dépôt jusqu'au **commit exact testé par la CI** (`git merge --ff-only`) ;
   - lance `composer install --no-dev` si `composer.lock` a changé ;
   - applique les migrations (`bin/migrate.php`) ;
   - remplace `www/assets/admin/`.

Chaque déploiement apparaît dans l'onglet **Actions** de GitHub (environnement `production`).

## Sécurité

- Clé SSH dédiée (`github-actions-deploy`, ed25519), rangée dans le secret GitHub `OVH_DEPLOY_KEY`.
- Sur le serveur, `~/.ssh/authorized_keys` la limite au script : `command="sh portfolio/bin/deploy.sh",restrict`. Même volée, elle ne donne ni terminal, ni transfert de fichiers, ni tunnel.
- Variables du dépôt `DEPLOY_SSH_TARGET` (utilisateur@hôte) et `DEPLOY_KNOWN_HOSTS` (clé publique du serveur, vérifiée une fois) : un faux serveur est refusé.
- Le script n'accepte qu'un identifiant de commit de 40 caractères hexadécimaux.

## Attention : les migrations s'appliquent toutes seules

Une migration poussée sur `master` est exécutée en production dans la minute. Avant une migration qui supprime ou transforme des données : faire une copie (`docs/sauvegardes.md`, section 2), et la tester en local d'abord.

## Opérations courantes

| Besoin | Comment |
|---|---|
| Couper les déploiements | GitHub → Settings → Secrets and variables → Actions → Variables : `DEPLOY_ENABLED` = `false` |
| Revenir à la version précédente | `git revert <commit>` puis `git push` : le retour en arrière est déployé comme une modification normale |
| Relancer un déploiement | Actions → le workflow → **Re-run jobs** |
| Déploiement refusé « le serveur ne peut pas avancer » | un fichier suivi par Git a été modifié directement sur le serveur : `cd ~/portfolio && git status`, puis annuler la modification locale |

## Changer la clé (perte, fuite, départ d'une personne)

1. Sur le PC : `ssh-keygen -t ed25519 -f "$HOME\.ssh\cerotattoo_deploy" -C "github-actions-deploy"` (Entrée deux fois).
2. Sur le serveur : supprimer l'ancienne ligne `github-actions-deploy` de `~/.ssh/authorized_keys` (`nano`), puis ajouter la nouvelle avec le même préfixe `command="sh portfolio/bin/deploy.sh",restrict`.
3. Sur GitHub : remplacer la valeur du secret `OVH_DEPLOY_KEY`.
4. Supprimer la clé privée du PC une fois enregistrée dans GitHub.
