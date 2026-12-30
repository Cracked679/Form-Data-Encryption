<?php
declare(strict_types=1);

// Retired legacy AJAX endpoint. All mutations now use the local form with CSRF protection.
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['error' => 'Legacy endpoint retired. Use the local demo at /.']);
