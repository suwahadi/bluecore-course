<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Support\Facades\Auth;

class Tracking
{
    public const SESSION_KEY = 'tracking_events';

    public const EVENTS = ['sign_up', 'login', 'view_item', 'begin_checkout', 'purchase'];

    private const REQUEST_KEY = 'tracking_events_now';

    private const PIXEL_EVENTS = [
        'sign_up' => 'CompleteRegistration',
        'view_item' => 'ViewContent',
        'begin_checkout' => 'InitiateCheckout',
        'purchase' => 'Purchase',
    ];

    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public static function configured(): bool
    {
        return filled(Settings::get('gtm_container_id'))
            || filled(Settings::get('ga4_measurement_id'))
            || filled(Settings::get('meta_pixel_id'));
    }

    public static function shouldLoad(): bool
    {
        return self::configured()
            && ! request()->routeIs('admin.*', 'password.reset')
            && ! request()->is('admin', 'admin/*')
            && ! Auth::user()?->isAdmin();
    }

    public static function push(string $name, array $params = []): void
    {
        if (self::accepts($name)) {
            session()->push(self::SESSION_KEY, ['name' => $name, 'params' => $params]);
        }
    }

    public static function now(string $name, array $params = []): void
    {
        if (self::accepts($name)) {
            request()->attributes->set(self::REQUEST_KEY, [...(array) request()->attributes->get(self::REQUEST_KEY, []), ['name' => $name, 'params' => $params]]);
        }
    }

    public static function pull(): array
    {
        return collect([...(array) session()->pull(self::SESSION_KEY, []), ...(array) request()->attributes->get(self::REQUEST_KEY, [])])
            ->map(fn ($event) => is_string($event) ? ['name' => $event, 'params' => []] : $event)
            ->filter(fn ($event) => is_array($event) && in_array($event['name'] ?? null, self::EVENTS, true))
            ->values()
            ->all();
    }

    public static function item(Course $course): array
    {
        return ['item_id' => (string) $course->id, 'item_name' => $course->title, 'price' => $course->price, 'quantity' => 1];
    }

    public static function gtagCall(array $event): string
    {
        $params = $event['params'] ?? [];

        return "gtag('event', '".$event['name']."'".($params === [] ? '' : ', '.json_encode($params, self::JSON_FLAGS)).')';
    }

    public static function dataLayerCalls(array $event): string
    {
        $params = $event['params'] ?? [];

        if (array_key_exists('items', $params)) {
            return 'dataLayer.push({"ecommerce":null});dataLayer.push('.json_encode(['event' => $event['name'], 'ecommerce' => $params], self::JSON_FLAGS).');';
        }

        return 'dataLayer.push('.json_encode(['event' => $event['name'], ...$params], self::JSON_FLAGS).');';
    }

    public static function pixelCall(array $event): string
    {
        if (! array_key_exists($event['name'], self::PIXEL_EVENTS)) {
            return '';
        }

        $params = array_intersect_key($event['params'] ?? [], array_flip(['value', 'currency']));

        return "fbq('track', '".self::PIXEL_EVENTS[$event['name']]."'".($params === [] ? '' : ', '.json_encode($params, self::JSON_FLAGS)).')';
    }

    private static function accepts(string $name): bool
    {
        return in_array($name, self::EVENTS, true) && self::configured() && ! Auth::user()?->isAdmin();
    }
}
