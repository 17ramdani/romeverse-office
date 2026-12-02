#!/usr/bin/env bash
# Pasang / perbarui runner Romeverse HQ. Jalankan sebagai root dari folder project:
#   cd /www/wwwroot/romeverse.space && bash runner/install.sh
set -euo pipefail
SRC="$(cd "$(dirname "$0")" && pwd)"

if [ "$(id -u)" -ne 0 ]; then echo "Jalankan sebagai root."; exit 1; fi

# 1. User khusus "agent" (bukan root, bukan www, tanpa sudo)
if ! id agent >/dev/null 2>&1; then
  useradd -m -s /bin/bash agent
  echo "✓ user agent dibuat"
fi
mkdir -p /home/agent/runner /home/agent/projects /etc/romeverse
cp "$SRC/runner.php" /home/agent/runner/runner.php
if [ ! -f /home/agent/runner/runner.env ]; then
  cp "$SRC/runner.env.example" /home/agent/runner/runner.env
  echo "✓ runner.env dibuat — ISI HQ_TOKEN sebelum menyalakan runner"
fi
chown -R agent:agent /home/agent
chmod 711 /home/agent            # nginx boleh masuk ke projects/, tapi tidak bisa melihat isi rumah agent
chmod 755 /home/agent/projects
chmod 700 /home/agent/runner
chmod 600 /home/agent/runner/runner.env

# 2. Git identitas untuk commit hasil kerja
sudo -u agent git config --global user.name "Romeverse Agent"
sudo -u agent git config --global user.email "agent@romeverse.space"
sudo -u agent git config --global init.defaultBranch main

# 3. PHP-FPM terpisah untuk preview (user agent)
cp "$SRC/php-fpm-agent.conf" /etc/romeverse/php-fpm-agent.conf
cp "$SRC/romeverse-preview-php.service" /etc/systemd/system/
cp "$SRC/romeverse-runner.service" /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now romeverse-preview-php >/dev/null
systemctl restart romeverse-preview-php
echo "✓ PHP preview: $(systemctl is-active romeverse-preview-php)"

# 4. Runner: aktifkan (dinyalakan ulang bila sudah berjalan, agar runner.php baru dipakai)
systemctl enable romeverse-runner >/dev/null
if systemctl is-active --quiet romeverse-runner; then
  # Restart di tengah tugas = tugas diulang dari awal (boros kuota). Restart hanya bila diminta.
  if [ "${1:-}" = "--restart" ]; then
    systemctl restart romeverse-runner
    echo "✓ runner diperbarui & dinyalakan ulang"
  else
    echo "• runner.php baru sudah disalin. Agar dipakai, restart saat TIDAK ada tugas berjalan (cek HQ → Papan tugas):"
    echo "    bash runner/install.sh --restart"
  fi
else
  echo "• runner belum dinyalakan. Setelah HQ_TOKEN diisi dan Claude Code login:"
  echo "    systemctl start romeverse-runner && journalctl -u romeverse-runner -f"
fi

# 5. Claude Code
if command -v claude >/dev/null 2>&1; then
  echo "✓ Claude Code $(claude --version 2>/dev/null | head -1)"
else
  echo "• Claude Code belum terpasang:  npm install -g @anthropic-ai/claude-code"
fi
