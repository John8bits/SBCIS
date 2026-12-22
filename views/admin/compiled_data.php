<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/bootstrap.php';
App\Support\AdminSession::requireLogin();
header('Location: municipality_data.php', true, 302);
exit;
