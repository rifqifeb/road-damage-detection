from pydantic import BaseModel, Field
from typing import Optional


class DetectionItem(BaseModel):
    """A single object detected in the image."""

    class_name: str = Field(..., alias="class", description="Detected damage class")
    confidence: float = Field(..., ge=0.0, le=1.0, description="Confidence score 0-1")
    xmin: int
    ymin: int
    xmax: int
    ymax: int

    class Config:
        populate_by_name = True


class DetectResponse(BaseModel):
    """Full detection response returned to the client."""

    total_objects: int
    latitude: Optional[float] = None
    longitude: Optional[float] = None
    detections: list[DetectionItem]
    image_width: int
    image_height: int
