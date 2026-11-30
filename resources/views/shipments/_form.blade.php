@php
    $isEdit = isset($shipment) && $shipment->exists;
    $formatDateTime = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i') : '';
    $items = old('items', $isEdit
        ? $shipment->items->map(fn ($item) => ['description' => $item->description, 'quantity' => $item->quantity, 'weight_kg' => $item->weight_kg])->all()
        : [['description' => '', 'quantity' => 1, 'weight_kg' => '']]);
    if (empty($items)) {
        $items = [['description' => '', 'quantity' => 1, 'weight_kg' => '']];
    }
    $fieldClass = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100';
@endphp

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-800">Shipment information</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @unless($isEdit)
                    <div class="sm:col-span-2">
                        <label for="customer_id" class="mb-1.5 block text-sm font-medium text-slate-700">Customer</label>
                        <select id="customer_id" name="customer_id" required class="{{ $fieldClass }} @error('customer_id') border-red-400 @enderror">
                            <option value="">Select a customer…</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>
                                    {{ $customer->name }} — {{ $customer->email }}
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endunless

                <div>
                    <label for="carrier_id" class="mb-1.5 block text-sm font-medium text-slate-700">Carrier</label>
                    <select id="carrier_id" name="carrier_id" required class="{{ $fieldClass }} @error('carrier_id') border-red-400 @enderror">
                        <option value="">Select a carrier…</option>
                        @foreach($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected((string) old('carrier_id', $isEdit ? $shipment->carrier_id : '') === (string) $carrier->id)>{{ $carrier->name }}</option>
                        @endforeach
                    </select>
                    @error('carrier_id') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cargo_type" class="mb-1.5 block text-sm font-medium text-slate-700">Cargo type</label>
                    <input id="cargo_type" name="cargo_type" list="cargo-types" required value="{{ old('cargo_type', $shipment->cargo_type ?? '') }}"
                           class="{{ $fieldClass }} @error('cargo_type') border-red-400 @enderror" placeholder="e.g. Refrigerated electronics">
                    <datalist id="cargo-types">
                        <option value="General cargo"></option>
                        <option value="Electronics"></option>
                        <option value="Perishable goods"></option>
                        <option value="Textiles"></option>
                        <option value="Automotive parts"></option>
                        <option value="Machinery"></option>
                    </datalist>
                    @error('cargo_type') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="weight_kg" class="mb-1.5 block text-sm font-medium text-slate-700">Weight (kg)</label>
                    <input id="weight_kg" name="weight_kg" type="number" step="0.01" min="0.01" required
                           value="{{ old('weight_kg', $shipment->weight_kg ?? '') }}"
                           class="{{ $fieldClass }} @error('weight_kg') border-red-400 @enderror">
                    @error('weight_kg') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="volume_m3" class="mb-1.5 block text-sm font-medium text-slate-700">Volume (m³, optional)</label>
                    <input id="volume_m3" name="volume_m3" type="number" step="0.001" min="0"
                           value="{{ old('volume_m3', $shipment->volume_m3 ?? '') }}"
                           class="{{ $fieldClass }} @error('volume_m3') border-red-400 @enderror">
                    @error('volume_m3') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-800">Route and schedule</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="origin_location_id" class="mb-1.5 block text-sm font-medium text-slate-700">Origin</label>
                    <select id="origin_location_id" name="origin_location_id" required class="{{ $fieldClass }} @error('origin_location_id') border-red-400 @enderror">
                        <option value="">Select origin…</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('origin_location_id', $isEdit ? $shipment->origin_location_id : '') === (string) $location->id)>{{ $location->label() }} · {{ $location->city }}, {{ $location->country }}</option>
                        @endforeach
                    </select>
                    @error('origin_location_id') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="destination_location_id" class="mb-1.5 block text-sm font-medium text-slate-700">Destination</label>
                    <select id="destination_location_id" name="destination_location_id" required class="{{ $fieldClass }} @error('destination_location_id') border-red-400 @enderror">
                        <option value="">Select destination…</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('destination_location_id', $isEdit ? $shipment->destination_location_id : '') === (string) $location->id)>{{ $location->label() }} · {{ $location->city }}, {{ $location->country }}</option>
                        @endforeach
                    </select>
                    @error('destination_location_id') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="expected_departure" class="mb-1.5 block text-sm font-medium text-slate-700">Expected departure</label>
                    <input id="expected_departure" name="expected_departure" type="datetime-local" required
                           value="{{ old('expected_departure', $isEdit ? $formatDateTime($shipment->expected_departure) : now()->addDays(2)->format('Y-m-d\TH:i')) }}"
                           class="{{ $fieldClass }} @error('expected_departure') border-red-400 @enderror">
                    @error('expected_departure') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="expected_arrival" class="mb-1.5 block text-sm font-medium text-slate-700">Expected arrival</label>
                    <input id="expected_arrival" name="expected_arrival" type="datetime-local" required
                           value="{{ old('expected_arrival', $isEdit ? $formatDateTime($shipment->expected_arrival) : now()->addDays(7)->format('Y-m-d\TH:i')) }}"
                           class="{{ $fieldClass }} @error('expected_arrival') border-red-400 @enderror">
                    @error('expected_arrival') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="estimated_arrival" class="mb-1.5 block text-sm font-medium text-slate-700">Estimated arrival (optional)</label>
                    <input id="estimated_arrival" name="estimated_arrival" type="datetime-local"
                           value="{{ old('estimated_arrival', $isEdit ? $formatDateTime($shipment->estimated_arrival) : '') }}"
                           class="{{ $fieldClass }} @error('estimated_arrival') border-red-400 @enderror">
                    <p class="mt-1 text-[11px] text-slate-400">Delay is calculated when ETA is later than expected arrival.</p>
                    @error('estimated_arrival') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">Notes (optional)</label>
                    <textarea id="notes" name="notes" rows="3" class="{{ $fieldClass }} @error('notes') border-red-400 @enderror" placeholder="Handling instructions, special requirements…">{{ old('notes', $shipment->notes ?? '') }}</textarea>
                    @error('notes') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>
    </div>

    <div class="space-y-6">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-800">Cargo items</h2>
                <span class="text-[11px] text-slate-400">Optional</span>
            </div>
            <div id="items-repeater" class="mt-4">
                <div data-items-list class="space-y-2">
                    @foreach($items as $index => $item)
                        <div data-item-row class="space-y-2 rounded-lg border border-slate-100 bg-slate-50/60 p-3">
                            <input name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Item description"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                            <div class="grid grid-cols-2 gap-2">
                                <input name="items[{{ $index }}][quantity]" type="number" min="1" value="{{ $item['quantity'] ?? 1 }}" placeholder="Qty"
                                       class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                                <input name="items[{{ $index }}][weight_kg]" type="number" step="0.01" min="0" value="{{ $item['weight_kg'] ?? '' }}" placeholder="Weight kg"
                                       class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                            </div>
                            <button type="button" data-remove-item class="text-[11px] font-medium text-red-600 hover:text-red-700">Remove</button>
                        </div>
                    @endforeach
                </div>
                <template data-item-template>
                    <div data-item-row class="space-y-2 rounded-lg border border-slate-100 bg-slate-50/60 p-3">
                        <input name="items[__INDEX__][description]" placeholder="Item description"
                               class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                        <div class="grid grid-cols-2 gap-2">
                            <input name="items[__INDEX__][quantity]" type="number" min="1" value="1" placeholder="Qty"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                            <input name="items[__INDEX__][weight_kg]" type="number" step="0.01" min="0" placeholder="Weight kg"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                        </div>
                        <button type="button" data-remove-item class="text-[11px] font-medium text-red-600 hover:text-red-700">Remove</button>
                    </div>
                </template>
                <button type="button" data-add-item class="mt-3 w-full rounded-lg border border-dashed border-slate-300 px-3 py-2 text-xs font-semibold text-slate-600 hover:border-brand-400 hover:text-brand-700">
                    + Add item
                </button>
            </div>
            @error('items.*') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
        </section>

        <section class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-xs text-slate-600 shadow-sm">
            <p class="font-semibold text-slate-700">Business rules</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                <li>New shipments start as <span class="font-semibold">CREATED</span>.</li>
                <li>Status changes are validated on the server using the configured transition map.</li>
                <li>Delay is recalculated whenever the schedule or status changes.</li>
            </ul>
        </section>

        <div class="flex flex-col gap-2">
            <button type="submit" class="w-full rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-800">
                {{ $isEdit ? 'Save changes' : 'Create shipment' }}
            </button>
            <a href="{{ $isEdit ? route('shipments.show', $shipment) : route('shipments.index') }}"
               class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-medium text-slate-600 hover:bg-slate-50">
                Cancel
            </a>
        </div>
    </div>
</div>