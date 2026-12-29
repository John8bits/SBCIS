document.addEventListener('DOMContentLoaded', async () => {
    // Browsers can restore a prior GIS page from their back/forward cache,
    // including its old inline borehole payload. Reload only that restored
    // page so newly saved records are always represented on the map.
    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    }, { once: true });

    const navToggle = document.querySelector('.nav-toggle');
    const navigation = document.querySelector('.nav-panel');
    const navLinks = document.querySelectorAll('.nav-links a');
    const searchTrigger = document.querySelector('.search-trigger');
    const explorerToggle = document.querySelector('#toggleExplorer');
    const explorerLabel = explorerToggle.querySelector('.toggle-label');
    const closeExplorer = document.querySelector('#closeExplorer');
    const insightsToggle = document.querySelector('#toggleInsights');
    const closeInsights = document.querySelector('#closeInsights');
    const insightsPanel = document.querySelector('#gisInsights');
    const backdrop = document.querySelector('#gisBackdrop');
    const workspace = document.querySelector('.gis-map-shell');
    const mobileLayout = window.matchMedia('(max-width: 760px)');
    const mobileNavigation = window.matchMedia('(max-width: 900px)');
    const dataModal = document.querySelector('#gisDataModal');
    const closeDataModal = document.querySelector('#closeDataModal');
    const dataModalBackdrop = document.querySelector('#gisDataModalBackdrop');
    const capacityCard = document.querySelector('#gisCapacityCard');
    const closeCapacityCard = document.querySelector('#closeCapacityCard');
    const capacityRecords = document.querySelector('#gisCapacityRecords');
    const surfaceToggle = document.querySelector('#toggleSurface');
    const basemapToggle = document.querySelector('#toggleBasemap');
    const basemapStatus = document.querySelector('#gisBasemapStatus');
    const imageryDetail = document.querySelector('#gisImageryDetail');
    const nativeImageryButton = document.querySelector('#gisNativeImagery');
    const fullscreenToggle = document.querySelector('#toggleFullscreen');
    const fullscreenTarget = document.querySelector('.admin-map-workspace') || workspace;
    const compactTools = window.matchMedia('(max-width: 960px)');
    const toolsButton = document.getElementById('toggleMapTools');
    const tools = document.getElementById('gisMapTools');
    const measureButton = document.getElementById('toggleMeasure');

    function setToolsOpen(open, restoreFocus = false) {
        toolsButton.setAttribute('aria-expanded', String(open));
        tools.classList.toggle('is-open', open);
        if (restoreFocus) toolsButton.focus({ preventScroll: true });
    }

    function syncToolbar() {
        // Keep map data directly reachable on small screens and restore desktop order.
        if (compactTools.matches) toolsButton.before(insightsToggle);
        else measureButton.before(insightsToggle);
        setToolsOpen(false);
    }

    syncToolbar();
    compactTools.addEventListener('change', syncToolbar);
    document.querySelector('[data-measure="close"]').addEventListener('click', () => {
        if (compactTools.matches) toolsButton.focus({ preventScroll: true });
    });
    toolsButton.addEventListener('click', () => {
        setToolsOpen(!tools.classList.contains('is-open'));
    });
    tools.addEventListener('click', event => {
        if (compactTools.matches && event.target.closest('button') && tools.classList.contains('is-open')) {
            const measuring = measureButton.getAttribute('aria-expanded') === 'true' && event.target.closest('button') === measureButton;
            setToolsOpen(false, !measuring && tools.contains(document.activeElement));
            if (measuring) document.getElementById('gisMeasureMode').focus({ preventScroll: true });
        }
    });
    document.addEventListener('pointerdown', event => {
        if (!tools.contains(event.target) && !toolsButton.contains(event.target)) setToolsOpen(false);
    });
    document.addEventListener('focusin', event => {
        if (!tools.contains(event.target) && event.target !== toolsButton) setToolsOpen(false);
    });
    toolsButton.closest('.gis-toolbar').addEventListener('keydown', event => {
        if (event.key === 'Escape' && tools.classList.contains('is-open')) {
            event.stopPropagation();
            setToolsOpen(false, true);
        }
    });

    let modalReturnFocus = null;

    function closeNavigation() {
        navigation?.classList.remove('open');
        navToggle?.setAttribute('aria-expanded', 'false');
        navToggle?.setAttribute('aria-label', 'Open navigation');
        const icon = navToggle?.querySelector('i');
        if (icon) icon.className = 'fa-solid fa-bars';
    }

    function setExplorer(open, returnFocus = false) {
        workspace.classList.toggle('explorer-open', open);
        document.getElementById('gisExplorer').inert = !open;
        explorerToggle.setAttribute('aria-expanded', String(open));
        explorerLabel.textContent = open ? 'Hide locations' : 'Locations';
        if (open) setInsights(false);
        if (returnFocus) explorerToggle.focus();
    }

    function setInsights(open, returnFocus = false) {
        workspace.classList.toggle('insights-open', open);
        insightsPanel.inert = !open;
        insightsToggle.setAttribute('aria-expanded', String(open));
        if (open) setExplorer(false);
        if (returnFocus) insightsToggle.focus();
    }

    function setDataModal(open) {
        dataModal.hidden = !open;
        dataModal.setAttribute('aria-hidden', String(!open));
        workspace.classList.toggle('modal-open', open);
        if (open) {
            modalReturnFocus = document.activeElement;
            closeDataModal.focus();
        } else if (modalReturnFocus && typeof modalReturnFocus.focus === 'function') {
            modalReturnFocus.focus({ preventScroll: true });
            modalReturnFocus = null;
        }
    }

    function setFullscreenState(active) {
        fullscreenTarget.classList.toggle('is-map-fullscreen', active);
        fullscreenToggle.setAttribute('aria-pressed', String(active));
        fullscreenToggle.setAttribute('aria-label', active ? 'Exit map fullscreen' : 'View map fullscreen');
        fullscreenToggle.querySelector('span').textContent = active ? 'Exit fullscreen' : 'Fullscreen';
    }

    fullscreenToggle.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) await document.exitFullscreen();
            else if (fullscreenTarget.requestFullscreen) await fullscreenTarget.requestFullscreen();
            else setFullscreenState(!fullscreenTarget.classList.contains('is-map-fullscreen'));
        } catch (error) {
            setFullscreenState(!fullscreenTarget.classList.contains('is-map-fullscreen'));
        }
    });
    document.addEventListener('fullscreenchange', () => setFullscreenState(document.fullscreenElement === fullscreenTarget));

    navToggle?.addEventListener('click', () => {
        const open = navToggle.getAttribute('aria-expanded') !== 'true';
        navigation.classList.toggle('open', open);
        navToggle.setAttribute('aria-expanded', String(open));
        navToggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        const icon = navToggle.querySelector('i');
        if (icon) icon.className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
        setExplorer(false);
        setInsights(false);
    });
    navLinks.forEach(link => link.addEventListener('click', closeNavigation));
    searchTrigger?.addEventListener('click', () => {
        setExplorer(true);
        closeNavigation();
        window.setTimeout(() => document.querySelector('#gisSearch').focus(), 250);
    });
    explorerToggle.addEventListener('click', () => {
        setExplorer(explorerToggle.getAttribute('aria-expanded') !== 'true');
        closeNavigation();
    });
    closeExplorer.addEventListener('click', () => setExplorer(false, true));
    insightsToggle.addEventListener('click', () => setInsights(insightsToggle.getAttribute('aria-expanded') !== 'true'));
    closeInsights.addEventListener('click', () => setInsights(false, true));
    backdrop.addEventListener('click', () => {
        if (workspace.classList.contains('insights-open')) setInsights(false, true);
        else setExplorer(false, true);
    });
    closeDataModal.addEventListener('click', () => setDataModal(false));
    dataModalBackdrop.addEventListener('click', () => setDataModal(false));
    closeCapacityCard.addEventListener('click', () => { capacityCard.hidden = true; });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || document.getElementById('sbcDialog').open) return;
        if (!dataModal.hidden) { setDataModal(false); return; }
        if (!capacityCard.hidden) { capacityCard.hidden = true; return; }
        if (!document.fullscreenElement && fullscreenTarget.classList.contains('is-map-fullscreen')) {
            setFullscreenState(false);
            fullscreenToggle.focus();
            return;
        }
        if (navigation?.classList.contains('open')) { closeNavigation(); navToggle.focus(); }
        if (workspace.classList.contains('insights-open')) setInsights(false, true);
        if (workspace.classList.contains('explorer-open')) setExplorer(false, true);
    });
    document.addEventListener('click', event => {
        if (!event.target.closest('.site-header')) closeNavigation();
    });
    mobileLayout.addEventListener('change', () => {
        setExplorer(false);
        setInsights(false);
    });
    mobileNavigation.addEventListener('change', closeNavigation);
    setExplorer(false);
    setInsights(false);

    const municipalitySelect = document.querySelector('#gisMunicipality');
    const barangaySelect = document.querySelector('#gisBarangay');
    const search = document.querySelector('#gisSearch');
    const results = document.querySelector('#gisResults');
    const status = document.querySelector('#gisStatus');
    const reset = document.querySelector('#resetMap');
    const quickReset = document.querySelector('#quickResetMap');
    const retry = document.querySelector('#retryMap');
    retry.addEventListener('click', () => window.location.reload());

    try {
        if (!window.L) throw new Error('The map library could not load. Check your internet connection and retry.');
        const maximumMapZoom = 21;
        const nativeImageryZoom = 18;
        const map = L.map('gisMap', {
            // SVG panes with disabled pointer events let the map receive the click
            // consistently, then resolve the selected boundary from its coordinates.
            preferCanvas: false,
            minZoom: 8,
            maxZoom: maximumMapZoom,
            zoomControl: false,
            scrollWheelZoom: !document.body.classList.contains('gis-embedded')
        });
        const barangayPane = map.createPane('barangayBoundaryPane');
        const municipalityPane = map.createPane('municipalityBoundaryPane');
        const provincePane = map.createPane('provinceBoundaryPane');
        const selectionPane = map.createPane('selectionPane');
        const availabilityPane = map.createPane('availabilityPane');
        const referencePane = map.createPane('basemapReferencePane');

        Object.assign(barangayPane.style, { zIndex: '400', pointerEvents: 'none' });
        Object.assign(municipalityPane.style, { zIndex: '410', pointerEvents: 'none' });
        Object.assign(provincePane.style, { zIndex: '420', pointerEvents: 'none' });
        Object.assign(selectionPane.style, { zIndex: '430', pointerEvents: 'none' });
        Object.assign(availabilityPane.style, { zIndex: '450', pointerEvents: 'auto' });
        Object.assign(referencePane.style, { zIndex: '380', pointerEvents: 'none' });

        L.control.zoom({ position: 'bottomright' }).addTo(map);
        const streetTiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            tileSize: 256,
            maxNativeZoom: 19,
            maxZoom: maximumMapZoom,
            zIndex: 0,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        });
        const esri = 'https://services.arcgisonline.com/ArcGIS/rest/services';
        // Esri normally returns a gray HTTP 200 image when a tile is missing.
        // Request a 404 so Leaflet keeps optional labels transparent and can fall back for imagery.
        const esriTiles = service => esri + '/' + service + '/MapServer/tile/{z}/{y}/{x}?blankTile=false';
        const satelliteTiles = L.tileLayer(esriTiles('World_Imagery'), {
            maxZoom: maximumMapZoom,
            maxNativeZoom: nativeImageryZoom,
            zIndex: 1,
            attribution: 'Imagery: <a href="https://www.arcgis.com/home/item.html?id=10df2279f9684e4a9f6a7f08febac2a9">Esri</a>, Vantor, Earthstar Geographics, and the GIS User Community'
        });
        const referenceTiles = L.layerGroup(['World_Boundaries_and_Places', 'World_Transportation'].map(service =>
            L.tileLayer(esriTiles('Reference/' + service), {
                pane: 'basemapReferencePane',
                maxNativeZoom: service === 'World_Boundaries_and_Places' ? 15 : 18,
                // Place names are printed on the tiles. Hide this layer before the text becomes oversized.
                maxZoom: service === 'World_Boundaries_and_Places' ? 16 : 19,
                attribution: 'Reference: Esri, HERE, Garmin, and OpenStreetMap contributors'
            })
        ));
        L.control.scale({ imperial: false }).addTo(map);

        const loadMapJson = async (url, isValid, errorMessage) => {
            const validate = data => {
                if (!isValid(data)) throw new Error('Invalid map data');
                return data;
            };
            try {
                const response = await fetch(url);
                if (!response.ok) throw new Error('Boundary request failed');
                return validate(await response.json());
            } catch {
                try {
                    const partUrl = url + (url.includes('?') ? '&' : '?') + 'part=';
                    const first = await fetch(partUrl + '0');
                    const parts = Number(first.headers.get('X-SBCIS-JSON-Parts'));
                    if (!first.ok || !Number.isInteger(parts) || parts < 1 || parts > 128) throw new Error('Invalid boundary response');
                    const chunks = [atob(await first.text())];
                    for (let part = 1; part < parts; part++) {
                        const next = await fetch(partUrl + part);
                        if (!next.ok) throw new Error('Boundary part unavailable');
                        chunks.push(atob(await next.text()));
                    }
                    return validate(JSON.parse(new TextDecoder('utf-8', { fatal: true }).decode(
                        Uint8Array.from(chunks.join(''), char => char.charCodeAt(0))
                    )));
                } catch {
                    throw new Error(errorMessage);
                }
            }
        };
        const mapEndpoint = (window.SBCIS_MAP_BASE || '../') + 'app/Controllers/';
        const [province, municipalities, barangays, directory] = await Promise.all([
            ...['boundary', 'municipalities', 'barangays'].map(name => loadMapJson(
                mapEndpoint + 'map_boundaries.php?name=' + name,
                data => data?.type === 'FeatureCollection' && Array.isArray(data.features) && data.features.length > 0,
                `Unable to load ${name} boundaries. Please retry.`
            )),
            loadMapJson(mapEndpoint + 'locations.php', data => Array.isArray(data?.municipalities) &&
                Array.isArray(data.barangays), 'Location directory unavailable. Please retry.')
        ]);
        const municipalitiesByCode = new Map(directory.municipalities.map(row => [row.code, row]));
        const barangaysByCode = new Map(directory.barangays.map(row => [row.code, row]));
        const municipalitiesByBoundary = new Map(directory.municipalities.filter(row => row.boundaryId).map(row => [row.boundaryId, row]));
        const barangaysByBoundary = new Map(directory.barangays.filter(row => row.boundaryId).map(row => [row.boundaryId, row]));
        document.getElementById('locationSource').textContent = 'PSGC location directory' +
            (directory.status === 'live' ? '' : ' - saved copy') + ' | Updated ' + new Date(directory.fetchedAt).toLocaleDateString();
        const municipalityById = new Map(municipalities.features.map(feature => [feature.properties.GID_2, feature]));
        const barangayById = new Map(barangays.features.map(feature => [feature.properties.GID_3, feature]));
        const municipalityStyle = { color: '#17624b', weight: 1.55, opacity: .82, fill: false };
        const barangayStyle = { color: '#365e52', weight: .7, opacity: .48, dashArray: '3 4', fill: false };
        const provinceStyle = { color: '#164e3b', weight: 2.5, opacity: .9, fill: false };
        const selectionStyle = { color: '#0f766e', weight: 2.6, opacity: .96, fill: false };
        let satelliteActive = false;
        let selectedMunicipalityBoundary = null;
        function updateImageryDetail() {
            if (!imageryDetail || !map.getZoom) return;
            imageryDetail.hidden = !satelliteActive || !(map.getZoom() > nativeImageryZoom);
        }
        map.on('zoomend', updateImageryDetail);
        nativeImageryButton?.addEventListener('click', () => {
            if (!satelliteActive || !(map.getZoom() > nativeImageryZoom)) return;
            map.setZoom(nativeImageryZoom);
            basemapToggle?.focus();
        });
        const activeSelectionStyle = () => satelliteActive
            ? { ...selectionStyle, color: '#66f7d1' }
            : selectionStyle;
        const provinceLayer = L.geoJSON(province, {
            pane: 'provinceBoundaryPane', interactive: false,
            style: provinceStyle
        }).addTo(map);
        const municipalityLayer = L.geoJSON(municipalities, {
            pane: 'municipalityBoundaryPane', interactive: false,
            style: municipalityStyle,
            onEachFeature: (feature, layer) => {
                const label = document.createElement('span');
                label.textContent = feature.properties.NAME_2 + ' — click to zoom';
                layer.bindTooltip(label);
            }
        }).addTo(map);
        const barangayLayer = L.geoJSON(barangays, {
            pane: 'barangayBoundaryPane', interactive: false,
            style: barangayStyle,
            onEachFeature: (feature, layer) => {
                const label = document.createElement('span');
                label.textContent = `${feature.properties.NAME_3}, ${feature.properties.NAME_2} — click to zoom`;
                layer.bindTooltip(label);
            }
        }).addTo(map);
        const selection = L.geoJSON(null, {
            pane: 'selectionPane', interactive: false,
            style: activeSelectionStyle
        }).addTo(map);

        function styleBarangays() {
            barangayLayer.setStyle(feature => ({
                ...barangayStyle,
                color: satelliteActive ? '#f0f6ec' : barangayStyle.color,
                opacity: selectedMunicipalityBoundary && feature.properties.GID_2 !== selectedMunicipalityBoundary
                    ? .28 : satelliteActive ? .72 : .48
            }));
        }

        function setBasemap(satellite, message = '') {
            satelliteActive = satellite;
            const hide = satellite ? [streetTiles] : [referenceTiles, satelliteTiles];
            for (const layer of hide) if (map.hasLayer(layer)) map.removeLayer(layer);
            const show = satellite ? [satelliteTiles, referenceTiles] : [streetTiles];
            for (const layer of show) if (!map.hasLayer(layer)) layer.addTo(map);
            if (basemapToggle) {
                basemapToggle.setAttribute('aria-pressed', String(satellite));
                basemapToggle.title = satellite ? 'Switch to Street Map' : 'Switch to Satellite';
                basemapToggle.querySelector('span').textContent = satellite ? 'Satellite' : 'Street Map';
            }
            if (basemapStatus) {
                basemapStatus.textContent = message;
                basemapStatus.hidden = !message;
            }
            provinceLayer.setStyle(satellite ? { ...provinceStyle, color: '#fff4d1', weight: 2.8 } : provinceStyle);
            municipalityLayer.setStyle(satellite ? { ...municipalityStyle, color: '#b8e8d3', weight: 1.8 } : municipalityStyle);
            selection.setStyle(activeSelectionStyle);
            styleBarangays();
            updateImageryDetail();
        }

        let satelliteLoaded = 0;
        let satelliteFailed = 0;
        satelliteTiles.on('loading', () => { satelliteLoaded = satelliteFailed = 0; });
        satelliteTiles.on('tileload', () => { satelliteLoaded++; });
        satelliteTiles.on('tileerror', () => { satelliteFailed++; });
        satelliteTiles.on('load', () => {
            if (!satelliteActive || !satelliteFailed) return;
            if (!satelliteLoaded) {
                // Leaflet still needs the attached layer while it finishes the last tile callback.
                queueMicrotask(() => {
                    if (satelliteActive && satelliteFailed && !satelliteLoaded) {
                        setBasemap(false, 'Satellite imagery is unavailable. Showing Street Map.');
                    }
                });
            } else if (!map.hasLayer(streetTiles)) {
                // Keep the surviving imagery above a street basemap that fills local gaps.
                streetTiles.addTo(map);
            }
        });
        streetTiles.on('tileerror', () => {
            if (!satelliteActive && basemapStatus && basemapStatus.hidden) {
                basemapStatus.textContent = 'Street Map tiles are unavailable.';
                basemapStatus.hidden = false;
            }
        });
        basemapToggle?.addEventListener('click', () => setBasemap(!satelliteActive));
        if (basemapToggle) basemapToggle.disabled = false;
        setBasemap(true);
        const boreholeLayer = L.layerGroup().addTo(map);

        let boreholes = Array.isArray(window.SBCIS_BOREHOLES) ? window.SBCIS_BOREHOLES : [];
        let distanceMeasure = null;
        const dataKey = document.getElementById('gisDataKey');
        let areaCache = null;
        let selectedDataFeature = null;
        let selectedDataType = null;
        let selectedCapacityFeature = null;
        let selectedCapacityType = null;

        function formatMetric(value, suffix) {
            if (value === null || value === undefined || String(value).trim() === '' || !Number.isFinite(Number(value))) return 'Not recorded';
            return `${Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 })} ${suffix}`;
        }

        function average(values) {
            const numeric = values.filter(value => value !== null && value !== undefined && String(value).trim() !== '').map(Number).filter(Number.isFinite);
            return numeric.length ? numeric.reduce((sum, value) => sum + value, 0) / numeric.length : null;
        }

        function depthInterval(layer) {
            const depths = [layer.depth_from_m, layer.depth_to_m];
            return depths.every(value => value != null && String(value).trim() !== '' && Number.isFinite(Number(value)))
                ? depths.map(value => Number(value).toLocaleString()).join('–') + ' m' : 'depth not recorded';
        }

        function inspectBorehole(borehole, choices) {
            capacityCard.hidden = true;
            // Coincident points cannot be separated by zooming. Selection still uses the record ID.
            const sites = choices || [borehole, ...boreholes.filter(other => other.borehole_id !== borehole.borehole_id &&
                Number(other.latitude) === Number(borehole.latitude) && Number(other.longitude) === Number(borehole.longitude))];
            window.SbcMap.open(borehole, depthInterval, sites);
        }

        const detailZoom = 12;
        const pinIcon = L.divIcon({
            className: 'sbc-pin', html: '<span class="sbc-dot"></span>',
            iconSize: [32, 32], iconAnchor: [16, 16]
        });

        function setBoreholes(records, truncated = false) {
            boreholes = Array.isArray(records) ? records : [];
            areaCache = null;
            document.getElementById('visibleBoreholeCount').textContent = String(boreholes.length) + (truncated ? '+' : '');
            distanceMeasure?.refreshRecords();
        }
        setBoreholes(boreholes, window.SBCIS_CATALOGUE_TRUNCATED);
        map.on('zoomend', renderMapMarkers);

        let viewportRequest = null;
        let viewportTimer = null;
        async function loadViewportBoreholes() {
            if (!window.SBCIS_CATALOGUE_TRUNCATED || !window.SBCIS_BOREHOLE_ENDPOINT || typeof map.getBounds !== 'function') return;
            const bounds = map.getBounds();
            if (!bounds?.isValid?.()) return;
            viewportRequest?.abort();
            viewportRequest = new AbortController();
            const bbox = [bounds.getWest(), bounds.getSouth(), bounds.getEast(), bounds.getNorth()].join(',');
            try {
                const response = await fetch(`${window.SBCIS_BOREHOLE_ENDPOINT}?bbox=${encodeURIComponent(bbox)}&limit=2000`, {
                    signal: viewportRequest.signal,
                    cache: 'no-store',
                    headers: { Accept: 'application/json' }
                });
                if (!response.ok) throw new Error('Viewport records are unavailable.');
                const payload = await response.json();
                setBoreholes(payload.records, Boolean(payload.truncated));
                if (selectedDataFeature && !dataModal.hidden) renderAreaData(selectedDataFeature, selectedDataType);
                renderMapMarkers();
                status.textContent = payload.truncated
                    ? 'Showing the first 2,000 boreholes in this map area. Zoom in for more detail.'
                    : `${payload.count} borehole${payload.count === 1 ? '' : 's'} loaded in this map area.`;
            } catch (error) {
                if (error.name !== 'AbortError') status.textContent = 'Unable to refresh boreholes for this map area. Existing markers remain available.';
            }
        }
        map.on('moveend', () => {
            if (!window.SBCIS_CATALOGUE_TRUNCATED) return;
            window.clearTimeout(viewportTimer);
            viewportTimer = window.setTimeout(loadViewportBoreholes, 250);
        });

        function focusBorehole(borehole) {
            const latitude = Number(borehole.latitude);
            const longitude = Number(borehole.longitude);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;
            inspectBorehole(borehole);
        }

        function pointInRing(longitude, latitude, ring) {
            let inside = false;
            for (let index = 1; index < ring.length; index++) {
                const [ax, ay] = ring[index - 1];
                const [bx, by] = ring[index];
                const cross = (longitude - ax) * (by - ay) - (latitude - ay) * (bx - ax);
                if (Math.abs(cross) <= 1e-12 && longitude >= Math.min(ax, bx) && longitude <= Math.max(ax, bx) &&
                    latitude >= Math.min(ay, by) && latitude <= Math.max(ay, by)) return true;
                if ((ay > latitude) !== (by > latitude) && longitude < (bx - ax) * (latitude - ay) / (by - ay) + ax) inside = !inside;
            }
            return inside;
        }

        function pointInFeature(longitude, latitude, feature) {
            const geometry = feature?.geometry || feature;
            if (!geometry || !['Polygon', 'MultiPolygon'].includes(geometry.type)) return false;
            const polygons = geometry.type === 'Polygon' ? [geometry.coordinates] : geometry.coordinates;
            return polygons.some(polygon => pointInRing(longitude, latitude, polygon[0]) &&
                !polygon.slice(1).some(hole => pointInRing(longitude, latitude, hole)));
        }

        function representativePoint(geometry) {
            const polygons = geometry?.type === 'Polygon' ? [geometry.coordinates] : (geometry?.coordinates || []);
            let ring = [];
            polygons.forEach(polygon => { if ((polygon[0] || []).length > ring.length) ring = polygon[0]; });
            if (!ring.length) return null;
            const total = ring.reduce((sum, position) => [sum[0] + Number(position[0]), sum[1] + Number(position[1])], [0, 0]);
            return [total[0] / ring.length, total[1] / ring.length];
        }

        function boreholesIn(feature) {
            return boreholes.filter(borehole => pointInFeature(
                Number(borehole.longitude), Number(borehole.latitude), feature
            ));
        }

        function availabilityPosition(feature, records) {
            const longitude = average(records.map(record => record.longitude));
            const latitude = average(records.map(record => record.latitude));
            if (longitude !== null && latitude !== null && pointInFeature(longitude, latitude, feature)) {
                return [latitude, longitude];
            }
            const point = representativePoint(feature.geometry);
            return point ? [point[1], point[0]] : null;
        }

        function locationOf(record) {
            return [Number(record.latitude), Number(record.longitude)];
        }

        // Count each record once, including boundary points and points without a polygon.
        function overviewGroups(zoom) {
            const selected = municipalitiesByCode.get(municipalitySelect.value)?.boundaryId;
            const scope = municipalityById.has(selected) && zoom > map.getBoundsZoom(provinceLayer.getBounds())
                ? selected : null;
            if (areaCache?.scope === scope) return areaCache.groups;

            const groups = [];
            const remaining = new Set(boreholes);
            function addAreas(features, type) {
                for (const feature of features) {
                    const records = [];
                    for (const record of remaining) {
                        const [lat, lng] = locationOf(record);
                        if (!pointInFeature(lng, lat, feature)) continue;
                        records.push(record);
                        remaining.delete(record);
                    }
                    if (records.length) groups.push({ feature, type, records, position: availabilityPosition(feature, records) });
                }
            }
            if (scope) addAreas(barangays.features.filter(area => area.properties.GID_2 === scope), 'barangay');
            addAreas(municipalities.features, 'municipality');
            for (const record of remaining) groups.push({ position: locationOf(record), records: [record] });
            areaCache = { scope, groups };
            return groups;
        }

        // Work in projected pixels so the spacing stays stable when the map pans.
        // Recheck after merging because a group's new center can approach a neighbor.
        function separateMarkers(groups, zoom, spacing) {
            let pending = groups.filter(group => group.position?.every(Number.isFinite));
            while (pending.length > 1) {
                const grid = new Map();
                const next = [];
                for (const group of pending) {
                    const [lat, lng] = group.position;
                    const { x, y } = map.project({ lat, lng }, zoom);
                    const col = Math.floor(x / spacing);
                    const row = Math.floor(y / spacing);
                    let nearest;
                    let distance = spacing;
                    for (let i = col - 1; i <= col + 1; i++) {
                        for (let j = row - 1; j <= row + 1; j++) {
                            for (const anchor of grid.get(i + ',' + j) || []) {
                                const gap = Math.hypot(anchor.x - x, anchor.y - y);
                                if (gap < distance) {
                                    nearest = anchor;
                                    distance = gap;
                                }
                            }
                        }
                    }
                    if (!nearest) {
                        const key = col + ',' + row;
                        if (!grid.has(key)) grid.set(key, []);
                        grid.get(key).push({ x, y, index: next.length });
                        next.push(group);
                        continue;
                    }
                    const target = next[nearest.index];
                    const weight = group.records.length / (target.records.length + group.records.length);
                    // A combined count no longer represents one administrative boundary.
                    next[nearest.index] = {
                        position: target.position.map((value, axis) => value + (group.position[axis] - value) * weight),
                        records: target.records.concat(group.records)
                    };
                }
                if (next.length === pending.length) break;
                pending = next;
            }
            return pending;
        }

        function countIcon(count, overview) {
            const size = count >= 100 ? 40 : count >= 10 ? 34 : 30;
            return L.divIcon({
                className: overview ? 'gis-data-marker-wrap' : 'sbc-cluster',
                html: '<span class="gis-data-availability-marker"><strong>' + count + '</strong></span>',
                iconSize: [size, size], iconAnchor: [size / 2, size / 2]
            });
        }

        let selectedBoreholeId;

        function openMapPin(record, records) {
            if (distanceMeasure?.handleBoreholeClick(record)) return;
            const position = locationOf(record);
            const targetZoom = (satelliteActive ? satelliteTiles : streetTiles).options.maxNativeZoom;
            const centered = map.getZoom() === targetZoom && map.getCenter().equals(position, 0.0001);
            if (selectedBoreholeId === record.borehole_id && centered) {
                inspectBorehole(record, records);
                return;
            }

            selectedBoreholeId = record.borehole_id;
            map.stop();
            renderMapMarkers();
            const animate = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            map.setView(position, targetZoom, { animate, duration: 0.45 });
        }

        function boreholeSites() {
            const sites = new Map();
            for (const record of boreholes) {
                const position = locationOf(record);
                if (!position.every(Number.isFinite)) continue;
                const key = position.join(',');
                if (!sites.has(key)) sites.set(key, { position, records: [] });
                sites.get(key).records.push(record);
            }
            return sites.values();
        }

        function renderMapMarkers() {
            const zoom = map.getZoom();
            if (!Number.isFinite(zoom)) return;
            const overview = zoom < detailZoom;
            barangayPane.style.opacity = overview ? '0.32' : '1';
            dataKey.hidden = !overview || !boreholes.length;
            boreholeLayer.clearLayers();
            const groups = overview
                ? separateMarkers(overviewGroups(zoom), zoom, zoom >= 10 ? 52 : 42)
                : boreholeSites();

            for (const { position, records, feature, type } of groups) {
                const count = records.length;
                const selected = records.find(record => record.borehole_id === selectedBoreholeId);
                const record = selected || records[0];
                const areaSummary = overview && count > 1;
                const area = feature && (type === 'barangay' ? feature.properties.NAME_3 : feature.properties.NAME_2);
                const title = areaSummary
                    ? (area ? area + ': ' : '') + count + ' boreholes · zoom to area'
                    : (count > 1 ? count + ' boreholes at this location' : record.borehole_code || 'Borehole') +
                        (selected ? ': open record' : ': zoom to location');
                const marker = L.marker(areaSummary ? position : locationOf(record), {
                    pane: areaSummary ? 'availabilityPane' : 'markerPane',
                    icon: count > 1 ? countIcon(count, overview) : pinIcon,
                    zIndexOffset: selected && !overview ? 2000 : 0,
                    keyboard: true, riseOnHover: true, bubblingMouseEvents: false, title
                }).addTo(boreholeLayer);
                if (selected && !overview) marker.getElement()?.classList.add('sbc-pin-selected');
                if (count > 1) marker.bindTooltip(title, { direction: 'top', offset: [0, -16] });

                function activate() {
                    if (areaSummary) {
                        const bounds = L.latLngBounds(records.map(locationOf));
                        const fitZoom = map.getBoundsZoom(bounds, false, [64, 144]);
                        const targetZoom = Math.max(detailZoom, Math.min(detailZoom + 3, fitZoom));
                        map.setView(bounds.getCenter(), targetZoom);
                        return;
                    }
                    openMapPin(record, records);
                }
                marker.on('click', activate);
                marker.on('keydown', event => {
                    if (event.originalEvent.key === ' ') {
                        event.originalEvent.preventDefault();
                        activate();
                    }
                });
            }
        }

        function surfaceMatchesFor(feature, type) {
            const active = window.SBCIS_ACTIVE_INTERPOLATION;
            const surfaceFeatures = active?.surface?.features;
            if (!Array.isArray(surfaceFeatures)) return [];
            const property = type === 'barangay' ? 'GID_3' : 'GID_2';
            const identifier = feature.properties?.[property];
            return surfaceFeatures.filter(surface => {
                if (!window.SbcisInterpolation.hasEstimate(surface)) return false;
                if (identifier) return surface.properties?.[property] === identifier;
                const point = representativePoint(surface.geometry);
                return point && pointInFeature(point[0], point[1], feature);
            });
        }

        function estimatedValueFor(feature, type) {
            return average(surfaceMatchesFor(feature, type).map(surface => surface.properties?.value));
        }

        function supportDistanceFor(feature, type) {
            const distances = surfaceMatchesFor(feature, type)
                .map(surface => surface.properties?.support_distance_km)
                .filter(distance => distance != null && String(distance).trim() !== '')
                .map(Number)
                .filter(distance => Number.isFinite(distance) && distance >= 0);
            return distances.length ? Math.max(...distances) : null;
        }

        function showCapacity(feature, type) {
            selectedCapacityFeature = feature;
            selectedCapacityType = type;
            const props = feature.properties || {};
            const count = boreholesIn(feature).length;
            document.getElementById('gisCapacityScope').textContent = type === 'barangay'
                ? 'Barangay · ' + (props.NAME_2 || 'Southern Leyte') : 'Municipality / City';
            document.getElementById('gisCapacityName').textContent = props.NAME_3 || props.NAME_2 || 'Selected area';
            const countLabel = (count || 'No') + ' mapped borehole' + (count === 1 ? '' : 's');
            const countElement = document.getElementById('gisAreaCount');
            if (countElement) countElement.textContent = countLabel;
            else capacityRecords.textContent = countLabel + ' · View details';
            capacityRecords.hidden = false;
            capacityCard.hidden = false;
        }

    capacityRecords.addEventListener('click', event => {
        if (!selectedCapacityFeature) return;
        openAreaData(selectedCapacityFeature, selectedCapacityType, event.currentTarget);
        });

        function recordCard(borehole) {
            const article = document.createElement('article');
            article.className = 'gis-modal-record';
            const header = document.createElement('div');
            header.className = 'gis-modal-record-header';
            const title = document.createElement('strong');
            title.textContent = borehole.borehole_code || 'Unnamed borehole';
            const coordinates = document.createElement('span');
            coordinates.textContent = borehole.coordinate_text || locationOf(borehole).join(', ');
            header.append(title, coordinates);
            const place = document.createElement('p');
            place.textContent = [borehole.barangay_name, borehole.municipality_name].filter(Boolean).join(', ') || 'Area assigned from coordinates';
            if (borehole.project_name) place.textContent += ' · ' + borehole.project_name;
            const metadata = document.createElement('p');
            metadata.className = 'gis-modal-record-meta';
            metadata.textContent = 'Depth ' + formatMetric(borehole.borehole_depth_m, 'm') + ' · Elevation ' + formatMetric(borehole.elevation_m, 'm');
            const layers = document.createElement('div');
            layers.className = 'gis-modal-layer-list';
            borehole.layers.forEach(layer => {
                const row = document.createElement('div');
                const name = document.createElement('strong');
                name.textContent = 'Layer ' + layer.layer_number + ': ' + (layer.soil_type || 'Unrecorded soil type');
                const values = document.createElement('span');
                values.textContent = depthInterval(layer) + ' · SPT N-value ' +
                    (layer.spt_n_value ?? 'not recorded') + ' · ' + formatMetric(layer.bearing_capacity_kpa, 'kPa');
                row.append(name, values);
                layers.append(row);
            });
            article.append(header, place, metadata, layers);
            return article;
        }

        function renderAreaData(feature, type) {
            selectedDataFeature = feature;
            selectedDataType = type;
            const name = feature.properties?.NAME_3 || feature.properties?.NAME_2 || 'Selected area';
            const municipality = feature.properties?.NAME_2 || 'Southern Leyte';
            const matchingBoreholes = boreholesIn(feature);
            const layers = matchingBoreholes.flatMap(borehole => borehole.layers || []);
            const layerCount = matchingBoreholes.reduce((total, borehole) => total + Number(borehole.layer_count || borehole.layers?.length || 0), 0);


            const estimate = estimatedValueFor(feature, type);
            const supportDistance = supportDistanceFor(feature, type);
            const active = window.SBCIS_ACTIVE_INTERPOLATION;

            document.getElementById('gisDataModalScope').textContent = type === 'barangay' ? 'BARANGAY DATA' : 'MUNICIPALITY / CITY DATA';
            document.getElementById('gisDataModalTitle').textContent = name;
            document.getElementById('gisDataModalLocation').textContent = type === 'barangay' ? municipality + ', Southern Leyte' : 'Southern Leyte';
            document.getElementById('gisDataModalBadge').textContent = 'RECORDS';
            document.getElementById('gisDataModalSource').textContent = window.SBCIS_CATALOGUE_TRUNCATED
                ? 'Partial loaded-map records inside this boundary. Counts reflect loaded records only.'
                : 'Borehole records whose coordinates fall inside this boundary.';
            document.getElementById('modalBoreholeCount').textContent = String(matchingBoreholes.length);
            document.getElementById('modalLayerCount').textContent = String(layerCount);
            document.getElementById('modalEstimatedValue').textContent = estimate === null ?
                'No approved estimated value is available for this area.' :
                formatMetric(estimate, active?.legend?.unit || '') + ' · ' + (active?.method || 'Interpolated surface') +
                (type === 'barangay' ? '' : ' · Average of equally weighted supported barangay estimates') +
                (supportDistance === null ? '' : (type === 'barangay' ? ' · nearest measurement to the prediction point ' : ' · farthest nearest measurement across supported barangays ') + formatMetric(supportDistance, 'km'));
            const records = document.getElementById('gisDataModalRecords');
            records.replaceChildren();
            const sites = new Set(matchingBoreholes.map(row => locationOf(row).join(',')));
            const depths = [...matchingBoreholes.map(row => row.borehole_depth_m), ...layers.map(row => row.depth_to_m)]
                .filter(v => v != null && String(v).trim() && Number.isFinite(Number(v))).map(Number);
            document.getElementById('modalLocationCount').textContent = sites.size.toLocaleString();
            document.getElementById('modalMaxDepth').textContent = depths.length ? Math.max(...depths) + ' m' : '—';
            const add = (parent, tag, label) => {
                const el = document.createElement(tag);
                el.textContent = label;
                parent.append(el);
                return el;
            };
            const soils = [...new Set(layers.map(l => (l.soil_classification || l.soil_type || '').trim()).filter(Boolean))];
            if (soils.length) add(records, 'p', 'Recorded soils · ' + soils.join(', '));
            if (type === 'barangay') {
                const projects = new Set(matchingBoreholes.map(r => r.project_name?.trim()).filter(Boolean));
                add(records, 'strong', projects.size + ' named projects · ' + sites.size + ' distinct GPS locations');
            } else {
                const areas = barangays.features.filter(f => f.properties.GID_2 === feature.properties.GID_2);
                const counts = areas.map(f => [f.properties.NAME_3, matchingBoreholes.filter(b => pointInFeature(Number(b.longitude), Number(b.latitude), f)).length]);
                counts.sort((a,b) => b[1] - a[1] || String(a[0]).localeCompare(String(b[0])));
                const coverage = add(records, 'details', '');
                coverage.className = 'gis-modal-record';
                add(coverage, 'summary', counts.filter(([,n]) => n).length + ' of ' + counts.length + ' barangays with mapped boreholes');
                for (const [label, count] of counts) add(coverage, 'p', label + ' · ' + count);
            }
            if (!matchingBoreholes.length) add(records, 'p', 'No mapped boreholes in this area.');
            const list = add(records, 'details', '');
            list.hidden = !matchingBoreholes.length;
            list.className = 'gis-modal-record';
            add(list, 'summary', 'View records (' + matchingBoreholes.length + ')');
            list.addEventListener('toggle', () => {
                if (!list.open || list.childElementCount > 1) return;
                for (const hole of matchingBoreholes) {
                    const card = recordCard(hole);
                    const button = add(card, 'button', 'View borehole · ' + (hole.borehole_code || 'Record') + '  →');
                    button.type = 'button';
                    button.className = 'gis-reset gis-primary-action';
                    button.addEventListener('click', () => {
                        setDataModal(false);
                        inspectBorehole(hole, matchingBoreholes.filter(other => Number(other.latitude) === Number(hole.latitude) && Number(other.longitude) === Number(hole.longitude)));
                    });
                    list.append(card);
                }
            });
            document.getElementById('gisDataModalEmpty').hidden = true;
        }
        function openAreaData(feature, type) {
            renderAreaData(feature, type);
            setDataModal(true);
        }

        let previousStatus = '', surfaceMessage = '';
        function surfaceFeedback() {
            const viewer = window.SBCIS_INTERPOLATION_VIEWER;
            if (viewer?.visible && !viewer.legend) {
                if (status.textContent !== surfaceMessage) previousStatus = status.textContent;
                surfaceMessage = viewer.busy ? 'Loading interpolation…' : 'No published surface available. Check Map data for details.';
                status.textContent = surfaceMessage;
                status.classList.add('surface-message');
            } else if (status.classList.contains('surface-message')) {
                status.classList.remove('surface-message');
                if (status.textContent === surfaceMessage) status.textContent = previousStatus;
            }
        }
        window.addEventListener('sbcis:interpolation-updated', () => {
            surfaceFeedback();
            if (selectedDataFeature && !dataModal.hidden) renderAreaData(selectedDataFeature, selectedDataType);
            if (selectedCapacityFeature && !capacityCard.hidden) showCapacity(selectedCapacityFeature, selectedCapacityType);
        });

        function setOptions(select, rows, placeholder) {
            select.replaceChildren(new Option(placeholder, ''));
            rows.forEach(row => select.add(new Option(row.name, row.code)));
        }

        function details(type, name, description) {
            document.querySelector('#locationType').textContent = type;
            document.querySelector('#locationName').textContent = name;
            document.querySelector('#locationDescription').textContent = description;
            document.querySelector('#insightAreaName').textContent = name;
            document.querySelector('#insightAreaType').textContent = type === 'PROVINCE' ? 'Province study boundary' : type.toLowerCase();
        }

        function fit(layer, maxZoom = 14) {
            const leftPadding = workspace.classList.contains('explorer-open') && !mobileLayout.matches ? 360 : 24;
            if (layer.getBounds().isValid()) map.fitBounds(layer.getBounds(), {
                paddingTopLeft: [leftPadding, 24], paddingBottomRight: [24, 24], maxZoom
            });
        }

        function selectBoundary(feature, type) {
            const record = type === 'municipality'
                ? municipalitiesByBoundary.get(feature.properties.GID_2)
                : barangaysByBoundary.get(feature.properties.GID_3);
            if (record) {
                type === 'municipality'
                    ? selectMunicipality(record.code, true, false)
                    : selectBarangay(record.code, false);
            } else {
                selection.clearLayers().addData(feature);
                fit(selection, type === 'barangay' ? 17 : 14);
                details('BOUNDARY', feature.properties.NAME_3 || feature.properties.NAME_2, 'This boundary has no confirmed PSGC directory match.');
            }
            showCapacity(feature, type);
        }

        // Resolve clicks from the map coordinate instead of relying on the
        // visually topmost layer. This keeps every colored area clickable.
        map.on('click', event => {
            if (distanceMeasure?.handleMapClick(event)) return;
            const latitude = Number(event.latlng?.lat);
            const longitude = Number(event.latlng?.lng);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;
            const activeMunicipality = municipalitiesByCode.get(municipalitySelect.value);
            if (activeMunicipality?.boundaryId) {
                const barangay = barangays.features.find(feature =>
                    feature.properties?.GID_2 === activeMunicipality.boundaryId && pointInFeature(longitude, latitude, feature));
                if (barangay) {
                    selectBoundary(barangay, 'barangay');
                    return;
                }
            }
            const municipality = municipalities.features.find(feature => pointInFeature(longitude, latitude, feature));
            if (municipality) selectBoundary(municipality, 'municipality');
        });

        function selectMunicipality(code, zoom = true, showDetails = false) {
            municipalitySelect.value = code;
            selection.clearLayers();
            const record = municipalitiesByCode.get(code);
            const feature = record ? municipalityById.get(record.boundaryId) : null;
            const children = directory.barangays.filter(row => row.municipalityCode === code);
            setOptions(barangaySelect, children, record ? 'All barangays' : 'Select a municipality first');
            barangaySelect.disabled = !record;
            selectedMunicipalityBoundary = record?.boundaryId || null;
            styleBarangays();
            if (!record) {
                renderMapMarkers();
                details('PROVINCE', 'Southern Leyte', directory.municipalities.length + ' municipalities / cities, ' + directory.barangays.length + ' barangays. Select a borehole to view its record or an area to see estimates.');
                if (zoom) fit(provinceLayer);
                status.textContent = window.SBCIS_RECORDS_AVAILABLE === false ? 'Soil records unavailable. Location search remains available.' :
                    boreholes.length ? boreholes.length + (window.SBCIS_CATALOGUE_TRUNCATED ? '+' : '') + (boreholes.length === 1 ? ' borehole' : ' boreholes') + ' mapped' :
                    'No verified boreholes are currently available within Southern Leyte';
                return;
            }
            if (feature) {
                selection.addData(feature);
                renderMapMarkers();
                if (zoom) fit(selection);
            } else {
                renderMapMarkers();
                if (zoom) fit(provinceLayer);
            }
            details('MUNICIPALITY / CITY', record.name, children.length + ' barangays. Select a borehole to view its record or an area to see estimates.');
            status.textContent = record.name + (feature ? ' selected · View details for borehole records' : ' — boundary unavailable');
            if (feature && showDetails) showCapacity(feature, 'municipality');
        }

        function selectBarangay(code, showDetails = false) {
            const record = barangaysByCode.get(code);
            if (!record) { selectMunicipality(municipalitySelect.value); return; }
            selectMunicipality(record.municipalityCode, false);
            barangaySelect.value = code;
            const feature = barangayById.get(record.boundaryId);
            if (feature) {
                selection.clearLayers().addData(feature).bringToFront();
                fit(selection, 17);
            } else {
                const parent = municipalityById.get(municipalitiesByCode.get(record.municipalityCode)?.boundaryId);
                fit(parent ? L.geoJSON(parent) : provinceLayer);
            }
            details('BARANGAY', record.name, record.municipalityName + ', Southern Leyte. Click the highlighted area to view data.');
            status.textContent = record.name + ' — ' + record.municipalityName + (feature ? ' selected' : ' (boundary unavailable)');
            if (feature && showDetails) showCapacity(feature, 'barangay');
        }

        let searchRequest = null;
        let searchTimer = null;
        function renderSearch(remoteBoreholes = null) {
            results.replaceChildren();
            const term = search.value.trim().toLocaleLowerCase();
            if (remoteBoreholes === null) {
                if (typeof clearTimeout === 'function') clearTimeout(searchTimer);
                searchRequest?.abort();
            }
            if (!term) return;
            if (remoteBoreholes === null && window.SBCIS_CATALOGUE_TRUNCATED && window.SBCIS_BOREHOLE_ENDPOINT) {
                searchTimer = window.setTimeout(async () => {
                    searchRequest = new AbortController();
                    try {
                        const response = await fetch(`${window.SBCIS_BOREHOLE_ENDPOINT}?bbox=-180,-90,180,90&limit=30&search=${encodeURIComponent(term)}`, { signal: searchRequest.signal, cache: 'no-store' });
                        if (!response.ok) throw new Error('Search unavailable');
                        const payload = await response.json();
                        if (search.value.trim().toLocaleLowerCase() === term) renderSearch(payload.records || []);
                    } catch (error) {
                        if (error.name !== 'AbortError') status.textContent = 'Server search unavailable. Current results contain loaded records only.';
                    }
                }, 250);
            }
            const locationMatches = [...directory.municipalities, ...directory.barangays].filter(row =>
                (row.name + ' ' + (row.municipalityName || '') + ' ' + row.code).toLocaleLowerCase().includes(term));
            const boreholeMatches = (Array.isArray(remoteBoreholes) ? remoteBoreholes : boreholes).filter(borehole =>
                String(borehole.borehole_code || '').toLocaleLowerCase().includes(term));
            const count = document.createElement('p');
            const total = locationMatches.length + boreholeMatches.length;
            count.textContent = total ? total + ' result' + (total === 1 ? '' : 's') + ' found' +
                (total > 30 ? '; showing first 30. Refine your search.' : '.') : 'No location or Borehole ID found. Try another name.';
            results.append(count);
            boreholeMatches.slice(0, 10).forEach(borehole => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = `${borehole.borehole_code || 'Borehole'} — ${[borehole.barangay_name, borehole.municipality_name].filter(Boolean).join(', ') || 'Southern Leyte'}`;
                button.addEventListener('click', () => {
                    results.replaceChildren();
                    setExplorer(false, true);
                    focusBorehole(borehole);
                });
                results.append(button);
            });
            locationMatches.slice(0, Math.max(0, 30 - boreholeMatches.length)).forEach(row => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = row.name + ' — ' + (row.municipalityName || 'Municipality / City');
                button.addEventListener('click', () => {
                    row.municipalityCode ? selectBarangay(row.code, true) : selectMunicipality(row.code, true, true);
                    results.replaceChildren();
                    search.value = '';
                    setExplorer(false, true);
                });
                results.append(button);
            });
        }

        setOptions(municipalitySelect, directory.municipalities, 'All municipalities / cities');
        municipalitySelect.disabled = search.disabled = reset.disabled = quickReset.disabled = false;
        municipalitySelect.addEventListener('change', () => selectMunicipality(municipalitySelect.value, true, Boolean(municipalitySelect.value)));
        barangaySelect.addEventListener('change', () => {
            selectBarangay(barangaySelect.value, Boolean(barangaySelect.value));
            if (barangaySelect.value) setExplorer(false, true);
        });
        search.addEventListener('input', () => renderSearch());
        const resetView = () => {
            selectedBoreholeId = undefined;
            distanceMeasure?.close();
            if (window.SBCIS_INTERPOLATION_VIEWER?.visible) surfaceToggle.click();
            search.value = '';
            results.replaceChildren();
            setDataModal(false);
            capacityCard.hidden = true;
            selectedCapacityFeature = null;
            selectedCapacityType = null;
            selectMunicipality('');
        };
        reset.addEventListener('click', resetView);
        quickReset.addEventListener('click', resetView);
        new ResizeObserver(() => map.invalidateSize()).observe(document.querySelector('#gisMap'));
        if (surfaceToggle) try {
            if (!window.SbcisInterpolation) throw new Error('Estimate controls unavailable');
            const interpolationViewer = new window.SbcisInterpolation(map, {
                base: window.SBCIS_MAP_BASE || '../',
                geometry: barangays
            });
            window.SBCIS_INTERPOLATION_VIEWER = interpolationViewer;
            surfaceToggle?.addEventListener('click', () => {
                const visible = surfaceToggle.getAttribute('aria-pressed') !== 'true';
                interpolationViewer.setVisible(visible);
                surfaceFeedback();
                surfaceToggle.setAttribute('aria-pressed', String(visible));
                surfaceToggle.setAttribute('aria-label', visible ? 'Hide interpolation colors' : 'Show interpolation colors');
                surfaceToggle.title = surfaceToggle.getAttribute('aria-label');
                document.querySelector('[data-surface-key]').hidden = !visible;
                surfaceToggle.querySelector('span').textContent = visible ? 'Surface' : 'Show surface';
                document.querySelector('.gis-surface-legend').hidden = !visible;
            });
        } catch (error) {
            const estimateStatus = document.querySelector('#gisInterpolation [data-interpolation="status"]');
            if (estimateStatus) estimateStatus.textContent = 'Interpolated data is currently unavailable. The boundary map remains usable.';
            console.error('SBCIS interpolation initialization:', error);
        }
        selectMunicipality('');
        if (window.SbcisDistanceMeasure) {
            distanceMeasure = new window.SbcisDistanceMeasure(map, {
                root: document.getElementById('gisMeasurePanel'),
                toggle: document.getElementById('toggleMeasure'),
                records: () => boreholes,
                boundary: province,
                onOpen: () => {
                    setExplorer(false);
                    setInsights(false);
                    setDataModal(false);
                    capacityCard.hidden = true;
                }
            });
            explorerToggle.addEventListener('click', () => distanceMeasure.close());
            insightsToggle.addEventListener('click', () => distanceMeasure.close());
        }
        const query = new URLSearchParams(window.location.search);
        if (query.has('barangay')) selectBarangay(query.get('barangay'), true);
        else if (query.has('municipality')) selectMunicipality(query.get('municipality'), true, true);
        else if (query.get('borehole')) {
            const borehole = boreholes.find(record => String(record.borehole_code || '').toLocaleLowerCase() === query.get('borehole').toLocaleLowerCase());
            if (borehole) focusBorehole(borehole);
        }
        if (query.get('q')) { setExplorer(true); search.value = query.get('q'); renderSearch(); }
    } catch (error) {
        status.textContent = error.message || 'Unable to load the map. Please retry.';
        status.classList.add('is-error');
        document.querySelector('#locationDescription').textContent = 'Map data could not be loaded.';
        retry.hidden = false;
    }
});
