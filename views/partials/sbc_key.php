<style>
.sbc-preview-map { position:relative; isolation:isolate }
.sites .sbc-preview-map #siteMap { min-height:340px }
#gisSurfaceLegend[hidden],#gisSurfaceLegend .sbc-dot-key[hidden],
#gisSurfaceLegend .gis-surface-legend-scale,#gisSurfaceLegendUnit,
#gisSurfaceLegend:has(details:not([open])) .gis-estimate-opacity { display:none }
.sbc-preview-map #gisSurfaceLegend,.gis-map-shell #gisSurfaceLegend:not([hidden]) {
  position:absolute; left:14px; right:auto; top:auto; bottom:130px; z-index:461;
  width:fit-content; max-width:calc(100% - 28px); max-height:calc(100% - 206px);
  padding:0; overflow:auto; overscroll-behavior:contain;
  color:#193f34; background:rgba(252,255,253,.97); border:1px solid #d6e4dc;
  box-shadow:0 5px 22px #071e2830; border-radius:13px; font-size:12px; line-height:1.4
}
.sbc-preview-map #gisSurfaceLegend { z-index:1001; bottom:30px; max-height:calc(100% - 120px) }
.gis-map-shell.insights-open #gisSurfaceLegend:not([hidden]) { display:block }
.gis-map-shell.insights-open #gisSurfaceLegend .gis-estimate-opacity { display:none }
#gisSurfaceLegend summary {
  display:flex; align-items:center; gap:9px; cursor:pointer; list-style:none;
  padding:0 13px; min-height:44px; font-size:12px; font-weight:700; color:#103f32
}
#gisSurfaceLegend summary::-webkit-details-marker { display:none }
#gisSurfaceLegend summary:focus-visible { outline:2px solid #107255; outline-offset:-4px }
#gisSurfaceLegend summary::after { content:''; margin-left:auto; width:6px; height:6px;
  border:solid currentColor; border-width:0 1.5px 1.5px 0; transform:rotate(45deg) }
#gisSurfaceLegend details[open] summary::after { transform:rotate(225deg) }
#gisSurfaceGradient { display:grid; gap:7px; padding:10px 13px; margin:0; height:auto;
  min-width:190px; background:none; border:0; border-top:1px solid #dfeae4 }
#gisSurfaceGradient > div,#gisSurfaceLegend .sbc-dot-key { display:flex; align-items:center; gap:9px; font-size:12px; font-weight:500; font-variant-numeric:tabular-nums }
#gisSurfaceGradient i { flex:none; width:20px; height:12px; border-radius:4px; box-shadow:inset 0 0 0 1px #142e241a }
#gisSurfaceGradient .gis-no-estimate-key { border:1px dashed #7a9087 }
#gisSurfaceLegend .sbc-dot-key { margin:0 13px; padding:9px 0; border-top:1px solid #dfeae4 }
#gisSurfaceLegend .sbc-dot-key::before { content:''; margin:0 4px; width:12px; height:12px; border-radius:50%; background:#075842; border:2px solid white; box-shadow:0 0 0 1px #95b3aa }
#gisSurfaceLegend .gis-estimate-opacity { margin:0; padding:8px 13px }
@media(max-width:800px),(max-height:560px) {
  .gis-map-shell #gisSurfaceLegend:not([hidden]) { bottom:122px; left:10px; max-height:calc(100% - 188px) }
  .sbc-preview-map #gisSurfaceLegend { left:8px; bottom:40px; max-height:calc(100% - 52px) }
  .gis-map-shell.insights-open #gisSurfaceLegend:not([hidden]) { display:none }
}
</style>
<details open>
  <summary>Estimated SBC (kPa)</summary>
  <div id="gisSurfaceGradient" class="gis-category-legend"></div>
  <div class="sbc-dot-key"><?= htmlspecialchars($sbcKeyLabel, ENT_QUOTES, 'UTF-8') ?></div>
</details>
<script>
(() => {
  const key=document.currentScript.previousElementSibling;
  const compact=window.matchMedia('(max-width:800px), (max-height:560px)');
  key.open=!compact.matches;
  compact.addEventListener?.('change', event=>{ key.open=!event.matches; });
})();
</script>
