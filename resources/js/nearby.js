import L from './leaflet-global';
import { disasterType, escapeHtml, icon, requestJson, severity } from './helpers';

const RADIUS_KM = 10;

/** Asks for the visitor's location, then warns about reports close to them. */
export async function startNearbyAlerts(map) {
    const prompt = document.getElementById('locationPrompt');
    if (!prompt || !('geolocation' in navigator)) return;

    const locate = () => navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
            prompt.hidden = true;
            showPosition(map, coords);
            checkNearby(coords);
        },
        (error) => {
            console.warn('Location unavailable:', error.message);
            document.getElementById('locationPromptText').textContent =
                'We could not get your location. Check that your browser allows it for this site.';
            prompt.hidden = false;
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 },
    );

    document.getElementById('allowLocation').addEventListener('click', locate);
    document.getElementById('dismissLocation').addEventListener('click', () => {
        prompt.hidden = true;
        sessionStorage.setItem('location-dismissed', '1');
    });

    const permission = await navigator.permissions?.query({ name: 'geolocation' }).catch(() => null);
    if (permission?.state === 'granted') locate();
    else if (!sessionStorage.getItem('location-dismissed')) prompt.hidden = false;
}

function showPosition(map, { latitude, longitude }) {
    L.circle([latitude, longitude], { radius: RADIUS_KM * 1000, color: '#3df5a6', weight: 1, fillOpacity: 0.08 }).addTo(map);
    L.circleMarker([latitude, longitude], { radius: 8, color: '#070b12', weight: 3, fillColor: '#3df5a6', fillOpacity: 1 })
        .bindTooltip('You are here').addTo(map);
    map.setView([latitude, longitude], 10);
}

async function checkNearby({ latitude, longitude }) {
    try {
        const { notifications } = await requestJson('/api/check-nearby-reports', {
            method: 'POST',
            body: JSON.stringify({ latitude, longitude, radius: RADIUS_KM }),
        });
        if (notifications.length) showAlerts(notifications);
    } catch (error) {
        console.error('Error checking nearby reports:', error);
    }
}

export function showAlerts(alerts) {
    document.getElementById('nearbyTitle').textContent =
        alerts.length === 1 ? '1 alert near you' : `${alerts.length} alerts near you`;

    document.getElementById('nearbyList').innerHTML = alerts.map((alert) => {
        const level = severity(alert.severity);
        const type = String(alert.title).replace(/ Alert$/, '');
        return `<li class="flex gap-3 p-4 rounded-xl bg-raised sev-${level.key}">
            <span class="glyph">${icon(type)}</span>
            <div class="min-w-0">
                <p class="font-semibold">${escapeHtml(disasterType(type).label)} in ${escapeHtml(alert.location)}</p>
                <p class="text-sm text-mist">${escapeHtml(alert.distance)} km away, ${escapeHtml(alert.time_ago)}</p>
                <p class="text-sm mt-1">${escapeHtml(alert.description)}</p>
                <p class="text-sm mt-2 font-semibold" style="color: var(--sev)">${disasterType(type).advice}</p>
            </div>
        </li>`;
    }).join('');

    document.getElementById('nearbyDialog').showModal();
}
