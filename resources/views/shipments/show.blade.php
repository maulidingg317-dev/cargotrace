@extends('layouts.app')

@section('title', $shipment->shipment_number)
@section('subtitle', 'Shipment detail, timeline and exceptions')

@php
    $isStaff = auth()->user()->isStaff();
    $allStatuses = \App\Enums\ShipmentStatus::cases();
    $currentIndex = array_search($shipment->current_status, $allStatuses, true);

    $mapData = [
        'origin' => [
            'name' => $shipment->originLocation?->name,
            'city' => $shipment->originLocation?->city,
            'country' => $shipment->originLocation?->country,
            'lat' => (float) $shipment->originLocation?->latitude,
            'lng' => (float) $shipment->originLocation?->longitude,
        ],
        'destination' => [
            'name' => $shipment->destinationLocation?->name,
            'city' => $shipment->destinationLocation?->city,
            'country' => $shipment->destinationLocation?->country,
            'lat' => (float) $shipment->destinationLocation?->latitude,
            'lng' => (float) $shipment->destinationLocation?->longitude,
        ],
        'events' => $shipment->trackingEvents->map(function ($event) {
            $lat = $event->latitude !== null ? (float) $event->latitude : ($event->location?->latitude !== null ? (float) $event->location->latitude : null);
            $lng = $event->longitude !== null ? (float) $event->longitude : ($event->location?->longitude !== null ? (float) $event->location->longitude : null);

            return [
                'status' => $event->status->label(),
                'description' => $event->description,
                'occurred_at' => $event->occurred_at?->format('d M Y H:i'),
                'location' => $event->location?->name,
                'lat' => $lat,
                'lng' => $lng,
                'is_exception' => $event->is_exception,
            ];
        })->values(),
    ];

    $threshold = config('cargotrace.delay.threshold_hours');
    $lowMax = config('cargotrace.delay.low_max_hours');
    $mediumMax = config('cargotrace.delay.medium_max_hours');
@endphp

@section('content')

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <div>
        <a href="{{ route('shipments.index') }}" class="no-print text-xs font-semibold text-slate-500 hover:text-brand-700">&larr; Back to shipments</a>
        <div class="mt-2 flex flex-wrap items-center gap-2.5">
            <h1 class="text-xl font-semibold text-slate-900">{{ $shipment->shipment_number }}</h1>
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $shipment->current_status->badgeClasses() }}">
                {{ $shipment->current_status->label() }}
            </span>
            @if($shipment->delay_severity)
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $shipment->delay_severity->badgeClasses() }}">
                    Delayed {{ $shipment->delay_severity->label() }} · {{ rtrim(rtrim(number_format((float) $shipment->delay_hours, 1), '0'), '.') }}h
                </span>
            @endif
        </div>
        <p class="mt-1 text-sm text-slate-500">
            {{ $shipment->originLocation?->city }} ({{ $shipment->originLocation?->code }})
            <span class="mx-1 text-slate-300">→</span>
            {{ $shipment->destinationLocation?->city }} ({{ $shipment->destinationLocation?->code }})
            · {{ $shipment->carrier?->name }}
        </p>
    </div>
    @if($isStaff)
        <div class="no-print flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Print</button>
            <a href="{{ route('shipments.edit', $shipment) }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Edit</a>
            @if(auth()->user()->isAdmin())
                <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" data-confirm="Delete shipment {{ $shipment->shipment_number }}? This action soft-deletes the record.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-red-200 px-3.5 py-2 text-sm font-medium text-red-600 hover:bg-red-50">Delete</button>
                </form>
            @endif
        </div>
    @endif
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-800">Lifecycle progress</h2>
                <span class="text-[11px] text-slate-400">Server-validated transitions only</span>
            </div>
            <ol class="mt-4 grid grid-cols-5 gap-2">
                @foreach($allStatuses as $index => $status)
                    @php
                        $reached = $currentIndex !== false && $index <= $currentIndex;
                        $isCurrent = $status === $shipment->current_status;
                    @endphp
                    <li class="text-center">
                        <div class="mx-auto flex h-7 w-7 items-center justify-center rounded-full text-[11px] font-semibold
                            {{ $isCurrent ? 'bg-brand-700 text-white ring-4 ring-brand-100' : ($reached ? 'bg-brand-100 text-brand-800' : 'bg-slate-100 text-slate-400') }}">
                            {{ $index + 1 }}
                        </div>
                        <p class="mt-1.5 text-[10px] font-medium {{ $reached ? 'text-slate-700' : 'text-slate-400' }}">{{ $status->label() }}</p>
                    </li>
                @endforeach
            </ol>

            @if($isStaff)
                <form method="POST" action="{{ route('shipments.transition', $shipment) }}" class="no-print mt-5 border-t border-slate-100 pt-4">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-[160px_1fr_auto] sm:items-end">
                        <div>
                            <label for="status" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Next status</label>
                            <select id="status" name="status" @disabled(empty($nextStatuses))
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                                @forelse($nextStatuses as $status)
                                    <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                @empty
                                    <option value="">Terminal state</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label for="transition_note" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Note (optional)</label>
                            <input id="transition_note" name="description" value="{{ old('description') }}" placeholder="Reason or checkpoint detail"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                        </div>
                        <button type="submit" @disabled(empty($nextStatuses))
                                class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:cursor-not-allowed disabled:bg-slate-300">
                            Update status
                        </button>
                    </div>
                    @error('status') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    @if($shipment->current_status->isTerminal())
                        <p class="mt-2 text-[11px] text-emerald-700">Delivered is a terminal state. No further transitions are allowed.</p>
                    @endif
                </form>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-800">Tracking timeline</h2>
                <span class="text-[11px] text-slate-400">{{ $shipment->trackingEvents->count() }} event(s) · immutable history</span>
            </div>

            <div class="mt-4 timeline">
                @forelse($shipment->trackingEvents as $event)
                    <article class="timeline-item">
                        <span class="timeline-dot {{ $event->is_exception ? 'is-exception' : '' }}"></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset {{ $event->status->badgeClasses() }}">{{ $event->status->label() }}</span>
                            @if($event->is_exception)
                                <span class="inline-flex rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-semibold text-red-700 ring-1 ring-inset ring-red-600/20">Exception</span>
                            @endif
                            <time class="text-[11px] font-medium text-slate-500">{{ $event->occurred_at?->format('d M Y H:i') }}</time>
                        </div>
                        <p class="mt-1 text-sm text-slate-700">{{ $event->description ?: '—' }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">
                            {{ $event->location?->name ?? 'Location not specified' }}
                            @if($event->createdBy) · by {{ $event->createdBy->name }} @endif
                        </p>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">No tracking events yet.</p>
                @endforelse
            </div>

            @if($isStaff)
                <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="no-print mt-5 space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="event_description" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Description</label>
                            <input id="event_description" name="description" value="{{ old('description') }}" placeholder="e.g. Container loaded on vessel"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                        </div>
                        <div>
                            <label for="event_location" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Location</label>
                            <select id="event_location" name="location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                                <option value="">— No location —</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="occurred_at" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Occurred at</label>
                            <input id="occurred_at" name="occurred_at" type="datetime-local" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                            @error('occurred_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="is_exception" value="1" @checked(old('is_exception')) class="h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                            Mark as exception event
                        </label>
                        <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Add event</button>
                    </div>
                    @error('description') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </form>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-800">Exceptions</h2>
                <span class="text-[11px] text-slate-400">{{ $shipment->exceptions->count() }} recorded</span>
            </div>

            <div class="mt-4 space-y-3">
                @forelse($shipment->exceptions as $exception)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-slate-800">{{ $exception->type->label() }}</span>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset {{ $exception->severity->badgeClasses() }}">{{ $exception->severity->label() }}</span>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset {{ $exception->status->badgeClasses() }}">{{ $exception->status->label() }}</span>
                        </div>
                        @if($exception->description)
                            <p class="mt-1.5 text-sm text-slate-600">{{ $exception->description }}</p>
                        @endif
                        <p class="mt-1 text-[11px] text-slate-400">
                            Detected {{ $exception->detected_at?->format('d M Y H:i') }}
                            @if($exception->resolved_at)
                                · Resolved {{ $exception->resolved_at->format('d M Y H:i') }} ({{ $exception->resolutionHours() }}h)
                            @endif
                            @if($exception->createdBy) · by {{ $exception->createdBy->name }} @endif
                        </p>

                        @if($isStaff && $exception->status->value !== 'RESOLVED')
                            @php($allowedTransitions = config('cargotrace.exception_transitions')[$exception->status->value] ?? [])
                            <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="no-print mt-3 grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-[140px_120px_1fr_auto]">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                                    <option value="{{ $exception->status->value }}">Keep {{ strtolower($exception->status->label()) }}</option>
                                    @foreach($allowedTransitions as $status)
                                        <option value="{{ $status }}">Set {{ \App\Enums\ExceptionStatus::from($status)->label() }}</option>
                                    @endforeach
                                </select>
                                <select name="severity" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                                    @foreach(\App\Enums\ExceptionSeverity::cases() as $severity)
                                        <option value="{{ $severity->value }}" @selected($exception->severity === $severity)>{{ $severity->label() }}</option>
                                    @endforeach
                                </select>
                                <input name="description" value="{{ $exception->description }}" placeholder="Update description"
                                       class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                                <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Save</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No exceptions recorded for this shipment.</p>
                @endforelse
            </div>

            @if($isStaff)
                <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="no-print mt-5 space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <p class="text-xs font-semibold text-slate-700">Report a new exception</p>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                            @foreach(\App\Enums\ExceptionType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        <select name="severity" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                            @foreach(\App\Enums\ExceptionSeverity::cases() as $severity)
                                <option value="{{ $severity->value }}" @selected(old('severity') === $severity->value)>{{ $severity->label() }}</option>
                            @endforeach
                        </select>
                        <input name="detected_at" type="datetime-local" value="{{ old('detected_at', now()->format('Y-m-d\TH:i')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    </div>
                    <textarea name="description" rows="2" placeholder="What happened?" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">{{ old('description') }}</textarea>
                    @error('type') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('severity') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('detected_at') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Report exception</button>
                    </div>
                </form>
            @endif
        </section>
    </div>

    <div class="space-y-6">
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-800">Route map</h2>
                <span class="text-[11px] text-slate-400">Leaflet · OpenStreetMap</span>
            </div>
            <div id="shipment-map" class="map-canvas"></div>
            <p class="px-5 py-3 text-[11px] text-slate-400">
                Origin, destination and tracking points. Map data © OpenStreetMap contributors.
            </p>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-800">Shipment details</h2>
            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Customer</dt><dd class="text-right font-medium text-slate-800">{{ $shipment->customer?->name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Carrier</dt><dd class="text-right font-medium text-slate-800">{{ $shipment->carrier?->name }} ({{ $shipment->carrier?->code }})</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Cargo</dt><dd class="text-right font-medium text-slate-800">{{ $shipment->cargo_type }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Weight / volume</dt><dd class="text-right font-medium text-slate-800">{{ number_format((float) $shipment->weight_kg, 2) }} kg @if($shipment->volume_m3) / {{ number_format((float) $shipment->volume_m3, 3) }} m³ @endif</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Expected departure</dt><dd class="text-right font-medium text-slate-800">{{ $shipment->expected_departure?->format('d M Y H:i') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Expected arrival</dt><dd class="text-right font-medium text-slate-800">{{ $shipment->expected_arrival?->format('d M Y H:i') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Estimated arrival</dt><dd class="text-right font-medium text-slate-800">{{ $shipment->estimated_arrival?->format('d M Y H:i') ?? '—' }}</dd></div>
                @if($shipment->actual_departure)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Actual departure</dt><dd class="text-right font-medium text-slate-800">{{ $shipment->actual_departure->format('d M Y H:i') }}</dd></div>
                @endif
                @if($shipment->actual_arrival)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Actual arrival</dt><dd class="text-right font-medium text-slate-800">{{ $shipment->actual_arrival->format('d M Y H:i') }}</dd></div>
                @endif
            </dl>

            <div class="mt-4 rounded-lg bg-slate-50 p-3 text-[11px] leading-relaxed text-slate-600">
                <p class="font-semibold text-slate-700">Delay rule (Group C)</p>
                <p class="mt-1">Delayed when the effective arrival is later than the expected arrival. Severity: 0–{{ $lowMax }}h LOW, &gt;{{ $lowMax }}–{{ $mediumMax }}h MEDIUM, &gt;{{ $mediumMax }}h HIGH. Group delay threshold: {{ $threshold }}h.</p>
                @if($shipment->delay_severity)
                    <p class="mt-1.5">Current delay: <span class="font-semibold">{{ $shipment->delay_hours }}h</span> · severity <span class="font-semibold">{{ $shipment->delay_severity->label() }}</span>.</p>
                @else
                    <p class="mt-1.5">No delay detected.</p>
                @endif
            </div>

            @if($shipment->notes)
                <div class="mt-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Notes</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $shipment->notes }}</p>
                </div>
            @endif
        </section>

        <section id="weather-widget"
                 data-url="{{ route('integrations.weather') }}"
                 data-latitude="{{ $shipment->destinationLocation?->latitude }}"
                 data-longitude="{{ $shipment->destinationLocation?->longitude }}"
                 class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-800">Destination weather</h2>
                <span class="text-[11px] text-slate-400">{{ $shipment->destinationLocation?->city }}</span>
            </div>
            <div data-weather-body class="mt-3">
                <p class="text-sm text-slate-400">Loading weather…</p>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-800">Cargo items</h2>
            @if($shipment->items->isEmpty())
                <p class="mt-3 text-sm text-slate-500">No item breakdown recorded.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach($shipment->items as $item)
                        <li class="flex items-center justify-between py-2">
                            <span class="text-slate-700">{{ $item->description }}</span>
                            <span class="text-xs text-slate-500">×{{ $item->quantity }} @if($item->weight_kg) · {{ number_format((float) $item->weight_kg, 2) }} kg @endif</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    (function () {
        const data = @json($mapData);
        const map = L.map('shipment-map', { scrollWheelZoom: false });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);

        const escapeHtml = (value) => String(value ?? '')
            .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;').replaceAll("'", '&#039;');

        const points = [];
        const bounds = [];

        const origin = L.marker([data.origin.lat, data.origin.lng], { title: 'Origin' })
            .addTo(map)
            .bindPopup(`<strong>Origin</strong><br>${escapeHtml(data.origin.name)}<br>${escapeHtml(data.origin.city)}, ${escapeHtml(data.origin.country)}`);
        points.push([data.origin.lat, data.origin.lng]);
        bounds.push([data.origin.lat, data.origin.lng]);

        data.events.forEach((event) => {
            if (event.lat === null || event.lng === null) return;
            const color = event.is_exception ? '#dc2626' : '#0d9488';
            const marker = L.circleMarker([event.lat, event.lng], {
                radius: 6,
                color: color,
                weight: 2,
                fillColor: color,
                fillOpacity: 0.35,
            }).addTo(map).bindPopup(
                `<strong>${escapeHtml(event.status)}</strong><br>${escapeHtml(event.description || '')}<br>` +
                `<span>${escapeHtml(event.location || '')}</span><br><em>${escapeHtml(event.occurred_at || '')}</em>`
            );
            points.push([event.lat, event.lng]);
            bounds.push([event.lat, event.lng]);
        });

        const destination = L.marker([data.destination.lat, data.destination.lng], { title: 'Destination' })
            .addTo(map)
            .bindPopup(`<strong>Destination</strong><br>${escapeHtml(data.destination.name)}<br>${escapeHtml(data.destination.city)}, ${escapeHtml(data.destination.country)}`);
        points.push([data.destination.lat, data.destination.lng]);
        bounds.push([data.destination.lat, data.destination.lng]);

        if (points.length > 2) {
            L.polyline(points, { color: '#0f766e', weight: 2, opacity: 0.55, dashArray: '5 6' }).addTo(map);
        }

        map.fitBounds(bounds, { padding: [30, 30] });

        // Keep marker variables referenced for potential future interaction.
        void origin;
        void destination;
    })();
</script>
@endpush