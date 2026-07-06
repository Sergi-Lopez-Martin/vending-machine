#!/usr/bin/env bash
# Fails loudly if a forbidden pattern enters the codebase.
set -e

# Spanish leakage detector: common Spanish words that should never appear in an
# English-only codebase (accented chars plus frequent identifiers/comments).
if grep -rnI --exclude-dir={.git,node_modules,vendor,.claude} \
  -E "(á|é|í|ó|ú|ñ|¿|¡)|\b(moneda|devolver|cambio|producto|precio|monedero|credito|inserte|vacia|falta|mochila)\b" \
  --include="*.php" --include="*.ts" --include="*.vue" --include="*.md" . ; then
  echo "BLOCKED: Spanish text detected. The codebase is English-only." >&2
  exit 2
fi

if grep -rn --include="*.php" -E "(float \\\$|: float|\(float\))" backend/src/ 2>/dev/null | grep -iv "test"; then
  echo "WARNING: float usage detected in backend/src/ — money must be integer cents." >&2
  exit 2
fi

exit 0