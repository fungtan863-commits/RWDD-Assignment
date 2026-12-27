<?php
require_once __DIR__ . '/dbconn.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Whitelist mapping of role names -> header and nav file paths
// Adjust the file paths if your partials live in a subfolder (e.g., __DIR__ . '/includes/...')
$roleLayouts = [
    'ADMIN' => [
        'header' => __DIR__ . '/header.php',
        'nav'    => __DIR__ . '/navAdmin.php',
    ],
    'STUDENT' => [
        'header' => __DIR__ . '/commuterHeader.php',
    ],
    'DRIVER' => [
        'header' => __DIR__ . '/header.php',
        'nav'    => __DIR__ . '/navDriver.php',
    ],
    'TRANSPORT_VERIFIER' => [
        'header' => __DIR__ . '/header.php',
        'nav'    => __DIR__ . '/navVerifier.php',
    ],
];

$guestLayout = [
    'header' => __DIR__ . '/header.php',
    'nav'    => __DIR__ . '/navGuest.php',
];

// 2. Resolve the active role from session (normalized to uppercase)
$rawRole    = $_SESSION['active_role'] ?? $_SESSION['role'] ?? '';
$activeRole = strtoupper(trim((string) $rawRole));

// 3. Select the matching layout or fall back to guest
$layout = $roleLayouts[$activeRole] ?? $guestLayout;

// 4. Safely include header and navigation files if they exist
$loadPartial = static function (?string $filePath, string $label): void {
    if ($filePath === null || $filePath === '') {
        return;
    }

    if (is_file($filePath) && is_readable($filePath)) {
        require_once $filePath;
    } else {
        // Log missing file for developers without exposing server paths to users
        error_log("navRole.php: Missing {$label} file at {$filePath}");
    }
};
?>

<div class="role-shell" style="display: contents;" data-active-role="<?php echo htmlspecialchars($activeRole ?: 'GUEST', ENT_QUOTES, 'UTF-8'); ?>">
    <?php
        $loadPartial($layout['header'] ?? null, 'header');
        $loadPartial($layout['nav'] ?? null, 'navigation');
    ?>
</div>