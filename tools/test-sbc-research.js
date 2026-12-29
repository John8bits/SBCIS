// Run from the project root. Uses only the current published data, without writes.
const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const grid=require('../src/js/sbc-grid');
const output=require('../src/js/sbc-output');
const php=String.raw`require 'config/bootstrap.php';
$s=new App\Services\ProjectSurface(App\Database\Connection::get());
echo json_encode([array_values($s->data['models']),json_decode(App\Services\BoundaryData::read('boundary')),json_decode(App\Services\BoundaryData::read('barangays'))],JSON_THROW_ON_ERROR);`;
async function test(){
    const [models,province,areas]=JSON.parse(execFileSync('php',['-r',php],{maxBuffer:16000000}));
    assert.ok(models.length,'No published model to compare');
    for(const m of models){
        const tests=grid.validate(m);
        assert.equal(tests.length,m.validation.sample_count);
        for(const site of m.sites)assert.equal(grid.estimate(site.coordinates,m.sites)[0],site.value);
        for(const item of m.surface_values){
            const [v,d]=grid.estimate(item.prediction_coordinates,m.sites);
            assert.ok(Math.abs(v-item.value)<.006);
            assert.ok(d<=35.001);
        }
        const g=grid.grid(m.sites,province,areas);
        const file=new DataView(await output.tiff(g).arrayBuffer());
        assert.equal(file.getUint16(2,true),42);
        assert.equal(file.getUint16(358,true),4326);
        assert.equal(file.getFloat64(304,true),g.west);
        assert.equal(file.getFloat64(312,true),g.north);
        const valid=[];
        for(let i=0;i<g.z.length;i++){
            assert.equal(file.getFloat32(512+i*4,true),g.z[i]);
            if(g.z[i]!==-9999)valid.push(i);
        }
        assert.ok(valid.length>0 && valid.length<g.z.length);
        for(const i of valid.filter((_,i)=>i%300===0)){
            const [v,d]=grid.estimate([g.west+(i%g.w+.5)*g.step,g.north-(Math.floor(i/g.w)+.5)*g.step],m.sites);
            assert.ok(d<=35);
            assert.equal(Math.fround(v),g.z[i]);
        }
        console.log(m.method,tests.length,'held-out predictions,',m.surface_values.length,'centroids,',valid.length,'supported cells');
    }
    const z=new Float32Array([0,100,0,100]);
    const segments=grid.contours({w:2,h:2,z,min:0,max:100},50).filter(s=>s[0]===50);
    assert.equal(segments.length,2);
    assert.ok(segments.every(([,a,b])=>a[0]===1&&b[0]===1));
    z[2]=-9999;
    assert.equal(grid.contours({w:2,h:2,z,min:0,max:100},50).length,0);
}
test().catch(e=>{console.error(e);process.exitCode=1});
