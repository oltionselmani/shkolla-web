#!/usr/bin/env bash
# Krijon paketën për hosting: build/kuvendi-lezhes-htdocs.zip
#
# Përfshin vetëm kodin e faqes. NUK përfshin:
#   - kopjen e vjetër kuvendi-lezhes/ dhe z-panevojshme/
#   - dosjen deploy/, .git, README
#   - dokumentet dhe fotot e ngarkuara më parë (uploads, foto publikimesh, foto stafi)
#   - config/config.local.php (krijohet në host, me të dhënat e hostit)
#
# Përdorimi:  bash deploy/build.sh
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="$ROOT/build"
STAGE="$OUT/htdocs"

rm -rf "$OUT"
mkdir -p "$STAGE"

cd "$ROOT"

# Kopjo skedarët e ndjekur nga git, me përjashtimet më poshtë
git ls-files -z | while IFS= read -r -d '' f; do
  case "$f" in
    kuvendi-lezhes/*|z-panevojshme/*|deploy/*|README.md|.gitignore) continue ;;
    public/public-backend/uploads/profili/default-profile.png) ;;
    public/public-backend/uploads/*/.htaccess|public/public-backend/uploads/.htaccess) ;;
    public/public-backend/uploads/*) continue ;;
    public/public-backend/biografite/*.htaccess) ;;
    public/public-backend/biografite/*) continue ;;
    publikimet/publikim-backend/foto-publikimet/.htaccess) ;;
    publikimet/publikim-backend/foto-publikimet/*) continue ;;
    publikimet/publikim-backend/biografite/.htaccess) ;;
    publikimet/publikim-backend/biografite/*) continue ;;
  esac
  mkdir -p "$STAGE/$(dirname "$f")"
  cp -p "$f" "$STAGE/$f"
done

# Fotot e lajmeve demo (përdoren nga deploy/demo_data.sql)
for i in 1 2 3; do
  cp -p "img/aktiviteti-$i.jpg" "$STAGE/publikimet/publikim-backend/foto-publikimet/demo_aktiviteti-$i.jpg"
done

# Opsionale: zvogëlo fotot JPG shumë të mëdha (p.sh. img/me-te-rejat.jpg ~13MB) që faqja të hapet shpejt.
# Bëhet vetëm në paketë; origjinalet në repo nuk preken. Kërkon python3 + Pillow; përndryshe kapërcehet.
if command -v python3 >/dev/null 2>&1 && python3 -c "import PIL" >/dev/null 2>&1; then
  python3 - "$STAGE/img" <<'PY'
import os, sys
from PIL import Image
d = sys.argv[1]
for n in os.listdir(d):
    p = os.path.join(d, n)
    if n.lower().endswith(('.jpg', '.jpeg')) and os.path.getsize(p) > 1_000_000:
        im = Image.open(p)
        im.thumbnail((2400, 2400))
        im.convert('RGB').save(p, 'JPEG', quality=82, progressive=True)
        print(f"  zvogëluar: {n} -> {os.path.getsize(p)//1024} KB")
PY
fi

# Siguro që dosjet e ngarkimeve ekzistojnë
mkdir -p "$STAGE/public/public-backend/uploads/profili" \
         "$STAGE/publikimet/publikim-backend/biografite" \
         "$STAGE/publikimet/publikim-backend/foto-publikimet"

# Kontroll: asnjë sekret dhe asnjë config.local.php në paketë
if [ -f "$STAGE/config/config.local.php" ]; then
  echo "GABIM: config.local.php nuk duhet të jetë në paketë" >&2; exit 1
fi

(cd "$STAGE" && zip -qr "$OUT/kuvendi-lezhes-htdocs.zip" . -x '*.DS_Store')
echo "Gati: $OUT/kuvendi-lezhes-htdocs.zip ($(du -h "$OUT/kuvendi-lezhes-htdocs.zip" | cut -f1))"
