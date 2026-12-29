// One native dialog keeps the map and its controls intact through all three views.
window.SbcMap = (() => {
    const dialog = document.getElementById('sbcDialog');
    const title = document.getElementById('sbcTitle');
    const body = document.getElementById('sbcDetails');
    const actions = document.getElementById('sbcActions');
    const api = (window.SBCIS_MAP_BASE || '../') + 'app/Controllers/sbc.php?';
    const missing = 'Not recorded';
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
        actions.replaceChildren(...(action ? [action] : []));
        actions.hidden = !action;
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
    function pictures(hole, back) {
        view('SBC images · ' + (hole.code || 'Borehole'), 'image', button('Back to borehole', back));
        const pages = Array.from(new Set(hole.workbook_images || [])).map(id => ({ id, action: 'workbook_image' }));
        const reportIds = new Set(hole.reports.flatMap(report => report.pages.map(page => page.page_id)));
        for (const id of reportIds) pages.push({ id, action: 'image' });

        if (!pages.length) {
            dialog.dataset.view = 'report';
            body.append(element('p', 'No image available'));
            return;
        }

        const frame = element('div', null, 'sbc-frame');
        frame.tabIndex = 0;
        frame.setAttribute('aria-label', 'SBC image');
        const count = element('span');
        count.setAttribute('role', 'status');
        let index = 0;
        let current;

        const previous = button('Previous', () => load(index - 1));
        const next = button('Next', () => load(index + 1));
        const zoom = button('Actual size', () => {
            const expanded = frame.classList.toggle('sbc-frame-expanded');
            zoom.textContent = expanded ? 'Fit image' : 'Actual size';
            if (!expanded) frame.scrollTo(0, 0);
        });

        function load(pageIndex) {
            index = pageIndex;
            previous.disabled = index === 0;
            next.disabled = index === pages.length - 1;
            count.textContent = (index + 1) + ' / ' + pages.length;
            frame.classList.remove('sbc-frame-expanded');
            zoom.textContent = 'Actual size';
            zoom.disabled = true;
            frame.replaceChildren(element('p', 'Loading image…'));
            const img = current = new Image();
            img.alt = 'SBC image for ' + hole.code + ', page ' + (index + 1);
            img.onload = () => {
                if (img !== current) return;
                frame.replaceChildren(img);
                frame.scrollTo(0, 0);
                zoom.disabled = false;
            };
            img.onerror = () => {
                if (img === current) frame.replaceChildren(element('p', 'No image available'));
            };
            const page = pages[index];
            img.src = api + 'action=' + page.action + '&page=' + encodeURIComponent(page.id) +
                '&borehole=' + encodeURIComponent(hole.id);
        }

        const tools = element('div', null, 'sbc-tools');
        if (pages.length > 1) tools.append(previous, count, next);
        tools.append(zoom);
        body.append(frame, tools);
        load(0);
    }
    async function loadReport(record, back) {
        view('Soil Bearing Capacity','report',button('Back to borehole',back));
        body.append(element('p','Loading images…'));
        const controller = request = new AbortController();
        try {
            const response = await fetch(api + 'borehole=' + record.borehole_id,{signal:controller.signal,cache:'no-store'});
            if (!response.ok) throw new Error();
            const hole = await response.json();
            if (!controller.signal.aborted) pictures({...hole,id:record.borehole_id},back);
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
            ['Latitude, longitude',record.coordinate_text || [record.latitude,record.longitude].map(Number).join(', ')],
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
