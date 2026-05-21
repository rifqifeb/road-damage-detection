@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
<style>
/* Stat Cards Row */
.stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; margin-bottom: 28px; }
.kpi-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px;
    position: relative;
    overflow: hidden;
}
.kpi-card::before {
    content: '';
    position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, var(--accent), var(--accent2));
}
.kpi-num   { font-size: 2.2rem; font-weight: 800; letter-spacing: -1px; }
.kpi-label { font-size: .8rem; color: var(--muted); margin-top: 4px; }
.kpi-icon  { font-size: 1.6rem; margin-bottom: 8px; }

/* Dashboard grid */
.dash-grid { display: grid; grid-template-columns: 1fr 380px; gap: 24px; }
@media (max-width: 1100px) { .dash-grid { grid-template-columns: 1fr; } }

/* Map */
#damage-map { height: 440px; border-radius: 12px; overflow: hidden; }

/* Table */
.data-table { width: 100%; border-collapse: collapse; font-size: .84rem; }
.data-table th {
    text-align: left; padding: 10px 14px;
    border-bottom: 1px solid var(--border);
    font-size: .72rem; font-weight: 700;
    color: var(--muted); text-transform: uppercase; letter-spacing: .8px;
}
.data-table td { padding: 11px 14px; border-bottom: 1px solid var(--border); vertical-align: middle; }
.data-table tr:last-child td { border-bottom: none; }
.data-table tr:hover td { background: var(--surface2); }
.damage-chip {
    display: inline-block;
    padding: 3px 10px; border-radius: 999px; font-size: .7rem; font-weight: 700;
    background: rgba(79,142,247,.15); color: var(--accent);
    text-transform: capitalize;
}

/* Donut chart via conic-gradient */
.type-bars { display: flex; flex-direction: column; gap: 10px; margin-top: 16px; }
.type-row { display: flex; align-items: center; gap: 10px; }
.type-name { flex: 0 0 120px; font-size: .82rem; text-transform: capitalize; }
.type-bar-bg { flex: 1; background: var(--border); border-radius: 999px; height: 8px; }
.type-bar-fill { height: 8px; border-radius: 999px; background: linear-gradient(90deg, var(--accent), var(--accent2)); }
.type-count { font-size: .82rem; font-weight: 700; flex-shrink: 0; }

/* Empty map */
.map-empty { display:flex; align-items:center; justify-content:center; height:440px; color:var(--muted); flex-direction:column; gap:10px; }
</style>
@endpush

@section('content')
<div class="page-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <h1>📊 Admin Dashboard</h1>
        <p>Overview of all road damage detections.</p>
    </div>
    <a href="{{ route('upload') }}" class="btn btn-primary">+ New Detection</a>
</div>

{{-- KPI Cards --}}
<div class="stats-row">
    <div class="kpi-card">
        <div class="kpi-icon">📋</div>
        <div class="kpi-num">{{ $total }}</div>
        <div class="kpi-label">Total Detections</div>
    </div>

    @foreach ($byType as $type)
    @php
        $emoji = match(true) {
            str_contains($type->damage_type, 'pothole') => '⚠️',
            str_contains($type->damage_type, 'crack')   => '💢',
            default => '🔴',
        };
    @endphp
    <div class="kpi-card">
        <div class="kpi-icon">{{ $emoji }}</div>
        <div class="kpi-num">{{ $type->total }}</div>
        <div class="kpi-label" style="text-transform:capitalize;">{{ $type->damage_type }}</div>
    </div>
    @endforeach
</div>

{{-- Status Overview Strip --}}
<div class="stats-row" style="margin-bottom:28px;">
    <div class="kpi-card" style="border-top-color:#4f8ef7;">
        <div class="kpi-icon">🕐</div>
        <div class="kpi-num" style="color:#4f8ef7;">{{ $statusCounts['menunggu'] ?? 0 }}</div>
        <div class="kpi-label">Menunggu</div>
    </div>
    <div class="kpi-card" style="border-top-color:#f59e0b;">
        <div class="kpi-icon">⚙️</div>
        <div class="kpi-num" style="color:#f59e0b;">{{ $statusCounts['diproses'] ?? 0 }}</div>
        <div class="kpi-label">Diproses</div>
    </div>
    <div class="kpi-card" style="border-top-color:#22c55e;">
        <div class="kpi-icon">✅</div>
        <div class="kpi-num" style="color:#22c55e;">{{ $statusCounts['selesai'] ?? 0 }}</div>
        <div class="kpi-label">Selesai</div>
    </div>
</div>

<div class="dash-grid">

    {{-- Left: Map & Info --}}
    <div style="display:flex;flex-direction:column;gap:24px;">
        <div class="card" style="padding:20px;">
            <h2 style="font-size:1rem;font-weight:700;margin-bottom:16px;">🗺️ Damage Location Map</h2>
            @if ($mapData->isEmpty())
                <div class="map-empty">
                    <div style="font-size:2.5rem;">📍</div>
                    <p>No GPS data available yet.</p>
                </div>
            @else
                <div id="damage-map"></div>
            @endif
        </div>
        
        <div class="card" style="padding:24px;">
            <h2 style="font-size:1rem;font-weight:700;margin-bottom:12px;">ℹ️ Supported Detection Types</h2>
            <p style="font-size:0.85rem; color:var(--muted); line-height:1.6; margin-bottom:16px;">
                The AI model is currently trained to detect and classify the following road damage types:
            </p>
            <div style="display:flex; flex-wrap:wrap; gap:10px;">
                <span class="damage-chip" style="background:rgba(239,68,68,.15); color:var(--danger)">⚠️ Pothole</span>
                <span class="damage-chip">💢 Alligator Cracking</span>
                <span class="damage-chip">💢 Lateral Cracking</span>
                <span class="damage-chip">💢 Longitudinal Cracking</span>
            </div>
        </div>
    </div>

    {{-- Right: Breakdown + Recent --}}
    <div style="display:flex;flex-direction:column;gap:24px;">

        {{-- Type Breakdown --}}
        <div class="card">
            <h2 style="font-size:1rem;font-weight:700;margin-bottom:4px;">🔍 Damage Breakdown</h2>
            @if ($byType->isEmpty())
                <p style="color:var(--muted);margin-top:12px;">No data yet.</p>
            @else
            <div class="type-bars">
                @foreach ($byType as $t)
                <div class="type-row">
                    <div class="type-name">{{ $t->damage_type }}</div>
                    <div class="type-bar-bg">
                        <div class="type-bar-fill" style="width:{{ $total > 0 ? round($t->total / $total * 100) : 0 }}%;"></div>
                    </div>
                    <div class="type-count">{{ $t->total }}</div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        {{-- Recent Detections Table --}}
        <div class="card" style="padding:0;overflow:hidden;">
            <div style="padding:20px 20px 12px;">
                <h2 style="font-size:1rem;font-weight:700;">🕐 Recent Detections</h2>
            </div>
            @if ($recent->isEmpty())
                <p style="padding:20px;color:var(--muted);">No detections recorded yet.</p>
            @else
            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Preview</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Conf.</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $report)
                        <tr>
                            <td style="color:var(--muted);">#{{ $report->id }}</td>
                            <td>
                                @if($report->image_path)
                                    <img src="{{ $report->image_url }}" alt="Preview" style="width:40px; height:40px; border-radius:6px; object-fit:cover; display:block;">
                                @else
                                    <div style="width:40px; height:40px; border-radius:6px; background:var(--surface2); display:flex; align-items:center; justify-content:center; color:var(--muted); font-size:10px;">None</div>
                                @endif
                            </td>
                            <td><span class="damage-chip">{{ $report->damage_type }}</span></td>
                            <td>
                                <span class="badge {{ $report->status_color }}" style="text-transform:capitalize;">{{ $report->status }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $report->confidence >= .75 ? 'badge-danger' : ($report->confidence >= .5 ? 'badge-warning' : 'badge-accent') }}">
                                    {{ round($report->confidence * 100) }}%
                                </span>
                            </td>
                            <td style="color:var(--muted);font-size:.78rem;">
                                {{ $report->created_at->format('d M Y, H:i:s') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
@unless ($mapData->isEmpty())
<script>
const mapData = @json($mapData);

const map = L.map('damage-map').setView(
    [mapData[0].latitude, mapData[0].longitude], 14
);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors',
    maxZoom: 19,
}).addTo(map);

const icons = {
    pothole: '⚠️',
    crack:   '💢',
    default: '🔴',
};

mapData.forEach(point => {
    const emoji = Object.keys(icons).find(k =>
        (point.damage_type || '').toLowerCase().includes(k)
    );
    const icon = L.divIcon({
        html: `<div style="font-size:20px;line-height:1;">${icons[emoji] || icons.default}</div>`,
        className: '',
        iconSize: [28, 28],
    });

    L.marker([point.latitude, point.longitude], { icon })
        .addTo(map)
        .bindPopup(`
            <strong style="text-transform:capitalize;">${point.damage_type}</strong><br>
            Confidence: ${Math.round(point.confidence * 100)}%<br>
            <small>${point.created_at}</small>
        `);
});
</script>
@endunless
@endpush
