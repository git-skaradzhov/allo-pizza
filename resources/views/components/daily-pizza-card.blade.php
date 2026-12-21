@props(['dailyPizza'])

@php
    $imageUrl = $dailyPizza->imageUrl();
    $customImage = $dailyPizza->hasCustomImage();
@endphp

<button type="button"
        data-daily-pizza-open
        draggable="false"
        style="width: 200px; max-width: 200px; height: 260px;"
        class="group relative flex shrink-0 snap-start flex-col overflow-hidden rounded-[1.35rem] bg-stone-950 p-4 text-left shadow-soft ring-2 ring-brand-500 transition hover:-translate-y-0.5 hover:shadow-card sm:rounded-[1.65rem]"
        aria-haspopup="dialog"
        aria-controls="daily-pizza-dialog">
    @if ($imageUrl)
        <img src="{{ $imageUrl }}" alt="Пица на деня — {{ $dailyPizza->product->name }}" draggable="false"
             @class([
                 'absolute inset-x-0 top-0 z-0 w-full object-cover',
                 'h-[62%]' => $customImage,
                 'h-full transition duration-300 group-hover:scale-105' => ! $customImage,
             ])>
    @endif
    <span class="absolute inset-0 z-10"
          style="background: linear-gradient(to top, rgba(12, 10, 9, 0.96) 0%, rgba(12, 10, 9, 0.7) 38%, rgba(0, 0, 0, 0) 70%)"></span>

    @unless ($customImage)
        <span class="absolute right-3 top-3 z-20 flex h-16 w-16 rotate-[-8deg] items-center justify-center rounded-full bg-brand-500 text-xl font-black text-white shadow-card">
            {{ $dailyPizza->discountLabel() }}
        </span>
    @endunless

    <span class="relative z-20 mt-auto block w-full">
        <span class="block text-xl font-black leading-[1.05] tracking-tight text-white">Пица на деня</span>
        <span class="mt-2 block text-[13px] font-semibold leading-snug text-white/90">
            {{ $dailyPizza->shortDateLabel() }}<br>
            <span class="text-gold-300">{{ $dailyPizza->product->name }} {{ $dailyPizza->discountLabel() }}</span>
        </span>
    </span>
</button>

@push('scripts')
    <dialog id="daily-pizza-dialog"
            aria-labelledby="daily-pizza-dialog-title"
            class="w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-[1.5rem] p-0 shadow-card backdrop:bg-stone-950/60">
        @if ($imageUrl)
            <img src="{{ $imageUrl }}" alt="Пица на деня — {{ $dailyPizza->product->name }}"
                 class="max-h-72 w-full bg-stone-950 object-contain">
        @endif
        <div class="space-y-3 p-5 sm:p-6">
            <p class="text-sm font-bold text-brand-600">Пица на деня</p>
            <h2 id="daily-pizza-dialog-title" class="text-xl font-black leading-tight text-stone-950">
                {{ $dailyPizza->headline() }}
            </h2>
            <p class="text-sm leading-relaxed text-stone-700">{{ $dailyPizza->terms() }}</p>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <x-phone-reveal variant="footer" />
                <button type="button" data-daily-pizza-close
                        class="rounded-full bg-stone-900 px-5 py-2 text-sm font-bold text-white transition hover:bg-stone-700">
                    Затвори
                </button>
            </div>
        </div>
    </dialog>
    <script>
        (function () {
            const dialog = document.getElementById('daily-pizza-dialog');
            if (!dialog || typeof dialog.showModal !== 'function') return;

            document.querySelectorAll('[data-daily-pizza-open]').forEach((button) => {
                button.addEventListener('click', () => dialog.showModal());
            });
            dialog.querySelector('[data-daily-pizza-close]')?.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
        })();
    </script>
@endpush
