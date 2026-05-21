#!/usr/bin/env bash
# =============================================================================
# deploy.sh — VPS deployment script for Road Damage Detection System
# Usage: bash deploy.sh
# Run as a user with sudo privileges on Ubuntu 22.04+
# =============================================================================

set -e

REPO_DIR="/var/www/road-damage-system"
AI_PORT=8000
WEB_PORT=8080

echo "════════════════════════════════════════"
echo "  Road Damage Detection — VPS Deploy"
echo "════════════════════════════════════════"

# ── System dependencies ───────────────────────────────────────────────────────
echo "→ Installing system dependencies..."
sudo apt-get update -y
sudo apt-get install -y \
    python3.10 python3-pip python3-venv \
    php8.2-cli php8.2-fpm php8.2-mbstring php8.2-xml php8.2-curl \
    php8.2-mysql php8.2-zip php8.2-bcmath \
    nginx mysql-client composer git curl unzip

# ── AI Service ────────────────────────────────────────────────────────────────
echo "→ Setting up AI Service..."
cd "$REPO_DIR/ai-service"

python3 -m venv venv
source venv/bin/activate
pip install --upgrade pip
pip install -r requirements.txt

# Copy env if not present
[ -f .env ] || cp .env.example .env

# Create systemd service for FastAPI
sudo tee /etc/systemd/system/road-ai.service > /dev/null <<EOF
[Unit]
Description=Road Damage AI Service (FastAPI)
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=$REPO_DIR/ai-service
ExecStart=$REPO_DIR/ai-service/venv/bin/uvicorn main:app --host 0.0.0.0 --port $AI_PORT --workers 2
Restart=on-failure
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF

sudo systemctl daemon-reload
sudo systemctl enable road-ai
sudo systemctl restart road-ai
echo "✓ AI Service running on port $AI_PORT"

# ── Laravel App ───────────────────────────────────────────────────────────────
echo "→ Setting up Laravel App..."
cd "$REPO_DIR/laravel-app"

composer install --no-dev --optimize-autoloader

[ -f .env ] || cp .env.example .env

php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Fix permissions
sudo chown -R www-data:www-data "$REPO_DIR/laravel-app/storage" \
    "$REPO_DIR/laravel-app/bootstrap/cache"
sudo chmod -R 775 "$REPO_DIR/laravel-app/storage" \
    "$REPO_DIR/laravel-app/bootstrap/cache"

# Create systemd service for Laravel (via artisan serve – use PHP-FPM+Nginx in prod)
sudo tee /etc/systemd/system/road-web.service > /dev/null <<EOF
[Unit]
Description=Road Damage Laravel Web App
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=$REPO_DIR/laravel-app
ExecStart=/usr/bin/php artisan serve --host=0.0.0.0 --port=$WEB_PORT
Restart=on-failure
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF

sudo systemctl daemon-reload
sudo systemctl enable road-web
sudo systemctl restart road-web
echo "✓ Laravel App running on port $WEB_PORT"

# ── Nginx (optional reverse proxy) ───────────────────────────────────────────
echo "→ Configuring Nginx..."
sudo tee /etc/nginx/sites-available/road-damage > /dev/null <<'NGINX'
server {
    listen 80;
    server_name _;

    # Laravel web app
    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        client_max_body_size 25M;
    }

    # AI service API (proxied under /ai/)
    location /ai/ {
        rewrite ^/ai(/.*)$ $1 break;
        proxy_pass http://127.0.0.1:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        client_max_body_size 25M;
    }
}
NGINX

sudo ln -sf /etc/nginx/sites-available/road-damage /etc/nginx/sites-enabled/road-damage
sudo nginx -t && sudo systemctl reload nginx
echo "✓ Nginx configured at port 80"

echo ""
echo "════════════════════════════════════════"
echo "  Deployment Complete!"
echo "  Web App : http://<your-vps-ip>"
echo "  AI API  : http://<your-vps-ip>/ai/docs"
echo "════════════════════════════════════════"
