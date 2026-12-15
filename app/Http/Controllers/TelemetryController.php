<?php

namespace App\Http\Controllers;

use App\Domains\Analytics\Models\VisitLog;
use App\Services\VisitorMetadataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * First-party Consent-Based Customer Metadata & Behavioral Telemetry Endpoint.
 * Immediately captures visitor metadata, geolocation, and interaction patterns upon consent.
 */
class TelemetryController extends Controller
{
    public function record(Request $request)
    {
        try {
            $data = $request->json()->all();
            if (empty($data)) {
                $raw = $request->getContent();
                $data = json_decode($raw, true) ?: $request->all();
            }

            $allowedEvents = [
                'consent_accepted', 'consent_declined', 'page_metadata',
                'page_exit', 'click_cta', 'scroll_milestone',
                'outbound_click', 'booking_step', 'geo_captured',
            ];

            $eventName = (string) ($data['event_name'] ?? '');
            if (!in_array($eventName, $allowedEvents, true)) {
                return response()->json(['ok' => false], 422);
            }

            $consentCookie = $request->cookie('morehair_cookie_consent');
            $consentParam = (string) ($data['consent_status'] ?? $consentCookie ?? 'pending');
            $consentStatus = in_array($consentParam, ['accepted', 'declined'], true) ? $consentParam : 'pending';
            $isAccepted = $consentStatus === 'accepted' || $eventName === 'consent_accepted';

            // Never record behavioral events if user declined or has not accepted (except consent_declined itself)
            if (!$isAccepted && $eventName !== 'consent_declined') {
                return response()->json(['ok' => true, 'skipped' => 'no_consent']);
            }

            $realIp = VisitorMetadataService::resolveIp($request);
            $storedIp = $isAccepted ? $realIp : VisitorMetadataService::anonymizeIp($realIp);
            $ua = (string) ($request->userAgent() ?: '');
            $device = VisitorMetadataService::detectDevice($ua);
            $os = VisitorMetadataService::detectOs($ua);
            $browser = VisitorMetadataService::detectBrowser($ua);

            $visitorId = $isAccepted
                ? Str::limit((string) ($data['visitor_id'] ?? $request->cookie('morehair_vid') ?? ''), 64, '')
                : null;
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;

            $geo = $isAccepted
                ? VisitorMetadataService::resolveGeolocation($request, $realIp)
                : [
                    'location' => 'Ditolak (Privasi)',
                    'country' => null, 'region' => null, 'city' => null, 'isp' => null,
                    'latitude' => null, 'longitude' => null, 'timezone' => null,
                    'location_source' => 'declined',
                ];

            // Optional browser GPS coordinates (if visitor granted browser geolocation)
            $lat = isset($data['latitude']) && is_numeric($data['latitude']) ? (float) $data['latitude'] : $geo['latitude'];
            $lon = isset($data['longitude']) && is_numeric($data['longitude']) ? (float) $data['longitude'] : $geo['longitude'];
            $locSource = (isset($data['latitude']) && is_numeric($data['latitude'])) ? 'gps' : $geo['location_source'];

            $timezone = !empty($data['timezone']) ? Str::limit((string) $data['timezone'], 64, '') : ($geo['timezone'] ?? null);
            $language = !empty($data['language']) ? Str::limit((string) $data['language'], 32, '') : null;
            $screenRes = !empty($data['screen_resolution']) ? Str::limit((string) $data['screen_resolution'], 32, '') : null;
            $viewport = !empty($data['viewport']) ? Str::limit((string) $data['viewport'], 32, '') : null;
            $pageUrl = !empty($data['page_url']) ? Str::limit((string) $data['page_url'], 490, '') : '/';
            $referrer = !empty($data['referrer']) ? Str::limit((string) $data['referrer'], 250, '') : null;
            $utmSource = !empty($data['utm_source']) ? Str::limit((string) $data['utm_source'], 100, '') : null;
            $utmMedium = !empty($data['utm_medium']) ? Str::limit((string) $data['utm_medium'], 100, '') : null;
            $utmCampaign = !empty($data['utm_campaign']) ? Str::limit((string) $data['utm_campaign'], 150, '') : null;
            $sourceChannel = VisitorMetadataService::detectSourceChannel($utmSource, $referrer);

            // Derive human-friendly location fallback from timezone when running on localhost
            $locationLabel = $geo['location'];
            if ($isAccepted && $locationLabel === 'Local Network' && $timezone) {
                $locationLabel = "Local Network ({$timezone})";
            }

            // 1. Insert behavioral event into `customer_telemetry_events`
            if (Schema::hasTable('customer_telemetry_events')) {
                DB::table('customer_telemetry_events')->insert([
                    'visitor_id' => $visitorId ?: null,
                    'session_id' => $sessionId,
                    'user_id' => $isAccepted ? auth()->id() : null,
                    'consent_status' => $isAccepted ? 'accepted' : 'declined',
                    'event_name' => $eventName,
                    'page_url' => $pageUrl,
                    'element_label' => !empty($data['element_label']) ? Str::limit((string) $data['element_label'], 250, '') : null,
                    'duration_seconds' => isset($data['duration_seconds']) && is_numeric($data['duration_seconds'])
                        ? min(max((int) $data['duration_seconds'], 0), 86400)
                        : null,
                    'scroll_percent' => isset($data['scroll_percent']) && is_numeric($data['scroll_percent'])
                        ? min(max((int) $data['scroll_percent'], 0), 100)
                        : null,
                    'ip_address' => $storedIp,
                    'location' => $locationLabel,
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'device' => $device,
                    'os' => $os,
                    'browser' => $browser,
                    'source_channel' => $sourceChannel,
                    'metadata' => json_encode(array_filter([
                        'timezone' => $timezone,
                        'language' => $language,
                        'screen_resolution' => $screenRes,
                        'viewport' => $viewport,
                        'connection' => !empty($data['connection']) ? Str::limit((string) $data['connection'], 32, '') : null,
                        'target_href' => !empty($data['target_href']) ? Str::limit((string) $data['target_href'], 250, '') : null,
                        'referrer' => $referrer,
                        'utm_source' => $utmSource,
                        'utm_medium' => $utmMedium,
                        'utm_campaign' => $utmCampaign,
                        'isp' => $geo['isp'],
                        'location_source' => $locSource,
                    ], fn($v) => $v !== null && $v !== '')),
                    'created_at' => now(),
                ]);
            }

            // 2. Immediately enrich latest `visit_logs` row for this session on consent / page_metadata / geo_captured
            if ($isAccepted && in_array($eventName, ['consent_accepted', 'page_metadata', 'geo_captured'], true) && $sessionId && Schema::hasTable('visit_logs')) {
                $latestVisit = VisitLog::where('session_id', $sessionId)
                    ->orderByDesc('id')
                    ->first();

                if ($latestVisit) {
                    $existingMeta = is_array($latestVisit->metadata) ? $latestVisit->metadata : [];
                    $latestVisit->update([
                        'ip_address' => $storedIp,
                        'visitor_id' => $visitorId ?: $latestVisit->visitor_id,
                        'consent_status' => 'accepted',
                        'location' => $locationLabel,
                        'country' => $geo['country'] ?: $latestVisit->country,
                        'region' => $geo['region'] ?: $latestVisit->region,
                        'city' => $geo['city'] ?: $latestVisit->city,
                        'isp' => $geo['isp'] ?: $latestVisit->isp,
                        'latitude' => $lat ?? $latestVisit->latitude,
                        'longitude' => $lon ?? $latestVisit->longitude,
                        'location_source' => $locSource ?: $latestVisit->location_source,
                        'timezone' => $timezone ?: $latestVisit->timezone,
                        'language' => $language ?: $latestVisit->language,
                        'screen_resolution' => $screenRes ?: $latestVisit->screen_resolution,
                        'viewport' => $viewport ?: $latestVisit->viewport,
                        'utm_source' => $utmSource ?: $latestVisit->utm_source,
                        'utm_medium' => $utmMedium ?: $latestVisit->utm_medium,
                        'utm_campaign' => $utmCampaign ?: $latestVisit->utm_campaign,
                        'metadata' => array_merge($existingMeta, array_filter([
                            'connection' => $data['connection'] ?? null,
                            'pixel_ratio' => $data['pixel_ratio'] ?? null,
                            'consent_recorded_at' => $eventName === 'consent_accepted' ? now()->toIso8601String() : ($existingMeta['consent_recorded_at'] ?? null),
                        ])),
                    ]);
                }
            }

            return response()->json(['ok' => true]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false], 200);
        }
    }
}
