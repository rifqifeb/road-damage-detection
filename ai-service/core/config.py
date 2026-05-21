from pydantic_settings import BaseSettings
from pathlib import Path


class Settings(BaseSettings):
    # App
    app_name: str = "Road Damage Detection API"
    app_version: str = "1.0.0"
    debug: bool = False

    # Model
    model_path: str = str(Path(__file__).resolve().parents[1] / "best.pt")

    # File Upload
    max_file_size_mb: int = 20
    allowed_extensions: list[str] = ["jpg", "jpeg", "png", "webp"]

    # Server
    host: str = "0.0.0.0"
    port: int = 8000

    # CORS – restrict in production
    cors_origins: list[str] = ["*"]

    class Config:
        env_file = ".env"
        env_file_encoding = "utf-8"
        protected_namespaces = ()


settings = Settings()
