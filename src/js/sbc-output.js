// Offline writers. No record, location or document is sent to a rendering API.
const SbcOutput=(()=>{
    const bytes=s=>new TextEncoder().encode(s);
    function download(blob,name){
        const link=document.createElement('a');
        link.href=URL.createObjectURL(blob);link.download=name;link.click();
        setTimeout(()=>URL.revokeObjectURL(link.href),60000);
    }
    function tiff(g){
        const keys=[1,1,0,3,1024,0,1,2,1025,0,1,1,2048,0,1,4326];
        const tags=[[256,4,g.w],[257,4,g.h],[258,3,32],[259,3,1],[262,3,1],
            [273,4,512],[277,3,1],[278,4,g.h],[279,4,g.z.length*4],[284,3,1],[339,3,3],
            [33550,12,256,3],[33922,12,280,6],[34735,3,328,keys.length],[42113,2,368,6]];
        const buf=new ArrayBuffer(512+g.z.length*4),d=new DataView(buf);
        const short=(i,v)=>d.setUint16(i,v,true),long=(i,v)=>d.setUint32(i,v,true);
        short(0,0x4949);short(2,42);long(4,8);short(8,tags.length);
        tags.forEach(([key,type,v,count=1],i)=>{
            const k=10+i*12;short(k,key);short(k+2,type);long(k+4,count);long(k+8,v);
        });
        [g.step,g.step,0,0,0,0,g.west,g.north,0].forEach((v,i)=>d.setFloat64(256+8*i,v,true));
        keys.forEach((v,i)=>short(328+i*2,v));
        new Uint8Array(buf,368,6).set(bytes('-9999'));
        g.z.forEach((v,i)=>d.setFloat32(512+4*i,v,true));
        return new Blob([buf],{type:'image/tiff'});
    }
    function zip(files){
        const body=[],index=[];
        let offset=0,size=0;
        const u=(v,n=4)=>Array.from({length:n},(_,i)=>v>>>(8*i)&255),s=v=>u(v,2);
        for(const [name,src] of Object.entries(files)){
            const data=bytes(src),file=bytes(name);
            let crc=-1;
            for(const c of data){crc^=c;for(let j=0;j<8;j++)crc=(crc>>>1)^((crc&1)?0xedb88320:0);}
            const fields=[...s(20),...u(0),...s(0),...s(33),...u(~crc),...u(data.length),...u(data.length),...s(file.length),...s(0)];
            const head=new Uint8Array([...u(0x04034b50),...fields,...file]);
            const entry=new Uint8Array([...u(0x02014b50),...s(20),...fields,...u(0),...s(0),...u(0),...u(offset),...file]);
            body.push(head,data);index.push(entry);offset+=head.length+data.length;size+=entry.length;
        }
        return new Blob([...body,...index,new Uint8Array([...u(0x06054b50),...u(0),...s(index.length),...s(index.length),...u(size),...u(offset),...s(0)])],
            {type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'});
    }
    function workbook(sheets){
        const schema='http://schemas.openxmlformats.org/',rel=schema+'officeDocument/2006/relationships',ns=schema+'spreadsheetml/2006/main';
        const mime='application/vnd.openxmlformats-officedocument.spreadsheetml.';
        const refs=items=>'<Relationships xmlns="'+schema+'package/2006/relationships">'+items.map(([type,path],i)=>'<Relationship Id="rId'+(i+1)+'" Type="'+rel+'/'+type+'" Target="'+path+'"/>').join('')+'</Relationships>';
        const files={'_rels/.rels':refs([['officeDocument','xl/workbook.xml']])};
        const names=Object.keys(sheets),paths=names.map((_,i)=>'worksheets/sheet'+(i+1)+'.xml');
        files['xl/_rels/workbook.xml.rels']=refs(paths.map(p=>['worksheet',p]));
        files['[Content_Types].xml']='<Types xmlns="'+schema+'package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="'+mime+'sheet.main+xml"/>'+paths.map(p=>'<Override PartName="/xl/'+p+'" ContentType="'+mime+'worksheet+xml"/>').join('')+'</Types>';
        files['xl/workbook.xml']='<workbook xmlns="'+ns+'" xmlns:r="'+rel+'"><sheets>'+names.map((name,i)=>'<sheet name="'+name+'" sheetId="'+(i+1)+'" r:id="rId'+(i+1)+'"/>').join('')+'</sheets></workbook>';
        const esc=v=>String(v).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;');
        names.forEach((name,i)=>{
            const rows=sheets[name].map(row=>'<row>'+row.map(v=>Number.isFinite(v)?'<c><v>'+v+'</v></c>':'<c t="inlineStr"><is><t>'+esc(v)+'</t></is></c>').join('')+'</row>');
            files['xl/'+paths[i]]='<worksheet xmlns="'+ns+'"><cols><col min="1" max="12" width="26" customWidth="1"/></cols><sheetData>'+rows.join('')+'</sheetData></worksheet>';
        });
        return zip(files);
    }
    function pdf(pages){
        const parts=[],offsets=[0];let length=0;
        function write(piece){const b=typeof piece==='string'?bytes(piece):piece;parts.push(b);length+=b.length;}
        function obj(id,header,stream){
            offsets[id]=length;write(id+' 0 obj\n<< '+header);
            if(stream){write(' /Length '+stream.length+' >>\nstream\n');write(stream);write('\nendstream');}
            else write(' >>');
            write('\nendobj\n');
        }
        write('%PDF-1.4\n');
        obj(1,'/Type /Catalog /Pages 2 0 R');
        obj(2,'/Type /Pages /Count '+pages.length+' /Kids ['+pages.map((_,i)=>(3+3*i)+' 0 R').join(' ')+']');
        pages.forEach((canvas,i)=>{
            const id=3+3*i;
            const jpg=Uint8Array.from(atob(canvas.toDataURL('image/jpeg',.95).split(',')[1]),c=>c.charCodeAt(0));
            obj(id,'/Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /XObject << /Img '+(id+1)+' 0 R >> >> /Contents '+(id+2)+' 0 R');
            obj(id+1,'/Type /XObject /Subtype /Image /Width '+canvas.width+' /Height '+canvas.height+' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode',jpg);
            obj(id+2,'',bytes('q 842 0 0 595 0 0 cm /Img Do Q'));
        });
        const xref=length;
        write('xref\n0 '+offsets.length+'\n0000000000 65535 f \n');
        offsets.slice(1).forEach(v=>write(String(v).padStart(10,'0')+' 00000 n \n'));
        write('trailer\n<< /Size '+offsets.length+' /Root 1 0 R >>\nstartxref\n'+xref+'\n%%EOF\n');
        return new Blob(parts,{type:'application/pdf'});
    }
    return {tiff,workbook,pdf,download};
})();
if(typeof module!=='undefined')module.exports=SbcOutput;
