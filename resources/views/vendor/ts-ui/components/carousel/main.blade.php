@php
    $customization = $classes();
    $slideCount = count($images);
@endphp

<div x-data="tallstackui_carousel(@js($images), @js($cover), @js($autoplay), @js($interval), @js($withoutLoop), @js($shuffle), @js($clickable), @js($navigable))"
     {{ $attributes->only(['x-on:next', 'x-on:previous', 'x-on:expand', 'x-on:collapse']) }}
     x-ref="carousel">

    @if ($header)
        {{ $header }}
    @endif

    <div class="{{ $customization['wrapper.first'] }}">
        @if ($slideCount > 1)
            {{-- Navigation Left Arrow --}}
            <button type="button"
                    class="cursor-pointer absolute left-3 sm:left-5 top-1/2 z-20 flex rounded-full -translate-y-1/2 items-center justify-center p-2 sm:p-2.5 text-white bg-slate-950/60 hover:bg-lime-500 hover:text-slate-950 backdrop-blur-md border border-emerald-500/30 shadow-lg transition duration-200 focus:outline-none focus:ring-2 focus:ring-lime-400 group"
                    dusk="tallstackui_carousel_previous"
                    aria-label="Previous slide"
                    x-on:click="previous()">
                <x-dynamic-component :component="TallStackUi::prefix('icon')"
                                     :icon="TallStackUi::icon('chevron-left')"
                                     internal
                                     class="w-5 h-5 sm:w-6 sm:h-6 transition-transform group-hover:-translate-x-0.5" />
            </button>

            {{-- Navigation Right Arrow --}}
            <button type="button"
                    class="cursor-pointer absolute right-3 sm:right-5 top-1/2 z-20 flex rounded-full -translate-y-1/2 items-center justify-center p-2 sm:p-2.5 text-white bg-slate-950/60 hover:bg-lime-500 hover:text-slate-950 backdrop-blur-md border border-emerald-500/30 shadow-lg transition duration-200 focus:outline-none focus:ring-2 focus:ring-lime-400 group"
                    dusk="tallstackui_carousel_next"
                    aria-label="Next slide"
                    x-on:click="next()">
                <x-dynamic-component :component="TallStackUi::prefix('icon')"
                                     :icon="TallStackUi::icon('chevron-right')"
                                     internal
                                     class="w-5 h-5 sm:w-6 sm:h-6 transition-transform group-hover:translate-x-0.5" />
            </button>
        @endif

        <div @class([
            $customization['wrapper.second'],
            $customization['wrapper.fallback-height'] => is_null($wrapper),
            $wrapper => ! is_null($wrapper),
        ])>
            @foreach ($images as $index => $image)
                <div x-show="current === {{ $index + 1 }}"
                     @if ($index > 0) x-cloak style="display: none;" @endif
                     class="{{ $customization['images.wrapper.first'] }}"
                     @if (!$ts_ui__flash) x-transition:enter="transition ease-out duration-700"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-500"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0" @endif>
                    @if ($clickable)
                        <button type="button"
                                class="{{ $customization['clickable.trigger'] }}"
                                x-on:click="expand(@js($image), {{ $index + 1 }})"
                                dusk="tallstackui_carousel_expand">
                            @if (!empty($image['title']) || !empty($image['description']))
                                <div @class([
                                    'absolute inset-0 z-10 flex flex-col justify-end p-5 sm:p-8 lg:p-12 bg-gradient-to-t from-black/85 via-black/40 to-transparent text-left',
                                    ($customization['images.rounded.'.($round === true ? 'default' : $round)] ?? '') => (bool) $round
                                ])>
                                    @if (!empty($image['title']))
                                        <h2 class="text-base sm:text-2xl lg:text-3xl font-black text-white uppercase tracking-tight drop-shadow-md">
                                            {{ $image['title'] }}
                                        </h2>
                                    @endif
                                    @if (!empty($image['description']))
                                        <p class="mt-1 sm:mt-1.5 text-[11px] sm:text-xs lg:text-sm text-slate-200 font-medium max-w-2xl leading-relaxed drop-shadow-sm">
                                            {{ $image['description'] }}
                                        </p>
                                    @endif
                                </div>
                            @endif
                            <img @class([$customization['images.base'], ($customization['images.rounded.'.($round === true ? 'default' : $round)] ?? '') => (bool) $round])
                                 src="{{ $image['src'] }}"
                                 alt="{{ $image['alt'] ?? 'Carousel Slide' }}"
                                 @if ($autoplay && $stopOnHover)
                                     x-on:mouseover="paused = true, reset()"
                                     x-on:mouseleave="paused = false, reset()"
                                 @endif />
                        </button>
                    @else
                        <a href="{{ $image['url'] ?? '#' }}"
                           @if(!empty($image['target'])) target="{{ $image['target'] }}" @endif
                           class="block h-full w-full">
                            @if (!empty($image['title']) || !empty($image['description']))
                                <div @class([
                                    'absolute inset-0 z-10 flex flex-col justify-end p-5 sm:p-8 lg:p-12 bg-gradient-to-t from-black/85 via-black/40 to-transparent text-left',
                                    ($customization['images.rounded.'.($round === true ? 'default' : $round)] ?? '') => (bool) $round
                                ])>
                                    @if (!empty($image['title']))
                                        <h2 class="text-base sm:text-2xl lg:text-3xl font-black text-white uppercase tracking-tight drop-shadow-md">
                                            {{ $image['title'] }}
                                        </h2>
                                    @endif
                                    @if (!empty($image['description']))
                                        <p class="mt-1 sm:mt-1.5 text-[11px] sm:text-xs lg:text-sm text-slate-200 font-medium max-w-2xl leading-relaxed drop-shadow-sm">
                                            {{ $image['description'] }}
                                        </p>
                                    @endif
                                </div>
                            @endif
                            <img @class([$customization['images.base'], ($customization['images.rounded.'.($round === true ? 'default' : $round)] ?? '') => (bool) $round])
                                 src="{{ $image['src'] }}"
                                 alt="{{ $image['alt'] ?? 'Carousel Slide' }}"
                                 @if ($autoplay && $stopOnHover)
                                     x-on:mouseover="paused = true, reset()"
                                     x-on:mouseleave="paused = false, reset()"
                                 @endif />
                        </a>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Pagination Dots / Indicators --}}
        @if (!$withoutIndicators && $slideCount > 1)
            <div class="absolute rounded-full bottom-3 sm:bottom-4 left-1/2 z-20 flex -translate-x-1/2 items-center gap-1.5 sm:gap-2 bg-slate-950/70 backdrop-blur-md px-3 py-1.5 border border-emerald-500/30 shadow-lg">
                @foreach ($images as $index => $image)
                    <button type="button"
                            class="cursor-pointer transition-all duration-300"
                            x-on:click="seek({{ $index + 1 }})"
                            x-bind:class="[
                                current === {{ $index + 1 }}
                                    ? 'w-6 h-2 rounded-full bg-lime-500 shadow-xs shadow-lime-500/50'
                                    : 'w-2 h-2 rounded-full bg-white/40 hover:bg-white/70'
                            ]"
                            aria-label="Go to slide {{ $index + 1 }}"></button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($footer)
        {{ $footer }}
    @endif

    @if ($clickable)
        <template x-teleport="body">
            <div x-cloak
                 x-show="expanded !== null"
                 @if (!$ts_ui__flash)
                     x-transition.opacity.duration.200ms
                 @endif
                 x-on:keydown.escape.window="close()"
                 @if ($navigable)
                     x-on:keydown.left.window="expandPrevious()"
                     x-on:keydown.right.window="expandNext()"
                 @endif
                 x-on:click.self="close()"
                 role="dialog"
                 aria-modal="true"
                 class="{{ $customization['clickable.overlay'] }}">
                <button type="button"
                        x-on:click="close()"
                        class="{{ $customization['clickable.close.button'] }}"
                        dusk="tallstackui_carousel_close">
                    <x-dynamic-component :component="TallStackUi::prefix('icon')"
                                         :icon="TallStackUi::icon('x-mark')"
                                         internal
                                         class="{{ $customization['clickable.close.icon'] }}" />
                </button>
                @if ($navigable)
                    <button type="button"
                            x-on:click.stop="expandPrevious()"
                            x-bind:disabled="!expandedHasPrevious"
                            class="{{ $customization['clickable.navigable.button.left.base'] }}"
                            dusk="tallstackui_carousel_expanded_previous">
                        <x-dynamic-component :component="TallStackUi::prefix('icon')"
                                             :icon="TallStackUi::icon('chevron-left')"
                                             internal
                                             class="{{ $customization['clickable.navigable.button.left.icon.size'] }}" />
                    </button>
                    <button type="button"
                            x-on:click.stop="expandNext()"
                            x-bind:disabled="!expandedHasNext"
                            class="{{ $customization['clickable.navigable.button.right.base'] }}"
                            dusk="tallstackui_carousel_expanded_next">
                        <x-dynamic-component :component="TallStackUi::prefix('icon')"
                                             :icon="TallStackUi::icon('chevron-right')"
                                             internal
                                             class="{{ $customization['clickable.navigable.button.right.icon.size'] }}" />
                    </button>
                @endif
                @if ($caption === 'overlay')
                    <figure x-on:click.self="close()"
                            class="{{ $customization['clickable.caption.overlay.figure'] }}">
                        <img class="{{ $customization['clickable.caption.overlay.image'] }}"
                             x-bind:src="expanded?.src"
                             x-bind:alt="expanded?.alt" />
                        <template x-if="expanded?.title || expanded?.description">
                            <figcaption class="{{ $customization['clickable.caption.overlay.wrapper'] }}">
                                <template x-if="expanded?.title">
                                    <h3 class="{{ $customization['clickable.caption.overlay.title'] }}"
                                        x-text="expanded?.title"></h3>
                                </template>
                                <template x-if="expanded?.description">
                                    <p class="{{ $customization['clickable.caption.overlay.description'] }}"
                                       x-text="expanded?.description"></p>
                                </template>
                            </figcaption>
                        </template>
                    </figure>
                @elseif ($caption === 'footer')
                    <figure x-on:click.self="close()"
                            class="{{ $customization['clickable.caption.footer.figure'] }}">
                        <img class="{{ $customization['clickable.caption.footer.image'] }}"
                             x-bind:src="expanded?.src"
                             x-bind:alt="expanded?.alt" />
                        <template x-if="expanded?.title || expanded?.description">
                            <figcaption class="{{ $customization['clickable.caption.footer.wrapper'] }}">
                                <template x-if="expanded?.title">
                                    <h3 class="{{ $customization['clickable.caption.footer.title'] }}"
                                        x-text="expanded?.title"></h3>
                                </template>
                                <template x-if="expanded?.description">
                                    <p class="{{ $customization['clickable.caption.footer.description'] }}"
                                       x-text="expanded?.description"></p>
                                </template>
                            </figcaption>
                        </template>
                    </figure>
                @else
                    <img class="{{ $customization['clickable.image'] }}"
                         x-bind:src="expanded?.src"
                         x-bind:alt="expanded?.alt" />
                @endif
            </div>
        </template>
    @endif
</div>

<script>
    if (typeof window.tallstackui_carousel === 'undefined') {
        window.tallstackui_carousel = function(images, cover = 1, autoplay = false, interval = 5000, withoutLoop = false, shuffle = false, clickable = false, navigable = false) {
            return {
                images: images || [],
                cover: cover || 1,
                current: cover || 1,
                time: interval || 5000,
                intervalTimer: null,
                paused: false,
                expanded: null,
                expandedIndex: null,
                init() {
                    if (shuffle) this.shuffle();
                    if (autoplay) this.play();
                },
                play() {
                    if (this.intervalTimer) clearInterval(this.intervalTimer);
                    this.intervalTimer = setInterval(() => {
                        if (!this.paused) {
                            this.next();
                        }
                    }, this.time);
                },
                reset() {
                    if (!autoplay) return;
                    clearInterval(this.intervalTimer);
                    this.play();
                },
                next() {
                    if (!this.images || this.images.length <= 1) return;
                    if (withoutLoop && this.current === this.images.length) return;
                    this.current = this.current < this.images.length ? this.current + 1 : 1;
                    this.$refs.carousel?.dispatchEvent(new CustomEvent('next', { detail: { current: this.current } }));
                },
                previous() {
                    if (!this.images || this.images.length <= 1) return;
                    if (withoutLoop && this.current === 1) return;
                    this.current = this.current > 1 ? this.current - 1 : this.images.length;
                    this.$refs.carousel?.dispatchEvent(new CustomEvent('previous', { detail: { current: this.current } }));
                },
                seek(index) {
                    this.current = index;
                    this.reset();
                },
                shuffle() {
                    for (let i = this.images.length - 1; i > 0; i--) {
                        const j = Math.floor(Math.random() * (i + 1));
                        [this.images[i], this.images[j]] = [this.images[j], this.images[i]];
                    }
                },
                expand(image, index) {
                    this.expanded = image;
                    this.expandedIndex = index;
                },
                close() {
                    this.expanded = null;
                    this.expandedIndex = null;
                },
                expandNext() {
                    if (this.expandedIndex === null) return;
                    const next = this.expandedIndex < this.images.length ? this.expandedIndex + 1 : 1;
                    this.expandedIndex = next;
                    this.expanded = this.images[next - 1];
                },
                expandPrevious() {
                    if (this.expandedIndex === null) return;
                    const prev = this.expandedIndex > 1 ? this.expandedIndex - 1 : this.images.length;
                    this.expandedIndex = prev;
                    this.expanded = this.images[prev - 1];
                },
                get expandedHasPrevious() {
                    return this.expandedIndex !== null && this.expandedIndex > 1;
                },
                get expandedHasNext() {
                    return this.expandedIndex !== null && this.expandedIndex < this.images.length;
                }
            };
        };
    }

    if (window.Alpine) {
        Alpine.data('tallstackui_carousel', window.tallstackui_carousel);
    } else {
        document.addEventListener('alpine:init', () => {
            Alpine.data('tallstackui_carousel', window.tallstackui_carousel);
        });
    }
</script>
