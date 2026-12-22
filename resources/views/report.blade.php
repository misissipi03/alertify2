<x-site title="Report a disaster">
    <div class="shell pt-12">
        <h1 class="text-4xl sm:text-5xl" data-reveal>Report a disaster</h1>
        <p class="mt-3 text-mist max-w-2xl" data-reveal style="--i: 1">Only report from a safe place. If someone's life is in danger, call <a href="tel:999" class="text-frost font-semibold underline underline-offset-4">999</a> first.</p>

        <form method="POST" action="{{ route('report.submit') }}" id="reportForm" enctype="multipart/form-data"
            class="mt-10 grid lg:grid-cols-[1.1fr_1fr] gap-8 items-start">
            @csrf
            <div class="panel p-6 sm:p-8 grid gap-8" data-reveal style="--i: 1">
                @if ($errors->any())<div class="-mb-6"><x-form-errors /></div>@endif

                <fieldset>
                    <legend class="label">What happened?</legend>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach (App\Support\Disasters::types() as $key => $type)
                            <label class="cursor-pointer">
                                <input type="radio" name="disaster_type" value="{{ $key }}" class="peer sr-only" required @checked(old('disaster_type') === $key)>
                                <span class="flex items-center gap-2 sm:gap-3 p-2.5 sm:p-3 text-sm sm:text-base rounded-xl border border-line bg-deck transition-colors hover:border-mist peer-checked:border-signal peer-checked:text-signal peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-signal">
                                    <span class="w-7 h-7 shrink-0"><x-disaster-icon :type="$key" /></span>
                                    <span class="font-medium">{{ $type['label'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="label">How serious is it?</legend>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach (array_reverse(App\Support\Disasters::severities()) as $key => $severity)
                            <label class="cursor-pointer sev-{{ $key }}">
                                <input type="radio" name="severity" value="{{ $key }}" class="peer sr-only" required @checked(old('severity', 'medium') === $key)>
                                <span class="block h-full p-3 rounded-xl border border-line bg-deck transition-colors hover:border-mist peer-checked:border-[var(--sev)] peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-signal">
                                    <span class="font-semibold" style="color: var(--sev)">{{ $severity['label'] }}</span>
                                    <span class="block text-sm text-mist">{{ $severity['meaning'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="grid sm:grid-cols-2 gap-5">
                    <div>
                        <label for="location" class="label">Place</label>
                        <input type="text" id="location" name="location" value="{{ old('location') }}" placeholder="Jalan Sultan, Ipoh" class="field" required>
                    </div>
                    <div>
                        <label for="state" class="label">State</label>
                        <select id="state" name="state" class="field" required>
                            <option value="" disabled @selected(! old('state'))>Select a state</option>
                            @foreach (['Johor', 'Kedah', 'Kelantan', 'Malacca', 'Negeri Sembilan', 'Pahang', 'Penang', 'Perak', 'Perlis', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu', 'Kuala Lumpur', 'Labuan', 'Putrajaya'] as $state)
                                <option value="{{ $state }}" @selected(old('state') === $state)>{{ $state }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="date" class="label">Date</label>
                        <input type="date" id="date" name="date" value="{{ old('date') }}" class="field" required>
                    </div>
                    <div>
                        <label for="time" class="label">Time</label>
                        <input type="time" id="time" name="time" value="{{ old('time') }}" class="field" required>
                    </div>
                </div>
                <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude') }}">
                <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude') }}">

                <div>
                    <label for="description" class="label">What can you see?</label>
                    <p id="descriptionHint" class="hint mb-2">Pick what happened above for tips on what to include.</p>
                    <textarea id="description" name="description" rows="5" maxlength="1000" aria-describedby="descriptionHint" class="field" required>{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="image" class="label">Photo (optional)</label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp"
                        class="block w-full text-sm text-mist file:mr-4 file:rounded-lg file:border-0 file:bg-raised file:text-frost file:font-semibold file:px-4 file:py-2.5 hover:file:bg-line file:cursor-pointer">
                </div>

                <button type="submit" class="btn btn-primary">Submit report</button>
            </div>

            <div class="order-first lg:order-none lg:sticky lg:top-24" data-reveal style="--i: 2">
                <p id="locationStatus" role="status" class="mb-3 font-medium">Type a place, or click the map to mark the exact spot.</p>
                <div id="map" class="h-72 sm:h-96 lg:h-[34rem] rounded-2xl overflow-hidden isolate border border-line" role="region" aria-label="Map for choosing the location"></div>
            </div>
        </form>
    </div>

    <x-slot:scripts>
        <script src="https://cdn.jsdelivr.net/npm/browser-image-compression@2.0.2/dist/browser-image-compression.js" defer></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('reportForm');
                const locationInput = document.getElementById('location');
                const stateInput = document.getElementById('state');
                const latitudeInput = document.getElementById('latitude');
                const longitudeInput = document.getElementById('longitude');
                const imageInput = document.getElementById('image');
                const status = document.getElementById('locationStatus');
                const submitButton = form.querySelector('button[type="submit"]');
    
                // Most reports are about something happening now.
                const now = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                const dateInput = document.getElementById('date');
                const timeInput = document.getElementById('time');
                dateInput.value ||= `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
                timeInput.value ||= `${pad(now.getHours())}:${pad(now.getMinutes())}`;
    
                // --- Map ---
                const map = Alertify.createMap('map', [4.2, 102.2], 7);
                const otherReports = Alertify.createReportLayer(map);
                let selected = null;
                let pickedOnMap = false;
    
                fetch('/api/reports/map?days_back=30&status=pending')
                    .then(response => response.json())
                    .then(({ data }) => otherReports.addLayers(data.map(Alertify.reportMarker)))
                    .catch(error => console.error('Error fetching reports:', error));
    
                function setPoint(latitude, longitude, message) {
                    latitudeInput.value = latitude;
                    longitudeInput.value = longitude;
                    selected?.remove();
                    const type = form.elements.disaster_type.value;
                    const severity = form.elements.severity.value;
                    selected = L.marker([latitude, longitude], {
                        icon: Alertify.reportIcon({ disaster_type: type, severity }, true),
                        zIndexOffset: 1000,
                    }).addTo(map);
                    status.textContent = message;
                }
    
                function clearPoint() {
                    latitudeInput.value = longitudeInput.value = '';
                    selected?.remove();
                }
    
                map.on('click', ({ latlng }) => {
                    pickedOnMap = true;
                    setPoint(latlng.lat.toFixed(7), latlng.lng.toFixed(7), 'Using the spot you marked on the map.');
                });
    
                async function geocode() {
                    const query = [locationInput.value.trim(), stateInput.value].filter(Boolean).join(', ');
                    if (pickedOnMap || !locationInput.value.trim()) return;
    
                    status.textContent = 'Looking up location…';
                    try {
                        const params = new URLSearchParams({ q: query, countrycodes: 'MY', format: 'json', limit: 1 });
                        const [match] = await (await fetch(`https://nominatim.openstreetmap.org/search?${params}`)).json();
                        if (pickedOnMap) return;
                        if (match) {
                            setPoint(match.lat, match.lon, `Found: ${match.display_name}`);
                            map.setView([match.lat, match.lon], 13);
                            return;
                        }
                    } catch (error) {
                        console.error('Geocoding error:', error);
                    }
                    clearPoint();
                    status.textContent = 'We could not find that place. Click the map to mark the spot.';
                }
    
                if (latitudeInput.value && longitudeInput.value) {
                    setPoint(latitudeInput.value, longitudeInput.value, 'Location kept from your last attempt.');
                }
                // The pin and the writing tips follow what was picked.
                form.addEventListener('change', ({ target }) => {
                    if (target.name === 'disaster_type') {
                        document.getElementById('descriptionHint').textContent = Alertify.disasterType(target.value).prompt;
                    }
                    if (['disaster_type', 'severity'].includes(target.name)) {
                        selected?.setIcon(Alertify.reportIcon({
                            disaster_type: form.elements.disaster_type.value,
                            severity: form.elements.severity.value,
                        }, true));
                    }
                });
                locationInput.addEventListener('change', geocode);
                stateInput.addEventListener('change', geocode);
    
                // --- Photo: shrink it in place so the form can submit normally ---
                let compressing = Promise.resolve();
                imageInput.addEventListener('change', () => {
                    const file = imageInput.files[0];
                    if (!file || file.type === 'image/gif' || typeof imageCompression !== 'function') return;
    
                    compressing = imageCompression(file, { maxSizeMB: 0.8, maxWidthOrHeight: 1280, useWebWorker: true })
                        .then(result => {
                            if (imageInput.files[0] !== file) return; // a different photo was chosen meanwhile
                            const files = new DataTransfer();
                            files.items.add(new File([result], file.name, { type: result.type }));
                            imageInput.files = files.files;
                        })
                        .catch(error => console.error('Image compression failed, sending the original:', error));
                });
    
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    submitButton.disabled = true;
    
                    await compressing;
                    if (!latitudeInput.value) await geocode();
    
                    if (latitudeInput.value) {
                        form.submit();
                    } else {
                        submitButton.disabled = false;
                        locationInput.focus();
                    }
                });
            });
        </script>
    </x-slot:scripts>
</x-site>
