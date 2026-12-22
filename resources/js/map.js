import L from './leaflet-global';
import 'leaflet.markercluster';
import { disasterType, escapeHtml, icon, requestJson, severity, severityRank, timeAgo } from './helpers';

const MALAYSIA = [[0.9, 99.6], [7.3, 119.3]];

/** Shows the whole country unless a centre is given. */
export function createMap(elementId, center = null, zoom = 13) {
    const map = L.map(elementId, { scrollWheelZoom: false, zoomControl: false });
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    if (center) map.setView(center, zoom);
    else map.fitBounds(MALAYSIA);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    // Let the page scroll past the map until someone clicks into it.
    map.on('focus click', () => map.scrollWheelZoom.enable());
    map.on('blur', () => map.scrollWheelZoom.disable());

    return map;
}

/** Pass active = true for the visitor's own pin, so it stands out from the rest. */
export function reportIcon(report, active = false) {
    const done = report.status === 'done';
    const { key } = severity(report.severity);
    const urgent = !done && severityRank(key) >= 2;

    return L.divIcon({
        className: '',
        html: `<div class="pin sev-${key} ${done ? 'is-done' : ''} ${urgent ? 'is-urgent' : ''} ${active ? 'is-active' : ''}">
            <div class="pin-body">${icon(report.disaster_type)}</div>
            ${done ? '<span class="pin-check">&#10003;</span>' : ''}
        </div>`,
        iconSize: [40, 50],
        iconAnchor: [20, 48],
        popupAnchor: [0, -46],
    });
}

export function reportPopup(report) {
    const type = disasterType(report.disaster_type);
    const level = severity(report.severity);
    const done = report.status === 'done';
    const photo = report.image
        ? `<img class="report-card-photo" src="/storage/${escapeHtml(encodeURI(report.image))}" alt="Photo sent with this report">`
        : '';

    return `<article class="report-card ${done ? 'sev-done' : `sev-${level.key}`}">
        <header class="report-card-head">
            <span class="glyph">${icon(report.disaster_type)}</span>
            <div>
                <p class="report-card-title">${escapeHtml(type.label)}</p>
                <p class="report-card-place">${escapeHtml(report.location)}, ${escapeHtml(report.state)}</p>
            </div>
        </header>
        ${photo}
        <div class="report-card-body">
            <p class="report-card-meta">
                <span class="tag">${done ? 'Resolved' : `${level.label} severity`}</span>
                <time datetime="${escapeHtml(report.date)}" title="${escapeHtml(`${report.date} ${report.time ?? ''}`)}">${escapeHtml(timeAgo(report))}</time>
            </p>
            <p class="report-card-meaning">${done ? 'This has been dealt with.' : level.meaning}</p>
            ${report.description ? `<p class="report-card-text">${escapeHtml(report.description)}</p>` : ''}
            ${done ? '' : `<p class="report-card-advice"><strong>What to do</strong>${type.advice}</p>`}
            ${report.id ? `<a class="report-card-link" href="/report-view?id=${encodeURIComponent(report.id)}">See full report</a>` : ''}
        </div>
    </article>`;
}

/** Groups nearby pins. A group takes the colour of its most serious active report. */
export function createReportLayer(map) {
    return L.markerClusterGroup({
        maxClusterRadius: 46,
        showCoverageOnHover: false,
        iconCreateFunction(cluster) {
            const reports = cluster.getAllChildMarkers().map((marker) => marker.options.report);
            const active = reports.filter((report) => report.status !== 'done');
            const worst = active.sort((a, b) => severityRank(b.severity) - severityRank(a.severity))[0];
            const size = Math.min(64, 40 + reports.length);
            const name = worst ? `sev-${severity(worst.severity).key}` : 'sev-done';

            return L.divIcon({
                className: '',
                html: `<div class="cluster ${name}" title="${reports.length} reports here, ${active.length} active">${reports.length}</div>`,
                iconSize: [size, size],
            });
        },
    }).addTo(map);
}

export function reportMarker(report) {
    const place = `${disasterType(report.disaster_type).label} in ${report.location}`;

    return L.marker([report.latitude, report.longitude], { icon: reportIcon(report), report, title: place, alt: place })
        .bindPopup(() => reportPopup(report), { minWidth: 290, maxWidth: 290, autoPanPadding: [12, 12] })
        .on('add', ({ target }) => {
            // On short maps the popup scrolls instead of being cut off.
            target.getPopup().options.maxHeight = target._map.getSize().y - 90;
        });
}

/**
 * Map of reports driven by the filters on the page, with an optional list
 * (#reportList) whose entries open the matching pin.
 */
export function createFilteredReportMap(elementId) {
    const map = createMap(elementId);
    const layer = createReportLayer(map);
    const list = document.getElementById('reportList');
    const count = document.getElementById('reportCount');
    const filters = {
        disaster_type: document.getElementById('disasterTypeFilter'),
        days_back: document.getElementById('dateRangeFilter'),
        status: document.getElementById('statusFilter'),
    };
    let latestRequest = 0;

    function renderList(entries) {
        if (!list) return;
        list.replaceChildren(...entries.slice(0, 40).map(({ report, marker }) => {
            const done = report.status === 'done';
            const item = document.createElement('li');
            item.innerHTML = `<button type="button" class="w-full flex gap-3 items-start text-left p-3 rounded-xl hover:bg-raised transition-colors ${done ? 'sev-done' : `sev-${severity(report.severity).key}`}">
                <span class="glyph">${icon(report.disaster_type)}</span>
                <span class="min-w-0">
                    <span class="block font-semibold">${escapeHtml(disasterType(report.disaster_type).label)} <span class="font-normal text-mist">in ${escapeHtml(report.location)}</span></span>
                    <span class="block text-sm text-mist">${done ? 'Resolved' : `${severity(report.severity).label} severity`}, ${escapeHtml(timeAgo(report))}</span>
                </span>
            </button>`;
            item.firstElementChild.addEventListener('click', () => {
                document.getElementById(elementId).scrollIntoView({ block: 'nearest' });
                layer.zoomToShowLayer(marker, () => marker.openPopup());
            });
            return item;
        }));
    }

    async function refresh() {
        const request = ++latestRequest;
        const params = new URLSearchParams();
        for (const [name, element] of Object.entries(filters)) {
            if (element.value) params.set(name, element.value);
        }

        try {
            const { data } = await requestJson(`/api/reports/map?${params}`);
            if (request !== latestRequest) return; // a newer filter change won

            const entries = data.map((report) => ({ report, marker: reportMarker(report) }));
            layer.clearLayers();
            layer.addLayers(entries.map(({ marker }) => marker));
            renderList(entries);
            if (count) {
                count.textContent = data.length
                    ? `${data.length} ${data.length === 1 ? 'report' : 'reports'}`
                    : 'No reports match. Try a longer time period.';
            }
        } catch (error) {
            console.error('Error fetching reports:', error);
            if (count) count.textContent = 'Reports could not be loaded. Refresh the page to try again.';
        }
    }

    Object.values(filters).forEach((element) => element.addEventListener('change', refresh));
    refresh();

    return map;
}

/** Shows a fixed set of reports, for example on the analytics page. */
export function showReports(elementId, reports) {
    const map = createMap(elementId);
    createReportLayer(map).addLayers(reports.map(reportMarker));
    return map;
}
