<x-filament-widgets::widget>
    <x-filament::section heading="Keberangkatan terdekat & okupansi seat">
        @php($departures = $this->departures())

        @if ($departures->isEmpty())
            <p class="text-sm text-gray-500">Belum ada keberangkatan aktif.</p>
        @else
            <div class="elwafa-departures">
                @foreach ($departures as $departure)
                    <a href="{{ $departure['url'] }}" class="elwafa-departure">
                        <div class="elwafa-departure-head">
                            <div>
                                <div class="elwafa-departure-name">{{ $departure['name'] }}</div>
                                <div class="elwafa-departure-detail">{{ $departure['detail'] }}</div>
                            </div>
                            <div class="elwafa-departure-count">{{ $departure['sold'] }} / {{ $departure['total'] }}</div>
                        </div>
                        <div class="elwafa-progress" role="progressbar" aria-valuenow="{{ $departure['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Okupansi {{ $departure['name'] }}">
                            <div class="elwafa-progress-bar @if ($departure['percent'] >= 90) is-full @endif" style="width: {{ $departure['percent'] }}%"></div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
