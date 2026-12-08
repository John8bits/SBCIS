<?php
if (!isset($mode, $query, $escape)) {
    http_response_code(404);
    exit;
}
$csrf = $escape($_SESSION['compiled_csrf']);
$labelInput = is_string($_POST['label'] ?? null) ? $_POST['label'] : ($sheet['sheet_label'] ?? '');
$initialDialog = $preview ? 'compiled-preview-dialog' : match ($mode) {
    'new' => 'compiled-new-dialog',
    'rename' => $sheet ? 'compiled-rename-dialog' : '',
    'replace' => $sheet ? 'compiled-replace-dialog' : '',
    default => '',
};
?>
<dialog class="compiled-dialog" id="compiled-new-dialog" aria-labelledby="compiled-new-title"<?= $initialDialog === 'compiled-new-dialog' ? ' open data-initial-open' : '' ?>>
    <div class="compiled-dialog-head"><div><span class="ov-eyebrow">COMPILED DATA</span><h2 id="compiled-new-title">New Sheet</h2></div><button type="button" class="compiled-dialog-close" data-close-dialog aria-label="Close New Sheet dialog">&times;</button></div>
    <p>Create a sheet from a CSV or Excel file. You can review the records before saving.</p>
    <?php if ($error && $mode === 'new' && !$preview): ?><div class="ov-alert" role="alert"><?= $escape($error) ?></div><?php endif; ?>
    <form class="compiled-manage-form" method="post" enctype="multipart/form-data" action="<?= $escape($query(['manage' => 'new'])) ?>" data-compiled-submit>
        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="mode" value="new">
        <label>Sheet name<input name="label" maxlength="80" value="<?= $escape($mode === 'new' ? $labelInput : '') ?>" required autocomplete="off"></label>
        <label>CSV or Excel file<input type="file" name="data_file" accept=".csv,.xlsx" required></label>
        <p class="compiled-form-help">Up to 5 MB and 5,000 data rows. <a href="?download=template">Download CSV template</a></p>
        <div class="compiled-dialog-actions"><button type="button" class="ov-button secondary" data-close-dialog>Cancel</button><button class="ov-button" name="action" type="submit" value="upload" data-loading-label="Checking file…">Preview Import</button></div>
    </form>
</dialog>
<?php if ($sheet): ?>
<dialog class="compiled-dialog" id="compiled-rename-dialog" aria-labelledby="compiled-rename-title"<?= $initialDialog === 'compiled-rename-dialog' ? ' open data-initial-open' : '' ?>>
    <div class="compiled-dialog-head"><div><span class="ov-eyebrow">SHEET SETTINGS</span><h2 id="compiled-rename-title">Rename Sheet</h2></div><button type="button" class="compiled-dialog-close" data-close-dialog aria-label="Close Rename Sheet dialog">&times;</button></div>
    <p>Change the display name for <?= $escape($sheet['sheet_label']) ?>. Its records stay in this sheet.</p>
    <?php if ($error && $mode === 'rename' && !$preview): ?><div class="ov-alert" role="alert"><?= $escape($error) ?></div><?php endif; ?>
    <form class="compiled-manage-form" method="post" action="<?= $escape($query(['manage' => 'rename'])) ?>" data-compiled-submit>
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <label>Sheet name<input name="label" maxlength="80" value="<?= $escape($mode === 'rename' ? $labelInput : $sheet['sheet_label']) ?>" required autocomplete="off"></label>
        <div class="compiled-dialog-actions"><button type="button" class="ov-button secondary" data-close-dialog>Cancel</button><button class="ov-button" name="action" type="submit" value="rename" data-loading-label="Saving…">Save Name</button></div>
    </form>
</dialog>
<dialog class="compiled-dialog" id="compiled-replace-dialog" aria-labelledby="compiled-replace-title"<?= $initialDialog === 'compiled-replace-dialog' ? ' open data-initial-open' : '' ?>>
    <div class="compiled-dialog-head"><div><span class="ov-eyebrow">SHEET SETTINGS</span><h2 id="compiled-replace-title">Replace Data</h2></div><button type="button" class="compiled-dialog-close" data-close-dialog aria-label="Close Replace Data dialog">&times;</button></div>
    <p>Upload the complete updated file for <?= $escape($sheet['sheet_label']) ?>. Current records remain until you review and confirm the replacement.</p>
    <?php if ($error && $mode === 'replace' && !$preview): ?><div class="ov-alert" role="alert"><?= $escape($error) ?></div><?php endif; ?>
    <form class="compiled-manage-form" method="post" enctype="multipart/form-data" action="<?= $escape($query(['manage' => 'replace'])) ?>" data-compiled-submit>
        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="mode" value="replace">
        <label>CSV or Excel file<input type="file" name="data_file" accept=".csv,.xlsx" required></label>
        <p class="compiled-form-help">Up to 5 MB and 5,000 data rows. <a href="?download=template">Download CSV template</a></p>
        <div class="compiled-dialog-actions"><button type="button" class="ov-button secondary" data-close-dialog>Cancel</button><button class="ov-button" name="action" type="submit" value="upload" data-loading-label="Checking file…">Preview Import</button></div>
    </form>
</dialog>
<?php endif; ?>
<?php if ($preview): ?>
<dialog class="compiled-dialog compiled-preview-dialog" id="compiled-preview-dialog" aria-labelledby="compiled-preview-title" open data-initial-open>
    <div class="compiled-dialog-head"><div><span class="ov-eyebrow">IMPORT REVIEW</span><h2 id="compiled-preview-title"><?= $escape($preview['label']) ?></h2></div><button type="button" class="compiled-dialog-close" data-close-dialog aria-label="Close import preview">&times;</button></div>
    <p class="compiled-preview-source"><?= $escape($preview['filename']) ?><?php if ($preview['worksheet'] !== null): ?> · <?= $escape($preview['worksheet']) ?><?php endif; ?></p>
    <?php if ($preview['stage'] === 'worksheet'): ?>
        <p>Choose which worksheet to import from the uploaded file.</p>
        <form method="post" class="compiled-manage-form" data-compiled-submit>
            <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="preview" value="<?= $escape($preview['token']) ?>">
            <label>Worksheet<select name="worksheet" required><option value="">Choose a worksheet</option><?php foreach ($preview['worksheets'] as $name): ?><option value="<?= $escape($name) ?>"><?= $escape($name) ?></option><?php endforeach; ?></select></label>
            <div class="compiled-dialog-actions"><button class="ov-button secondary" type="submit" name="action" value="cancel" formnovalidate>Cancel Import</button><button class="ov-button" type="submit" name="action" value="worksheet" data-loading-label="Checking worksheet…">Preview Worksheet</button></div>
        </form>
    <?php else: ?>
        <div class="compiled-preview-counts"><span><?= number_format($preview['current_count']) ?> current records</span><span><?= number_format($preview['count']) ?> valid incoming records</span></div>
        <?php if ($preview['sheet_id'] !== null): ?><p class="compiled-replace-note">Confirming replaces every record in this sheet. Records missing from the upload will be removed.</p><?php endif; ?>
        <?php if ($preview['errors']): ?><div class="ov-alert" role="alert"><strong>Fix these rows and upload the file again.</strong><ul><?php foreach ($preview['errors'] as $issue): ?><li><?= $escape($issue) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <?php if ($preview['sample']): ?><div class="compiled-scroll compiled-preview-scroll"><table class="ov-table"><caption>First <?= count($preview['sample']) ?> valid incoming records</caption><thead><tr><th scope="col">Source row</th><?php foreach ($headings as $heading): ?><th scope="col"><?= $escape($heading) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($preview['sample'] as $row): ?><tr><td><?= (int) $row['number'] ?></td><?php foreach ($row['values'] as $value): ?><td><?= $escape($value) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
        <?php if ($preview['stage'] === 'confirm'): ?>
            <form method="post" class="compiled-manage-form" data-compiled-submit><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="preview" value="<?= $escape($preview['token']) ?>"><div class="compiled-dialog-actions"><button class="ov-button secondary" type="submit" name="action" value="cancel">Cancel Import</button><button class="ov-button" type="submit" name="action" value="confirm" data-loading-label="Saving records…"><?= $preview['sheet_id'] === null ? 'Create Sheet' : 'Confirm Replacement' ?></button></div></form>
        <?php else: ?>
            <div class="compiled-dialog-actions"><button type="button" class="ov-button secondary" data-close-dialog>Close</button><a class="ov-button" href="<?= $escape($query(['manage' => $preview['sheet_id'] === null ? 'new' : 'replace'])) ?>">Choose another file</a></div>
        <?php endif; ?>
    <?php endif; ?>
</dialog>
<?php endif; ?>
