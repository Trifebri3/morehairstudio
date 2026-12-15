<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Resolves real visitor environment, traffic attribution, and cached IP geolocation.
 * ZERO fake/mocked random values.
 */
class VisitorMetadataService
{
    public static function resolveIp(Request $request): string
    {
        $cfIp = $request->header('CF-Connecting-IP');
        if ($cfIp && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }
        $xff = $request->header('X-Forwarded-For');
        if ($xff) {
            $first = trim(explode(',', $xff)[0]);
            if (filter_var($first, FILTER_VALIDATE_IP)) {
                return $first;
            }
        }
        return $request->ip() ?: '127.0.0.1';
    }

    public static function anonymizeIp(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            return "{$parts[0]}.{$parts[1]}.{$parts[2]}.0";
        }
        return 'anonymized';
    }

    public static function isPublicIp(string $ip): bool
    {
        return (bool) filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }

    public static function detectDevice(string $ua): string
    {
        if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $ua)) {
            return 'Tablet';
        }
        if (preg_match('/(mobi|ipod|phone|iphone|blackberry|opera mini|fennec|minimo|symbian)/i', $ua)) {
            return 'Mobile';
        }
        return 'Desktop';
    }

    public static function detectOs(string $ua): string
    {
        return match (true) {
            stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false || stripos($ua, 'iOS') !== false => 'iOS',
            stripos($ua, 'Android') !== false => 'Android',
            stripos($ua, 'Windows NT 10') !== false || stripos($ua, 'Windows NT 11') !== false => 'Windows 10/11',
            stripos($ua, 'Windows') !== false => 'Windows',
            stripos($ua, 'Mac OS X') !== false || stripos($ua, 'Macintosh') !== false => 'macOS',
            stripos($ua, 'Linux') !== false => 'Linux',
            default => 'Unknown OS',
        };
    }

    public static function detectBrowser(string $ua): string
    {
        return match (true) {
            stripos($ua, 'Edg/') !== false || stripos($ua, 'Edge') !== false => 'Edge',
            stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false => 'Opera',
            stripos($ua, 'SamsungBrowser') !== false => 'Samsung Internet',
            stripos($ua, 'Instagram') !== false => 'Instagram In-App',
            stripos($ua, 'FBAN') !== false || stripos($ua, 'FBAV') !== false => 'Facebook In-App',
            stripos($ua, 'Firefox') !== false => 'Firefox',
            stripos($ua, 'Chrome') !== false || stripos($ua, 'CriOS') !== false => 'Chrome',
            stripos($ua, 'Safari') !== false => 'Safari',
            default => 'Other',
        };
    }

    public static function detectSourceChannel(?string $utmSource, ?string $rawReferrer): string
    {
        if ($utmSource) {
            $u = strtolower(trim($utmSource));
            if (str_contains($u, 'wa') || str_contains($u, 'whatsapp')) return 'WhatsApp';
            if (str_contains($u, 'ig') || str_contains($u, 'instagram')) return 'Instagram';
            if (str_contains($u, 'fb') || str_contains($u, 'facebook') || str_contains($u, 'meta')) return 'Facebook / Meta';
            if (str_contains($u, 'tk') || str_contains($u, 'tiktok')) return 'TikTok';
            if (str_contains($u, 'google') || str_contains($u, 'gads') || str_contains($u, 'seo')) return 'Google';
            return ucfirst($utmSource);
        }

        if ($rawReferrer) {
            $r = strtolower($rawReferrer);
            $host = parse_url($rawReferrer, PHP_URL_HOST) ?: '';
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: '';

            if ($appHost && $host && strcasecmp($host, $appHost) === 0) {
                return 'Internal';
            }
            if (str_contains($r, 'instagram.com') || str_contains($r, 'l.instagram.com')) return 'Instagram';
            if (str_contains($r, 'whatsapp.com') || str_contains($r, 'wa.me')) return 'WhatsApp';
            if (str_contains($r, 'facebook.com') || str_contains($r, 'fb.com') || str_contains($r, 'lm.facebook.com')) return 'Facebook / Meta';
            if (str_contains($r, 'google.')) return 'Google';
            if (str_contains($r, 'tiktok.com')) return 'TikTok';
            return $host ?: 'Referral';
        }

        return 'Direct';
    }

    /**
     * Resolve real geolocation from proxy headers or cached IP-API lookup.
     * Cached for 24h per IP so page load latency is never impacted.
     */
    public static function resolveGeolocation(Request $request, string $ip): array
    {
        // 1. Check reverse proxy / CDN geo headers first (Cloudflare, Vercel, Nginx GeoIP)
        $headerCity = $request->header('CF-IPCity') ?: $request->header('X-Vercel-IP-City') ?: $request->header('X-Geo-City');
        $headerRegion = $request->header('CF-Region') ?: $request->header('X-Vercel-IP-Country-Region') ?: $request->header('X-Geo-Region');
        $headerCountry = $request->header('CF-IPCountry') ?: $request->header('X-Vercel-IP-Country') ?: $request->header('X-Geo-Country');
        $headerLat = $request->header('CF-IPLatitude') ?: $request->header('X-Vercel-IP-Latitude');
        $headerLon = $request->header('CF-IPLongitude') ?: $request->header('X-Vercel-IP-Longitude');

        if ($headerCity || $headerCountry) {
            $city = $headerCity ? urldecode($headerCity) : null;
            $region = $headerRegion ? urldecode($headerRegion) : null;
            $country = $headerCountry ?: null;
            $label = implode(', ', array_filter([$city, $region, $country])) ?: 'Unknown';

            return [
                'location' => $label,
                'country' => $country,
                'region' => $region,
                'city' => $city,
                'isp' => null,
                'latitude' => is_numeric($headerLat) ? (float) $headerLat : null,
                'longitude' => is_numeric($headerLon) ? (float) $headerLon : null,
                'timezone' => null,
                'location_source' => 'proxy_header',
            ];
        }

        // 2. Private / localhost IP (development or LAN)
        if (!self::isPublicIp($ip)) {
            return [
                'location' => 'Local Network',
                'country' => 'Local',
                'region' => null,
                'city' => 'Localhost',
                'isp' => null,
                'latitude' => null,
                'longitude' => null,
                'timezone' => config('app.timezone'),
                'location_source' => 'local',
            ];
        }

        // 3. Cached lightweight IP lookup (24 hours, strict 1.5s timeout)
        return Cache::remember("visitor_geo:{$ip}", 86400, function () use ($ip) {
            try {
                $res = Http::timeout(1.5)->get("http://ip-api.com/json/{$ip}", [
                    'fields' => 'status,country,regionName,city,lat,lon,isp,timezone',
                ]);
                if ($res->successful() && ($res->json('status') === 'success')) {
                    $city = $res->json('city');
                    $region = $res->json('regionName');
                    $country = $res->json('country');
                    $label = implode(', ', array_filter([$city, $region, $country])) ?: 'Unknown';

                    return [
                        'location' => $label,
                        'country' => $country,
                        'region' => $region,
                        'city' => $city,
                        'isp' => $res->json('isp'),
                        'latitude' => is_numeric($res->json('lat')) ? (float) $res->json('lat') : null,
                        'longitude' => is_numeric($res->json('lon')) ? (float) $res->json('lon') : null,
                        'timezone' => $res->json('timezone'),
                        'location_source' => 'ip_geo',
                    ];
                }
            } catch (\Throwable $e) {
                // Fail-safe: never delay or break page requests
            }

            return [
                'location' => 'Unknown',
                'country' => null,
                'region' => null,
                'city' => null,
                'isp' => null,
                'latitude' => null,
                'longitude' => null,
                'timezone' => null,
                'location_source' => 'unresolved',
            ];
        });
    }
}
