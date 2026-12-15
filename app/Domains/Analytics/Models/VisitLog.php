<?php

namespace App\Domains\Analytics\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class VisitLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'ip_address', 'user_id', 'visitor_id', 'session_id', 'consent_status',
        'page_url', 'search_query', 'location', 'country', 'region', 'city', 'isp',
        'latitude', 'longitude', 'location_source', 'timezone', 'language',
        'screen_resolution', 'viewport', 'device', 'os', 'gender', 'age', 'browser',
        'referrer', 'source_channel', 'utm_source', 'utm_medium', 'utm_campaign', 'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
