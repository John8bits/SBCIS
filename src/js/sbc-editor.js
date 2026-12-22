(() => {
    const $ = id => document.getElementById(id);
    const api = '../../app/Controllers/sbc.php?action=';
    const form = $('reportForm'), rows = $('conditionRows'), editor = $('sbcEditor');
    const errorText = 'Unable to load the information. Please try again.';
    const requested = Number(new URLSearchParams(location.search).get('member'));
    let projects = [], members = [], project, report, pages = [], dirty = false, busy = false;
    let selection, revision = 0;
    const projectLabel = p => p.name + (p.location ? ' · ' + p.location : '') + ' (#' + p.project_id + ')';
    const memberLabel = b => [b.code,b.barangay,b.municipality_name,'#' + b.borehole_id,b.archived_at && 'Archived'].filter(Boolean).join(' · ');
    const selectedMember = () => members.find(b => memberLabel(b) === $('member').value);
    const canChange = () => !dirty || confirm('Discard unsaved recommendation changes?');

    function notice(text, error = false, focus = false) {
        $('sbcStatus').textContent = text;
        $('sbcStatus').classList.toggle('error',error);
        if (focus) $('sbcStatus').focus();
    }
    async function call(action, data, images = []) {
        const options = {cache:'no-store'};
        if (data) {
            const body = new FormData();
            body.append('data',JSON.stringify(data));
            images.forEach((page,i) => { if (page.file) body.append('page'+i,page.file); });
            Object.assign(options,{method:'POST',body,headers:{'X-CSRF-Token':editor.dataset.token}});
        }
        const response = await fetch(api+action,options);
        if (response.status === 413) throw new Error('The images exceed the server upload limit. Try fewer pages.');
        const json = await response.json();
        if (!response.ok) throw new Error(json.error || errorText);
        return json;
    }
    function describeMember() {
        const b = selectedMember();
        const current = projects.find(p => p.project_id === b?.project_id);
        $('memberInfo').textContent = b ? 'Record #' + b.borehole_id + ' · Current project — ' + (current ? projectLabel(current) : 'Manual verification required') +
            (b.source_project ? '. Imported project text — ' + b.source_project : '') : 'Select a borehole and verify its project against the source report.';
        $('assign').disabled = !project || projectLabel(project) !== $('sbcProject').value || !b || b.project_id === project.project_id;
        $('unlink').disabled = !current;
    }
    function addRow(data = {}) {
        const row = $('condition').content.firstElementChild.cloneNode(true);
        for (const input of row.querySelectorAll('[name]')) {
            if (data[input.name] != null) input.value = data[input.name];
            if (input.inputMode === 'decimal') {
                const validate = () => {
                    const value = input.value.trim();
                    const valid = /^\d{1,11}(\.\d{1,9})?$/.test(value) &&
                        (input.name === 'foundation_depth' || /[1-9]/.test(value));
                    input.setCustomValidity(valid || (!input.required && !value) ? '' :
                        'Enter a ' + (input.name === 'foundation_depth' ? 'non-negative' : 'positive') + ' decimal with up to 11 whole and 9 fractional digits.');
                };
                input.oninput = validate;
            }
        }
        row.querySelector('button').onclick = () => {
            if (!confirm('Remove this row from the draft?')) return;
            row.remove();
            dirty = true;
            numberRows();
        };
        rows.append(row);
        numberRows();
        return row;
    }
    function numberRows() {
        [...rows.children].forEach((row,i) => {
            row.querySelector('legend').textContent = 'Condition ' + (i+1);
            row.querySelector('button').disabled = rows.children.length === 1;
        });
        $('addCondition').disabled = rows.children.length >= 100;
    }
    function pageButton(text,fn,disabled = false) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = text;
        button.disabled = disabled;
        button.onclick = () => { fn(); dirty = true; drawPages(); };
        return button;
    }
    function files(input, index = null) {
        const selected = Array.from(input.files);
        input.value = '';
        if (!selected.length) return;
        if ((index === null && selected.length + pages.length > 10) ||
            selected.some(f => !/\.(png|jpe?g)$/i.test(f.name) || !f.size || f.size > 5242880)) {
            notice('Choose up to 10 JPG or PNG images, each 5 MB or smaller.',true,true);
            return;
        }
        for (const file of selected) {
            const page = {file,is_public:false};
            if (index === null) pages.push(page);
            else pages[index] = page;
        }
        dirty = true;
        drawPages();
    }
    function drawPages() {
        $('pages').replaceChildren();
        pages.forEach((page,i) => {
            const figure = document.createElement('figure');
            const img = new Image();
            img.alt = 'Original recommendation page ' + (i+1);
            img.onerror = () => img.replaceWith('Original recommendation image is unavailable.');
            const link = document.createElement('a');
            link.target = '_blank';
            link.rel = 'noopener';
            link.append(img);
            if (page.file) {
                const reader = new FileReader();
                reader.onload = () => { img.src = reader.result; };
                reader.readAsDataURL(page.file);
            } else link.href = img.src = api + 'image&page=' + page.page_id;
            const controls = document.createElement('div');
            controls.className = 'sbc-buttons';
            const replace = document.createElement('label');
            replace.className = 'upload';
            replace.textContent = 'Replace';
            const picker = document.createElement('input');
            picker.type = 'file';
            picker.accept = '.jpg,.jpeg,.png';
            picker.onchange = () => files(picker,i);
            replace.append(picker);
            const swap = j => { [pages[i],pages[j]] = [pages[j],pages[i]]; };
            controls.append(pageButton('Move up',()=>swap(i-1),i===0),pageButton('Move down',()=>swap(i+1),i===pages.length-1),
                replace,pageButton('Remove image',()=>pages.splice(i,1)));
            const approve = document.createElement('label');
            const check = document.createElement('input');
            check.type = 'checkbox';
            check.checked = Boolean(page.is_public);
            check.onchange = () => page.is_public = check.checked;
            approve.append(check,' Approved for public viewing');
            figure.append('Page ' + (i+1),link,approve,controls);
            $('pages').append(figure);
        });
    }
    async function loadScope() {
        const token = ++revision;
        const specific = $('scope').value === 'borehole';
        const target = specific ? Number($('target').value) : null;
        selection = {project:project?.project_id,borehole:target,scope:$('scope').value};
        $('targetLabel').hidden = !specific;
        form.hidden = true;
        dirty = false;
        report = null;
        if (!project || (specific && !target)) return;
        const item = await call('report&project='+selection.project+(target?'&borehole='+target:''));
        if (revision !== token) return;
        report = item;
        form.elements.source_reference.value = report?.source_reference || '';
        rows.replaceChildren();
        (report?.rows || [{}]).forEach(addRow);
        pages = report?.pages || [];
        drawPages();
        $('saveReport').textContent = report ? 'Update recommendation' : 'Save recommendation';
        $('deleteReport').hidden = !report;
        form.hidden = false;
    }
    function selectProject(id,target = null) {
        project = projects.find(p => p.project_id === id);
        const group = project ? members.filter(b => b.project_id === id) : [];
        $('sbcProject').value = project ? projectLabel(project) : '';
        $('reportScope').hidden = !project;
        $('members').textContent = project ? 'Verified members (' + group.length + ') — ' +
            (group.map(b => b.code + ' #' + b.borehole_id + (b.archived_at?' (archived)':'')).join(', ') || 'None assigned') :
            'Select or create a project to manage its recommendations.';
        $('target').replaceChildren(new Option('Select a verified borehole',''),...group.map(b =>
            new Option(memberLabel(b)+(b.report_id?' · Saved':''),b.borehole_id)));
        $('scope').value = target ? 'borehole' : 'project';
        $('target').value = target || '';
        describeMember();
        return loadScope();
    }
    let workbookRequest = 0;
    async function showWorkbook() {
        const output = $('workbookValues');
        const id = $('workbookBorehole').value;
        const ticket = ++workbookRequest;
        output.replaceChildren();
        if (!id) return;
        output.textContent = 'Loading workbook values…';
        try {
            const data = await call('map&borehole=' + encodeURIComponent(id));
            if (ticket !== workbookRequest) return;
            output.replaceChildren();
            if (data.workbook.length) window.renderWorkbookSbc(output, data.workbook);
            else output.textContent = 'No current workbook values for this borehole.';
        } catch {
            if (ticket === workbookRequest) output.textContent = errorText;
        }
    }
    $('workbookBorehole').onchange = showWorkbook;
    function listWorkbook(counts, memberId) {
        const input = $('workbookBorehole');
        const selected = input.value || String(memberId || '');
        const available = members.filter(b => counts[b.borehole_id]).sort((a,b) =>
            (a.municipality_name + a.barangay + a.code).localeCompare(b.municipality_name + b.barangay + b.code));
        $('workbookReview').hidden = !available.length;
        $('workbookCount').textContent = Object.values(counts).reduce((total,count) => total + Number(count),0)
            + ' SBC values across ' + available.length + ' boreholes';
        input.replaceChildren(new Option('Choose a workbook record',''), ...available.map(b =>
            new Option([b.municipality_name,b.barangay,b.code,'#' + b.borehole_id].filter(Boolean).join(' · '), b.borehole_id)));
        if (counts[selected]) {
            input.value = selected;
            if (memberId === requested) $('workbookReview').open = true;
        }
        showWorkbook();
    }
    async function catalogue(id, target, memberId) {
        const data = await call('catalogue');
        ({projects,members} = data);
        listWorkbook(data.workbookCounts || {}, memberId);
        $('projectList').replaceChildren(...projects.map(p=>new Option('',projectLabel(p))));
        $('memberList').replaceChildren(...members.map(b=>new Option('',memberLabel(b))));
        const member = members.find(b=>b.borehole_id === memberId);
        $('member').value = member ? memberLabel(member) : '';
        if (id === undefined && member) {
            $('assignments').open = true;
            id = member.project_id;
            if (member.report_id) target = memberId;
        }
        $('sbcWorkspace').hidden = false;
        await selectProject(id,target);
    }
    async function submit(action,data) {
        if (busy) return;
        busy = editor.inert = true;
        let message;
        try {
            const member = selectedMember()?.borehole_id;
            const result = await call(action,data,action==='save'?pages:[]);
            message = result.message;
            dirty = false;
            if (action === 'project') {
                $('projectForm').reset();
                $('projectForm').hidden = true;
                $('assignments').open = true;
            }
            await catalogue(result.project || project?.project_id, action==='assign' || action==='project' ? null : selection.borehole,member);
            notice(message);
        } catch (error) {
            notice(message ? message+' Reload to see the latest changes.' : (error instanceof TypeError || error instanceof SyntaxError ? errorText : error.message),true);
        } finally {
            busy = editor.inert = false;
            $('sbcStatus').focus();
        }
    }
    function changeScope(changeProject = false) {
        if (!canChange()) {
            $('sbcProject').value = projectLabel(project);
            $('reportScope').hidden = false;
            describeMember();
            $('scope').value = selection.scope;
            $('target').value = selection.borehole || '';
            return;
        }
        notice('');
        const next = projects.find(p=>projectLabel(p)===$('sbcProject').value);
        (changeProject ? selectProject(next?.project_id) : loadScope()).catch(()=>notice(errorText,true));
    }
    $('newProject').onclick = () => {
        $('projectForm').hidden = false;
        $('projectForm').elements.name.focus();
    };
    $('cancelProject').onclick = () => $('projectForm').hidden = true;
    $('projectForm').onsubmit = event => {
        event.preventDefault();
        if (canChange()) submit('project',Object.fromEntries(new FormData(event.target)));
    };
    $('sbcProject').oninput = () => {
        const found = projects.find(p=>projectLabel(p)===$('sbcProject').value);
        if (found || !$('sbcProject').value) changeScope(true);
        else if (dirty) {
            const search = $('sbcProject').value;
            changeScope(true);
            if (!dirty) $('sbcProject').value = search;
        }
        else {
            $('reportScope').hidden = true;
            $('assign').disabled = true;
            $('members').textContent = 'Choose a project from the search results.';
        }
    };
    $('scope').onchange = $('target').onchange = () => changeScope();
    $('member').oninput = describeMember;
    function assign(to) {
        const b = selectedMember();
        if (!b || !canChange() || (to && projectLabel(to)!==$('sbcProject').value)) return;
        if (confirm((to?'Verify membership in '+projectLabel(to):'Remove project membership')+' for '+memberLabel(b)+'? This changes access to project-wide recommendations.')) {
            submit('assign',{project:to?.project_id || null,borehole:b.borehole_id,previous:b.project_id});
        }
    }
    $('assign').onclick = () => assign(project);
    $('unlink').onclick = () => assign(null);
    $('addCondition').onclick = () => { dirty = true; addRow().querySelector('input').focus(); };
    $('pageFiles').onchange = event => files(event.target);
    form.oninput = () => dirty = true;
    const identity = () => ({...selection,report_id:report?.report_id,version:report?.version});
    form.onsubmit = event => {
        event.preventDefault();
        if (!confirm('Publish these recommendations for '+(selection.borehole ? $('target').selectedOptions[0].text : 'all verified boreholes')+' in '+projectLabel(project)+'?')) return;
        submit('save',{...identity(),source_reference:form.elements.source_reference.value,
            rows:[...rows.children].map(row=>Object.fromEntries([...row.querySelectorAll('[name]')].map(input=>[input.name,input.value.trim()]))),
            pages:pages.map(page=>({page_id:page.page_id,is_public:Boolean(page.is_public)}))});
    };
    $('deleteReport').onclick = () => {
        if (confirm('Permanently remove this recommendation, all its conditions and original pages?')) submit('delete',identity());
    };
    window.addEventListener('beforeunload',event=>{ if (dirty) event.preventDefault(); });
    catalogue(undefined,null,requested).then(()=>notice('')).catch(()=>notice(errorText,true));
})();
