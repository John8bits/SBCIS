<?php
if (!isset($mode, $query, $escape)) {
    http_response_code(404);
    exit;
}
if (!$preview && ($mode === '' || ($mode !== 'new' && !$sheet))) return;
$csrf = $escape($_SESSION['compiled_csrf']);
$close = $escape($query());
$labelInput = is_string($_POST['label'] ?? null) ? $_POST['label'] : ($mode === 'rename' ? $sheet['sheet_label'] : '');
?>
<section class="compiled-manage" aria-labelledby="compiled-manage-title">
    <?php if ($preview): ?>
        <h3 id="compiled-manage-title"><?= $escape($preview['label']) ?> · Import preview</h3>
        <p><?= $escape($preview['filename']) ?><?php if ($preview['worksheet'] !== null): ?> · <?= $escape($preview['worksheet']) ?><?php endif; ?></p>
        <?php if ($preview['stage'] === 'worksheet'): ?>
            <form method="post" class="compiled-manage-form">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <input type="hidden" name="preview" value="<?= $escape($preview['token']) ?>">
                <label>Worksheet
                    <select name="worksheet" required>
                        <option value="">Choose a worksheet</option>
                        <?php foreach ($preview['worksheets'] as $name): ?><option value="<?= $escape($name) ?>"><?= $escape($name) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <button class="ov-button" type="submit" name="action" value="worksheet">Preview Worksheet</button>
                <button class="ov-button secondary" type="submit" name="action" value="cancel" formnovalidate>Cancel</button>
            </form>
        <?php else: ?>
            <p><?= number_format($preview['current_count']) ?> current records · <?= number_format($preview['count']) ?> valid incoming records</p>
            <?php if ($preview['sheet_id'] !== null): ?>
                <p>Confirming replaces every record in this sheet. Records missing from the upload will be removed.</p>
            <?php endif; ?>
            <?php if ($preview['errors']): ?>
                <div class="ov-alert" role="alert">
                    <strong>Fix these rows and upload the file again.</strong>
                    <ul><?php foreach ($preview['errors'] as $issue): ?><li><?= $escape($issue) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <?php if ($preview['sample']): ?>
                <div class="compiled-scroll"><table class="ov-table">
                    <caption>First <?= count($preview['sample']) ?> valid incoming records</caption>
                    <thead><tr><th scope="col">Source row</th><?php foreach ($headings as $heading): ?><th scope="col"><?= $escape($heading) ?></th><?php endforeach; ?></tr></thead>
                    <tbody><?php foreach ($preview['sample'] as $row): ?>
                        <tr><td><?= (int) $row['number'] ?></td><?php foreach ($row['values'] as $value): ?><td><?= $escape($value) ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?></tbody>
                </table></div>
            <?php endif; ?>
            <?php if ($preview['stage'] === 'confirm'): ?>
                <form method="post" class="compiled-manage-form">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="preview" value="<?= $escape($preview['token']) ?>">
                    <button class="ov-button" type="submit" name="action" value="confirm"><?= $preview['sheet_id'] === null ? 'Create Sheet' : 'Confirm Replacement' ?></button>
                    <button class="ov-button secondary" type="submit" name="action" value="cancel">Cancel</button>
                </form>
            <?php else: ?>
                <a class="ov-button secondary" href="<?= $escape($query(['manage' => $preview['sheet_id'] === null ? 'new' : 'replace'])) ?>">Choose another file</a>
            <?php endif; ?>
        <?php endif; ?>
    <?php elseif ($mode === 'new' || $sheet): ?>
        <h3 id="compiled-manage-title"><?= $escape(match ($mode) {
            'new' => 'New Sheet',
            'rename' => 'Rename ' . $sheet['sheet_label'],
            'replace' => 'Replace data in ' . $sheet['sheet_label'],
        }) ?></h3>
        <?php if ($mode === 'replace'): ?><p>Upload the complete updated file for this sheet. The current records stay available until you confirm.</p><?php endif; ?>
        <form method="post" class="compiled-manage-form" <?= $mode !== 'rename' ? 'enctype="multipart/form-data"' : '' ?>>
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="mode" value="<?= $escape($mode) ?>">
            <?php if ($mode !== 'replace'): ?><label>Sheet name<input name="label" maxlength="80" value="<?= $escape($labelInput) ?>" required></label><?php endif; ?>
            <?php if ($mode !== 'rename'): ?><label>CSV or Excel file<input type="file" name="data_file" accept=".csv,.xlsx" required aria-describedby="compiled-upload-help"></label><?php endif; ?>
            <button class="ov-button" name="action" type="submit" value="<?= $mode === 'rename' ? 'rename' : 'upload' ?>"><?= $mode === 'rename' ? 'Save Name' : 'Preview Import' ?></button>
            <a class="ov-button secondary" href="<?= $close ?>">Cancel</a>
        </form>
        <?php if ($mode !== 'rename'): ?><p id="compiled-upload-help">Up to 5 MB and 5,000 data rows. <a href="?download=template">Download CSV template</a></p><?php endif; ?>
    <?php endif; ?>
</section>
