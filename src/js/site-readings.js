(() => {
    const byId = id => document.getElementById(id);
    const data = JSON.parse(byId('siteData').textContent);
    if (data.preview) {
        const box = byId('siteMap');
        if (!window.L) {
            box.textContent = 'Map unavailable. Reload to retry.';
            return;
        }
        const map = L.map(box,{zoomSnap:0.25});
        const streets = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution:'© OpenStreetMap contributors'});
        const satellite = L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}?blankTile=false',{
            maxNativeZoom:18, maxZoom:20,
            attribution:'Imagery: Esri, Vantor, Earthstar Geographics, and the GIS User Community'
        }).addTo(map);
        const pins = L.featureGroup().addTo(map);
        for (const point of data.points) {
            L.circleMarker([...point.coordinates].reverse(), {radius:6,color:'#fff',fillColor:'#064534',fillOpacity:1})
                .bindPopup('Recorded · '+point.value+' kPa').addTo(pins);
        }
        const resetView=()=>map.fitBounds(pins.getBounds(),{paddingTopLeft:[box.clientWidth>660?220:20,20],paddingBottomRight:[24,36]});
        resetView();
        if(byId('siteResetView')) byId('siteResetView').onclick=resetView;
        const values = new Map(data.preview.surface_values.map(v=>[v.boundary_id,v]));
        const legend = data.preview.legend;
        window.SbcisInterpolation.renderBands(byId('gisSurfaceGradient'),legend);
        const opacity = byId('siteOpacity');
        const key = byId('gisSurfaceLegend');
        const surface = L.geoJSON(data.boundaries, {
            filter:f=>values.has(f.properties.GID_3),
            style:f=>{
                const band=window.SBCIS_BEARING_CAPACITY.classify(values.get(f.properties.GID_3).value,legend.classes);
                return {color:'#fff',weight:0.6,opacity:.3,fillOpacity:opacity.value/100,fillColor:band?.color||'transparent'};
            },
            onEachFeature(f,layer){
                const v=values.get(f.properties.GID_3);
                const label=document.createElement('span');
                label.textContent=f.properties.NAME_3+' · Estimate '+v.value+' kPa · Nearest site '+v.support_distance_km+' km';
                layer.bindPopup(label);
            }
        }).addTo(map);
        pins.bringToFront();
        L.control.layers({Satellite:satellite,Streets:streets}, {'Recorded sites':pins,'Estimated SBC':surface}).addTo(map);
        const syncKey=()=>{
            key.hidden=opacity.disabled=!map.hasLayer(surface);
            key.querySelector('.sbc-dot-key').hidden=!map.hasLayer(pins);
            pins.bringToFront();
        };
        map.on('overlayadd overlayremove',syncKey);
        syncKey();
        opacity.oninput=()=>{
            surface.setStyle({fillOpacity:opacity.value/100});
            byId('siteOpacityValue').textContent=opacity.value+'%';
        };
        return;
    }
    if (!byId('siteRows')) return;
    const uploadForm=byId('uploadSites')?.querySelector('form');
    if(uploadForm){
        const fileInput=uploadForm.elements.namedItem('book');
        const uploadError=byId('siteUploadError');
        fileInput.addEventListener('change',()=>{uploadError.hidden=true;uploadError.textContent='';});
        uploadForm.addEventListener('submit',event=>{
            const file=fileInput.files[0];
            let message='';
            if(!file) message='Choose an Excel workbook before previewing the import.';
            else if(!/\.xlsx$/i.test(file.name)) message='Choose an Excel workbook ending in .xlsx. You can download the project measurement template above.';
            else if(file.size===0) message='The selected workbook is empty. Choose a file that contains project measurements.';
            else if(file.size>4*1024*1024) message='This file is too large for SBC Interpolation (4 MB maximum). Use a smaller project measurement workbook, or import municipality borehole and soil data from Municipality Data.';
            if(message){
                event.preventDefault();
                uploadError.textContent=message;
                uploadError.hidden=false;
                fileInput.focus();
            }
        });
    }
    const form=byId('siteForm');
    const match=byId('siteMatch');
    const pin=byId('sitePin');
    const municipality=byId('siteMunicipality');
    const barangay=byId('siteBarangay');
    const locationKey=value=>value.toLocaleLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g,'')
        .replace(/\bcity of\b|\bcity\b/g,'').replace(/\bst\.?\b/g,'saint').replace(/[^a-z0-9]/g,'');
    const clearLegacyLocations=select=>select.querySelectorAll('[data-legacy-location]').forEach(option=>option.remove());
    function selectLocation(select,value){
        if(!value) return;
        const known=[...select.options].find(option=>option.value===value)
            || [...select.options].find(option=>option.value && locationKey(option.value)===locationKey(value));
        if(known){select.value=known.value;return;}
        const legacy=new Option(value+' (existing value; choose from the list)',value,true,true);
        legacy.dataset.legacyLocation='';
        select.add(legacy);
    }
    function updateBarangays(selected=''){
        barangay.replaceChildren(new Option(municipality.value?'Select barangay':'Select municipality first',''));
        for(const name of data.locations?.[municipality.value]||[]) barangay.add(new Option(name,name));
        selectLocation(barangay,selected);
    }
    municipality.onchange=()=>{
        clearLegacyLocations(municipality);
        updateBarangays();
    };
    function suggest(name){
        const words=name.toLowerCase().replace(/[^a-z0-9]+/g,' ').trim()
            .replace(/^st /,'saint ').replace(/^maltibog /,'malitbog ').replace(/^macohon /,'macrohon ')
            .replace(/^san franscisco /,'san francisco ').replace(/ elem$/,' elementary school')
            .replace(/ nhs$/,' national high school').replace(/ sta /,' santa ');
        if(!words) return '';
        const matches=Object.entries(data.projects).filter(([,project])=>{
            const label=project.name.toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
            return label===words || label.startsWith(words+' ');
        });
        return matches.length===1 ? matches[0][0] : '';
    }
    function locations(selected){
        pin.replaceChildren(new Option('Choose a location',''));
        for(const [id,info] of Object.entries(data.projects[match.value]?.pins||{})){
            pin.add(new Option(info.join(' · '),id,false,id===String(selected)));
        }
    }
    let locationMap;
    function showPin(){
        const box=byId('siteLocation');
        if(!box || !window.L) return;
        locationMap?.remove();
        locationMap=null;
        const info=data.projects[match.value]?.pins[pin.value];
        box.hidden=!info;
        if(!info) return;
        const center=info.slice(1).map(Number);
        locationMap=L.map(box,{scrollWheelZoom:false}).setView(center,16);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap contributors'}).addTo(locationMap);
        L.circleMarker(center,{radius:7,color:'#075d47',fillOpacity:.9}).addTo(locationMap);
    }
    pin.onchange=showPin;
    match.onchange=()=>{locations('');showPin()};
    const editDialog=byId('siteEdit');
    editDialog.querySelectorAll('[data-close-site-edit]').forEach(button=>button.addEventListener('click',()=>editDialog.close()));
    document.querySelectorAll('[data-edit]').forEach(button=>button.onclick=()=>{
        clearLegacyLocations(municipality);
        form.reset();
        const id=button.dataset.edit;
        const record=data.rows[id];
        byId('siteEditTitle').textContent=record?'Review project site':'Add project site';
        byId('siteOriginal').hidden=!record;
        const archive=editDialog.querySelector('.site-archive');
        if (archive) archive.hidden=!record;
        form.elements.namedItem('id').value=id;
        form.querySelectorAll('[name="a[]"]').forEach((input,i)=>input.value=record?.a[i]||'');
        selectLocation(municipality,record?.a[1]||'');
        updateBarangays(record?.a[2]||'');
        const suggested=!match.value && record ? suggest(record.a[0]) : '';
        if(suggested) match.value=suggested;
        locations(record?.pin);
        if (!record?.pin && pin.options.length===2) pin.selectedIndex=1;
        byId('siteSource').textContent=record ? (suggested?'Suggested match · ':'')+record.source+' · '+record.original.join(' / ') : 'New measurement';
        byId('siteSuggestion').textContent=suggested?'Suggested project. Check the location before confirming.':'';
        editDialog.showModal();
        byId('siteEditBody').scrollTop=0;
        showPin();
    });
    let page=0, direction=1;
    const list=byId('siteRows');
    const rows=[...list.rows];
    const town=byId('siteTown'), village=byId('siteVillage');
    const places=rows.map(row=>row.dataset.place.split(' · '));
    function options(select,values){
        select.options.length=1;
        for(const value of [...new Set(values.filter(Boolean))].sort()) select.add(new Option(value,value));
    }
    options(town,places.map(parts=>parts[0]));
    function updateVillages(){
        options(village,places.filter(parts=>!town.value||town.value===parts[0]).map(parts=>parts[1]));
        page=0;
        render();
    }
    town.onchange=updateVillages;
    village.onchange=()=>{page=0;render()};
    const filters=byId('siteFilters');
    const toggle=byId('siteToggle');
    if(toggle) toggle.onclick=()=>{
        filters.hidden=!filters.hidden;
        toggle.setAttribute('aria-expanded',String(!filters.hidden));
    };
    if(byId('siteClear')) byId('siteClear').onclick=()=>{
        byId('siteSearch').value='';
        for(const select of filters.querySelectorAll('select')) select.selectedIndex=0;
        updateVillages();
        byId('siteSearch').focus();
    };
    function render(){
        const search=byId('siteSearch').value.trim().toLowerCase();
        const condition=byId('siteFilter').value;
        const state=byId('siteState').value;
        const visible=rows.filter(row=>
            (!town.value||row.dataset.place.split(' · ')[0]===town.value) &&
            (!village.value||row.dataset.place.split(' · ')[1]===village.value) &&
            (!search || row.textContent.toLowerCase().includes(search)) &&
            (!condition||row.cells[1].textContent===condition) && (!state||row.dataset.state===state));
        list.replaceChildren(...visible.slice(page*10,page*10+10));
        const count=[town.value,village.value,condition,state].filter(Boolean).length;
        if(filters){
            byId('siteFilterCount').textContent=count?'('+count+')':'';
            byId('siteCount').textContent=visible.length+' of '+rows.length+' readings';
            byId('siteClear').hidden=!count&&!search;
            byId('siteEmpty').hidden=visible.length>0;
        }
        byId('sitePrev').disabled=!page;
        byId('siteNext').disabled=(page+1)*10>=visible.length;
        byId('sitePage').textContent=visible.length ? (page+1)+' / '+Math.ceil(visible.length/10) : '0 / 0';
    }
    for(const id of ['siteSearch','siteFilter','siteState']) byId(id).oninput=()=>{page=0;render()};
    function changePage(step){
        page+=step;
        render();
        list.closest('.site-scroll').scrollTop=0;
        byId('siteSearch').scrollIntoView({block:'nearest'});
    }
    byId('sitePrev').onclick=()=>changePage(-1);
    byId('siteNext').onclick=()=>changePage(1);
    byId('siteSort').onclick=()=>{
        rows.sort((a,b)=>direction*a.cells[0].textContent.localeCompare(b.cells[0].textContent));
        byId('siteSort').parentElement.setAttribute('aria-sort',direction===1?'ascending':'descending');
        const icon=byId('siteSort').querySelector('i');
        if(icon) icon.className='fa-solid fa-sort-'+(direction===1?'up':'down');
        page=0;
        direction*=-1;
        render();
    };
    updateVillages();
})();
