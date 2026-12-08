# Copie de la base et des photos de production vers ce PC (procedure : docs/sauvegardes.md).
# Usage : powershell -ExecutionPolicy Bypass -File bin\backup-prod.ps1
# Messages sans accents : Windows PowerShell 5.1 lit un .ps1 sans BOM en ANSI.
param(
    [string]$Server = 'utilisateur@ssh.clusterXXX.hosting.ovh.net',
    [string]$Destination = "$HOME\Documents\Sauvegardes-cerotattoo"
)

$ErrorActionPreference = 'Stop'
$folder = Join-Path $Destination (Get-Date -Format 'yyyy-MM-dd')
New-Item -ItemType Directory -Force $folder | Out-Null
$archive = Join-Path $folder 'sauvegarde.tar.gz'

# Archive preparee sur le serveur (umask 077 : lisible par le seul compte, hors du dossier web), rapatriee puis supprimee.
# mysqldump lit ses identifiants dans ~/.my.cnf (cree a l'etape 10b), jamais sur la ligne de commande.
ssh $Server 'umask 077 && cd ~ && mysqldump nom_de_la_base > sauvegarde-base.sql && tar czf sauvegarde.tar.gz sauvegarde-base.sql -C portfolio/www uploads && rm sauvegarde-base.sql'
if ($LASTEXITCODE -ne 0) { throw 'Echec de la preparation de la sauvegarde sur le serveur.' }

scp "${Server}:sauvegarde.tar.gz" $archive
if ($LASTEXITCODE -ne 0) { throw 'Echec du telechargement de la sauvegarde.' }

ssh $Server 'rm -f ~/sauvegarde.tar.gz'

$size = [math]::Round((Get-Item $archive).Length / 1MB, 1)
Write-Host "Sauvegarde enregistree : $archive ($size Mo)"
