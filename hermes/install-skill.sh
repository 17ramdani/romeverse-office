#!/usr/bin/env bash
# Pasang skill "romeverse-office" ke Hermes dan isi token API-nya.
# Jalankan sebagai root dari folder proyek:
#   cd /www/wwwroot/romeverse.space && bash hermes/install-skill.sh
set -euo pipefail

HERMES_USER="${HERMES_USER:-hermes}"
HERMES_HOME="$(getent passwd "$HERMES_USER" | cut -d: -f6)/.hermes"
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
SKILL_SRC="$APP_DIR/hermes/skills/romeverse-office"
SKILL_DST="$HERMES_HOME/skills/romeverse/romeverse-office"

[[ $EUID -eq 0 ]] || { echo "Jalankan sebagai root."; exit 1; }
[[ -d "$HERMES_HOME" ]] || { echo "Folder Hermes tidak ditemukan: $HERMES_HOME"; exit 1; }

TOKEN="$(grep -E '^OFFICE_API_TOKEN=' "$APP_DIR/.env" | cut -d= -f2-)"
[[ -n "$TOKEN" ]] || { echo "OFFICE_API_TOKEN kosong di $APP_DIR/.env"; exit 1; }

echo "→ Salin skill ke $SKILL_DST"
mkdir -p "$SKILL_DST"
cp -r "$SKILL_SRC/." "$SKILL_DST/"
chmod +x "$SKILL_DST/scripts/office.sh"

echo "→ Simpan token ke $HERMES_HOME/.env (tidak ditampilkan)"
ENV_FILE="$HERMES_HOME/.env"
touch "$ENV_FILE"
if grep -q '^ROMEVERSE_OFFICE_TOKEN=' "$ENV_FILE"; then
    sed -i "s|^ROMEVERSE_OFFICE_TOKEN=.*|ROMEVERSE_OFFICE_TOKEN=${TOKEN}|" "$ENV_FILE"
else
    printf '\nROMEVERSE_OFFICE_TOKEN=%s\n' "$TOKEN" >> "$ENV_FILE"
fi

chown -R "$HERMES_USER:$HERMES_USER" "$HERMES_HOME/skills/romeverse" "$ENV_FILE"
chmod 600 "$ENV_FILE"

echo "→ Uji koneksi sebagai user $HERMES_USER"
sudo -u "$HERMES_USER" env ROMEVERSE_OFFICE_TOKEN="$TOKEN" bash "$SKILL_DST/scripts/office.sh" agents | tail -1
sudo -u "$HERMES_USER" env ROMEVERSE_OFFICE_TOKEN="$TOKEN" bash "$SKILL_DST/scripts/office.sh" assign natt security "Uji instalasi skill" | tail -2 || true

echo "✓ Skill terpasang. Restart Hermes agar membaca token baru."
