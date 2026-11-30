@extends('layouts.app')

@section('title', 'Live map')
@section('subtitle', 'Active shipments plotted from their latest tracking position')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Live shipment map</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">
                Every active shipment is positioned by its latest geolocated tracking event. Markers are coloured by
                delay severity; delivered shipments and events without coordinates are not plotted.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-[11px] font-medium text-slate-600 ring-1 ring-slate-200">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                </span>
                <span data-live-state>Live · refreshing every 30 s</span>
            </span>
            <button type="button" data-map-refresh
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.356m0 4.992l-3.181-3.182a8.25 8.25 0 00-13.99 5.834M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.182 3.182a8.25 8.25 0 0013.99-5.834"/></svg>
                Refresh
            </button>
        </div>
    </div>

    <div class="relative overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div id="live-map" class="h-[70vh] min-h-[420px] w-full"></div>
        <div data-map-empty class="pointer-events-none absolute inset-0 hidden items-center justify-center bg-slate-50/85 p-6 text-center">
            <div>
                <p class="text-sm font-semibold text-slate-700">No active shipments are geolocated yet.</p>
                <p class="mt-1 text-xs text-slate-500">Add a tracking event with coordinates to see it pinned here.</p>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600 shadow-sm">
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full" style="background:#0d9488"></span>
                On schedule <b class="font-semibold text-slate-800" data-count="ON_TIME">{{ $snapshot['counts']['ON_TIME'] }}</b>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full" style="background:#eab308"></span>
                Low delay <b class="font-semibold text-slate-800" data-count="LOW">{{ $snapshot['counts']['LOW'] }}</b>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full" style="background:#f97316"></span>
                Medium delay <b class="font-semibold text-slate-800" data-count="MEDIUM">{{ $snapshot['counts']['MEDIUM'] }}</b>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full" style="background:#dc2626"></span>
                High delay <b class="font-semibold text-slate-800" data-count="HIGH">{{ $snapshot['counts']['HIGH'] }}</b>
            </span>
        </div>
        <p class="text-[11px] text-slate-400">
            <span data-total>{{ $snapshot['count'] }}</span> active shipment(s) ·
            updated <span data-last-updated>just now</span>
        </p>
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
        const dataUrl = @json(route('map.data'));
        const initial = @json($snapshot);
        const colors = { ON_TIME: '#0d9488', LOW: '#eab308', MEDIUM: '#f97316', HIGH: '#dc2626' };
        const labels = { ON_TIME: 'On schedule', LOW: 'Low delay', MEDIUM: 'Medium delay', HIGH: 'High delay' };

        const emptyState = document.querySelector('[data-map-empty]');
        const stateLabel = document.querySelector('[data-live-state]');
        const map = L.map('live-map', { scrollWheelZoom: true }).setView([10, 118], 4);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);

        const layer = L.layerGroup().addTo(map);
        let fittedKey = null;
        let lastPayload = null;

        const escapeHtml = (value) => String(value ?? '')
            .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;').replaceAll("'", '&#039;');

        const formatTime = (iso) => iso
            ? new Date(iso).toLocaleString('en-GB', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })
            : '—';

        const popupHtml = (marker) => {
            const severity = marker.severity || 'ON_TIME';
            const delay = marker.delay_hours === null || marker.delay_hours === undefined
                ? ''
                : ` · ${Number(marker.delay_hours).toFixed(1)} h`;
            const badge = `<span style="display:inline-block;padding:1px 8px;border-radius:999px;font-size:11px;font-weight:600;color:#fff;background:${colors[severity]}">${labels[severity]}${delay}</span>`;

            return `<div style="min-width:210px;font:12px/1.55 Inter,-apple-system,sans-serif;color:#0f172a">
                <a href="${escapeHtml(marker.url)}" style="font-weight:700;color:#0f766e;text-decoration:none">${escapeHtml(marker.number)}</a>
                <div style="color:#475569;margin-top:2px">${escapeHtml(marker.origin)} → ${escapeHtml(marker.destination)}</div>
                <div style="margin:6px 0">${badge}</div>
                <div style="color:#334155"><strong>${escapeHtml(marker.last_event.status)}</strong>${marker.last_event.location ? ' · ' + escapeHtml(marker.last_event.location) : ''}</div>
                <div style="color:#64748b">${escapeHtml(marker.last_event.description || 'No description')}</div>
                <div style="color:#94a3b8;margin-top:3px">${escapeHtml(formatTime(marker.last_event.occurred_at))} · ${escapeHtml(marker.carrier || 'Carrier unknown')}</div>
                ${marker.open_exceptions ? `<div style="margin-top:4px;color:#b91c1c;font-weight:600">${marker.open_exceptions} open exception(s)</div>` : ''}
            </div>`;
        };

        const render = (payload) => {
            const serialized = JSON.stringify(payload.markers);
            const state = model => {
                document.querySelectorAll('[data-count]').forEach((el) => {
                    el.textContent = model.counts[el.dataset.count] ?? 0;
                });
                document.querySelector('[data-total]').textContent = model.count;
                document.querySelector('[data-last-updated]').textContent = formatTime(model.generated_at);
                emptyState.classList.toggle('hidden', model.count > 0);
                emptyState.classList.toggle('flex', model.count === 0);
            };

            if (serialized === lastPayload) {
                state(payload);
                return;
            }

            lastPayload = serialized;
            layer.clearLayers();

            payload.markers.forEach((marker) => {
                const severity = marker.severity || 'ON_TIME';
                L.circleMarker([marker.lat, marker.lng], {
                    radius: 8,
                    color: '#ffffff',
                    weight: 1.5,
                    fillColor: colors[severity],
                    fillOpacity: 0.9,
                }).bindPopup(popupHtml(marker), { maxWidth: 320 }).addTo(layer);
            });

            const ids = payload.markers.map((marker) => marker.id).sort((a, b) => a - b).join(',');
            if (ids !== fittedKey && payload.markers.length) {
                fittedKey = ids;
                map.fitBounds(payload.markers.map((marker) => [marker.lat, marker.lng]), {
                    padding: [40, 40],
                    maxZoom: 6,
                });
            }

            state(payload);
        };

        const refresh = async (manual) => {
            if (!manual) stateLabel.textContent = 'Updating…';
            try {
                const response = await fetch(dataUrl, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                render(await response.json());
                stateLabel.textContent = 'Live · refreshing every 30 s';
            } catch (error) {
                stateLabel.textContent = 'Refresh failed — will retry';
            }
        };

        document.querySelector('[data-map-refresh]').addEventListener('click', () => refresh(true));
        setInterval(() => {
            if (document.visibilityState === 'visible') refresh(true);
        }, 30000);
        window.addEventListener('focus', () => refresh(true));

        render(initial);
        if (!initial.markers.length) map.setView([10, 118], 4);
    })();
</script>
@endpush
