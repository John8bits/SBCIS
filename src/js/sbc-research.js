(() => {
'use strict';
const $=id=>document.getElementById(id);
const data=JSON.parse($('siteData').textContent), model=data.preview;
const {boundaries,province,condition}=data;
const node=(tag,txt='',cls='')=>{const e=document.createElement(tag);e.textContent=txt;e.className=cls;return e};
const canvas=(w,h)=>{const c=node('canvas');c.width=w;c.height=h;return c};
function fail(e){$('rsError').hidden=false;$('rsError').textContent=e.message||'Unable to display this result.';}
const fields=['mode','palette','interval','base','pins','labels','borders','graticule','smooth','opacity'];
const control=k=>k==='opacity'?$('siteOpacity'):$('rs'+k[0].toUpperCase()+k.slice(1));
function options(){
    return Object.fromEntries(fields.map(k=>{
        const e=control(k);return [k,e.type==='checkbox'?e.checked:e.value];
    }));
}
const palettes={
    ocean:['#d2ebff','#84c5ea','#3199ce','#10649f','#152e60'],
    purple:['#e6dbfa','#c0a2ed','#9464d2','#6b31a8','#3c1069']
};
const bands=()=>model.legend.classes.map((b,i)=>({...b,color:palettes[$('rsPalette').value]?.[i]??b.color}));
const contourInk=()=> $('rsPalette').value==='purple'?'#351057':'#183738';
const color=(v,b)=>window.SBCIS_BEARING_CAPACITY.classify(v,b)?.color||'transparent';
// Vary lightness only within a class so users can still read the fixed legend.
function shadeColor(v,b,smooth){
    if(!smooth)return color(v,b);
    const band=window.SBCIS_BEARING_CAPACITY.classify(v,b);
    const start=band.min??0;
    const fraction=Math.min(1,(v-start)/((band.max??(start+100))-start));
    const rgb=band.color.slice(1).match(/../g).map(hex=>parseInt(hex,16));
    if($('rsPalette').value==='purple'){
        // Blend toward adjacent band midpoints so higher kPa always looks darker.
        const other=b[b.indexOf(band)+(fraction<.5?-1:1)]?.color??(fraction<.5?'#ffffff':'#200438');
        const target=other.slice(1).match(/../g).map(hex=>parseInt(hex,16));
        return 'rgb('+rgb.map((n,i)=>Math.round(n+(target[i]-n)*Math.abs(fraction-.5))).join(',')+')';
    }
    const delta=(fraction-.5)*.42;
    return 'rgb('+rgb.map(n=>Math.round(delta<0?n*(1+delta):n+(255-n)*delta)).join(',')+')';
}
const supported=(m)=>new Map(m.surface_values.map(r=>[r.boundary_id,r]));
const values=supported(model);
const featureMap=new Map(boundaries.features.map(f=>[f.properties.GID_3,f]));
const grids=new WeakMap();
function grid(m){
    if(!grids.has(m))grids.set(m,SbcGrid.grid(m.sites,province,boundaries,m.fit));
    return grids.get(m);
}
function paths(c,feature,xy){
    const {geometry:g}=feature;
    c.beginPath();
    for(const polygon of g.type==='Polygon'?[g.coordinates]:g.coordinates)for(const ring of polygon){
        ring.forEach((p,i)=>i?c.lineTo(...xy(p)):c.moveTo(...xy(p)));c.closePath();
    }
}
function label(c,str,x,y,size=20,ink='#143e34',bold=false,align='left',max=2000){
    c.fillStyle=ink;c.font=(bold?'600 ':'')+size+'px Arial';c.textAlign=align;c.fillText(str,x,y,max);
}
function line(c,x,y,a,b,stroke,width=1){
    c.beginPath();c.moveTo(x,y);c.lineTo(a,b);c.strokeStyle=stroke;c.lineWidth=width;c.stroke();
}
// Use one projected renderer for print and map overlays. Contours follow raw kPa.
function raster(m,o,project,w,h){
    const g=grid(m),b=bands(),img=canvas(w,h),c=img.getContext('2d');
    const xy=([x,y])=>project([g.west+x*g.step,g.north-y*g.step]);
    if(o.mode!=='lines'){
        const pixels=canvas(g.w,g.h),p=pixels.getContext('2d');
        for(let i=0;i<g.z.length;i++)if(g.z[i]!==-9999){
            p.fillStyle=shadeColor(g.z[i],b,o.smooth);p.fillRect(i%g.w,Math.floor(i/g.w),1,1);
        }
        c.imageSmoothingEnabled=false;
        for(let y=0;y<g.h;y++){
            const top=Math.round(xy([0,y])[1]),bottom=Math.round(xy([0,y+1])[1]);
            c.drawImage(pixels,0,y,g.w,1,0,top,w,bottom-top);
        }
    }
    if(o.mode!=='grid'){
        const seen=[],segments=SbcGrid.contours(g,+o.interval);
        const markers=o.pins?m.sites.map(s=>project(s.coordinates)):[];
        c.beginPath();
        for(const [v,a,d] of segments){
            const [x,y]=xy(a);c.moveTo(x,y);c.lineTo(...xy(d));
            if(x>45&&x<w-45&&y>30&&y<h-30 &&
                !seen.some(t=>Math.hypot(t[1]-x,t[2]-y)<(t[0]===v?w*.45:Math.max(94,w/8))) &&
                !markers.some(([a,b])=>Math.hypot(a-x,b-y)<75))seen.push([v,x,y]);
        }
        c.strokeStyle='#fff';c.lineWidth=5;c.stroke();c.strokeStyle=contourInk();c.lineWidth=2.6;c.stroke();
        for(const [v,x,y] of seen){
            c.fillStyle='#fff';c.fillRect(x-28,y-16,56,32);label(c,v,x,y+9,25,'#143e34',true,'center',52);
        }
        img.dataset.segments=segments.length;
    }
    return img;
}
const charts=['Observed vs. predicted','Site comparison','Prediction error','Observed distribution'];
function chart(tests,index){
    const img=canvas(840,490),c=img.getContext('2d');
    c.fillStyle='white';c.fillRect(0,0,840,490);
    const green='#09644e',blue='#3269a8',orange='#aa4d21';
    label(c,charts[index],28,42,27,green,true);
    const notes=['X observed · Y predicted (kPa) · dashed line = ideal fit','Green observed · Blue predicted (kPa)','Predicted minus observed (kPa) · negative = underestimate','Validation sites by observed SBC class'];
    label(c,notes[index],28,78,20);
    const classes=bands();
    const counts=classes.map(b=>tests.filter(t=>color(t.actual,classes)===b.color).length);
    const max=Math.max(1,...tests.map(t=>index===2?Math.abs(t.error):Math.max(t.actual,t.pred)));
    const top=index===3?Math.max(4,Math.ceil(Math.max(...counts)/4)*4):Math.ceil(max/20)*20;
    const bottom=index===2?-top:0;
    const y=v=>410-290*(v-bottom)/(top-bottom),x=v=>82+710*v/top;
    for(let i=0;i<=4;i++){
        const v=bottom+(top-bottom)*i/4;
        line(c,82,y(v),792,y(v),v===0?'#879e94':'#e4ebe7',2);
        label(c,+v.toFixed(2),73,y(v)+6,18,green,false,'right');
        if(index===0)label(c,v,x(v),444,18,green,false,'center');
    }
    if(index===0){
        c.setLineDash([8,8]);line(c,82,410,792,120,'#657c74',2);c.setLineDash([]);
        for(const t of tests){c.beginPath();c.arc(x(t.actual),y(t.pred),7,0,Math.PI*2);c.fillStyle=blue;c.fill();}
    }else if(index===3){
        counts.forEach((n,i)=>{
            const left=100+i*142;c.fillStyle=classes[i].color;c.fillRect(left,y(n),104,410-y(n));
            label(c,n,left+52,y(n)-6,18,green,true,'center');label(c,classes[i].label,left+52,444,19,green,false,'center');
        });
    }else{
        const step=710/tests.length;
        tests.forEach((t,i)=>{
            const left=82+i*step+step/2;
            const bar=(v,dx,col)=>{c.fillStyle=col;c.fillRect(left+dx*step,y(0),step*.34,y(v)-y(0))};
            if(index===2)bar(t.error,-.17,t.error<0?orange:green);
            else {bar(t.actual,-.35,green);bar(t.pred,.01,blue);}
            if(i%Math.ceil(tests.length/16)===0)label(c,t.id,left,444,18,green,false,'center');
        });
    }
    img.setAttribute('aria-label',charts[index]+' — values in the validation table');
    return img;
}
function analysis(tests){
    const panel=$('rsAnalysis'),select=node('select'),holder=node('div'),head=node('div','','rs-bar');
    head.append(node('h3','Validation & analysis'),select);select.setAttribute('aria-label','Validation chart');
    charts.forEach((name,i)=>select.add(new Option(name,i)));
    const table=node('table','','ov-table'),details=node('details','','site-note');
    details.append(node('summary','View '+tests.length+' held-out predictions (kPa)'),table);
    const row=(tag,items)=>{const tr=node('tr');items.forEach(x=>tr.append(node(tag,x)));table.append(tr)};
    row('th',['Site','Observed','Predicted','Error']);
    for(const t of tests)row('td',[t.id,t.actual,t.pred.toFixed(2),t.error.toFixed(2)]);
    const focus=node('output','','rs-focus');
    select.onchange=()=>{
        const index=+select.value,img=chart(tests,index);
        focus.textContent='';
        img.onpointermove=img.onclick=e=>{
            const rect=img.getBoundingClientRect(),x=(e.clientX-rect.left)*840/rect.width,y=(e.clientY-rect.top)*490/rect.height;
            if(index===3){
                const band=bands()[Math.floor((x-82)/142)];
                focus.textContent=band?band.label+' · '+band.range+' kPa · '+tests.filter(t=>color(t.actual,bands())===band.color).length+' sites':'';
                return;
            }
            const top=Math.ceil(Math.max(1,...tests.map(t=>Math.max(t.pred,t.actual)))/20)*20;
            const dist=t=>Math.hypot(x-82-710*t.actual/top,y-410+290*t.pred/top);
            const t=index===0?tests.reduce((a,b)=>dist(a)<dist(b)?a:b):tests[Math.floor((x-82)*tests.length/710)];
            focus.textContent=t&&(index!==0||dist(t)<36)?t.id+' · Observed '+t.actual+' · Predicted '+t.pred.toFixed(2)+' · Error '+t.error.toFixed(2)+' kPa':'';
        };
        holder.replaceChildren(img,focus);
    };select.onchange();
    panel.append(head,holder,details);
    $('rsPalette').addEventListener('change',()=>{if(select.value==='3')select.onchange()});
}
function page(){
    const img=canvas(2526,1785),c=img.getContext('2d');c.scale(1.5,1.5);c.fillStyle='white';c.fillRect(0,0,1684,1190);
    return [img,c];
}
function report(m,key,o){
    const [img,c]=page(),b=bands(),v=m.validation;
    label(c,'Southern Leyte  /  Estimated soil bearing capacity',60,65,36,'#064c39',true);
    label(c,key+'   ·   '+(m.label||'IDW (p = 2)')+'   ·   '+m.sites.length+' verified sites',60,109,23);
    const coords=SbcGrid.polygons(province).flat(2);
    const xs=coords.map(p=>p[0]),ys=coords.map(p=>p[1]);
    const west=Math.min(...xs),east=Math.max(...xs),north=Math.max(...ys),south=Math.min(...ys);
    const lonFactor=Math.cos((north+south)*Math.PI/360);
    const scale=Math.min(960/((east-west)*lonFactor),820/(north-south));
    const xy=([x,y])=>[565+(x-(west+east)/2)*scale*lonFactor,595-(y-(north+south)/2)*scale];
    c.fillStyle='#edf4f6';c.fillRect(54,145,1030,905);
    for(const f of province.features){paths(c,f,xy);c.fillStyle='#fff';c.fill('evenodd');c.strokeStyle='#637d76';c.stroke();}
    const areas=supported(m);
    if(o.mode!=='areas'){
        const g=grid(m),[x,y]=xy([g.west,g.north]),[r,d]=xy([g.east,g.south]);
        const layer=raster(m,o,p=>{const [a,b]=xy(p);return [(a-x)*2,(b-y)*2]},Math.round((r-x)*2),Math.round((d-y)*2));
        c.imageSmoothingEnabled=false;c.drawImage(layer,x,y,r-x,d-y);
    }
    for(const f of boundaries.features){
        paths(c,f,xy);
        const value=areas.get(f.properties.GID_3);
        if(o.mode==='areas'&&value){c.fillStyle=color(value.value,b);c.fill('evenodd');}
        if(o.borders){c.strokeStyle='#32504388';c.lineWidth=.65;c.stroke();}
    }
    if(o.graticule){
        for(let a=Math.ceil(west*10);a<=east*10;a++){const [x]=xy([a/10,0]);line(c,x,170,x,1010,'#566e762f');label(c,a/10+'°E',x,166,15,'#405555',false,'center');}
        for(let a=Math.ceil(south*10);a<=north*10;a++){const y=xy([0,a/10])[1];line(c,70,y,1055,y,'#566e762f');label(c,a/10+'°N',62,y,15);}
    }
    const occupied=m.sites.map(s=>xy(s.coordinates));
    if(o.pins)m.sites.forEach((s,i)=>{
        const [x,y]=xy(s.coordinates);c.beginPath();c.arc(x,y,6,0,Math.PI*2);c.fillStyle='#06392b';c.fill();c.strokeStyle='white';c.lineWidth=2;c.stroke();
        if(o.labels){
            const offsets=[[26,-9],[-26,-9],[26,13],[-26,13],[0,-27],[0,27],[45,-30],[-45,30]];
            const [dx,dy]=offsets.find(([a,b])=>occupied.every(([u,v],j)=>
                Math.abs(x+a-u)>(j<m.sites.length?23:39)||Math.abs(y+b-v)>22
            ))||offsets[0];
            const tx=x+dx,ty=y+dy;
            occupied.push([tx,ty]);
            if(Math.hypot(dx,dy)>30)line(c,x,y,tx,ty,'#215747',1.5);
            c.font='600 17px Arial';c.textAlign='center';c.lineWidth=5;c.strokeText('S'+(i+1),tx,ty+5);
            label(c,'S'+(i+1),tx,ty+5,17,'#093f33',true,'center');
        }
    });
    label(c,'N',1025,210,23,'#173b35',true,'center');label(c,'▲',1025,246,34,'#173b35',true,'center');
    const len=scale*10/111.195;
    line(c,95,1010,95+len,1010,'#173b35',6);label(c,'0',95,1036,18);label(c,'10 km',95+len,1036,18,'#173b35',false,'right');
    label(c,$('rsMode').selectedOptions[0].text,1120,202,30,'#064c39',true);
    label(c,'Estimated SBC · kPa',1120,251,24);
    if(o.mode==='lines'){
        line(c,1120,303,1180,303,contourInk(),3);
        label(c,'Equal estimated SBC',1200,310,22);
        label(c,'Labels show values in kPa.',1120,360,21);
    }
    if(o.mode!=='lines')b.forEach((band,i)=>{
        c.fillStyle=band.color;c.fillRect(1120,284+i*52,50,26);
        label(c,band.label+'   '+band.range,1190,305+i*52,22);
    });
    if(o.mode==='lines'||o.mode==='both')label(c,'Contours every '+o.interval+' kPa',1120,567,22);
    if(o.mode!=='areas')label(c,'Grid range '+grid(m).min.toFixed(2)+'–'+grid(m).max.toFixed(2)+' kPa',1120,697,21);
    if(o.pins)label(c,'●   Recorded project site',1120,606,21);
    label(c,o.mode==='areas'?areas.size+' supported barangay centroids':'Grid within sampled land · 35 km limit',1120,658,21);
    label(c,'Leave-one-out validation',1120,740,25,'#064c39',true);
    label(c,'MAE   '+v.mae+' kPa     RMSE   '+v.rmse+' kPa',1120,790,22);
    label(c,'Research estimates only.',1120,898,22,'#064c39',true);
    label(c,'Site investigation is still required.',1120,933,21);
    label(c,'SBCIS   /   Southern Leyte    ·    WGS 84    ·    '+m.generated_at,60,1124,21);
    return img;
}
function exportResult(type,tests){
    const o=options(),features=model.surface_values.map(r=>{
        const f=featureMap.get(r.boundary_id);
        return {type:'Feature',geometry:f.geometry,properties:{...r,method:model.method,condition,unit:'kPa',kind:'barangay centroid estimate',municipality:f.properties.NAME_2,barangay:f.properties.NAME_3}};
    });
    const sites=model.sites.map((s,i)=>({type:'Feature',geometry:{type:'Point',coordinates:s.coordinates},properties:{kind:'observed',method:model.method,id:'S'+(i+1),condition,unit:'kPa',value:s.value}}));
    const suffix=['pdf','png'].includes(type)?'-'+o.palette+'-'+o.mode:'';
    const save=blob=>SbcOutput.download(blob,'Southern-Leyte-SBC-'+(model.fit?.algorithm==='ebk'?'EBK':'IDW-p'+(model.fit?.power??2))+'-'+model.hash.slice(0,8)+suffix+'.'+type);
    if(type==='geojson')return save(new Blob([JSON.stringify({type:'FeatureCollection',features:[...features,...sites]})],{type:'application/geo+json'}));
    if(type==='tif')return save(SbcOutput.tiff(grid(model)));
    if(type==='xlsx')return save(SbcOutput.workbook({
        Summary:[['Condition',condition],['Method',model.method],['Generated',model.generated_at],['MAE (kPa)',model.validation.mae],['RMSE (kPa)',model.validation.rmse],['Usage','Research estimates only']],
        Barangays:[['Municipality','Barangay','ID','Longitude','Latitude','Estimated kPa','Nearest site km','Class'],...features.map(({properties:p})=>[p.municipality,p.barangay,p.boundary_id,...p.prediction_coordinates,p.value,p.support_distance_km,p.classification])],
        Sites:[['Site','Longitude','Latitude','Observed kPa'],...sites.map(f=>[f.properties.id,...f.geometry.coordinates,f.properties.value])],
        Validation:[['Site','Observed kPa','Held-out prediction kPa','Error kPa'],...tests.map(t=>[t.id,t.actual,t.pred,t.error])]
    }));
    const map=report(model,condition,o);
    if(type==='png')return map.toBlob(blob=>blob?save(blob):fail(Error('Image export failed.')));
    const [page2,c]=page();
    label(c,'Leave-one-out validation   /   '+tests.length+' sites',48,65,34,'#064c39',true);
    label(c,(model.label||'IDW (p = 2)')+' · '+condition+'   ·   '+model.generated_at,48,106,23);
    charts.forEach((_,i)=>c.drawImage(chart(tests,i),28+820*(i%2),136+500*Math.floor(i/2),800,467));
    save(SbcOutput.pdf([map,page2]));
}
function init(){
    const tests=SbcGrid.validate(model);
    analysis(tests);
    for(const [k,v] of Object.entries(data.settings||{})){
        const e=control(k);if(e.type==='checkbox')e.checked=v;else e.value=v;
    }
    // A comparison uses the same display choices on both maps, without editing snapshots.
    const params=new URLSearchParams(location.search);
    const compareForm=$('rsComparison')?.querySelector('form');
    if(compareForm){
        if(params.has('compare'))for(const k of fields){
            const e=control(k),v=params.get('view_'+k);
            if(v===null)continue;
            if(e.type==='checkbox')e.checked=v==='true';
            else if(e.type==='range'&&/^\d{1,3}$/.test(v)&&Number(v)<=100)e.value=v;
            else if(e.options&&Array.from(e.options).some(option=>option.value===v))e.value=v;
        }
        compareForm.addEventListener('formdata',event=>{
            for(const [k,v] of Object.entries(options()))event.formData.set('view_'+k,String(v));
        });
    }
    $('rsStyle').onclick=()=>{
        const panel=$('rsOptions');panel.hidden=!panel.hidden;$('rsStyle').setAttribute('aria-expanded',String(!panel.hidden));
    };
    if($('rsSave'))$('rsSave').onclick=()=>{
        $('rsFields').replaceChildren(...Object.entries(options()).map(([name,v])=>{
            const e=node('input');e.type='hidden';e.name=name;e.value=typeof v==='boolean'?Number(v):v;return e;
        }));
        $('rsDialog').showModal();
    };
    function proof(m,key,o){
        const btn=node('button','','rs-figure');
        btn.type='button';btn.setAttribute('aria-label','Enlarge research figure');
        const sheet=report(m,key,o);btn.append(sheet);
        btn.onclick=()=>{
            const modal=node('dialog','','rs-enlarged'),close=node('button','Close figure','ov-button secondary');
            const view=node('div'),copy=canvas(sheet.width,sheet.height);
            copy.getContext('2d').drawImage(sheet,0,0);
            view.append(copy);modal.append(close,view);
            close.onclick=()=>modal.close();modal.onclose=()=>modal.remove();
            $('rsAnalysis').append(modal);modal.showModal();
        };
        return btn;
    }
    $('rsExport').onclick=()=>{
        if($('rsProof')){
            try{$('rsProof').replaceChildren(proof(model,condition,options()))}
            catch(e){$('rsProof').textContent=e.message}
        }
        $('rsDownloads').showModal();
    };
    document.querySelectorAll('[data-format]').forEach(button=>button.onclick=()=>{
        $('rsDownloads').close();
        try{exportResult(button.dataset.format,tests)}catch(e){fail(e)}
    });
    if(!window.L)throw Error('Map library unavailable. Reload to retry. Research exports are still available.');
    const box=$('siteMap'),wrap=box.parentElement;
    if($('rsComparison'))$('rsAnalysis').before($('rsComparison'));
    const map=L.map(box,{zoomSnap:.25,preferCanvas:true});
    map.createPane('studyLand').style.zIndex='250';
    const backgrounds={
        Satellite:L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}?blankTile=false',{maxNativeZoom:18,maxZoom:20,attribution:'Imagery: Esri, Vantor, Earthstar Geographics, and the GIS User Community'}),
        Streets:L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap contributors'}),
        Research:L.geoJSON(province,{pane:'studyLand',interactive:false,style:{color:'#4d7668',weight:1,fillColor:'#fff',fillOpacity:1}})
    };
    L.control.scale({imperial:false,position:'bottomright'}).addTo(map);
    const north=node('div','N ↑','rs-north');wrap.append(north);
    const full=node('button','','rs-expand');full.append(node('i','','fa-solid fa-expand'));full.type='button';full.setAttribute('aria-label','Toggle fullscreen map');wrap.append(full);
    $('rsFull').onclick=full.onclick=async()=>{
        try{
            if(document.fullscreenElement)await document.exitFullscreen();
            else if(wrap.requestFullscreen)await wrap.requestFullscreen();
            else wrap.classList.toggle('rs-wide');
        }catch(e){wrap.classList.toggle('rs-wide')}
        map.invalidateSize();
    };
    new ResizeObserver(()=>map.invalidateSize()).observe(box);
    const bounds=L.latLngBounds(model.sites.map(s=>s.coordinates.slice().reverse()));
    const reset=()=>map.fitBounds(bounds,{paddingTopLeft:[box.clientWidth>660?220:24,30],paddingBottomRight:[40,50],maxZoom:18});
    $('siteResetView').onclick=reset;reset();
    const layers=L.layerGroup().addTo(map);
    let base,shade;
    const sitePins=[];
    function positionLabels(){
        if(!$('rsLabels').checked)return;
        const positions=sitePins.map(p=>map.latLngToContainerPoint(p.getLatLng()));
        const used=[];
        sitePins.forEach((pin,i)=>{
            const p=positions[i],tip=pin.getTooltip();
            const offset=[[24,0],[-24,0],[0,23],[0,-23],[26,-24],[-26,24],[-26,-24],[26,24]].find(([dx,dy])=>{
                const x=p.x+dx,y=p.y+dy;
                return !positions.some(q=>Math.abs(x-q.x)<22&&Math.abs(y-q.y)<18)
                    && !used.some(q=>Math.abs(x-q.x)<33&&Math.abs(y-q.y)<23);
            });
            if(!offset){pin.closeTooltip();return}
            used.push(p.add(offset));
            tip.options.offset=L.point(offset);
            pin.openTooltip();tip.update();
        });
    }
    map.on('zoomend',positionLabels);
    function opacity(){
        const val=+$('siteOpacity').value;
        $('siteOpacityValue').textContent=val+'%';
        if(shade?.setOpacity)shade.setOpacity(val/100);else shade?.setStyle({fillOpacity:val/100});
    }
    function render(){
        const o=options(),b=bands(),isLight=o.base==='Research';
        $('rsError').hidden=true;
        if(base)map.removeLayer(base);
        sitePins.length=0;
        layers.clearLayers();map.closePopup();
        base=backgrounds[o.base].addTo(map);
        $('rsInterval').disabled=!['lines','both'].includes(o.mode);
        $('rsSmooth').disabled=!['grid','both'].includes(o.mode);
        $('rsLabels').disabled=!o.pins;
        if($('rsHelp')){
            for(const id of ['rsLabels','rsSmooth','rsInterval'])$(id).closest('label').hidden=$(id).disabled;
            $('rsHelp').textContent={
                areas:'One estimate per supported barangay. Choose a surface view for a continuous grid.',
                grid:'Shading follows the estimated SBC at each supported grid cell.',
                lines:'Contour lines connect equal estimated SBC values.',
                both:'Contour labels show estimated SBC in kPa.'
            }[o.mode];
        }
        const key=$('gisSurfaceGradient');
        window.SbcisInterpolation.renderBands(key,{...model.legend,classes:b});
        $('gisSurfaceLegend').hidden=false;
        $('gisSurfaceLegend').querySelector('.sbc-dot-key').hidden=!o.pins;
        $('rsSupport').textContent='Unshaded areas have no estimate.';
        if(o.mode==='areas'){
            shade=L.geoJSON(boundaries,{
                filter:f=>values.has(f.properties.GID_3),
                style:f=>({stroke:false,fillColor:color(values.get(f.properties.GID_3).value,b)}),
                onEachFeature(f,l){
                    const r=values.get(f.properties.GID_3);
                    l.bindPopup(node('span',f.properties.NAME_3+' · '+r.value+' kPa · Nearest site '+r.support_distance_km+' km'));
                }
            }).addTo(layers);
        }else{
            const g=grid(model);
            const merc=y=>Math.asinh(Math.tan(y*Math.PI/180));
            const w=Math.max(100,3*g.w),h=Math.max(100,3*g.h);
            const img=raster(model,o,([x,y])=>[(x-g.west)/(g.east-g.west)*w,(merc(g.north)-merc(y))/(merc(g.north)-merc(g.south))*h],w,h);
            shade=L.imageOverlay(img.toDataURL(),[[g.south,g.west],[g.north,g.east]],{interactive:true}).addTo(layers);
            shade.on('click',e=>{
                const x=Math.floor((e.latlng.lng-g.west)/g.step),y=Math.floor((g.north-e.latlng.lat)/g.step);
                const z=g.z[y*g.w+x];
                if(x>=0&&x<g.w&&z>=0)L.popup().setLatLng(e.latlng).setContent(node('span','Grid estimate · '+z.toFixed(2)+' kPa')).openOn(map);
            });
            if(o.mode==='lines')key.replaceChildren();
            if(o.mode!=='grid')key.append(node('div',+img.dataset.segments?'Contours every '+o.interval+' kPa':'No contours at this interval'));
            $('rsSupport').textContent='Grid · '+g.min.toFixed(2)+'–'+g.max.toFixed(2)+' kPa · Sampled land only';
        }
        opacity();
        if(o.borders)L.geoJSON(boundaries,{interactive:false,style:{fill:false,color:isLight?'#456656':'white',opacity:.52,weight:.65}}).addTo(layers);
        if(o.graticule){
            for(const axis of [0,1]){
                const start=axis?bounds.getWest():bounds.getSouth(),end=axis?bounds.getEast():bounds.getNorth();
                for(let a=Math.floor(start*10);a<=Math.ceil(end*10);a++){
                    const p=axis?[[bounds.getSouth(),a/10],[bounds.getNorth(),a/10]]:[[a/10,bounds.getWest()],[a/10,bounds.getEast()]];
                    L.polyline(p,{interactive:false,color:isLight?'#234538':'white',weight:1,dashArray:'4 5',opacity:.7}).addTo(layers);
                    L.marker(p[0],{interactive:false,icon:L.divIcon({className:'rs-grid-text',html:a/10+(axis?'°E':'°N')})}).addTo(layers);
                }
            }
        }
        if(o.pins)model.sites.forEach((s,i)=>{
            const id='S'+(i+1);
            const marker=L.circleMarker(s.coordinates.slice().reverse(),{radius:6,color:'white',weight:2,fillColor:'#064534',fillOpacity:1})
                .bindPopup(node('span',id+' · Recorded '+s.value+' kPa · '+s.coordinates.slice().reverse().join(', ')))
                .bindTooltip(id,{permanent:o.labels,direction:o.labels?'center':'right',className:'rs-site-id'}).addTo(layers);
            sitePins.push(marker);
        });
        positionLabels();
        if(data.comparison){
            const other=data.comparison;
            $('rsCompare').replaceChildren(...[[model,condition],[other.model,other.condition]].map(([m,k])=>{
                const fig=node('figure');fig.append(node('figcaption',(m.label||'IDW (p = 2)')+' · '+k+' · '+m.generated_at),proof(m,k,o));return fig;
            }));
        }
    }
    for(const k of fields)control(k).onchange=()=>{try{render()}catch(e){fail(e)}};
    $('siteOpacity').oninput=opacity;
    $('siteOpacity').onchange=opacity;
    if($('rsPreset'))$('rsPreset').onclick=()=>{
        $('rsMode').value='both';$('rsBase').value='Research';
        for(const id of ['rsPins','rsLabels','rsGraticule','rsSmooth'])$(id).checked=true;
        $('rsBorders').checked=false;$('siteOpacity').value=90;
        try{
            render();reset();
            $('rsHelp').textContent='Research preset applied. Use Export to preview the full figure.';
        }catch(e){fail(e)}
    };
    render();
}
try{init()}catch(e){fail(e)}
})();

