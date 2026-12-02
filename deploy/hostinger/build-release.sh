#!/usr/bin/env bash
# Assembles the two folders the Hostinger deploy uploads, from an already
# built frontend (frontend/dist) and an already installed backend
# (backend/vendor from `composer install --no-dev`).
#
#   release/public_html/   → domains/sanad.yusufradwan.com/public_html/
#   release/sanad-backend/ → domains/sanad.yusufradwan.com/sanad-backend/
#
# Never included: backend/.env, the contents of backend/storage/ (uploads,
# logs, sessions live only on the server), tests, dev tooling.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
OUT="${1:-$ROOT/release}"
mkdir -p "$OUT" && OUT="$(cd "$OUT" && pwd)"   # absolute: later steps cd elsewhere
HERE="$ROOT/deploy/hostinger"

test -s "$ROOT/frontend/dist/index.html" || { echo "frontend/dist missing — run npm run build first" >&2; exit 1; }
test -f "$ROOT/backend/vendor/autoload.php" || { echo "backend/vendor missing — run composer install first" >&2; exit 1; }

rm -rf "$OUT"
mkdir -p "$OUT/public_html" "$OUT/sanad-backend"

# ── Web root: built SPA + API bridge + rewrite rules ─────────────────────────
cp -a "$ROOT/frontend/dist/." "$OUT/public_html/"
cp "$HERE/api.php" "$OUT/public_html/api.php"
cp "$HERE/.htaccess" "$OUT/public_html/.htaccess"
# Laravel's own public/ files that belong in the web root
cp "$ROOT/backend/public/robots.txt" "$OUT/public_html/robots.txt" 2>/dev/null || true
[ -f "$OUT/public_html/favicon.ico" ] || cp "$ROOT/backend/public/favicon.ico" "$OUT/public_html/" 2>/dev/null || true

# ── Backend: code + vendor, outside the web root ─────────────────────────────
tar -C "$ROOT/backend" \
  --exclude='./.env' --exclude='./.env.*' \
  --exclude='./storage' --exclude='./tests' --exclude='./docs' \
  --exclude='./node_modules' --exclude='./public' \
  --exclude='./.phpunit.cache' --exclude='./.phpunit.result.cache' \
  --exclude='./phpunit.xml' --exclude='./.git*' --exclude='./.editorconfig' \
  -cf - . | tar -C "$OUT/sanad-backend" -xf -
cp "$ROOT/backend/.env.production.example" "$OUT/sanad-backend/.env.production.example"
cp "$HERE/backend.htaccess" "$OUT/sanad-backend/.htaccess"
# Empty storage/ layout (only the repo's .gitignore/.htaccess placeholders).
# The installer copies in whatever the live storage/ is missing, never more.
(cd "$ROOT/backend/storage" && find . -type f \( -name .gitignore -o -name .htaccess \) -print0 \
  | while IFS= read -r -d '' f; do mkdir -p "$OUT/sanad-backend/storage-skeleton/$(dirname "$f")"; cp "$f" "$OUT/sanad-backend/storage-skeleton/$f"; done)

echo "public_html:   $(find "$OUT/public_html" -type f | wc -l) files"
echo "sanad-backend: $(find "$OUT/sanad-backend" -type f | wc -l) files"
