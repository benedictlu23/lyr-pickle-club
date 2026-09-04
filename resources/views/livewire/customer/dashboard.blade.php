<?php

use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.customer')] #[Title('My Bookings')] class extends Component {
    use WithPagination;

    public string $activeTab = 'upcoming'; // 'upcoming' or 'history'
    public ?int $selectedBookingIdToCancel = null;
    public ?string $cancellationReason = '';
    public bool $showCancelModal = false;

    public function mount(): void
    {
        // Associate any unlinked bookings with the customer's email or phone
        $user = auth()->user();
        if ($user) {
            $query = Booking::whereNull('user_id')
                ->where(function ($q) use ($user) {
                    $q->where('customer_email', $user->email);
                    if (! empty($user->phone_number)) {
                        $q->orWhere('customer_phone', $user->phone_number);
                    }
                    if (! empty($user->phone)) {
                        $q->orWhere('customer_phone', $user->phone);
                    }
                });

            $query->update(['user_id' => $user->id]);
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function openCancelModal(int $bookingId): void
    {
        $booking = Booking::with('slots')->find($bookingId);
        if (! $booking || ! $this->canAccessBooking($booking)) {
            $this->dispatch('tallstackui:toast', [
                'type'        => 'error',
                'description' => 'Booking not found or unauthorized.',
            ]);
            return;
        }

        if (! $booking->canBeCancelled()) {
            $this->dispatch('tallstackui:toast', [
                'type'        => 'error',
                'description' => 'This booking cannot be cancelled because it is within the 24-hour facility cancellation window. Please contact management.',
            ]);
            return;
        }

        $this->selectedBookingIdToCancel = $bookingId;
        $this->cancellationReason = '';
        $this->showCancelModal = true;
    }

    public function closeCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->selectedBookingIdToCancel = null;
        $this->cancellationReason = '';
    }

    public function cancelBooking(BookingService $bookingService): void
    {
        if (! $this->selectedBookingIdToCancel) {
            return;
        }

        $booking = Booking::with('slots')->find($this->selectedBookingIdToCancel);
        if (! $booking || ! $this->canAccessBooking($booking)) {
            return;
        }

        if (! $booking->canBeCancelled()) {
            $this->dispatch('tallstackui:toast', [
                'type'        => 'error',
                'description' => 'Cancellation deadline has passed.',
            ]);
            $this->closeCancelModal();
            return;
        }

        $notes = 'Cancelled by customer via portal';
        if (! empty(trim((string)$this->cancellationReason))) {
            $notes .= ': ' . trim((string)$this->cancellationReason);
        }

        $bookingService->updateBookingStatus($booking, 'cancelled', $notes);

        $this->closeCancelModal();

        $this->dispatch('tallstackui:toast', [
            'type'        => 'success',
            'description' => 'Your booking has been successfully cancelled.',
        ]);
    }

    public function rebook(int $bookingId): void
    {
        $booking = Booking::with('slots.court')->find($bookingId);
        if ($booking && $booking->slots->isNotEmpty()) {
            $firstSlot = $booking->slots->first();
            $courtId = $firstSlot->court_id;
            // Redirect to booking grid with court selected
            $this->redirect(route('welcome', ['court' => $courtId]));
            return;
        }

        $this->redirect(route('welcome'));
    }

    protected function canAccessBooking(Booking $booking): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($booking->user_id && $booking->user_id === $user->id) {
            return true;
        }

        if ($booking->customer_email === $user->email) {
            return true;
        }

        if ($user->phone_number && $booking->customer_phone === $user->phone_number) {
            return true;
        }

        return false;
    }

    public function with(): array
    {
        $user = auth()->user();
        $todayStr = Carbon::today()->toDateString();

        $baseQuery = Booking::with(['slots.court'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('customer_email', $user->email);
                if (! empty($user->phone_number)) {
                    $q->orWhere('customer_phone', $user->phone_number);
                }
                if (! empty($user->phone)) {
                    $q->orWhere('customer_phone', $user->phone);
                }
            });

        // Metrics
        $totalBookingsCount = (clone $baseQuery)->count();

        $upcomingCount = (clone $baseQuery)
            ->whereIn('status', ['confirmed', 'pending'])
            ->whereHas('slots', fn ($q) => $q->where('date', '>=', $todayStr))
            ->count();

        $completedCount = (clone $baseQuery)
            ->where('status', 'completed')
            ->count();

        $totalSpent = (float) (clone $baseQuery)
            ->whereIn('status', ['confirmed', 'completed'])
            ->sum('total_amount');

        // Tab items
        if ($this->activeTab === 'upcoming') {
            $bookings = (clone $baseQuery)
                ->whereIn('status', ['confirmed', 'pending'])
                ->whereHas('slots', fn ($q) => $q->where('date', '>=', $todayStr))
                ->latest()
                ->paginate(10);
        } else {
            $bookings = (clone $baseQuery)
                ->where(function ($q) use ($todayStr) {
                    $q->whereIn('status', ['completed', 'cancelled'])
                        ->orWhereDoesntHave('slots', fn ($sq) => $sq->where('date', '>=', $todayStr));
                })
                ->latest()
                ->paginate(10);
        }

        return [
            'bookings'           => $bookings,
            'totalBookingsCount' => $totalBookingsCount,
            'upcomingCount'      => $upcomingCount,
            'completedCount'     => $completedCount,
            'totalSpent'         => $totalSpent,
        ];
    }
}; ?>

<div class="space-y-8">
    <!-- HERO HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-gradient-to-r from-lime-500/10 via-emerald-500/10 to-transparent p-6 sm:p-8 rounded-3xl border border-lime-500/20">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-lime-500/20 text-lime-600 dark:text-lime-400 text-xs font-bold uppercase tracking-wider mb-2">
                <span>🎾 Customer Portal</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-slate-900 dark:text-white">
                Welcome back, {{ auth()->user()->name }}!
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Manage your court bookings, access QR receipts, and schedule your next pickleball rally.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a
                href="{{ route('welcome') }}"
                class="px-5 py-3 rounded-2xl bg-lime-500 hover:bg-lime-400 text-slate-950 font-black text-xs uppercase tracking-wider transition shadow-lg flex items-center gap-2"
            >
                <span>Book New Court</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            </a>
        </div>
    </div>

    <!-- STATS OVERVIEW CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Bookings</span>
            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ $totalBookingsCount }}</div>
            <span class="text-[10px] text-slate-500">Lifetime reservations</span>
        </div>

        <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-lime-500">Upcoming Slots</span>
            <div class="text-2xl sm:text-3xl font-black text-lime-600 dark:text-lime-400 mt-1">{{ $upcomingCount }}</div>
            <span class="text-[10px] text-slate-500">Active upcoming games</span>
        </div>

        <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Completed Games</span>
            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ $completedCount }}</div>
            <span class="text-[10px] text-slate-500">Finished matches</span>
        </div>

        <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Court Spent</span>
            <div class="text-2xl sm:text-3xl font-black text-emerald-500 mt-1">₱{{ number_format($totalSpent, 2) }}</div>
            <span class="text-[10px] text-slate-500">Confirmed court fees</span>
        </div>
    </div>

    <!-- TABS: UPCOMING VS PAST HISTORY -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xs">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4 mb-6">
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    wire:click="setTab('upcoming')"
                    class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition cursor-pointer {{ $activeTab === 'upcoming' ? 'bg-lime-500 text-slate-950 shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:hover:text-white bg-slate-100 dark:bg-slate-800' }}"
                >
                    Upcoming Bookings ({{ $upcomingCount }})
                </button>
                <button
                    type="button"
                    wire:click="setTab('history')"
                    class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition cursor-pointer {{ $activeTab === 'history' ? 'bg-lime-500 text-slate-950 shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:hover:text-white bg-slate-100 dark:bg-slate-800' }}"
                >
                    Booking History
                </button>
            </div>
            <span class="text-[11px] text-slate-400 hidden sm:inline">
                {{ $activeTab === 'upcoming' ? 'Reservations scheduled for today and future dates' : 'Previous, completed, and cancelled bookings' }}
            </span>
        </div>

        <!-- BOOKINGS LIST / TABLE -->
        @if ($bookings->isEmpty())
            <div class="text-center py-16 px-4">
                <div class="w-16 h-16 mx-auto mb-4 rounded-3xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-3xl">
                    🎾
                </div>
                <h3 class="text-base font-black text-slate-900 dark:text-white uppercase tracking-tight">
                    {{ $activeTab === 'upcoming' ? 'No Upcoming Bookings Found' : 'No Booking History Yet' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto mt-1 mb-6">
                    {{ $activeTab === 'upcoming'
                        ? 'You do not have any upcoming reservations. Check court availability and reserve your slot today!'
                        : 'Your past and cancelled booking records will appear here once you play games at LYR.' }}
                </p>
                <a
                    href="{{ route('welcome') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 font-black text-xs uppercase tracking-wider transition"
                >
                    <span>Browse Available Courts</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($bookings as $booking)
                    <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-4 transition hover:border-lime-500/40">
                        <!-- LEFT: BOOKING DETAILS -->
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-200 dark:bg-slate-800 font-mono font-black text-xs text-slate-900 dark:text-white">
                                    {{ $booking->reference_code }}
                                </span>

                                <!-- STATUS BADGE -->
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider
                                    {{ $booking->status === 'confirmed' ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : '' }}
                                    {{ $booking->status === 'pending' ? 'bg-amber-500/10 text-amber-500 border border-amber-500/20' : '' }}
                                    {{ $booking->status === 'completed' ? 'bg-blue-500/10 text-blue-500 border border-blue-500/20' : '' }}
                                    {{ $booking->status === 'cancelled' ? 'bg-red-500/10 text-red-500 border border-red-500/20' : '' }}
                                ">
                                    {{ $booking->status }}
                                </span>

                                <!-- PAYMENT STATUS -->
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    {{ $booking->payment_status === 'paid' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}
                                ">
                                    {{ $booking->payment_method }} • {{ $booking->payment_status }}
                                </span>
                            </div>

                            <!-- COURTS & TIME SLOTS -->
                            <div class="space-y-1">
                                @foreach ($booking->slots as $slot)
                                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-800 dark:text-slate-200">
                                        <span class="text-lime-500 font-black">●</span>
                                        <span class="font-bold">{{ $slot->court->name }}</span>
                                        <span class="text-slate-400">•</span>
                                        <span>{{ \Carbon\Carbon::parse($slot->date)->format('M j, Y (D)') }}</span>
                                        <span class="text-slate-400">•</span>
                                        <span class="font-mono text-[11px] bg-white dark:bg-slate-900 px-2 py-0.5 rounded border border-slate-200 dark:border-slate-800">
                                            {{ \Carbon\Carbon::createFromTimeString($slot->start_time)->format('g:i A') }} - {{ \Carbon\Carbon::createFromTimeString($slot->end_time)->format('g:i A') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="text-[11px] text-slate-400">
                                Reserved on {{ $booking->created_at->format('M j, Y \a\t g:i A') }}
                            </div>
                        </div>

                        <!-- RIGHT: TOTAL & QUICK ACTIONS -->
                        <div class="flex flex-col sm:flex-row sm:items-center lg:flex-col lg:items-end justify-between gap-3 pt-3 lg:pt-0 border-t lg:border-t-0 border-slate-200 dark:border-slate-800">
                            <div class="text-left lg:text-right">
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Total Amount</span>
                                <span class="text-xl font-black text-emerald-600 dark:text-emerald-400">
                                    ₱{{ number_format((float)$booking->total_amount, 2) }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <!-- VIEW RECEIPT / QR CODE ACTION -->
                                <a
                                    href="{{ route('booking.receipt', $booking->reference_code) }}"
                                    target="_blank"
                                    class="px-3 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-900 dark:text-white text-xs font-bold transition flex items-center gap-1.5"
                                    title="View Receipt and QR Code"
                                >
                                    <svg class="w-4 h-4 text-lime-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                                    <span>Receipt / QR</span>
                                </a>

                                <!-- CANCEL BOOKING (IF WITHIN WINDOW) -->
                                @if (in_array($booking->status, ['pending', 'confirmed']))
                                    @if ($booking->canBeCancelled())
                                        <button
                                            type="button"
                                            wire:click="openCancelModal({{ $booking->id }})"
                                            class="px-3 py-2 rounded-xl text-xs font-bold text-red-600 hover:bg-red-500/10 transition border border-red-500/20 cursor-pointer"
                                        >
                                            Cancel Booking
                                        </button>
                                    @else
                                        <span
                                            class="px-2.5 py-1.5 rounded-xl text-[10px] font-semibold text-slate-400 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800"
                                            title="Cancellation window closed (must cancel 24h prior to game)"
                                        >
                                            Cannot Cancel (&lt;24h)
                                        </span>
                                    @endif
                                @endif

                                <!-- RE-BOOK ACTION FOR PAST/CANCELLED -->
                                @if (in_array($booking->status, ['completed', 'cancelled']) || $activeTab === 'history')
                                    <button
                                        type="button"
                                        wire:click="rebook({{ $booking->id }})"
                                        class="px-3 py-2 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 text-xs font-black uppercase tracking-wider transition cursor-pointer flex items-center gap-1"
                                    >
                                        <span>Re-book</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="pt-4">
                    {{ $bookings->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- CANCELLATION CONFIRMATION MODAL -->
    @if ($showCancelModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2 text-red-500">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">
                            Cancel Court Reservation
                        </h3>
                    </div>
                    <button wire:click="closeCancelModal" class="text-slate-400 hover:text-slate-600 dark:hover:text-white p-1">
                        ✕
                    </button>
                </div>

                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Are you sure you want to cancel this booking? The court slots will immediately become available for other players to reserve.
                </p>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                        Reason for Cancellation <span class="text-slate-400 normal-case">(optional)</span>
                    </label>
                    <textarea
                        wire:model="cancellationReason"
                        rows="2"
                        placeholder="e.g. Schedule conflict, weather, etc."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-red-500"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        wire:click="closeCancelModal"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                    >
                        Keep Reservation
                    </button>
                    <button
                        type="button"
                        wire:click="cancelBooking"
                        class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-black uppercase tracking-wider transition shadow-sm"
                    >
                        Confirm Cancellation
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
