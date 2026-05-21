"""
POST /api/v1/detect

Accepts:
  - image (file)       : road image
  - latitude  (float)  : optional, browser geolocation
  - longitude (float)  : optional, browser geolocation

Returns DetectResponse JSON.
"""
import logging
from typing import Optional

from fastapi import APIRouter, File, Form, HTTPException, Request, UploadFile, status

from api_schemas import DetectResponse, DetectionItem
from services.gps_service import extract_gps_from_image
from services.inference_service import InferenceService
from app_utils.image_utils import bytes_to_pil, pil_to_rgb, validate_file

logger = logging.getLogger(__name__)
router = APIRouter()
_inference = InferenceService()


@router.post(
    "/detect",
    response_model=DetectResponse,
    summary="Detect road damage in an uploaded image",
)
async def detect_road_damage(
    request: Request,
    image: UploadFile = File(..., description="Road image (jpg/png/webp)"),
    latitude: Optional[float] = Form(None, description="Browser GPS latitude"),
    longitude: Optional[float] = Form(None, description="Browser GPS longitude"),
) -> DetectResponse:
    # ── 1. Validate ────────────────────────────────────────────────────────────
    content_type = image.content_type or ""
    raw_data = await image.read()

    try:
        validate_file(content_type, len(raw_data))
    except ValueError as exc:
        raise HTTPException(status_code=status.HTTP_422_UNPROCESSABLE_ENTITY, detail=str(exc))

    # ── 2. Decode image ─────────────────────────────────────────────────────────
    try:
        pil_image = bytes_to_pil(raw_data)
    except ValueError as exc:
        raise HTTPException(status_code=status.HTTP_422_UNPROCESSABLE_ENTITY, detail=str(exc))

    width, height = pil_image.size

    # ── 3. GPS resolution (Method 1: browser coods; Method 2: EXIF) ────────────
    resolved_lat: Optional[float] = latitude
    resolved_lon: Optional[float] = longitude

    if resolved_lat is None or resolved_lon is None:
        exif_lat, exif_lon = extract_gps_from_image(pil_image)
        resolved_lat = resolved_lat or exif_lat
        resolved_lon = resolved_lon or exif_lon

    # ── 4. Inference ───────────────────────────────────────────────────────────
    rgb_image = pil_to_rgb(pil_image)
    detections: list[DetectionItem] = _inference.detect(rgb_image)

    return DetectResponse(
        total_objects=len(detections),
        latitude=resolved_lat,
        longitude=resolved_lon,
        detections=detections,
        image_width=width,
        image_height=height,
    )
