#!/usr/bin/env bash
# Adds the exported wars (asks the winners), then commits and pushes them: bash scripts/add-wars.sh
set -euo pipefail

# where the war export script's files are downloaded (change it, or set WAR_EXPORTS before running)
EXPORTS="${WAR_EXPORTS:-D:/IDM/Video/war-export}"
WARS="database/data/wars"

cd "$(dirname "$0")/.."

# only the war files go in the commit, so nothing else may be waiting in it
if ! git diff --cached --quiet; then
    echo "Some changes are already staged (git add). Commit or unstage them first."
    exit 1
fi

shopt -s nullglob
files=("$EXPORTS"/*.json)
if [ ${#files[@]} -eq 0 ]; then
    echo "No export files in $EXPORTS"
    exit 1
fi

php artisan wars:add "${files[@]}"

git add "$WARS"
if git diff --cached --quiet; then
    echo "Nothing new to publish."
    exit 0
fi

# the files must still load (the live site rebuilds its database from them)
php artisan migrate:fresh --seed --force > /dev/null

# "Add wars 2026-11-30 17:00, 2026-11-30 20:00" (new war files), or "Update war winners"
added=$(git diff --cached --name-only --diff-filter=A -- "$WARS" | sed -n 's#.*/\([0-9-]*\)-\([0-9][0-9]\)\.json$#\1 \2:00#p' | paste -sd ',' - | sed 's/,/, /g')
msg=${added:+Add wars $added}
git commit -q -m "${msg:-Update war winners}"
git log -1 --oneline

branch=$(git branch --show-current)
if [ "$branch" != "main" ]; then
    echo "Committed on '$branch': not pushed (only main goes live)."
    exit 0
fi
git push
git push-wos
echo "Pushed: the site updates after Laravel Cloud deploys."
