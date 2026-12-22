// One native dialog keeps the map and its controls intact through all three views.
window.SbcMap = (() => {
    const dialog = document.getElementById('sbcDialog');
    const title = document.getElementById('sbcTitle');
    const body = document.getElementById('sbcDetails');
    const actions = document.getElementById('sbcActions');
    const api = (window.SBCIS_MAP_BASE || '../') + 'app/Controllers/sbc.php?';
    const missing = 'Not recorded';
    const unavailable = 'Original recommendation image is unavailable.';
    let request;
    document.getElementById('sbcClose').onclick = () => dialog.close();
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        request?.abort();
        body.replaceChildren();
    });

    function element(tag, text, className) {
        const node = document.createElement(tag);
        if (text != null) node.textContent = text;
        if (className) node.className = className;
        return node;
    }
    function button(text, action, primary = false) {
        const node = element('button', text, primary ? 'sbc-primary' : '');
        node.type = 'button';
        node.onclick = action;
        return node;
    }
    function view(name, mode, action) {
        title.textContent = name;
        dialog.dataset.view = mode;
        body.replaceChildren();
        actions.replaceChildren(action);
        if (!dialog.open) dialog.showModal();
        body.scrollTop = 0;
        title.focus();
    }
    function fields(pairs) {
        const list = element('dl');
        pairs.forEach(([name, value]) => {
            const group = element('div');
            group.append(element('dt', name), element('dd', value || missing));
            list.append(group);
        });
        body.append(list);
    }
    function table(headers, rows) {
        const table = element('table');
        const heading = table.createTHead().insertRow();
        headers.forEach(text => heading.append(element('th', text)));
        const records = table.createTBody();
        rows.forEach(values => {
            const row = records.insertRow();
            values.forEach((value, i) => {
                const cell = row.insertCell();
                cell.dataset.label = headers[i];
                cell.textContent = value == null || value === '' ? missing : value;
            });
        });
        body.append(table);
    }
    function original(report, hole, back) {
        view('Original SBC Recommendation', 'image', button('Back to recommendation', back));
        const tools = element('div', null, 'sbc-tools');
        const frame = element('div', null, 'sbc-frame');
        frame.tabIndex = 0;
        const count = element('strong');
        const scale = element('span');
        let index = 0, zoom = 100, current;
        const setZoom = value => {
            zoom = Math.max(50, Math.min(500, value));
            scale.textContent = zoom + '%';
            current.style.width = scale.textContent;
            less.disabled = zoom === 50;
            more.disabled = zoom === 500;
        };
        const less = button('Zoom out', () => setZoom(zoom - 25));
        const more = button('Zoom in', () => setZoom(zoom + 25));
        const prev = button('Previous', () => load(index - 1));
        const next = button('Next', () => load(index + 1));
        function load(i) {
            index = i;
            prev.disabled = i === 0;
            next.disabled = i === report.pages.length - 1;
            count.textContent = 'Page ' + (i + 1) + ' of ' + report.pages.length;
            const img = current = new Image();
            img.alt = 'Report recommendation for ' + hole.code + ', page ' + (i + 1);
            frame.replaceChildren(element('p','Loading image…'));
            img.onload = () => {
                if (img !== current) return;
                frame.replaceChildren(img);
                frame.scrollTo(0, 0);
            };
            img.onerror = () => {
                if (img !== current) return;
                frame.replaceChildren(element('p',unavailable));
                less.disabled = more.disabled = true;
            };
            setZoom(100);
            img.src = api + 'action=image&page=' + report.pages[i].page_id + '&borehole=' + hole.id;
        }
        if (report.pages.length > 1) tools.append(prev,count,next);
        tools.append(less,scale,more);
        body.append(tools,frame);
        load(0);
    }
    function recommendations(hole, back) {
        if (!hole.reports.length && hole.workbook?.length) {
            view('Soil Bearing Capacity · ' + hole.code, 'report', button('Back to borehole', back));
            body.append(element('p','No SBC recommendation is available for this borehole or project.'));
            window.renderWorkbookSbc(body, hole.workbook);
            return;
        }
        view('Soil Bearing Capacity Recommendation', 'report', button('Back to borehole', back));
        body.append(element('h3','Project information'));
        fields([['Project name',hole.name],['Project location',hole.location],['Selected borehole',hole.code]]);
        if (!hole.reports.length) body.append(element('p','No SBC recommendation is available for this borehole or project.'));
        for (const report of hole.reports) {
            body.append(element('h3',report.borehole_id ? 'Borehole-Specific' : 'Project-Wide'),
                element('p','Source report · ' + (report.source_reference || missing)));
            table(['Foundation depth (m)','Footing width (m)','Foundation type','SBC (kPa)','Capacity type','Conditions / Remarks'],
                report.rows.map(row => [row.foundation_depth,row.footing_width,row.foundation_type,row.capacity,
                    row.capacity_type === 'Unspecified' ? missing : row.capacity_type,
                    [row.conditions_text,row.remarks && 'Remarks — ' + row.remarks].filter(Boolean).join('\n')]));
            if (report.pages.length) {
                const action = button('View Original SBC Recommendation', () => {
                    const scroll = body.scrollTop;
                    original(report,hole,() => {
                        recommendations(hole,back);
                        body.scrollTop = scroll;
                    });
                });
                body.append(action);
            } else body.append(element('p',unavailable));
        }
    }
    async function loadReport(record, back) {
        view('Soil Bearing Capacity','report',button('Back to borehole',back));
        body.append(element('p','Loading recommendation…'));
        const controller = request = new AbortController();
        try {
            const response = await fetch(api + 'borehole=' + record.borehole_id,{signal:controller.signal,cache:'no-store'});
            if (!response.ok) throw new Error();
            const hole = await response.json();
            if (!controller.signal.aborted) recommendations({...hole,id:record.borehole_id},back);
        } catch {
            if (!controller.signal.aborted) body.replaceChildren(element('p','Unable to load the information. Please try again.'),
                button('Retry', () => loadReport(record,back)));
        }
    }
    // Free-text imports can combine soil descriptions and capacity notes.
    function soilText(value) {
        return String(value ?? '').split(/[;\n|]/).filter(part =>
            !/recommend|applicable|footing|embedment|foundation|^\s*isolated\s*$|bearing\s*(capacity|pressure)|\bs\.?b\.?c\.?\b|kpa|kn\s*\/\s*m|q[_ ]?(?:allow|ult)/i.test(part)
        ).join(' · ').trim();
    }
    function open(record, interval, choices) {
        request?.abort();
        const action = button('View SBC', () => {
            const scroll = body.scrollTop;
            loadReport(record,() => {
                open(record,interval,choices);
                body.scrollTop = scroll;
            });
        },true);
        view(record.borehole_code || 'Borehole','hole',action);
        if (choices.length > 1) {
            const sameSite = choices.every(item => Number(item.latitude) === Number(record.latitude) &&
                Number(item.longitude) === Number(record.longitude));
            const label = element('label', sameSite ? 'Boreholes at these coordinates' : 'Nearby boreholes');
            const select = element('select');
            choices.forEach(item => {
                const name = [item.borehole_code,item.project_name,'Record #' + item.borehole_id].filter(Boolean).join(' · ');
                select.add(new Option(name,item.borehole_id,false,item.borehole_id === record.borehole_id));
            });
            select.onchange = () => {
                open(choices[select.selectedIndex],interval,choices);
                body.querySelector('select').focus();
            };
            label.append(select);
            body.append(label);
        }
        const metric = value => value == null || !String(value).trim() || !Number.isFinite(Number(value)) ? missing : value + ' m';
        fields([['Project',record.project_name],['Total borehole depth',metric(record.borehole_depth_m)],
            ['Municipality',record.municipality_name],['Barangay',record.barangay_name],
            ['Coordinates',[record.latitude,record.longitude].map(x => Number(x).toFixed(7)).join(', ')],
            ['Elevation',metric(record.elevation_m)]]);
        body.append(element('h3','Soil layers'));
        if (!record.layers?.length) body.append(element('p',missing));
        else table(['Depth (m)','Soil classification / description','SPT N-value'],record.layers.map(layer => {
            const soil = [...new Set([layer.soil_type,layer.soil_classification].map(soilText).filter(Boolean))];
            return [interval(layer).replace(/ m$/,'').replace('depth not recorded',missing),soil.join(' · ') || soilText(layer.soil_description),soilText(layer.spt_n_value)];
        }));
    }
    return {open};
})();
