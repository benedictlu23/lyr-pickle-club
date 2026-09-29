<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Android app generation guidance: recommended module graph, libraries, and workflow mapping to the backend (customer booking journey, admin worklist, realtime). Pair with the android-architecture prompt.')]
class AndroidArchitectureResource extends Resource
{
    protected string $uri = 'lyr://android/architecture';

    protected string $mimeType = 'application/json';

    /**
     * Handle the resource request.
     */
    public function handle(Request $request): Response
    {
        return Response::json([
            'modules' => [
                ':app'                => 'Navigation host, role-based start destination (customer home vs admin dashboard)',
                ':core:network'       => 'Retrofit + OkHttp, envelope/pagination deserializers, auth interceptor',
                ':core:designsystem'  => 'Brand theme (lime/slate/orange), status chips, booking grid composables',
                ':core:common'        => 'Result wrappers, dispatchers, formatters (₱, dates, times)',
                ':feature:auth'       => 'OTP + email login, token storage, role routing',
                ':feature:booking'    => 'Date picker, availability grid, quote, checkout, proof upload',
                ':feature:mybookings' => 'History, receipt, cancel',
                ':feature:admin'      => 'Dashboard, worklist, courts, overrides, reports, users',
            ],
            'libraries' => [
                'di'           => 'Hilt',
                'networking'   => 'Retrofit + OkHttp + kotlinx.serialization',
                'async'        => 'Coroutines + Flow',
                'presentation' => 'ViewModel + StateFlow (or MVI)',
                'pagination'   => 'Paging 3 (customer history, admin worklist)',
                'realtime'     => 'OkHttp WebSocket against Laravel Reverb (private channel hhrl-channel)',
                'security'     => 'EncryptedSharedPreferences for the bearer token',
                'images'       => 'Coil (carousel, proof-of-payment thumbnails, avatars)',
            ],
            'workflows' => [
                'customer' => ['auth: otp request→verify', 'discover: carousel + courts', 'select: availability matrix', 'quote: price breakdown', 'checkout: create booking', 'pay: upload proof', 'track: receipt/status', 'manage: cancel within window'],
                'admin'    => ['monitor: dashboard KPIs + websocket events', 'verify: worklist + proof thumbnail', 'act: approve/decline/complete', 'operate: courts, hours, pricing, overrides', 'analyze: revenue report'],
            ],
            'status_transitions' => [
                'pending'   => 'created, awaiting proof of payment',
                'confirmed' => 'admin approved payment; payment_status becomes paid',
                'completed' => 'slots played; payment_status stays paid',
                'cancelled' => 'declined or customer-cancelled; payment_status becomes refunded',
            ],
        ]);
    }
}
