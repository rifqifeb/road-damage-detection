# Road Damage Detection System

AI-powered web platform that detects road damage (potholes, cracks, surface damage) from images using **YOLOv9** + **FastAPI** + **Laravel 11**.

---

## Project Structure

```
road-damage-system/
├── best.pt                  # YOLOv9 model weights
├── ai-service/              # Python FastAPI AI inference service
│   ├── main.py
│   ├── requirements.txt
│   ├── core/
│   ├── app/api/v1/
│   ├── services/
│   ├── utils/
│   └── models/
├── laravel-app/             # Laravel 11 web application
│   ├── app/
│   ├── resources/views/
│   ├── routes/
│   └── database/migrations/
└── README.md
```

---

## 1. AI Service (FastAPI)

### Local Setup

```bash
cd ai-service

# Create virtual environment
python -m venv venv

# Activate (Windows)
venv\Scripts\activate
# Activate (Linux/macOS)
source venv/bin/activate

# Install dependencies
pip install -r requirements.txt

# Copy and configure environment
cp .env.example .env

# Run
uvicorn main:app --host 0.0.0.0 --port 8000 --reload
```

- Swagger UI: **http://localhost:8000/docs**
- Health check: **http://localhost:8000/health**
- Detection endpoint: `POST http://localhost:8000/api/v1/detect`

### Environment Variables (`ai-service/.env`)

| Variable | Default | Description |
|---|---|---|
| `MODEL_PATH` | `../best.pt` | Absolute or relative path to `best.pt` |
| `MAX_FILE_SIZE_MB` | `20` | Maximum upload file size |
| `CORS_ORIGINS` | `["*"]` | Restrict to your Laravel domain in production |

---

## 2. Laravel Web App

### Prerequisites
- PHP 8.2+
- Composer
- MySQL 8+

### Local Setup

```bash
cd laravel-app

# Install dependencies
composer install

# Configure environment
cp .env.example .env
php artisan key:generate

# Edit .env — set DB_* and AI_SERVICE_URL
nano .env  # or use any text editor

# Run migrations
php artisan migrate

# Link storage
php artisan storage:link

# Install and compile Frontend UI (Tailwind & Breeze)
npm install
npm run build

# Run dev server
php artisan serve --port=8080
```

Open **http://localhost:8080** in your browser.

---

## 3. VPS Deployment

See `deploy.sh` for automated deployment script.

### AI Service on VPS

```bash
# Install system deps
sudo apt update && sudo apt install -y python3.10 python3-pip python3-venv

cd /var/www/road-damage-system/ai-service
python3 -m venv venv && source venv/bin/activate
pip install -r requirements.txt

# Run with systemd service (see deploy.sh)
```

### Laravel on VPS (Nginx + PHP-FPM)

```bash
cd /var/www/road-damage-system/laravel-app
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
```

---

## API Reference

### `POST /api/v1/detect`

**Content-Type:** `multipart/form-data`

| Field | Type | Required | Description |
|---|---|---|---|
| `image` | file | ✅ | Road image (jpg/png/webp, max 20 MB) |
| `latitude` | float | ❌ | Browser GPS latitude |
| `longitude` | float | ❌ | Browser GPS longitude |

**Response:**
```json
{
  "total_objects": 2,
  "latitude": -6.9175,
  "longitude": 107.6191,
  "image_width": 1920,
  "image_height": 1080,
  "detections": [
    {
      "class": "pothole",
      "confidence": 0.91,
      "xmin": 210,
      "ymin": 180,
      "xmax": 350,
      "ymax": 290
    }
  ]
}
```
