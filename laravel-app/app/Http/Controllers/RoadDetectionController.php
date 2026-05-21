<?php

namespace App\Http\Controllers;

use App\Services\AiDetectionService;
use App\Models\RoadReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class RoadDetectionController extends Controller
{
    public function __construct(private readonly AiDetectionService $detectionService) {}

    /**
     * GET / — Show the upload / camera capture page.
     */
    public function showUpload(): View
    {
        return view('upload');
    }

    /**
     * POST /detect — Validate, call AI service, redirect to result.
     */
    public function detect(Request $request): View|RedirectResponse
    {
        $request->validate([
            'image'     => 'required|image|mimes:jpg,jpeg,png,webp|max:20480',
            'latitude'  => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $latitude  = $request->input('latitude')  ? (float) $request->input('latitude')  : null;
        $longitude = $request->input('longitude') ? (float) $request->input('longitude') : null;

        // Try extracting GPS metadata directly from the user's uploaded image.
        // This is always preferred over the browser's live location, since they might
        // be uploading a photo from a different place/time.
        $exifGps = $this->getExifGps($request->file('image'));
        if ($exifGps) {
            $latitude  = $exifGps['latitude'];
            $longitude = $exifGps['longitude'];
        }

        try {
            $result = $this->detectionService->detectAndPersist(
                file:      $request->file('image'),
                latitude:  $latitude,
                longitude: $longitude,
                userId:    Auth::id(),
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors(['ai' => $e->getMessage()]);
        }

        return view('result', ['result' => $result]);
    }

    /**
     * GET /dashboard — Admin overview with stats and map.
     */
    public function dashboard(): View
    {
        // Filter everything uniquely for the logged-in user
        $query = RoadReport::where('user_id', Auth::id());

        $total   = $query->count();
        $recent  = (clone $query)->latestFirst()->take(15)->get();
        $mapData = (clone $query)->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->select('id', 'latitude', 'longitude', 'damage_type', 'confidence', 'created_at')
            ->get();

        $byType = (clone $query)->selectRaw('damage_type, COUNT(*) as total')
            ->groupBy('damage_type')
            ->orderByDesc('total')
            ->get();

        $statusCounts = (clone $query)->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard', compact('total', 'recent', 'mapData', 'byType', 'statusCounts'));
    }

    /**
     * Extracts EXIF GPS data from uploaded phone photo.
     */
    private function getExifGps(\Illuminate\Http\UploadedFile $file): ?array
    {
        if (!function_exists('exif_read_data')) return null;

        $exif = @exif_read_data($file->getRealPath(), 0, true);
        if (!$exif || !isset($exif['GPS']) || !isset($exif['GPS']['GPSLatitude'])) {
            return null;
        }

        $lat = $this->gpsToDecimal($exif['GPS']['GPSLatitude'], $exif['GPS']['GPSLatitudeRef'] ?? 'N');
        $lng = $this->gpsToDecimal($exif['GPS']['GPSLongitude'], $exif['GPS']['GPSLongitudeRef'] ?? 'E');

        return ['latitude' => $lat, 'longitude' => $lng];
    }

    private function gpsToDecimal(array $coords, string $hemi): float
    {
        $degrees = count($coords) > 0 ? $this->gpsFractionToFloat($coords[0]) : 0;
        $minutes = count($coords) > 1 ? $this->gpsFractionToFloat($coords[1]) : 0;
        $seconds = count($coords) > 2 ? $this->gpsFractionToFloat($coords[2]) : 0;

        $flip = ($hemi === 'W' || $hemi === 'S') ? -1 : 1;
        return $flip * ($degrees + $minutes / 60 + $seconds / 3600);
    }

    private function gpsFractionToFloat(string $fraction): float
    {
        $parts = explode('/', $fraction);
        if (count($parts) <= 0) return 0;
        if (count($parts) == 1) return (float) $parts[0];
        
        $denominator = ((float) $parts[1] == 0) ? 1 : (float) $parts[1];
        return (float) $parts[0] / $denominator;
    }
}
