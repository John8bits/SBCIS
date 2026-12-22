// Shared by View SBC and admin review. Workbook evidence never populates a report form.
window.renderWorkbookSbc = (container, entries) => {
    const node = (tag, text) => {
        const el = document.createElement(tag);
        if (text !== undefined) el.textContent = text;
        return el;
    };
    const first = entries[0];
    const section = node('section');
    section.className = 'sbc-evidence';
    section.append(node('h3', 'Workbook SBC values'),
        node('p', 'These values match the workbook. The original report is needed to confirm which foundations and locations they apply to.'));
    const source = node('p');
    source.append(node('strong', [first.project, first.barangay, first.municipality].filter(Boolean).join(' · ')),
        node('br'), node('span', first.source_file + ' · ' + first.source_sheet));
    section.append(source);
    // Keep distinct condition ranges separate, even when they use the same wording.
    const groups = new Map();
    for (const entry of entries) {
        const key = entry.note_range || '';
        if (!groups.has(key)) groups.set(key, []);
        groups.get(key).push(entry);
    }
    for (const rows of groups.values()) {
        const condition = rows[0];
        const note = node('p');
        note.append(node('strong', condition.note_range ? 'Note ' + condition.note_range + ' — ' : 'Foundation note — '),
            document.createTextNode(condition.source_note || 'Not recorded'));
        section.append(note);
        const headings = ['Cell', 'Layer depth (m)', condition.capacity_type === 'Allowable' ? 'Allowable SBC (kPa)' : 'SBC (kPa)',
            'Foundation depth (m)', 'Footing width (m)'];
        const table = node('table');
        const header = table.createTHead().insertRow();
        for (const heading of headings) header.append(node('th', heading));
        const body = table.createTBody();
        for (const item of rows) {
            const row = body.insertRow();
            const width = item.width_limit ? '≤ ' + item.footing_width_m : item.footing_width_m;
            [item.sbc_cell, item.depth_raw, item.capacity, item.foundation_depth_m, width].forEach((value, col) => {
                const cell = row.insertCell();
                cell.dataset.label = headings[col];
                cell.textContent = value || 'Not recorded';
            });
        }
        section.append(table);
    }
    section.append(node('p', 'Layer depth and foundation depth are separate. Dimensions without clear units or limits remain in the original note.'));
    container.append(section);
};
