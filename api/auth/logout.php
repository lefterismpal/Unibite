<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

require_method('POST');
logout_user();
json_response(['ok' => true]);
