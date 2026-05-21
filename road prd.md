# PRD: Road Damage Detection Web Platform

YOLOv9 + FastAPI + Laravel

---

# 1. Project Goal

Build a full-stack web system capable of detecting road damage from images using a trained YOLOv9 model (`best.pt`).

The platform must allow users to upload images or capture live photos from their device, send them to an AI inference API, and return detection results along with the GPS coordinates of the location where the photo was taken.

The system must follow clean architecture, best practices, and scalable design.

---

# 2. Architecture

The system consists of two independent services.

## AI Inference Service

Python FastAPI application responsible for:

* loading YOLOv9 model
* image preprocessing
* running inference
* returning detection results
* extracting GPS metadata if available

## Web Application

Laravel application responsible for:

* user interface
* image uploads
* calling the AI API
* storing detection reports
* displaying results

Architecture flow:

User Device
↓
Laravel Web App
↓ HTTP Request
FastAPI AI Service
↓
YOLOv9 Model

---

# 3. Technology Stack

AI Service

Python 3.10+
FastAPI
Uvicorn
PyTorch
YOLOv9
OpenCV
NumPy
Pillow

Web App

Laravel 11
PHP 8+
Blade  frontend
MySQL database

Deployment

API and Web App deployed independently

---

# 4. Required Features

## Image Detection

Users must be able to detect road damage from:

1. Uploaded images from local device gallery
2. Live camera capture from phone or laptop
3. Batch images from a local directory (admin feature)

---

## Road Damage Detection

The AI model (`best.pt`) must detect road damage classes such as:

* pothole
* crack
* surface damage

Each detection must include:

class
confidence score
bounding box coordinates

---

## GPS Coordinate Detection

The system must support two location methods.

Method 1 (Preferred)

Frontend sends coordinates from browser geolocation.

latitude
longitude

Method 2

Extract GPS coordinates from image EXIF metadata if present.

---

# 5. API Design

Base Endpoint

/api/v1/detect

Method

POST

Content Type

multipart/form-data

Request fields

image
latitude (optional)
longitude (optional)

---

Example Response

```
{
  "total_objects": 2,
  "latitude": -6.9175,
  "longitude": 107.6191,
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

---

# 6. AI Service Directory Structure

```
ai-service/

app/
api/
v1/
detect.py

core/
config.py
model_loader.py

services/
inference_service.py
gps_service.py

utils/
image_utils.py

models/
schemas.py

best.pt

main.py

requirements.txt

tests/
```

---

# 7. Laravel Directory Structure

```
laravel-app/

app/
Http/Controllers/
RoadDetectionController.php

Services/
AiDetectionService.php

Models/
RoadReport.php

resources/views/
upload.blade.php
result.blade.php

routes/
web.php
api.php

storage/uploads/
```

---

# 8. Database Schema

Table: road_reports

id
image_path
latitude
longitude
damage_type
confidence
bbox_xmin
bbox_ymin
bbox_xmax
bbox_ymax
created_at

---

# 9. Clean Code Requirements

The generated code must follow:

SOLID principles
layered architecture
service-based structure
dependency injection where possible
type annotations in Python
Laravel service classes
centralized configuration

---

# 10. Performance

The AI model must load only once during application startup.

Avoid reloading the model for each request.

Use async endpoints for FastAPI.

---

# 11. Security

Validate uploaded file types.

Limit file size.

Sanitize inputs.

Protect API endpoints from abuse.

---

# 12. Additional Features

Admin dashboard showing:

* total damage reports
* recent detections
* map visualization using GPS coordinates

---

# 13. Deliverables

Antigravity must generate:

1. Fully structured FastAPI AI service
2. Laravel web application
3. Clean directory setup
4. API integration between Laravel and FastAPI
5. Camera capture support
6. GPS coordinate handling
7. Documentation for running both services
8. Docker-ready configuration
