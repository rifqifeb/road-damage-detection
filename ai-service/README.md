# Road Damage Detection – AI Service

FastAPI inference service that runs YOLOv9 to detect road damage from images.

## Quick Start (Local)

```bash
cd ai-service
python -m venv venv
# Windows
venv\Scripts\activate
# Linux/macOS
source venv/bin/activate

pip install -r requirements.txt
uvicorn main:app --host 0.0.0.0 --port 8000 --reload
```

Open **http://localhost:8000/docs** for the interactive Swagger UI.

## Environment Variables

Copy `.env.example` to `.env` and adjust:

| Variable | Default | Description |
|---|---|---|
| `MODEL_PATH` | `../best.pt` | Path to YOLOv9 weights |
| `MAX_FILE_SIZE_MB` | `20` | Max upload size |
| `CORS_ORIGINS` | `["*"]` | Allowed origins |
