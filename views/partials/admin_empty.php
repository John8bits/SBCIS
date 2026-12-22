<?php if (!isset($emptyTitle, $escape)) { http_response_code(404); exit; } ?>
<div class="admin-empty">
    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
    <h3><?= $escape($emptyTitle) ?></h3>
    <p>Enter a borehole and its soil layers, or import multiple records from Excel.</p>
    <div class="start-actions">
        <?php if ($sidebarPage === 'soil_records.php'): ?>
            <button type="button" class="admin-action" id="openRecord"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add borehole</button>
        <?php else: ?>
            <a href="soil_records.php?new=1" class="admin-action"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add borehole</a>
        <?php endif; ?>
        <a href="municipality_data.php?upload=1" class="admin-action alternate"><i class="fa-solid fa-upload" aria-hidden="true"></i>Import workbook</a>
    </div>
</div>
