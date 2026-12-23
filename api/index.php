<?php

// Prevent Symfony/Laravel from treating "/api" as the application base path.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../public/index.php';

// Forward Vercel serverless requests to Laravel's public front controller.
require __DIR__ . '/../public/index.php';
