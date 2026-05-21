import io
import logging
from PIL import Image

from core.config import settings

logger = logging.getLogger(__name__)

ALLOWED_MIMES = {"image/jpeg", "image/png", "image/webp"}


def validate_file(content_type: str, content_length: int) -> None:
    """
    Raise ValueError if file type or size is invalid.
    """
    if content_type not in ALLOWED_MIMES:
        raise ValueError(
            f"Unsupported file type '{content_type}'. "
            f"Allowed: {', '.join(ALLOWED_MIMES)}"
        )
    max_bytes = settings.max_file_size_mb * 1024 * 1024
    if content_length > max_bytes:
        raise ValueError(
            f"File is too large ({content_length / 1024 / 1024:.1f} MB). "
            f"Max allowed: {settings.max_file_size_mb} MB."
        )


def bytes_to_pil(data: bytes) -> Image.Image:
    """Convert raw bytes to a PIL Image, keeping EXIF info."""
    try:
        image = Image.open(io.BytesIO(data))
        image.load()  # force read so we can close the stream
        return image
    except Exception as exc:
        raise ValueError(f"Could not decode image: {exc}") from exc


def pil_to_rgb(image: Image.Image) -> Image.Image:
    """Ensure image is in RGB format (YOLO expects RGB)."""
    if image.mode != "RGB":
        image = image.convert("RGB")
    return image
