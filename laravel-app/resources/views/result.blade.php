@extends('layouts.app')

@section('title', 'Detection Result')

@push('styles')
<style>
.result-grid {
    display: grid;
    grid-template-columns: 1fr 420px;
    gap: 24px;
    align-items: start;
}
@media (max-width: 1100px) { .result-grid { grid-template-columns: 1fr; } }

/* Canvas wrapper */
.canvas-wrap {
    position: relative;
    border-radius: var(--radius);
    overflow: hidden;
    background: #000;
}
#result-canvas { display: block; max-width: 100%; }

/* Stats strip */
.stats-strip {
    display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 24px;
}
.stat-card {
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 16px 22px;
    flex: 1;
    min-width: 120px;
}
.stat-card .stat-num { font-size: 1.8rem; font-weight: 800; }
.stat-card .stat-label { font-size: .78rem; color: var(--muted); margin-top: 2px; }

/* Detection list */
.detection-list { display: flex; flex-direction: column; gap: 10px; }
.detection-item {
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    gap: 14px;
}
.det-index {
    width: 32px; height: 32px;
    border-radius: 8px;
    background: linear-gradient(135deg,var(--accent),var(--accent2));
    display: flex; align-items: center; justify-content: center;
    font-size: .78rem; font-weight: 700; flex-shrink: 0;
}
.det-info { flex: 1; }
.det-class { font-weight: 700; font-size: .92rem; text-transform: capitalize; }
.det-bbox  { font-size: .75rem; color: var(--muted); margin-top: 2px; }
.det-conf  { font-size: .82rem; font-weight: 700; }

.conf-bar-wrap { width: 100%; background: var(--border); border-radius: 999px; height: 5px; margin-top: 5px; }
.conf-bar { height: 5px; border-radius: 999px; background: linear-gradient(90deg,var(--accent),var(--accent2)); }

/* Empty state */
.empty-state { text-align: center; padding: 60px 20px; }
.empty-state .es-icon { font-size: 3rem; margin-bottom: 12px; }
</style>
@endpush

@section('content')
@php
    $detections = $result['detections'] ?? [];
    $lat        = $result['latitude']  ?? null;
    $lon        = $result['longitude'] ?? null;
    $imgUrl     = $result['stored_image_url'] ?? '';
    $imgW       = $result['image_width']  ?? 0;
    $imgH       = $result['image_height'] ?? 0;
@endphp

<div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
    <div>
        <h1>✅ Detection Result</h1>
        <p>{{ count($detections) }} damage object(s) detected.</p>
    </div>
    <a href="{{ route('upload') }}" class="btn btn-secondary">← Analyse Another</a>
</div>

{{-- Stats Strip --}}
<div class="stats-strip">
    <div class="stat-card">
        <div class="stat-num">{{ count($detections) }}</div>
        <div class="stat-label">Objects Detected</div>
    </div>
    @if ($lat && $lon)
    <div class="stat-card">
        <div class="stat-num" style="font-size:1.1rem;">{{ number_format($lat,5) }}</div>
        <div class="stat-label">📍 Latitude</div>
    </div>
    <div class="stat-card">
        <div class="stat-num" style="font-size:1.1rem;">{{ number_format($lon,5) }}</div>
        <div class="stat-label">📍 Longitude</div>
    </div>
    @endif
</div>

<div class="result-grid">

    {{-- ── Canvas with bounding boxes ─────────────────────────────────── --}}
    <div class="card" style="padding:16px;">
        <div class="canvas-wrap">
            <canvas id="result-canvas"></canvas>
        </div>
    </div>

    {{-- ── Detection List ───────────────────────────────────────────────── --}}
    <div class="card">
        <h2 style="font-size:1rem;font-weight:700;margin-bottom:16px;">🎯 Detections</h2>

        @if (count($detections) === 0)
            <div class="empty-state">
                <div class="es-icon">✅</div>
                <p style="font-weight:600;">No road damage detected!</p>
                <p style="color:var(--muted);margin-top:6px;">The road appears to be in good condition.</p>
            </div>
        @else
            <div class="detection-list">
                @foreach ($detections as $i => $det)
                @php
                    $conf    = $det['confidence'];
                    $badgeClass = $conf >= 0.75 ? 'badge-danger' : ($conf >= 0.5 ? 'badge-warning' : 'badge-accent');
                    $emoji   = match(true) {
                        str_contains(strtolower($det['class']), 'pothole') => '⚠️',
                        str_contains(strtolower($det['class']), 'crack')   => '💢',
                        default => '🔴',
                    };
                @endphp
                <div class="detection-item">
                    <div class="det-index">{{ $i + 1 }}</div>
                    <div class="det-info">
                        <div class="det-class">{{ $emoji }} {{ $det['class'] }}</div>
                        <div class="det-bbox">
                            BBox: ({{ $det['xmin'] }}, {{ $det['ymin'] }}) → ({{ $det['xmax'] }}, {{ $det['ymax'] }})
                        </div>
                        <div class="conf-bar-wrap">
                            <div class="conf-bar" style="width:{{ round($conf * 100) }}%;"></div>
                        </div>
                    </div>
                    <span class="badge {{ $badgeClass }}">{{ round($conf * 100) }}%</span>
                </div>
                @endforeach
            </div>
        @endif

        <div style="margin-top:20px;">
            <a href="{{ route('dashboard') }}" class="btn btn-primary" style="width:100%;justify-content:center;">
                📊 View Dashboard
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const detections = @json($detections);
const imgSrc     = @json($imgUrl);
const origW      = {{ $imgW ?: 1 }};
const origH      = {{ $imgH ?: 1 }};

// Colours per class
const COLOURS = {
    default:        '#ef4444',
    pothole:        '#f59e0b',
    crack:          '#4f8ef7',
    'surface damage': '#7c5cfc',
};
function colourFor(cls) {
    const key = Object.keys(COLOURS).find(k => cls.toLowerCase().includes(k.toLowerCase()));
    return COLOURS[key] || COLOURS.default;
}

const canvas = document.getElementById('result-canvas');
const ctx    = canvas.getContext('2d');
const img    = new Image();
img.crossOrigin = 'anonymous';
img.onload = () => {
    const maxW = canvas.parentElement.clientWidth - 2;
    const scale = maxW / origW;
    canvas.width  = origW * scale;
    canvas.height = origH * scale;
    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

    detections.forEach((det, idx) => {
        const x  = det.xmin * scale;
        const y  = det.ymin * scale;
        const w  = (det.xmax - det.xmin) * scale;
        const h  = (det.ymax - det.ymin) * scale;
        const colour = colourFor(det.class);

        // Box
        ctx.strokeStyle = colour;
        ctx.lineWidth   = 2.5;
        ctx.strokeRect(x, y, w, h);

        // Fill semi-transparent
        ctx.fillStyle = colour + '22';
        ctx.fillRect(x, y, w, h);

        // Label background
        const label = `${idx+1}. ${det.class} ${Math.round(det.confidence*100)}%`;
        ctx.font = 'bold 13px Inter, sans-serif';
        const textW = ctx.measureText(label).width;
        ctx.fillStyle = colour;
        ctx.fillRect(x, y - 22, textW + 10, 22);

        // Label text
        ctx.fillStyle = '#fff';
        ctx.fillText(label, x + 5, y - 6);
    });
};
img.src = imgSrc;
</script>
@endpush
