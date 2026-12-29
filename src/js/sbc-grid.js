// Geographic grid: [longitude, latitude], north first, samples at cell centers.
const SbcGrid=(()=>{
    const rad=Math.PI/180;
    function distance([x,y],[a,b]){
        const h=Math.sin((y-b)*rad/2)**2+Math.cos(y*rad)*Math.cos(b*rad)*Math.sin((x-a)*rad/2)**2;
        return 12742.0176*Math.atan2(Math.sqrt(h),Math.sqrt(Math.max(0,1-h)));
    }
    function estimate(p,sites,fit={}){
        const ebk=fit.algorithm==='ebk';
        let sum=0,total=0,nearest=Infinity;
        if(ebk)sum=fit.mean;
        for(let i=0;i<sites.length;i++){
            const s=sites[i];
            const d=distance(p,s.coordinates);
            if(d<1e-8)return [s.value,0];
            nearest=Math.min(nearest,d);
            if(ebk){
                for(const t of fit.terms)sum+=t.coeff[i]*Math.exp(-d/t.range);
            }else{
                const w=d**(-(fit.power??2));
                sum+=s.value*w;total+=w;
            }
        }
        const value=ebk?sum:sum/total;
        if(fit.algorithm&&(!Number.isFinite(value)||value<=0))throw Error('Unsupported prediction. Check the model inputs.');
        return [value,nearest];
    }
    function validate(m){
        const sites=m.sites,n=m.validation.sample_count;
        if(m.fit)for(const r of m.surface_values){
            if(Math.abs(estimate(r.prediction_coordinates,sites,m.fit)[0]-r.value)>.005001)
                throw Error('Map estimates differ from the server. Refresh the preview.');
        }
        const tests=Array.from({length:n},(_,j)=>{
            const i=Math.round(j*(sites.length-1)/(n-1)),s=sites[i];
            const pred=m.fit?.algorithm==='ebk'?m.heldOut[j]:estimate(s.coordinates,sites.filter((_,k)=>i!==k),m.fit)[0];
            return {id:'S'+(i+1),actual:s.value,pred,error:pred-s.value};
        });
        const mae=tests.reduce((a,t)=>a+Math.abs(t.error),0)/n;
        const rmse=Math.sqrt(tests.reduce((a,t)=>a+t.error*t.error,0)/n);
        if(!Number.isFinite(mae+rmse)||Math.abs(mae-m.validation.mae)>.005001||Math.abs(rmse-m.validation.rmse)>.005001)
            throw Error('Validation differs from the server. Refresh the preview.');
        return tests;
    }
    function hull(sites){
        const points=sites.map(s=>s.coordinates).sort((a,b)=>a[0]-b[0]||a[1]-b[1]);
        function half(list){
            const h=[];
            for(const p of list){
                while(h.length>=2){
                    const a=h.at(-2),b=h.at(-1);
                    if((b[0]-a[0])*(p[1]-a[1])>(b[1]-a[1])*(p[0]-a[0]))break;
                    h.pop();
                }
                h.push(p);
            }
            h.pop();return h;
        }
        return half(points).concat(half(points.reverse()));
    }
    const polygons=collection=>collection.features.flatMap(f=>f.geometry.type==='Polygon'?[f.geometry.coordinates]:f.geometry.coordinates);
    // Scanline parity includes holes. Intersect land and sampling hull before estimating.
    function mask(polys,g){
        const bits=new Uint8Array(g.w*g.h);
        for(const polygon of polys){
            const rows=Array.from({length:g.h},()=>[]);
            for(const ring of polygon)for(let i=0,j=ring.length-1;i<ring.length;j=i++){
                const [x,y]=ring[j],[a,b]=ring[i];
                if(y===b)continue;
                const start=Math.max(0,Math.ceil((g.north-Math.max(y,b))/g.step-.5));
                const end=Math.min(g.h,Math.ceil((g.north-Math.min(y,b))/g.step-.5));
                for(let r=start;r<end;r++){
                    const lon=x+(g.north-(r+.5)*g.step-y)*(a-x)/(b-y);
                    rows[r].push(Math.max(0,Math.min(g.w,Math.ceil((lon-g.west)/g.step-.5))));
                }
            }
            rows.forEach((row,r)=>{
                row.sort((a,b)=>a-b);
                for(let i=1;i<row.length;i+=2)bits.fill(1,r*g.w+row[i-1],r*g.w+row[i]);
            });
        }
        return bits;
    }
    function grid(sites,province,barangays,fit){
        const ring=hull(sites),xs=ring.map(p=>p[0]),ys=ring.map(p=>p[1]);
        const west=Math.min(...xs),north=Math.max(...ys),dx=Math.max(...xs)-west,dy=north-Math.min(...ys);
        const step=Math.max(dx,dy)/400;
        const w=Math.ceil(dx/step),h=Math.ceil(dy/step);
        const g={w,h,west,north,step,east:west+w*step,south:north-h*step,z:new Float32Array(w*h).fill(-9999)};
        const support=mask([[ring]],g),land=mask(polygons(province),g),local=mask(polygons(barangays),g);
        g.min=Infinity;g.max=-Infinity;
        for(let i=0;i<g.z.length;i++){
            if(!support[i]||!land[i]||!local[i])continue;
            const [v,d]=estimate([west+(i%w+.5)*step,north-(Math.floor(i/w)+.5)*step],sites,fit);
            if(d>35)continue;
            g.z[i]=v;g.min=Math.min(g.min,v);g.max=Math.max(g.max,v);
        }
        if(!Number.isFinite(g.min))throw Error('No supported grid cells for this condition.');
        return g;
    }
    // Triangulate only fully supported cells; never bridge a NoData gap.
    function contours(g,interval){
        const segments=[],{w,h,z}=g;
        if((g.max-g.min)/interval>300)throw Error('Choose a wider contour interval.');
        for(let y=0;y<h-1;y++)for(let x=0;x<w-1;x++){
            const i=y*w+x,vals=[z[i],z[i+1],z[i+w+1],z[i+w]];
            if(vals.includes(-9999))continue;
            const lo=Math.min(...vals),hi=Math.max(...vals);
            for(let level=Math.ceil(lo/interval)*interval;level<hi;level+=interval){
                const pt=[[x,y],[x+1,y],[x+1,y+1],[x,y+1]];
                for(const tri of [[0,1,2],[0,2,3]]){
                    const cut=[];
                    for(let j=0;j<3;j++){
                        const a=tri[j],b=tri[(j+1)%3];
                        if((vals[a]>level)===(vals[b]>level))continue;
                        const f=(level-vals[a])/(vals[b]-vals[a]);
                        cut.push(pt[a].map((v,k)=>v+.5+f*(pt[b][k]-v)));
                    }
                    if(cut.length===2)segments.push([level,...cut]);
                }
            }
        }
        return segments;
    }
    return {distance,estimate,validate,grid,contours,polygons};
})();
if(typeof module!=='undefined')module.exports=SbcGrid;
