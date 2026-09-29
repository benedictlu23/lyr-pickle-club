<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('UI and design guidelines for the LYR Pickleball Android app: brand palette, typography, component conventions, and screen-specific patterns (booking grid, status chips, receipts).')]
class UiGuidelinesResource extends Resource
{
    protected string $uri = 'lyr://design/ui-guidelines';

    protected string $mimeType = 'application/json';

    /**
     * Handle the resource request.
     */
    public function handle(Request $request): Response
    {
        return Response::json([
            'brand' => [
                'name'             => 'LYR Pickleball Club',
                'primary'          => '#84CC16 (lime-500, club accent)',
                'primary_dark'     => '#0F172A (slate-900, headers/surfaces)',
                'secondary'        => '#F8FAFC (slate-50, backgrounds)',
                'accent_cta'       => '#EA580C (orange-600, pay / confirm buttons)',
                'success'          => '#16A34A (green-600, confirmed states)',
                'warning'          => '#D97706 (amber-600, pending states)',
                'error'            => '#DC2626 (red-600, cancelled/blocked states)',
                'avatar_generator' => 'https://ui-avatars.com/api/?name={name}&color=84cc16&background=0f172a&bold=true',
            ],
            'typography' => [
                'headline'      => 'Bold, slate-900',
                'body'          => 'Regular, slate-700',
                'price_display' => 'Semi-bold PHP amounts, e.g. "₱350.00/hr"',
            ],
            'components' => [
                'booking_grid' => [
                    'layout'      => 'sticky time column + horizontal court columns',
                    'cell_states' => [
                        'available' => 'lime border, price centered, clickable',
                        'booked'    => 'slate fill, lock icon, not clickable',
                        'pending'   => 'amber fill, "Awaiting Payment" label',
                        'blocked'   => 'hatched/dim fill with reason on long-press',
                        'open_play' => 'orange fill with fee per person and join CTA (non-slot booking)',
                    ],
                ],
                'status_chips' => [
                    'pending'   => 'amber "Awaiting Payment"',
                    'confirmed' => 'green "Reserved"',
                    'cancelled' => 'red "Cancelled"',
                    'completed' => 'slate "Completed"',
                ],
                'reference_code' => 'Monospace, copyable, always displayed as LYR-XXXXXX',
                'receipt'        => 'Line items per slot, subtotal, peak adjustments, total, payment instructions block',
            ],
            'navigation' => [
                'customer' => ['Home (carousel + courts)', 'Book (date picker + grid)', 'My Bookings (history list)', 'Profile'],
                'admin'    => ['Dashboard (KPIs)', 'Bookings (worklist + status actions)', 'Courts', 'Schedule Overrides', 'Reports'],
            ],
            'formatting' => [
                'dates'    => 'Y-m-d in API, "l, F j, Y" display',
                'times'    => 'H:i in API, "g:i A" display (e.g. 6:00 PM)',
                'currency' => 'PHP, 2 decimals, ₱ prefix',
            ],
        ]);
    }
}
