<?php
if (!isset($activePage) || $activePage !== 'bearing_capacity') return;
$_SESSION['record_csrf'] ??= bin2hex(random_bytes(32));
?>
<link rel="stylesheet" href="../../src/css/sbc-editor.css?v=<?= filemtime(__DIR__.'/../../src/css/sbc-editor.css') ?>">
<section class="panel" id="sbcEditor" data-token="<?= $escape($_SESSION['record_csrf']) ?>">
    <div class="panel-header"><h3>SBC recommendations</h3><button type="button" id="newProject">New project</button></div>
    <div class="sbc-content">
        <p id="sbcStatus" tabindex="-1" role="status">Loading projects…</p>
        <details id="workbookReview" hidden>
            <summary>Review workbook data · <span id="workbookCount"></span></summary>
            <p>Check the original report before publishing a recommendation. A matching project name alone does not establish which boreholes it covers.</p>
            <label>Municipality, barangay and borehole
                <select id="workbookBorehole"></select>
            </label>
            <div id="workbookValues" aria-live="polite"></div>
        </details>
        <form hidden id="projectForm" class="sbc-grid">
            <label>Project name *<input name="name" maxlength="255" required></label>
            <label>Project location<input name="location" maxlength="255"></label>
            <div class="sbc-buttons"><button class="primary">Create project</button><button type="button" id="cancelProject">Cancel</button></div>
        </form>
        <div id="sbcWorkspace" hidden>
            <label>Project *
                <input type="search" id="sbcProject" list="projectList" autocomplete="off" placeholder="Search by project name or location">
                <datalist id="projectList"></datalist>
            </label>
            <p id="members"></p>
            <details id="assignments">
                <summary>Manage project associations</summary>
                <div class="sbc-grid">
                    <label class="wide">Borehole to verify
                        <input type="search" id="member" list="memberList" autocomplete="off" placeholder="Search code, location or record number">
                        <datalist id="memberList"></datalist>
                    </label>
                    <p id="memberInfo" class="wide"></p>
                    <div class="sbc-buttons wide">
                        <button type="button" id="assign">Assign to selected project</button>
                        <button type="button" id="unlink" class="danger">Unlink borehole</button>
                    </div>
                </div>
            </details>
            <div id="reportScope" hidden>
                <div class="sbc-grid">
                    <label>Recommendation applicability *
                        <select id="scope"><option value="project">Project-Wide</option><option value="borehole">Borehole-Specific</option></select>
                    </label>
                    <label id="targetLabel" hidden>Borehole *<select id="target"></select></label>
                </div>
                <form id="reportForm" hidden>
                    <label>Source report reference<input name="source_reference" maxlength="255" placeholder="Report title, number or page, if recorded"></label>
                    <h4>Foundation and SBC recommendations</h4>
                    <p>Enter only verified report values. Leave missing fields blank. Fields marked * are required.</p>
                    <div id="conditionRows"></div>
                    <button type="button" id="addCondition">+ Add Recommendation</button>
                    <h4>Original SBC recommendation</h4>
                    <p>Up to 10 JPG or PNG pages, 5 MB and 16 megapixels each. Images are private until approved for public viewing.</p>
                    <div id="pages"></div>
                    <label class="upload">Add images<input type="file" accept=".jpg,.jpeg,.png" multiple id="pageFiles"></label>
                    <p>Saving publishes the entered text to the map. Check the project, applicability, source and image permissions first.</p>
                    <div class="sbc-buttons">
                        <button class="primary" type="submit" id="saveReport">Save recommendation</button>
                        <button type="button" id="deleteReport" class="danger">Remove recommendation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <template id="condition">
        <fieldset>
            <legend></legend>
            <div class="sbc-grid">
                <label>Foundation depth (m)<input name="foundation_depth" type="text" inputmode="decimal"></label>
                <label>Footing width (m)<input name="footing_width" type="text" inputmode="decimal"></label>
                <label>Foundation type<input name="foundation_type" maxlength="160"></label>
                <label>SBC (kPa) *<input name="capacity" type="text" inputmode="decimal" required></label>
                <label>Capacity type<select name="capacity_type"><option value="Unspecified">Not recorded</option><option>Allowable</option><option>Ultimate</option></select></label>
                <label>Additional foundation conditions<textarea name="conditions_text" maxlength="4000" rows="2"></textarea></label>
                <label>Remarks<textarea name="remarks" maxlength="4000" rows="2"></textarea></label>
            </div>
            <button class="danger" type="button">Remove row</button>
        </fieldset>
    </template>
</section>
<script defer src="../../src/js/sbc-workbook.js?v=<?= filemtime(__DIR__.'/../../src/js/sbc-workbook.js') ?>"></script>
<script defer src="../../src/js/sbc-editor.js?v=<?= filemtime(__DIR__.'/../../src/js/sbc-editor.js') ?>"></script>
