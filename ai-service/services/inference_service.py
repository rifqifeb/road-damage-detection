import logging
from typing import List
from PIL import Image

from core.model_loader import get_model
from api_schemas import DetectionItem

logger = logging.getLogger(__name__)


class InferenceService:
    """Runs YOLOv9 inference and returns structured detection results.
    
    Uses the WongKinYiu/yolov9 model loaded via torch.hub, which exposes
    a YOLOv5-compatible AutoShape interface. Results are accessed via the
    `.pandas().xyxy` DataFrame.
    """

    def __init__(self, confidence_threshold: float = 0.35):
        self.confidence_threshold = confidence_threshold

    def detect(self, image: Image.Image) -> List[DetectionItem]:
        """
        Run inference on a PIL Image.
        Returns a list of DetectionItem (one per bounding box).
        """
        model = get_model()

        # torch.hub YOLOv5/v9 models accept PIL images directly
        results = model(image)
        results.conf = self.confidence_threshold  # set confidence threshold

        detections: List[DetectionItem] = []

        try:
            # Use pandas() which gives a clean DataFrame with columns:
            # xmin, ymin, xmax, ymax, confidence, class, name
            df = results.pandas().xyxy[0]
        except Exception as exc:
            logger.error("Failed to parse results: %s", exc)
            return detections

        for _, row in df.iterrows():
            if row["confidence"] < self.confidence_threshold:
                continue
            detections.append(
                DetectionItem(
                    **{
                        "class": str(row["name"]),
                        "confidence": round(float(row["confidence"]), 4),
                        "xmin": int(row["xmin"]),
                        "ymin": int(row["ymin"]),
                        "xmax": int(row["xmax"]),
                        "ymax": int(row["ymax"]),
                    }
                )
            )

        logger.info("Detected %d object(s).", len(detections))
        return detections
