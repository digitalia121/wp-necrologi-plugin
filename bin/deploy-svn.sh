#!/usr/bin/env bash
#
# Pubblica il plugin su WordPress.org (SVN) a partire dal commit git corrente.
#
#   bin/deploy-svn.sh            prepara trunk e tag, mostra le modifiche e chiede conferma
#   bin/deploy-svn.sh --prova    prepara tutto ma NON pubblica (nessun commit SVN)
#   bin/deploy-svn.sh --si       pubblica senza chiedere conferma e senza chiedere la
#                                password: usa quella salvata nel Portachiavi di macOS
#                                (si salva la prima volta che si pubblica dal Terminale)
#
# I file pubblicati sono quelli tracciati da git (git archive), esclusi quelli
# marcati "export-ignore" in .gitattributes. Le modifiche non committate in git
# non vengono pubblicate: lo script si ferma se ce ne sono.
#
# Variabili facoltative:
#   SVN_DIR   copia locale del repository SVN (predefinita: ~/wordpress-svn/portale-funebre-necrologi)
#   SVN_USER  utente WordPress.org per il commit (altrimenti lo chiede svn)

set -euo pipefail

SLUG="portale-funebre-necrologi"
SVN_URL="https://plugins.svn.wordpress.org/$SLUG"
SVN_DIR="${SVN_DIR:-$HOME/wordpress-svn/$SLUG}"
PROVA=0
SENZA_DOMANDE=0
[[ "${1:-}" == "--prova" ]] && PROVA=1
[[ "${1:-}" == "--si" ]] && SENZA_DOMANDE=1

GIT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
cd "$GIT_DIR"

errore() { echo "ERRORE: $*" >&2; exit 1; }

command -v svn >/dev/null || errore "svn non installato (brew install subversion)."

# --- Controlli sul repository git ------------------------------------------

[[ -z "$(git status --porcelain)" ]] || errore "ci sono modifiche non committate in git: committale prima di pubblicare."

VERSIONE_PLUGIN="$(sed -n 's/^[[:space:]]*Version:[[:space:]]*//p' "$SLUG.php" | head -1 | tr -d '\r ')"
VERSIONE_README="$(sed -n 's/^Stable tag:[[:space:]]*//p' readme.txt | head -1 | tr -d '\r ')"

[[ -n "$VERSIONE_PLUGIN" ]] || errore "versione non trovata in $SLUG.php."
[[ "$VERSIONE_PLUGIN" == "$VERSIONE_README" ]] || errore "versione del plugin ($VERSIONE_PLUGIN) diversa dallo Stable tag del readme ($VERSIONE_README)."
grep -q "^= $VERSIONE_PLUGIN =" readme.txt || echo "ATTENZIONE: nel changelog del readme manca la voce \"= $VERSIONE_PLUGIN =\"."

VERSIONE="$VERSIONE_PLUGIN"
COMMIT="$(git rev-parse --short HEAD)"

# --- Copia locale SVN ------------------------------------------------------

if [[ ! -d "$SVN_DIR/.svn" ]]; then
    echo "Copia SVN non trovata: la scarico in $SVN_DIR"
    mkdir -p "$(dirname "$SVN_DIR")"
    svn checkout -q "$SVN_URL" "$SVN_DIR"
fi

cd "$SVN_DIR"
[[ -z "$(svn status)" ]] || errore "la copia SVN in $SVN_DIR ha modifiche in sospeso (svn status). Annullale con: svn revert -R . && svn cleanup --remove-unversioned"
svn update -q

[[ ! -e "tags/$VERSIONE" ]] || errore "il tag $VERSIONE esiste già su WordPress.org: aumenta la versione prima di pubblicare."

# --- trunk = git archive del commit corrente -------------------------------

ESPORTAZIONE="$(mktemp -d)"
trap 'rm -rf "$ESPORTAZIONE"' EXIT

git -C "$GIT_DIR" archive HEAD | tar -x -C "$ESPORTAZIONE"

rsync -a --delete --exclude ".svn" "$ESPORTAZIONE/" "trunk/"

# Sicurezza: niente file nascosti (.git, .gitignore, .DS_Store, ...) ne' strumenti
# di sviluppo nel pacchetto. WordPress.org li segnala e puo' rifiutare l'aggiornamento.
NASCOSTI="$(find trunk -mindepth 1 \( -name '.svn' -prune \) -o \( -name '.*' -o -path 'trunk/bin' \) -print)"
if [[ -n "$NASCOSTI" ]]; then
    svn revert -q -R trunk && svn cleanup -q --remove-unversioned trunk
    errore "nel pacchetto ci sono file che non vanno pubblicati:
$NASCOSTI
Aggiungili a .gitattributes con export-ignore (o toglili da git)."
fi

# File nuovi da aggiungere, file spariti da rimuovere.
svn status trunk | awk '/^\?/ { sub(/^\?[ ]+/, ""); print }' | while IFS= read -r f; do svn add -q --parents "$f"; done
svn status trunk | awk '/^!/ { sub(/^![ ]+/, ""); print }' | while IFS= read -r f; do svn rm -q "$f"; done

svn copy -q trunk "tags/$VERSIONE"

# --- Riepilogo e conferma --------------------------------------------------

echo
echo "Versione $VERSIONE (commit git $COMMIT) pronta in $SVN_DIR"
echo
svn status trunk
echo "A  tags/$VERSIONE"
echo

if [[ $PROVA -eq 1 ]]; then
    echo "Modalità prova: niente pubblicato. Per annullare la preparazione:"
    echo "  cd \"$SVN_DIR\" && svn revert -R . && svn cleanup --remove-unversioned"
    exit 0
fi

RISPOSTA="s"
[[ $SENZA_DOMANDE -eq 1 ]] || read -r -p "Pubblicare la versione $VERSIONE su WordPress.org? [s/N] " RISPOSTA
if [[ "$RISPOSTA" != "s" && "$RISPOSTA" != "S" ]]; then
    echo "Annullato. La preparazione resta in $SVN_DIR; per annullarla:"
    echo "  cd \"$SVN_DIR\" && svn revert -R . && svn cleanup --remove-unversioned"
    exit 0
fi

OPZIONI=()
[[ -n "${SVN_USER:-}" ]] && OPZIONI+=(--username "$SVN_USER")
# Senza domande: niente richiesta di password, si usa quella salvata nel Portachiavi.
[[ $SENZA_DOMANDE -eq 1 ]] && OPZIONI+=(--non-interactive)

if ! svn commit "${OPZIONI[@]+"${OPZIONI[@]}"}" -m "Versione $VERSIONE" trunk tags; then
    echo
    echo "Pubblicazione non riuscita. Se manca la password salvata, pubblica una volta dal Terminale"
    echo "senza --si e inseriscila quando richiesta. Per annullare la preparazione:"
    echo "  cd \"$SVN_DIR\" && svn revert -R . && svn cleanup --remove-unversioned"
    exit 1
fi

echo
echo "Pubblicata la versione $VERSIONE. Ricorda di creare anche il tag git:"
echo "  git tag $VERSIONE $COMMIT && git push origin $VERSIONE"
