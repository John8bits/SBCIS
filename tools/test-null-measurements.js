const assert = require('node:assert/strict');
const fs = require('node:fs');
const gis = fs.readFileSync(require.resolve('../src/js/gis.js'), 'utf8');
const body = gis.match(/function average\(values\) \{([\s\S]*?)\n        \}/)[1];
const average = new Function('values', body);
assert.equal(average([null, 100]), 100);
assert.equal(average([null, null, '', '  ', undefined]), null);
assert.equal(average([0, null, 100]), 50);
assert.equal(average(['0', '100.5', '', 'bad']), 50.25);
// The homepage now uses the very same GIS runtime via an iframe.
const metric = new Function('value','suffix',gis.match(/function formatMetric\(value, suffix\) \{([\s\S]*?)\n        \}/)[1]);
for (const value of [null,undefined,'', '   ', 'abc']) assert.equal(metric(value,'m'),'Not recorded');
for (const value of [0,'0.00']) assert.equal(metric(value,'m'),'0 m');
console.log('11 missing/zero/average/shared map checks passed.');
