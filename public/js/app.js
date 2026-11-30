/* CargoTrace shared front-end helpers (vanilla JS) */
(function () {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    async function postJson(url, payload) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });

        let data = null;
        try {
            data = await response.json();
        } catch (e) {
            data = null;
        }

        if (!response.ok) {
            const error = new Error((data && data.message) || 'Request failed.');
            error.status = response.status;
            error.data = data;
            throw error;
        }

        return data;
    }

    function initSidebar() {
        const toggle = document.getElementById('sidebar-toggle');
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (!toggle || !sidebar) return;

        const close = () => {
            sidebar.classList.add('-translate-x-full');
            backdrop?.classList.add('hidden');
        };

        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
            backdrop?.classList.toggle('hidden');
        });

        backdrop?.addEventListener('click', close);
    }

    function initConfirmForms() {
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            });
        });
    }

    function initWeatherWidget() {
        const widget = document.getElementById('weather-widget');
        if (!widget) return;

        const target = widget.querySelector('[data-weather-body]');
        const latitude = widget.dataset.latitude;
        const longitude = widget.dataset.longitude;
        const url = widget.dataset.url;

        if (!latitude || !longitude) {
            target.innerHTML = '<p class="text-sm text-slate-500">Coordinates are not available for this location.</p>';
            return;
        }

        postJson(url, { latitude: Number(latitude), longitude: Number(longitude) })
            .then((result) => {
                if (!result.ok) {
                    target.innerHTML = `<p class="text-sm text-amber-700">${escapeHtml(result.error || 'Weather data is unavailable.')}</p>`;
                    return;
                }
                const d = result.data;
                target.innerHTML = `
                    <div class="flex items-end gap-3">
                        <span class="text-3xl font-semibold text-slate-900">${d.temperature_c.toFixed(1)}&deg;C</span>
                        <span class="pb-1 text-sm text-slate-600">${escapeHtml(d.conditions)}</span>
                    </div>
                    <dl class="mt-3 grid grid-cols-2 gap-2 text-xs text-slate-600">
                        <div><dt class="text-slate-400">Wind</dt><dd class="font-medium">${d.wind_speed_kmh ?? '-'} km/h</dd></div>
                        <div><dt class="text-slate-400">Precipitation</dt><dd class="font-medium">${d.precipitation_mm ?? '-'} mm</dd></div>
                    </dl>
                    <p class="mt-3 text-[11px] text-slate-400">Source: ${escapeHtml(d.source)}. Operational context only — not used to predict delays.</p>`;
            })
            .catch((error) => {
                target.innerHTML = `<p class="text-sm text-amber-700">${escapeHtml(error.message || 'Weather service is currently unavailable.')}</p>`;
            });
    }

    function initGeocodeWidget() {
        const widget = document.getElementById('geocode-widget');
        if (!widget) return;

        const input = widget.querySelector('[data-geocode-query]');
        const button = widget.querySelector('[data-geocode-button]');
        const status = widget.querySelector('[data-geocode-status]');
        const lat = document.querySelector('[name="latitude"]');
        const lng = document.querySelector('[name="longitude"]');
        const name = document.querySelector('[name="name"]');

        button?.addEventListener('click', async (event) => {
            event.preventDefault();
            const query = input?.value.trim();
            if (!query) {
                status.textContent = 'Enter a place name first.';
                return;
            }

            status.textContent = 'Searching…';
            try {
                const result = await postJson(widget.dataset.url, { q: query });
                if (!result.ok) {
                    status.textContent = result.error || 'No match found.';
                    return;
                }
                lat.value = result.data.latitude;
                lng.value = result.data.longitude;
                if (name && !name.value) {
                    name.value = result.data.display_name.split(',')[0].trim();
                }
                status.textContent = `Matched: ${result.data.display_name}`;
            } catch (error) {
                status.textContent = error.message || 'Geocoding service is unavailable.';
            }
        });
    }

    function initItemsRepeater() {
        const wrapper = document.getElementById('items-repeater');
        if (!wrapper) return;

        const list = wrapper.querySelector('[data-items-list]');
        const template = wrapper.querySelector('template[data-item-template]');
        const addButton = wrapper.querySelector('[data-add-item]');

        addButton?.addEventListener('click', () => {
            if (!template) return;
            const html = template.innerHTML.replaceAll('__INDEX__', String(Date.now()));
            list.insertAdjacentHTML('beforeend', html);
        });

        list?.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-remove-item]');
            if (!remove) return;
            event.preventDefault();
            const row = remove.closest('[data-item-row]');
            const rows = list.querySelectorAll('[data-item-row]');
            if (rows.length === 1) {
                row.querySelectorAll('input').forEach((i) => { i.value = ''; });
                return;
            }
            row.remove();
        });
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSidebar();
        initConfirmForms();
        initWeatherWidget();
        initGeocodeWidget();
        initItemsRepeater();
    });
})();