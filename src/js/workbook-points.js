(() => {
    const rows = window.SBCIS_SOURCE_POINTS;
    if (!rows?.length || !window.L) return;
    // Restrict the visual correction to the supplied coastal sites. Never buffer the entire coastline.
    const coast = [[10.2044444444,125.0938888889],[10.198780,124.981908],[10.198760,124.981861]];
    const bridges = [[10.310056,124.976751],[10.310079,124.976535]];
    const matches = (points, pair) => points.some(p => Math.abs(p[0]-pair[0]) < 1e-8 && Math.abs(p[1]-pair[1]) < 1e-8);
    function adjustRing(ring, point) {
        if (!ring.length) return;
        if (Array.isArray(ring[0])) {
            ring.forEach(part => adjustRing(part, point));
            return;
        }
        const p = L.CRS.EPSG3857.project(L.latLng(point));
        const project = ll => L.CRS.EPSG3857.project(ll);
        let best = 52, index, edge;
        for (let i = 0; i < ring.length; i++) {
            const a = project(ring[i]), b = project(ring[(i+1)%ring.length]);
            const nearest = L.LineUtil.closestPointOnSegment(p,a,b);
            const distance = nearest.distanceTo(p);
            if (distance < best) {
                best = distance;
                index = i;
                edge = nearest;
            }
        }
        if (index === undefined || best < 1) return;
        const dx = p.x-edge.x, dy = p.y-edge.y;
        const toLatLng = (x,y) => L.CRS.EPSG3857.unproject(L.point(x,y));
        const margin = point === coast[1] ? 11 : 5;

        const a = project(ring[index]), b = project(ring[(index+1)%ring.length]);
        const shoulder = end => edge.add(end.subtract(edge).multiplyBy(Math.min(1,65/Math.max(1,end.distanceTo(edge)))));
        const left = shoulder(a), right = shoulder(b);
        const offset = end => {
            const shift = end.subtract(edge).multiplyBy(Math.min(0.5,12/Math.max(1,end.distanceTo(edge))));
            return toLatLng(p.x+dx*margin/best+shift.x,p.y+dy*margin/best+shift.y);
        };
        ring.splice(index+1,0,toLatLng(left.x,left.y),offset(a),offset(b),toLatLng(right.x,right.y));
    }
    const clean = value => String(value ?? '').trim().replace(/^(\d+)\.\.(\d+)$/, '$1.$2').replace(/^(\d+\.\d+)\.$/, '$1');
    const coordinates = row => [clean(row.latitude_raw), clean(row.longitude_raw)];
    // Register local workbook sites before the main GIS creates clusters and selection handlers.
    const catalogue = window.SBCIS_BOREHOLES;
    const localSites = new Map();
    if (Array.isArray(catalogue)) {
        const ids = new Set(catalogue.map(record => Number(record.borehole_id)));
        for (const row of rows) {
            const position = coordinates(row).map(Number);
            const timba = row.source_sheet?.trim().toLowerCase() === 'malitbog' &&
                row.barangay?.trim().toLowerCase() === 'timba' &&
                /^BH-0?[12]$/i.test(row.borehole_label?.trim()) &&
                Math.hypot((position[0]-10.19876)*111320,(position[1]-124.98188)*109560) <= 6;
            if (!timba && !matches(bridges,position) && !matches([coast[0]],position)) continue;
            const id = Number(row.borehole_id);
            localSites.set(id, position);
            if (ids.has(id)) continue;
            ids.add(id);
            catalogue.push({...row,borehole_id:id,borehole_code:row.borehole_label,
                municipality_name:row.source_sheet,barangay_name:row.barangay,
                latitude:position[0],longitude:position[1],coordinate_text:coordinates(row).join(', '),layer_count:row.layers?.length || 0});
        }
    }
    L.Map.addInitHook(function () {
        const map = this;
        if (map.getContainer().id !== 'gisMap') return;
        map.on('layeradd', ({layer}) => {
            if (!(layer instanceof L.Polygon) || !['provinceBoundaryPane','municipalityBoundaryPane','barangayBoundaryPane'].includes(layer.options.pane)) return;
            const rings = layer.getLatLngs();
            const props = layer.feature?.properties;
            const targets = layer.options.pane === 'provinceBoundaryPane' ? coast :
                coast.filter((point,i) => props?.NAME_2 === (i ? 'Malitbog' : 'Liloan') &&
                    (!props.NAME_3 || props.NAME_3 === (i ? 'Timba' : 'Ilag')));
            if (!targets.length) return;
            // The two Timba pins are five metres apart. Use one shared shoulder.
            if (targets.includes(coast[0])) adjustRing(rings, coast[0]);
            if (targets.includes(coast[1])) adjustRing(rings, coast[1]);
            layer.setLatLngs(rings);
            if (layer.feature?.geometry) layer.feature.geometry = layer.toGeoJSON(false).geometry;
        });
        map.whenReady(() => {
            const panel = document.createElement('details');
            panel.style.cssText = 'background:white;color:#183e32;padding:10px;border-radius:10px;width:min(295px,78vw);max-height:40vh;overflow:auto;font:14px/1.5 system-ui';
            const title = document.createElement('summary');
            title.style.cursor = 'pointer';
            panel.append(title);
            L.DomEvent.disableClickPropagation(panel);
            L.DomEvent.disableScrollPropagation(panel);
            const control = L.control({position:'bottomleft'});
            control.onAdd = () => panel;
            control.addTo(map);
            panel.style.marginBottom = "54px";
            panel.style.boxSizing = "border-box";
            panel.style.maxHeight = "min(40vh, max(88px, 100dvh - 310px))";
            panel.style.overscrollBehavior = "contain";
            let mapped = 0;
            for (const row of rows) {
                const label = [row.source_sheet, row.barangay, row.borehole_label, '#' + row.borehole_id].filter(Boolean).join(' · ');
                const pair = coordinates(row);
                const item = document.createElement('button');
                item.type = 'button';
                item.style.cssText = 'display:block;text-align:left;width:100%;padding:10px 4px;border:0;border-top:1px solid #dae6df;background:white;color:#704000;font:inherit';
                panel.append(item);
                if (!pair.every(v => /^-?\d+(\.\d+)?$/.test(v)) || Math.abs(+pair[0]) > 85 || Math.abs(+pair[1]) > 180) {
                    item.textContent = label + ' — Missing or unreadable coordinates';
                    item.disabled = true;
                    continue;
                }
                const position = pair.map(Number);
                if (localSites.has(Number(row.borehole_id))) {
                    item.textContent = label + ' — ' + pair.join(', ');
                    item.style.color = '#09674e';
                    item.addEventListener('click', () => {
                        panel.open = false;
                        map.setView(position, Math.min(19,map.getMaxZoom()), {animate:false});
                    });
                    mapped++;
                    continue;
                }
                const color = '#ffbf32';
                const icon = L.divIcon({
                    className:'workbook-site',
                    iconSize:[34,34], iconAnchor:[17,17],
                    html:'<span style="display:block;margin:8px;width:18px;height:18px;box-sizing:border-box;background:'+color+';border:2px solid white;border-radius:50%;box-shadow:0 0 0 1px #15372e,0 2px 5px #0005"></span>'
                });
                const marker = L.marker(position, {icon, title:label, alt:label, bubblingMouseEvents:false, riseOnHover:true}).addTo(map);
                const status = 'Boundary review required';
                item.textContent = label + ' — ' + status + ' · ' + pair.join(', ');
                const focusSite = () => {
                    panel.open = false;
                    map.closePopup();
                    map.setView(position, Math.min(19,map.getMaxZoom()), {animate:false});
                    marker.getElement()?.focus({preventScroll:true});
                };
                item.addEventListener('click', focusSite);
                marker.on('click', event => {
                    if (event.originalEvent) L.DomEvent.stopPropagation(event.originalEvent);
                    if (map.getZoom() < Math.min(19,map.getMaxZoom()) || map.getCenter().distanceTo(position) > 4) {
                        focusSite();
                        return;
                    }
                    if (window.SbcMap?.open) {
                        const record = {...row, borehole_code:label + ' — ' + status,
                            municipality_name:row.source_sheet, barangay_name:row.barangay,
                            latitude:position[0], longitude:position[1], coordinate_text:pair.join(', ')};
                        const interval = layer => [layer.depth_from_m,layer.depth_to_m].join(" – ") + " m";
                        window.SbcMap.open(record, interval, [record]);
                    } else {
                        const caption = document.createElement('div');
                        caption.textContent = item.textContent;
                        L.popup().setLatLng(position).setContent(caption).openOn(map);
                    }
                });
                mapped++;
            }
            title.textContent = localSites.size + ' local · ' + (mapped - localSites.size) + ' for review · ' + (rows.length - mapped) + ' missing';
        });
    });
})();
