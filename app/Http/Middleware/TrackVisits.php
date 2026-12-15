<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Domains\Analytics\Models\VisitLog;
use App\Domains\Customer\Models\Customer;
use App\Services\VisitorMetadataService;
use Carbon\Carbon;

class TrackVisits
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Track ONLY real public & booking HTML GET requests (exclude internal admin/outlet/tablet/telemetry/assets)
        if (
            $request->isMethod('GET')
            && !$request->expectsJson()
            && !$request->hasHeader('X-Livewire')
            && !$request->routeIs('livewire.*')
            && !$request->is('admin*')
            && !$request->is('outlet*')
            && !$request->is('stylist*')
            && !$request->is('tablet*')
            && !$request->is('_telemetry*')
            && !$request->is('impersonate*')
            && !$request->is('up')
        ) {
            try {
                $this->logVisit($request);
            } catch (\Throwable $e) {
                logger()->warning('Visit tracking skipped: ' . $e->getMessage());
            }
        }

        return $response;
    }

    protected function logVisit(Request $request): void
    {
        $consentCookie = $request->cookie('morehair_cookie_consent');
        $consentStatus = in_array($consentCookie, ['accepted', 'declined'], true) ? $consentCookie : 'pending';
        $isAccepted = $consentStatus === 'accepted';

        $realIp = VisitorMetadataService::resolveIp($request);
        $storedIp = $isAccepted ? $realIp : VisitorMetadataService::anonymizeIp($realIp);

        $visitorId = $isAccepted ? ($request->cookie('morehair_vid') ?: null) : null;
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;

        // Real authenticated user / customer demographics (ZERO fake random values)
        $userId = null;
        $gender = null;
        $age = null;
        if ($isAccepted && auth()->check()) {
            $user = auth()->user();
            $userId = $user->id;
            $customer = Customer::where('email', $user->email)->first();
            if ($customer) {
                $gender = $customer->gender;
                if ($customer->birth_date) {
                    $age = Carbon::parse($customer->birth_date)->age;
                }
            }
        }

        // Real Device, OS, Browser
        $userAgent = (string) ($request->userAgent() ?: '');
        $device = VisitorMetadataService::detectDevice($userAgent);
        $os = VisitorMetadataService::detectOs($userAgent);
        $browser = VisitorMetadataService::detectBrowser($userAgent);

        // Real Geolocation (only full geo when consented; anonymized/basic otherwise)
        $geo = $isAccepted
            ? VisitorMetadataService::resolveGeolocation($request, $realIp)
            : [
                'location' => 'Menunggu Persetujuan',
                'country' => null,
                'region' => null,
                'city' => null,
                'isp' => null,
                'latitude' => null,
                'longitude' => null,
                'timezone' => null,
                'location_source' => 'pending_consent',
            ];

        // Page URL, Search, UTM & Referrer
        $pageUrl = $request->path() === '/' ? 'Home' : '/' . $request->path();
        $searchQuery = $request->query('search') ?: ($request->query('q') ?: null);
        $utmSource = $request->query('utm_source') ?: ($request->query('ref') ?: ($request->query('source') ?: null));
        $utmMedium = $request->query('utm_medium');
        $utmCampaign = $request->query('utm_campaign');
        $rawReferrer = $request->headers->get('referer');
        $sourceChannel = VisitorMetadataService::detectSourceChannel($utmSource, $rawReferrer);

        VisitLog::create([
            'ip_address' => $storedIp,
            'user_id' => $userId,
            'visitor_id' => $visitorId,
            'session_id' => $sessionId,
            'consent_status' => $consentStatus,
            'page_url' => substr($pageUrl, 0, 255),
            'search_query' => $searchQuery ? substr((string) $searchQuery, 0, 255) : null,
            'location' => $geo['location'],
            'country' => $geo['country'],
            'region' => $geo['region'],
            'city' => $geo['city'],
            'isp' => $geo['isp'],
            'latitude' => $geo['latitude'],
            'longitude' => $geo['longitude'],
            'location_source' => $geo['location_source'],
            'timezone' => $geo['timezone'],
            'language' => $request->getPreferredLanguage(),
            'device' => $device,
            'os' => $os,
            'gender' => $gender,
            'age' => $age,
            'browser' => $browser,
            'referrer' => $rawReferrer ? substr($rawReferrer, 0, 255) : null,
            'source_channel' => $sourceChannel,
            'utm_source' => $utmSource ? substr((string) $utmSource, 0, 100) : null,
            'utm_medium' => $utmMedium ? substr((string) $utmMedium, 0, 100) : null,
            'utm_campaign' => $utmCampaign ? substr((string) $utmCampaign, 0, 150) : null,
            'metadata' => [
                'accept_language' => substr((string) $request->header('Accept-Language', ''), 0, 100),
                'user_agent_short' => substr($userAgent, 0, 180),
            ],
        ]);
    }
}
