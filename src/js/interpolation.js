// Server-owned measurement bands for published estimates.
window.SBCIS_BEARING_CAPACITY = {
    classify(value, classes = window.SBCIS_BEARING_CAPACITY_CLASSES || []) {
        if (value === null || value === undefined || String(value).trim() === '' ||
            !['number', 'string'].includes(typeof value)) return null;
        const numeric = Number(value);
        if (!Number.isFinite(numeric)) return null;
        return classes.find(item =>
            (item.min === null || (['very_low', 'low'].includes(item.key)
                ? numeric >= Number(item.min) : numeric > Number(item.min))) &&
            (item.max === null || (item.key === 'very_low'
                ? numeric < Number(item.max) : numeric <= Number(item.max)))
        ) || null;
    },
    boreholeValue(borehole) {
        // Preserve the existing first-layer measurement; do not average
        // different depths or replace missing measurements with surface estimates.
        return borehole.layers?.[0]?.bearing_capacity_kpa ?? null;
    },
    boreholeClass(borehole) {
        return this.classify(this.boreholeValue(borehole)) || window.SBCIS_UNKNOWN_BEARING_CAPACITY;
    }
};

// Public/embed pages view only published server results. Admin actions remain authenticated server operations.
class SbcisInterpolation {
    constructor(map, options = {}) {
        this.map = map;
        this.root = options.root || document.querySelector('#gisInterpolation');
        this.base = options.base || '../';
        this.admin = this.root.dataset.mode === 'admin';
        // Keep Window as the receiver. Detached native fetch throws in Chrome.
        this.fetcher = options.fetcher || ((url, init) => window.fetch(url, init));
        this.geometry = options.geometry || null;
        this.requestId = 0;
        this.siteSelector = globalThis.document?.getElementById?.('siteModel');
        if (this.siteSelector) {
            this.siteModels = JSON.parse(document.getElementById('siteModels').textContent);
            this.siteSelector.onchange = () => this.refresh();
        }
        this.listeners = [];
        this.destroyed = false;
        this.busy = false;
        this.pane = map.createPane('interpolationPane');
        Object.assign(this.pane.style, { zIndex: '350', pointerEvents: 'none' });
        this.panelToggle = this.element('surface-toggle');
        this.panelOpacity = this.element('panel-opacity-input');
        this.panelOpacityValue = this.element('panel-opacity-value');
        if (typeof document !== 'undefined') {
            this.opacityInput = document.querySelector('#gisEstimateOpacity');
            this.opacityOutput = document.querySelector('#gisEstimateOpacityValue');
            this.floatingLegend = document.querySelector('#gisSurfaceLegend');
            this.toolbarToggle = document.querySelector('#toggleSurface');
        }
        this.setVisible(false);
        this.setOpacity(this.opacityInput?.value || 40);
        if (this.opacityInput) this.on(this.opacityInput, 'input', () => this.setOpacity(this.opacityInput.value));
        if (this.panelOpacity) this.on(this.panelOpacity, 'input', () => this.setOpacity(this.panelOpacity.value));
        if (this.panelToggle && this.toolbarToggle) this.on(this.panelToggle, 'click', () => {
            if (!this.legend) return;
            this.toolbarToggle.click();
            if (this.visible && window.matchMedia?.('(max-width: 760px)').matches) {
                document.querySelector('#closeInsights')?.click();
            }
        });
        this.layer = L.geoJSON(null, {
            pane: 'interpolationPane',
            interactive: false,
            filter: feature => SbcisInterpolation.hasEstimate(feature),
            style: feature => ({
                stroke: false,
                fillColor: this.surfaceColor(feature.properties.value),
                fillOpacity: 1
            })
        }).addTo(map);
        if (this.admin) {
            this.on(this.element('regenerate'), 'click', () => this.refresh(true));
            this.on(this.element('retry'), 'click', () => this.refresh());
        }
        this.on(window, 'focus', () => { if (!this.busy) this.refresh(); });
        map.once('unload', () => this.destroy());
        this.refresh();
    }

    element(name) { return this.root.querySelector('[data-interpolation="' + name + '"]'); }

    on(element, event, handler) {
        element.addEventListener(event, handler);
        this.listeners.push(() => element.removeEventListener(event, handler));
    }

    async request(action, signal) {
        if (action === 'result' && this.siteSelector) {
            const model = this.siteModels[this.siteSelector.value];
            const quality=document.getElementById('siteQuality');
            if (quality) quality.textContent = model.sites.length+' project sites · '+model.surface_values.length+
                ' barangays · Leave-one-out MAE '+model.validation.mae+' kPa · RMSE '+model.validation.rmse+' kPa';
            return {status:'current',result:{...model}};
        }
        const regenerate = action === 'regenerate';
        const response = await this.fetcher(this.base + 'app/Controllers/interpolation.php?action=' + action, {
            method: regenerate ? 'POST' : 'GET',
            signal,
            cache: 'no-store',
            credentials: 'same-origin',
            headers: regenerate ? { 'X-CSRF-Token': this.root.dataset.csrf || '' } : {}
        });
        if (!response.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Interpolation endpoint returned non-JSON (HTTP ' + response.status + ').');
        }
        const data = await response.json();
        if (!response.ok) {
            const error = new Error('Interpolation request failed (HTTP ' + response.status + ', ' + data.status + ').');
            error.status = data.status;
            throw error;
        }
        return data;
    }

    async refresh(regenerate = false) {
        if (this.destroyed || (regenerate && (!this.admin || this.busy))) return;
        const id = ++this.requestId;
        this.abort?.abort();
        this.abort = new AbortController();
        this.busy = true;
        if (typeof clearTimeout === 'function') clearTimeout(this.pollTimer);
        this.clearPublication();
        this.element('legend').textContent = 'No approved estimated surface is displayed.';
        this.element('scale').hidden = true;
        this.element('ticks').hidden = true;
        this.show('loading');
        try {
            if (this.admin) {
                const status = await this.request(regenerate ? 'regenerate' : 'status', this.abort.signal);
                if (id !== this.requestId || this.destroyed) return;
                if (!['current', 'needs_regeneration', 'no_data', 'insufficient_data', 'pending_configuration', 'generation_failed', 'review_required', 'validation_failed', 'generating', 'generation_interrupted'].includes(status.status) ||
                    !Number.isInteger(status.eligible_count) || !Number.isInteger(status.excluded_count)) {
                    throw new Error('Invalid interpolation management response.');
                }
                this.show(status.status, status);
            }
            const data = await this.request('result', this.abort.signal);
            if (id !== this.requestId || this.destroyed) return;
            if (data.status === 'current') {
                const result = data.result;
                const surface = this.materializeSurface(result);
                if (!result || surface?.type !== 'FeatureCollection' || !Array.isArray(surface.features) ||
                    !Number.isFinite(result.legend?.min) || !Number.isFinite(result.legend?.max) || result.legend.min > result.legend.max ||
                    typeof result.legend.unit !== 'string') throw new Error('Invalid published interpolation result.');
                this.legend = result.legend;
                this.colorScale = this.createColorScale(result.legend);
                result.surface = surface;
                window.SBCIS_ACTIVE_INTERPOLATION = result;
                this.layer.addData(result.surface);
                this.element('method').textContent = result.method;
                const methodSection = this.element('method-section');
                if (methodSection) methodSection.hidden = false;
                const generated = result.generated_at ? new Date(result.generated_at) : null;
                const generatedLabel = this.element('generated');
                generatedLabel.hidden = false;
                generatedLabel.textContent = generated && !Number.isNaN(generated.valueOf())
                    ? 'Updated ' + generated.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })
                    : 'Current published model';
                const features = result.surface.features;
                const inputCount = SbcisInterpolation.measurementLocationCount(features);
                this.element('observations').textContent = inputCount === null ? '—' : this.number(inputCount);
                const supported = features.filter(SbcisInterpolation.hasEstimate).length;
                this.element('coverage').textContent = supported + ' barangay' + (supported === 1 ? '' : 's');
                this.element('output-range').textContent = this.number(result.legend.min) + '–' + this.number(result.legend.max) + ' ' + result.legend.unit;
                this.element('legend').textContent = (result.publication_mode === 'qa' ? 'LOCAL QA — invented measurements. ' : '') + 'Surface range: ' + this.number(result.legend.min) + '–' +
                    this.number(result.legend.max) + ' ' + result.legend.unit + '.';
                this.element('scale').hidden = false;
                this.setTicks(result.legend);
                this.updateFloatingLegend(result.legend);
                const bands = this.element('bands');
                const bandsSection = this.element('bands-section');
                if (bands && bandsSection && typeof document !== 'undefined') {
                    this.renderBands(bands, result.legend);
                    bandsSection.hidden = false;
                }
                this.updateSurfaceControls();
                if (typeof window.dispatchEvent === 'function' && typeof CustomEvent === 'function') {
                    window.dispatchEvent(new CustomEvent('sbcis:interpolation-updated', { detail: result }));
                }
                if (!this.admin) this.show('current', result);
            } else if (!['unavailable', 'outdated'].includes(data.status)) {
                throw new Error('Invalid interpolation result state.');
            } else if (!this.admin) {
                this.clearPublication();
                this.show(data.status);
            }
        } catch (error) {
            if (id !== this.requestId || this.destroyed || error.name === 'AbortError') return;
            console.error('SBCIS interpolation:', error);
            this.clearPublication();
            this.show(['unauthorized', 'forbidden', 'generating'].includes(error.status) ? error.status : 'system_error');
        } finally {
            if (id === this.requestId) {
                this.busy = false;
                if (!this.legend && typeof CustomEvent === 'function') window.dispatchEvent?.(new CustomEvent('sbcis:interpolation-updated', { detail: null }));
                if (this.admin) {
                    this.element('regenerate').disabled = ['generating', 'review_required'].includes(this.root.dataset.state);
                    this.element('retry').disabled = false;
                    if (this.root.dataset.state === 'generating') this.pollTimer = window.setTimeout(() => this.refresh(), 5000);
                }
            }
        }
    }

    clearPublication() {
        this.layer.clearLayers();
        this.legend = null;
        this.colorScale = null;
        window.SBCIS_ACTIVE_INTERPOLATION = null;
        for (const name of ['observations', 'coverage', 'output-range']) this.element(name).textContent = '—';
        this.element('generated').hidden = true;
        for (const name of ['bands-section', 'method-section']) {
            const section = this.element(name);
            if (section) section.hidden = true;
        }
        if (this.floatingLegend) this.floatingLegend.hidden = true;
        this.updateSurfaceControls();
        if (typeof window.dispatchEvent === 'function' && typeof CustomEvent === 'function') {
            window.dispatchEvent(new CustomEvent('sbcis:interpolation-updated', { detail: null }));
        }
    }

    setTicks(legend) {
        const ticks = this.element('ticks');
        ticks.textContent = this.number(legend.min) + ' ' + legend.unit + ' — ' +
            this.number(legend.max) + ' ' + legend.unit;
        ticks.hidden = false;
    }

    updateFloatingLegend(legend) {
        if (typeof document === 'undefined') return;
        const card = document.querySelector('#gisSurfaceLegend');
        const min = document.querySelector('#gisSurfaceLegendMin');
        const max = document.querySelector('#gisSurfaceLegendMax');
        const unit = document.querySelector('#gisSurfaceLegendUnit');
        const gradient = document.querySelector('#gisSurfaceGradient');
        if (!card || !min || !max || !unit || !gradient) return;
        min.textContent = this.number(legend.min);
        max.textContent = this.number(legend.max) + ' ' + legend.unit;
        unit.textContent = 'Published range · ' + legend.unit;
        gradient.style.background = 'none';
        gradient.classList.add('gis-category-legend');
        this.renderBands(gradient, legend);
        card.hidden = !this.visible;
    }

    renderBands(container, legend) {
        SbcisInterpolation.renderBands(container, legend);
    }

    static renderBands(container, legend) {
        container.replaceChildren();
        const bands = [...(legend.classes || []), { key: 'unsupported', label: 'No estimate' }];
        for (const band of bands) {
            const row = document.createElement('div');
            const swatch = document.createElement('i');
            swatch.setAttribute('aria-hidden', 'true');
            swatch.style.backgroundColor = band.color || 'transparent';
            if (!band.color) swatch.className = 'gis-no-estimate-key';
            const label = document.createElement('span');
            label.textContent = band.range ? `${band.label} · ${band.range} ${legend.unit}` : band.label;
            row.append(swatch, label);
            container.append(row);
        }
    }

    setOpacity(value) {
        const percent = Number(value);
        if (!Number.isFinite(percent)) return;
        const opacity = Math.max(0, Math.min(100, percent));
        this.pane.style.opacity = String(opacity / 100);
        for (const output of [this.opacityOutput, this.panelOpacityValue]) {
            if (output) output.textContent = opacity + '%';
        }
        for (const input of [this.opacityInput, this.panelOpacity]) {
            if (!input) continue;
            input.value = String(opacity);
            input.setAttribute('aria-valuetext', opacity + '%');
        }
    }

    setVisible(visible) {
        this.visible = visible;
        this.pane.style.display = visible ? '' : 'none';
        if (this.floatingLegend) this.floatingLegend.hidden = !visible || !this.legend;
        this.updateSurfaceControls();
    }

    updateSurfaceControls() {
        const available = Boolean(this.legend);
        const showing = available && this.visible;
        if (this.panelToggle) {
            this.panelToggle.disabled = !available || !this.toolbarToggle;
            this.panelToggle.setAttribute('aria-pressed', String(showing));
            this.panelToggle.textContent = showing ? 'Hide surface' : 'Show surface on map';
        }
        const opacity = this.element('panel-opacity');
        if (opacity) opacity.hidden = !showing;
    }

    static measurementLocationCount(features) {
        const count = features.find(feature => feature.properties?.observation_count != null)?.properties.observation_count;
        const numeric = Number(count);
        return count != null && String(count).trim() !== '' && Number.isInteger(numeric) && numeric >= 0 ? numeric : null;
    }

    static hasEstimate(feature) {
        const value = feature.properties?.value;
        return value != null && String(value).trim() !== '' && Number.isFinite(Number(value));
    }

    createColorScale(legend) {
        const classes = Array.isArray(legend?.classes) ? legend.classes : [];
        if (!classes.length) return null;
        return value => this.classification(value, classes)?.color || '#d9e2dd';
    }

    materializeSurface(result) {
        if (result?.surface?.type === 'FeatureCollection') return result.surface;
        if (!Array.isArray(result?.surface_values) || this.geometry?.type !== 'FeatureCollection') return null;
        const values = new Map(result.surface_values.map(item => [item.boundary_id, item]));
        return {
            type: 'FeatureCollection',
            features: this.geometry.features.filter(feature => values.has(feature.properties?.GID_3)).map(feature => ({
                ...feature,
                properties: { ...(feature.properties || {}), ...values.get(feature.properties.GID_3) }
            }))
        };
    }

    classification(value, classes = this.legend?.classes || []) {
        return window.SBCIS_BEARING_CAPACITY.classify(value, classes);
    }

    surfaceColor(value) {
        const numeric = Number(value);
        if (this.colorScale && Number.isFinite(numeric)) return this.colorScale(numeric);
        return Number.isFinite(numeric) ? '#28745d' : '#d9e2dd';
    }

    number(value) {
        return Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 });
    }

    variableLabel(variable) {
        const labels = { bearing_capacity_kpa: 'Bearing capacity', spt_n_value: 'SPT N-value' };
        return labels[variable] || 'Not configured';
    }

    reasonLabel(reason) {
        const labels = {
            outside_study_boundary: 'Outside Southern Leyte',
            invalid_coordinates: 'Invalid coordinates',
            no_observation: 'No soil observation',
            variable_not_selected: 'Measurement not configured',
            null_measurement: 'Missing measurement',
            invalid_measurement: 'Invalid measurement',
            invalid_depth_interval: 'Invalid depth interval',
            non_field_record: 'Unverified record provenance',
            deeper_layer_not_selected: 'Deeper layer not selected',
            conflicting_coordinates: 'Observations at conflicting coordinates'
        };
        return labels[reason] || reason.replaceAll('_', ' ');
    }

    show(status, data = null) {
        this.root.dataset.state = status;
        this.root.setAttribute('aria-busy', String(status === 'loading'));
        const labels = {
            loading: 'Checking data', current: 'Current interpolation surface', unavailable: 'Interpolation unavailable',
            outdated: 'Update required', needs_regeneration: 'Update required', no_data: 'No verified source data',
            insufficient_data: 'Insufficient measurements', pending_configuration: 'Configuration required',
            generation_failed: 'Generation unsuccessful', review_required: 'Scientific review required',
            validation_failed: 'Publication checks failed', unauthorized: 'Sign-in required', forbidden: 'Page refresh required',
            system_error: 'Service unavailable', generating: 'Generation running', generation_interrupted: 'Generation interrupted'
        };
        this.element('state-label').textContent = labels[status] || labels.system_error;
        if (status === 'loading' || status === 'system_error') {
            this.element('scale').hidden = true;
            this.element('ticks').hidden = true;
        }
        if (!this.admin) {
            const countText = typeof document === 'undefined' ? '' : (document.querySelector('#visibleBoreholeCount')?.textContent || '');
            const noVisiblePoints = countText === '0';
            this.element('status').textContent = status === 'current' ?
                'The latest published estimate is available to display.' :
                status === 'loading' ? 'Loading the latest approved interpolation...' :
                noVisiblePoints ? 'No borehole measurements are available for interpolation.' :
                'No current interpolation is available. Borehole records remain accessible on the map.';
            return;
        }
        const messages = {
            loading: 'Checking interpolation readiness and publication status...',
            current: 'Published from the latest source records.',
            needs_regeneration: 'Source records changed. Update the surface.',
            no_data: 'No valid records are available for interpolation.',
            insufficient_data: 'Not enough valid measurement locations are available.',
            pending_configuration: 'An approved measurement, depth policy, method and coverage policy are still required.',
            review_required: 'Review conflicting values or depth intervals at shared coordinates and any locations outside the province before updating the surface.',
            validation_failed: 'Exact-location reproduction failed. Check the inputs and calculation before retrying.',
            generation_failed: 'Generation failed. Any previous result has been retained separately.',
            generating: 'A worker is preparing the surface. Status refreshes automatically.',
            generation_interrupted: 'The previous worker stopped before completing. Select Update surface to retry; no active worker holds the lease.',
            unauthorized: 'Your session has expired. Sign in again.',
            forbidden: 'Reload this admin page before retrying.',
            system_error: 'The interpolation service could not be reached or returned an error. Please retry.'
        };
        this.element('status').textContent = messages[status] || messages.system_error;
        this.element('regenerate').disabled = status === 'loading' || status === 'generating';
        this.element('retry').disabled = status === 'loading';
        this.element('counts').textContent = data ? [
            `${data.eligible_count} usable ${data.eligible_count === 1 ? 'point' : 'points'}`,
            data.consolidated_count && `${data.consolidated_count} matching observations consolidated`,
            data.conflicting_coordinate_group_count && `${data.conflicting_coordinate_group_count} ${data.conflicting_coordinate_group_count === 1 ? 'location needs' : 'locations need'} review`,
            data.excluded_count && `${data.excluded_count} layer observations not used`
        ].filter(Boolean).join(', ') + '.' : '';
        this.element('reasons').textContent = data ? Object.entries(data.exclusion_reasons || {})
            .map(([reason, count]) => this.reasonLabel(reason) + ': ' + count).join('; ') : '';
        this.element('metadata').textContent = data ? 'Measurement: ' + this.variableLabel(data.variable) +
            '. Method: ' + (data.method || 'not approved') + '. Last generated: ' + (data.last_generated_at || 'never') +
            (data.published_outdated ? ' (outdated; hidden from public map)' : '') +
            '. Last checked: ' + (data.last_attempt_at || 'never') + '. Source version: ' + data.source_hash : '';
        this.element('admin').textContent = data?.outside_borehole_count ?
            data.outside_borehole_count + ' borehole(s) are outside the province boundary and quarantined from interpolation.' :
            (data?.publication_review?.reasons || []).join(' ');
        if (status === 'review_required') this.element('regenerate').disabled = true;
        const validation = data?.validation;
        this.element('validation').textContent = validation ?
            'Leave-one-out validation (' + validation.sample_count +
            (validation.sampled ? ' of ' + validation.population_count : '') + ' points): MAE ' + this.number(validation.mae) +
            ' kPa; RMSE ' + this.number(validation.rmse) + ' kPa; bias ' + this.number(validation.bias) +
            ' kPa; spatial span ' + this.number(validation.spatial_span_km) + ' km. Exact-location maximum error: ' + this.number(validation.exact_location_max_error) + ' kPa.' :
            'Validation metrics will be available after a valid surface is generated.';
    }

    destroy() {
        if (typeof clearTimeout === 'function') clearTimeout(this.pollTimer);
        this.destroyed = true;
        this.requestId++;
        this.abort?.abort();
        this.layer.clearLayers();
        this.layer.remove();
        this.listeners.forEach(remove => remove());
        this.listeners = [];
    }
}

if (typeof module !== 'undefined' && module.exports) module.exports = SbcisInterpolation;
else window.SbcisInterpolation = SbcisInterpolation;
