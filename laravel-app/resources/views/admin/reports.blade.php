@extends('layouts.app')

@section('title', 'Kelola Laporan')

@push('styles')
<style>
.filter-bar {
    display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
    margin-bottom: 20px;
}
.filter-bar select, .filter-bar a {
    padding: 9px 16px; border-radius: 8px; border: 1px solid var(--border);
    background: var(--surface2); color: var(--text); font-size: .85rem;
    cursor: pointer; text-decoration: none;
}
.status-form { display: flex; align-items: center; gap: 8px; }
.status-form select {
    padding: 5px 10px; border-radius: 6px; border: 1px solid var(--border);
    background: var(--surface2); color: var(--text); font-size: .8rem; cursor: pointer;
}
.status-form button {
    padding: 5px 12px; border-radius: 6px; border: none;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    color: #fff; font-size: .8rem; font-weight: 600; cursor: pointer;
}
.alert-success {
    background: rgba(34,197,94,.12); border: 1px solid rgba(34,197,94,.3);
    border-radius: 10px; padding: 12px 18px; color: #86efac; margin-bottom: 20px;
}
</style>
@endpush

@section('content')
<div class="page-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <h1>📋 Kelola Laporan</h1>
        <p>Perbarui status semua laporan kerusakan jalan.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-secondary">← Dashboard</a>
</div>

@if (session('success'))
    <div class="alert-success">✅ {{ session('success') }}</div>
@endif

{{-- Filter --}}
<div class="filter-bar">
    <span style="color:var(--muted); font-size:.85rem; font-weight:600;">Filter Status:</span>
    <a href="{{ route('admin.reports') }}" style="{{ !$statusFilter ? 'border-color:var(--accent); color:var(--accent);' : '' }}">Semua</a>
    @foreach ($statuses as $s)
    <a href="{{ route('admin.reports', ['status' => $s]) }}"
       style="{{ $statusFilter === $s ? 'border-color:var(--accent); color:var(--accent);' : '' }}">
        {{ ucfirst($s) }}
    </a>
    @endforeach
</div>

<div class="card" style="padding:0; overflow:hidden;">
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Preview</th>
                    <th>Jenis Kerusakan</th>
                    <th>Lokasi GPS</th>
                    <th>Pelapor</th>
                    <th>Conf.</th>
                    <th>Status</th>
                    <th>Tanggal & Waktu</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reports as $report)
                <tr>
                    <td style="color:var(--muted);">#{{ $report->id }}</td>
                    <td>
                        @if($report->image_path)
                            <img src="{{ $report->image_url }}" alt="Preview"
                                 style="width:48px; height:48px; border-radius:8px; object-fit:cover; display:block;">
                        @else
                            <div style="width:48px; height:48px; border-radius:8px; background:var(--surface2); display:flex; align-items:center; justify-content:center; color:var(--muted); font-size:9px;">No img</div>
                        @endif
                    </td>
                    <td><span class="badge badge-accent" style="text-transform:capitalize;">{{ $report->damage_type }}</span></td>
                    <td style="font-size:.78rem; color:var(--muted);">
                        @if($report->latitude && $report->longitude)
                            {{ number_format($report->latitude, 5) }}, {{ number_format($report->longitude, 5) }}
                        @else
                            <span>—</span>
                        @endif
                    </td>
                    <td style="font-size:.8rem;">
                        {{ $report->user?->name ?? '—' }}
                    </td>
                    <td>
                        <span class="badge {{ $report->confidence >= .75 ? 'badge-danger' : ($report->confidence >= .5 ? 'badge-warning' : 'badge-accent') }}">
                            {{ round($report->confidence * 100) }}%
                        </span>
                    </td>
                    <td>
                        {{-- Inline status update form --}}
                        <form method="POST" action="{{ route('admin.updateStatus', $report) }}" class="status-form">
                            @csrf @method('PATCH')
                            <select name="status">
                                @foreach ($statuses as $s)
                                    <option value="{{ $s }}" {{ $report->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                            <button type="submit">Simpan</button>
                        </form>
                    </td>
                    <td style="color:var(--muted); font-size:.78rem; white-space:nowrap;">
                        {{ $report->created_at->format('d M Y, H:i:s') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center; padding:40px; color:var(--muted);">
                        Belum ada laporan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Pagination --}}
@if ($reports->hasPages())
<div style="margin-top: 20px; display:flex; justify-content:center;">
    {{ $reports->links() }}
</div>
@endif

@endsection
