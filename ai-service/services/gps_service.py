import struct
from typing import Optional
from PIL import Image
import piexif
import logging

logger = logging.getLogger(__name__)


def _to_decimal(value: tuple) -> float:
    """Convert EXIF rational GPS coordinate to decimal degrees."""
    d = value[0][0] / value[0][1]
    m = value[1][0] / value[1][1]
    s = value[2][0] / value[2][1]
    return d + m / 60 + s / 3600


def extract_gps_from_image(image: Image.Image) -> tuple[Optional[float], Optional[float]]:
    """
    Attempt to extract GPS coordinates from image EXIF data.
    Returns (latitude, longitude) or (None, None) if not available.
    """
    try:
        exif_data = image.info.get("exif")
        if not exif_data:
            return None, None

        exif_dict = piexif.load(exif_data)
        gps_info = exif_dict.get("GPS", {})

        if not gps_info:
            return None, None

        lat_raw = gps_info.get(piexif.GPSIFD.GPSLatitude)
        lat_ref = gps_info.get(piexif.GPSIFD.GPSLatitudeRef)
        lon_raw = gps_info.get(piexif.GPSIFD.GPSLongitude)
        lon_ref = gps_info.get(piexif.GPSIFD.GPSLongitudeRef)

        if not (lat_raw and lat_ref and lon_raw and lon_ref):
            return None, None

        latitude = _to_decimal(lat_raw)
        longitude = _to_decimal(lon_raw)

        if isinstance(lat_ref, bytes):
            lat_ref = lat_ref.decode()
        if isinstance(lon_ref, bytes):
            lon_ref = lon_ref.decode()

        if lat_ref == "S":
            latitude = -latitude
        if lon_ref == "W":
            longitude = -longitude

        return round(latitude, 6), round(longitude, 6)

    except (struct.error, KeyError, ZeroDivisionError, Exception) as exc:
        logger.warning("GPS extraction failed: %s", exc)
        return None, None
