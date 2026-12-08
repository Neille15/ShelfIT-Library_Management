<?php
declare(strict_types=1);

// Compatibility entry point for XAMPP installs that point DocumentRoot at the
// repository instead of the safer `public/` directory. The application still
// executes only from public/, so private configuration and application files
// are never rendered by this entry point.
$query = $_SERVER['QUERY_STRING'] ?? '';
$location = 'public/index.php' . ($query !== '' ? '?' . $query : '');
header('Location: ' . $location, true, 302);
exit;
