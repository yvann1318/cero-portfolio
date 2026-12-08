#!/bin/sh
# Déploiement de la production, lancé par GitHub Actions (job deploy de .github/workflows/ci.yml) une fois la CI au vert.
# La clé SSH de la CI est limitée à ce script (~/.ssh/authorized_keys : command=..., restrict) : elle ne peut rien faire d'autre.
# Entrée standard : archive des îlots React compilés par la CI (pas de Node.js sur OVH).
# SSH_ORIGINAL_COMMAND : le commit testé par la CI ; c'est exactement celui-là qui est déployé, pas un plus récent.
set -eu
umask 022
cd "$HOME/portfolio"

fail() {
    echo "Déploiement interrompu : $1" >&2
    exit 1
}

sha="${SSH_ORIGINAL_COMMAND:-}"
case "$sha" in
    "" | *[!0-9a-f]*) fail "commit attendu (40 caractères hexadécimaux)." ;;
esac
[ "${#sha}" -eq 40 ] || fail "commit attendu (40 caractères hexadécimaux)."

php -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || fail "PHP 8.4 requis en ligne de commande."

# Îlots reçus avant de toucher au site : une archive incomplète arrête tout, rien n'a encore changé.
incoming=$(mktemp -d "$HOME/deploy-admin.XXXXXX")
trap 'rm -rf "$incoming"' EXIT
tar xzf - -C "$incoming"
[ -f "$incoming/editor/editor.js" ] && [ -f "$incoming/gallery-dnd/gallery-dnd.js" ] || fail "archive des îlots incomplète."

before=$(git rev-parse HEAD)
git fetch --quiet origin
git merge --ff-only --quiet "$sha" || fail "le serveur ne peut pas avancer jusqu'à $sha (modification locale ?)."

if ! git diff --quiet "$before" HEAD -- composer.lock; then
    php "$HOME/bin/composer" install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader
fi

php bin/migrate.php

# mktemp crée le dossier en 700 : sans 755, Apache ne pourrait pas servir les îlots (403).
chmod -R u=rwX,go=rX "$incoming"
touch "$incoming/.gitkeep"
rm -rf www/assets/admin.old
mv www/assets/admin www/assets/admin.old
mv "$incoming" www/assets/admin
rm -rf www/assets/admin.old

echo "Déployé : $(git log -1 --format='%h %s')"
