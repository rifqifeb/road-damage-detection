<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoadReport extends Model
{
    use HasFactory;

    const STATUSES = ['menunggu', 'diproses', 'selesai'];

    protected $fillable = [
        'user_id',
        'image_path',
        'latitude',
        'longitude',
        'damage_type',
        'confidence',
        'bbox_xmin',
        'bbox_ymin',
        'bbox_xmax',
        'bbox_ymax',
        'status',
    ];

    protected $casts = [
        'latitude'   => 'float',
        'longitude'  => 'float',
        'confidence' => 'float',
        'bbox_xmin'  => 'integer',
        'bbox_ymin'  => 'integer',
        'bbox_xmax'  => 'integer',
        'bbox_ymax'  => 'integer',
    ];

    /**
     * Scope: most recent reports first.
     */
    public function scopeLatestFirst($query)
    {
        return $query->orderByDesc('created_at');
    }

    /**
     * Returns the public URL for the stored image.
     */
    public function getImageUrlAttribute(): string
    {
        return asset('storage/' . $this->image_path);
    }

    /**
     * Relationship: report belongs to a user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Status badge color helper.
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'diproses' => 'badge-warning',
            'selesai'  => 'badge-success',
            default    => 'badge-accent',   // menunggu
        };
    }
}
