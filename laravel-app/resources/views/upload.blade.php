@extends('layouts.app')

@section('title', 'Detect Road Damage')

@push('styles')
<style>
.upload-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
}
@media (max-width: 900px) { .upload-grid { grid-template-columns: 1fr; } }

/* Drop Zone */
.drop-zone {
    border: 2px dashed var(--border);
    border-radius: var(--radius);
    padding: 48px 28px;
    text-align: center;
    cursor: pointer;
    transition: border-color .2s, background .2s;
    position: relative;
}
.drop-zone:hover, .drop-zone.dragging {
    border-color: var(--accent);
    background: rgba(79,142,247,.06);
}
.drop-zone .dz-icon { font-size: 3rem; margin-bottom: 12px; }
.drop-zone h3 { font-size: 1rem; font-weight: 600; margin-bottom: 6px; }
.drop-zone p  { color: var(--muted); font-size: .85rem; }
.drop-zone input[type=file] {
    position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%;
}
#file-preview {
    max-width: 100%;
    max-height: 240px;
    border-radius: 10px;
    margin-top: 16px;
    display: none;
    object-fit: cover;
}

/* Camera */
#camera-container { display: none; }
#camera-video {
    width: 100%; border-radius: 10px; display: block;
    background: #000;
}
.camera-controls {
    display: flex; gap: 10px; margin-top: 12px; flex-wrap: wrap;
}

/* GPS */
.gps-bar {
    display: flex; align-items: center; gap: 10px;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 12px 16px;
    margin-top: 16px;
    font-size: .85rem;
}
.gps-dot {
    width: 10px; height: 10px;
    border-radius: 50%;
    background: var(--muted);
    flex-shrink: 0;
}
.gps-dot.found { background: var(--success); box-shadow: 0 0 8px var(--success); }

/* Form fields */
.form-label { font-size: .8rem; font-weight: 600; color: var(--muted); margin-bottom: 6px; display: block; }
.hidden-inputs { display: none; }

.pulse { animation: pulse 1.6s ease infinite; }
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }
</style>
@endpush

@section('content')
<div class="page-header">
    <h1>🔍 Detect Road Damage</h1>
    <p>Upload an image or capture live from your camera to analyse road conditions.</p>
    <div style="margin-top:12px; font-size:.82rem; color:var(--muted); display:flex; align-items:center; gap:8px;">
        <span style="font-weight:600; color:var(--text);">AI Supports detecting:</span> 
        <span class="badge badge-danger">⚠️ Pothole</span>
        <span class="badge badge-accent">💢 Alligator Cracking</span>
        <span class="badge badge-accent">💢 Lateral Cracking</span>
        <span class="badge badge-accent">💢 Longitudinal Cracking</span>
    </div>
</div>

@if ($errors->any())
    <div class="alert-error">
        @foreach ($errors->all() as $error)
            <div>⚠️ {{ $error }}</div>
        @endforeach
    </div>
@endif

<form id="detect-form" method="POST" action="/detect" enctype="multipart/form-data">
    @csrf
    {{-- Hidden GPS fields --}}
    <input type="hidden" name="latitude"  id="lat-field" />
    <input type="hidden" name="longitude" id="lon-field" />
    {{-- Hidden canvas output for camera capture --}}
    <input type="hidden" name="image"     id="canvas-input" />

    <div class="upload-grid">

        {{-- ── Left: File Upload ───────────────────────────────────────── --}}
        <div class="card">
            <h2 style="font-size:1rem;font-weight:700;margin-bottom:20px;">📁 Upload Image</h2>

            <div class="drop-zone" id="drop-zone">
                <div class="dz-icon">🖼️</div>
                <h3>Drag & Drop or Click to Browse</h3>
                <p>Supported: JPG, PNG, WEBP · Max 20 MB</p>
                <input type="file" name="image" id="file-input"
                       accept="image/jpeg,image/png,image/webp" />
            </div>
            <img id="file-preview" src="" alt="Preview" />

            <div class="gps-bar" id="gps-bar" style="flex-direction:column; align-items:stretch;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <div class="gps-dot" id="gps-dot"></div>
                    <span id="gps-status">Requesting location…</span>
                </div>
                <div id="upload-map" style="height: 180px; border-radius: 8px; border: 1px solid var(--border); display: none;"></div>
                <div id="map-hint" style="font-size: 0.75rem; color: var(--muted); text-align: center; display: none;">
                    👆 <b>If the location is missing or incorrect</b>, simply click on the map to manually set the exact coordinates!
                </div>
            </div>
        </div>

        {{-- ── Right: Camera Capture ────────────────────────────────────── --}}
        <div class="card">
            <h2 style="font-size:1rem;font-weight:700;margin-bottom:20px;">📷 Live Camera</h2>

            <div id="camera-start" style="text-align:center;padding:40px 0;">
                <div style="font-size:3rem;margin-bottom:16px;">📸</div>
                <p style="color:var(--muted);margin-bottom:20px;">Open your camera to capture road conditions in real time.</p>
                <button type="button" class="btn btn-secondary" id="open-camera">Open Camera</button>
            </div>

            <div id="camera-container">
                <video id="camera-video" autoplay playsinline muted></video>
                <canvas id="snap-canvas" style="display:none;"></canvas>
                <img id="snap-preview" src="" alt="Snapshot" style="display:none;width:100%;border-radius:10px;margin-top:8px;" />
                <div class="camera-controls">
                    <button type="button" class="btn btn-primary" id="snap-btn">📸 Capture</button>
                    <button type="button" class="btn btn-secondary" id="retake-btn" style="display:none;">🔄 Retake</button>
                    <button type="button" class="btn btn-danger"    id="close-camera">✕ Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Submit ─────────────────────────────────────────────────────── --}}
    <div style="margin-top:28px; display:flex; align-items:center; gap:16px;">
        <button type="submit" class="btn btn-primary" id="submit-btn" style="font-size:1rem;padding:14px 32px;">
            🚀 Analyse Image
        </button>
        <span id="loading-indicator" style="display:none;color:var(--muted);" class="pulse">
            ⏳ Sending to AI…
        </span>
    </div>
</form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/exif-js"></script>
<script>
let browserLat = null;
let browserLng = null;
let uploadMap = null;
let uploadMarker = null;

const latField = document.getElementById('lat-field');
const lonField = document.getElementById('lon-field');
const gpsDot   = document.getElementById('gps-dot');
const gpsStatus= document.getElementById('gps-status');
const uploadMapDiv = document.getElementById('upload-map');
const mapHint  = document.getElementById('map-hint');

function initUploadMap(lat, lng, hasValidLocation) {
    uploadMapDiv.style.display = 'block';
    mapHint.style.display = 'block';
    
    if (!uploadMap) {
        uploadMap = L.map('upload-map').setView([lat, lng], hasValidLocation ? 15 : 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(uploadMap);
        
        uploadMarker = L.marker([lat, lng], {draggable: true});
        if (hasValidLocation) uploadMarker.addTo(uploadMap);
        
        uploadMarker.on('dragend', function () {
            const pos = uploadMarker.getLatLng();
            updateLocationFields(pos.lat, pos.lng, "Manual Map Pin");
        });
        
        uploadMap.on('click', function(e) {
            if (!uploadMap.hasLayer(uploadMarker)) uploadMarker.addTo(uploadMap);
            uploadMarker.setLatLng(e.latlng);
            updateLocationFields(e.latlng.lat, e.latlng.lng, "Manual Map Pin");
        });
    } else {
        uploadMap.setView([lat, lng], 15);
        if (!uploadMap.hasLayer(uploadMarker)) uploadMarker.addTo(uploadMap);
        uploadMarker.setLatLng([lat, lng]);
    }
}

function updateLocationFields(lat, lng, sourceMessage) {
    latField.value = lat;
    lonField.value = lng;
    gpsDot.classList.add('found');
    gpsStatus.innerHTML = `📍 ${sourceMessage}: <br><span style="font-size:0.75rem;color:var(--muted);">${lat.toFixed(5)}, ${lng.toFixed(5)}</span>`;
}

if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
        pos => {
            browserLat = pos.coords.latitude;
            browserLng = pos.coords.longitude;
            updateLocationFields(browserLat, browserLng, "Your Live Browser Location");
            initUploadMap(browserLat, browserLng, true);
        },
        () => { 
            gpsStatus.textContent = '❌ Location unavailable (Browser blocked or EXIF missing).'; 
            initUploadMap(-6.200000, 106.816666, false); // Default to Jakarta if blocked
        }
    );
} else {
    gpsStatus.textContent = 'Geolocation not supported.';
    initUploadMap(-6.200000, 106.816666, false);
}

// ── File Upload / Drag & Drop ─────────────────────────────────────────────────
const dropZone    = document.getElementById('drop-zone');
const fileInput   = document.getElementById('file-input');
const filePreview = document.getElementById('file-preview');

function showPreview(file) {
    const reader = new FileReader();
    reader.onload = e => {
        filePreview.src = e.target.result;
        filePreview.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

function processFile(file) {
    if (!file) return;
    showPreview(file);
    
    EXIF.getData(file, function() {
        const gpsLat = EXIF.getTag(this, "GPSLatitude");
        const gpsLatRef = EXIF.getTag(this, "GPSLatitudeRef");
        const gpsLng = EXIF.getTag(this, "GPSLongitude");
        const gpsLngRef = EXIF.getTag(this, "GPSLongitudeRef");

        if (gpsLat && gpsLng) {
            const lat = gpsToDecimal(gpsLat, gpsLatRef);
            const lng = gpsToDecimal(gpsLng, gpsLngRef);
            updateLocationFields(lat, lng, "🗺️ Extracted from Photo's EXIF Data");
            initUploadMap(lat, lng, true);
        } else {
            // Revert to browser location if EXIF not found
            if (browserLat !== null && browserLng !== null) {
                updateLocationFields(browserLat, browserLng, "📍 Browser Location (No EXIF found)");
                initUploadMap(browserLat, browserLng, true);
            } else {
                gpsStatus.innerHTML = `<span style="color:var(--warning);">No GPS data found in browser or photo. Please pin it manually! 👇</span>`;
            }
        }
    });
}

function gpsToDecimal(coords, ref) {
    if (!coords || coords.length < 3) return 0;
    let degrees = coords[0].numerator / coords[0].denominator;
    let minutes = coords[1].numerator / coords[1].denominator;
    let seconds = coords[2].numerator / coords[2].denominator;
    let decimal = degrees + (minutes / 60) + (seconds / 3600);
    if (ref === "S" || ref === "W") decimal = decimal * -1;
    return decimal;
}

fileInput.addEventListener('change', () => {
    processFile(fileInput.files[0]);
});

dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('dragging'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragging'));
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('dragging');
    const f = e.dataTransfer.files[0];
    if (f) { fileInput.files = e.dataTransfer.files; processFile(f); }
});

// ── Camera ───────────────────────────────────────────────────────────────────
let stream = null;
const video        = document.getElementById('camera-video');
const canvas       = document.getElementById('snap-canvas');
const snapPreview  = document.getElementById('snap-preview');
const canvasInput  = document.getElementById('canvas-input');
const cameraStart  = document.getElementById('camera-start');
const cameraBox    = document.getElementById('camera-container');

document.getElementById('open-camera').addEventListener('click', async () => {
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        video.srcObject = stream;
        cameraStart.style.display = 'none';
        cameraBox.style.display   = 'block';
    } catch (e) { alert('Camera access denied: ' + e.message); }
});

document.getElementById('close-camera').addEventListener('click', stopCamera);
function stopCamera() {
    if (stream) stream.getTracks().forEach(t => t.stop());
    cameraBox.style.display   = 'none';
    cameraStart.style.display = 'block';
    snapPreview.style.display = 'none';
    video.style.display       = 'block';
    document.getElementById('retake-btn').style.display = 'none';
    document.getElementById('snap-btn').style.display   = 'inline-flex';
}

document.getElementById('snap-btn').addEventListener('click', () => {
    canvas.width  = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    const dataUrl = canvas.toDataURL('image/jpeg', 0.92);

    // Show preview
    snapPreview.src           = dataUrl;
    snapPreview.style.display = 'block';
    video.style.display       = 'none';

    // Feed to form as hidden base64 value — Laravel will decode
    // We convert to Blob and assign to file input instead
    canvas.toBlob(blob => {
        const file = new File([blob], 'camera_capture.jpg', { type: 'image/jpeg' });
        const dt   = new DataTransfer();
        dt.items.add(file);
        fileInput.files = dt.files;
        
        // Since Live Camera photos don't have EXIF data, strictly use the Browser Location
        if (browserLat !== null && browserLng !== null) {
            updateLocationFields(browserLat, browserLng, "📷 Live Camera Location Locked");
            initUploadMap(browserLat, browserLng, true);
        } else {
            gpsStatus.innerHTML = `<span style="color:var(--warning);">No GPS data found. Please pin it manually! 👇</span>`;
        }
    }, 'image/jpeg', 0.92);

    document.getElementById('snap-btn').style.display   = 'none';
    document.getElementById('retake-btn').style.display = 'inline-flex';
});

document.getElementById('retake-btn').addEventListener('click', () => {
    snapPreview.style.display = 'none';
    video.style.display       = 'block';
    document.getElementById('retake-btn').style.display = 'none';
    document.getElementById('snap-btn').style.display   = 'inline-flex';
    fileInput.value = '';
});

// ── Submit ────────────────────────────────────────────────────────────────────
document.getElementById('detect-form').addEventListener('submit', () => {
    document.getElementById('submit-btn').disabled = true;
    document.getElementById('loading-indicator').style.display = 'inline';
});
</script>
@endpush
