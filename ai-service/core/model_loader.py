import logging
import sys
import os
from typing import Optional, Any
from pathlib import Path

import torch

from core.config import settings

logger = logging.getLogger(__name__)

_model: Optional[Any] = None

# Local clone of WongKinYiu/yolov9 — sits next to this project
YOLOV9_REPO_DIR = str(Path(__file__).resolve().parents[1] / "yolov9_repo")


def _ensure_repo_on_path():
    """Add the cloned yolov9 repo to sys.path so its modules are importable."""
    if not os.path.isdir(YOLOV9_REPO_DIR):
        raise RuntimeError(
            f"YOLOv9 repo not found at: {YOLOV9_REPO_DIR}\n"
            "Please clone it first:\n"
            "  git clone https://github.com/WongKinYiu/yolov9.git "
            "ai-service/yolov9_repo"
        )
    if YOLOV9_REPO_DIR not in sys.path:
        sys.path.insert(0, YOLOV9_REPO_DIR)
        logger.info("Added yolov9_repo to sys.path: %s", YOLOV9_REPO_DIR)


def load_model() -> Any:
    """
    Load best.pt using the locally cloned WongKinYiu/yolov9 repository.
    All custom layers (RepNCSP, ADown, etc.) are available because we source
    directly from the same codebase the model was trained with.
    """
    global _model
    _ensure_repo_on_path()

    logger.info("Loading YOLOv9 model from: %s", settings.model_path)

    _model = torch.hub.load(
        YOLOV9_REPO_DIR,
        "custom",
        path=settings.model_path,
        source="local",
        verbose=False,
    )
    _model.eval()
    logger.info("Model loaded successfully.")
    return _model


def get_model() -> Any:
    """Return the already-loaded model instance (singleton)."""
    if _model is None:
        raise RuntimeError("Model has not been loaded. Call load_model() first.")
    return _model
