<?php

namespace App\Services;

use App\Models\RoadReport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AiDetectionService
{
    private string $apiBase;

    public function __construct()
    {
        $this->apiBase = rtrim(config('services.ai_detection.url'), '/');
    }

    /**
     * Send image + optional GPS coords to FastAPI, persist each detection,
     * and return the raw API response array.
     *
     * @throws \RuntimeException on HTTP or parse failure
     */
    public function detectAndPersist(
        UploadedFile $file,
        ?float $latitude = null,
        ?float $longitude = null,
        ?int $userId = null,
    ): array {
        // 1. Store the original image
        $path = $file->store('detections', 'public');

        // 2. Build multipart request
        $request = Http::timeout(60)
            ->attach('image', file_get_contents($file->getRealPath()), $file->getClientOriginalName());

        if ($latitude !== null)  $request = $request->attach('latitude',  (string) $latitude);
        if ($longitude !== null) $request = $request->attach('longitude', (string) $longitude);

        // 3. Call FastAPI
        $response = $request->post("{$this->apiBase}/api/v1/detect");

        if ($response->failed()) {
            Log::error('AI Detection API error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new \RuntimeException(
                "AI service returned HTTP {$response->status()}: " . $response->body()
            );
        }

        $payload = $response->json();

        // 4. Persist each detection as a RoadReport row
        $detections = $payload['detections'] ?? [];

        foreach ($detections as $detection) {
            RoadReport::create([
                'user_id'     => $userId,
                'image_path'  => $path,
                'latitude'    => $payload['latitude']  ?? null,
                'longitude'   => $payload['longitude'] ?? null,
                'damage_type' => $detection['class'],
                'confidence'  => $detection['confidence'],
                'bbox_xmin'   => $detection['xmin'],
                'bbox_ymin'   => $detection['ymin'],
                'bbox_xmax'   => $detection['xmax'],
                'bbox_ymax'   => $detection['ymax'],
                'status'      => 'menunggu',
            ]);
        }


        // Attach stored path so the view can render the image
        $payload['stored_image_path'] = $path;
        $payload['stored_image_url']  = Storage::url($path);

        return $payload;
    }
}
