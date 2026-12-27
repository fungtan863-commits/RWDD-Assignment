<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$profileHref = is_file(__DIR__ . '/TXFpersonalpage.php') ? 'TXFpersonalpage.php' : 'profile.php';
$logoutHref  = is_file(__DIR__ . '/logout.php') ? 'logout.php' : 'login.php';
?>
<header class="verifier-header" role="banner">
    <div class="verifier-header-inner">
        <a href="verifier_dashboard.php" class="verifier-brand" aria-label="GreenCommute APU Verifier Home">
            <img src="images/logo.png" alt="APU APIIT GreenCommute" class="verifier-logo">
        </a>

        <nav class="verifier-nav" aria-label="Verifier Navigation">
            <a href="verifier_dashboard.php" class="verifier-link <?php echo $currentPage === 'verifier_dashboard.php' ? 'is-active' : ''; ?>">
                Verify
            </a>
            <a href="redeem_voucher.php" class="verifier-link <?php echo $currentPage === 'redeem_voucher.php' ? 'is-active' : ''; ?>">
                Redeem Shop
            </a>
            <a href="<?php echo htmlspecialchars($logoutHref, ENT_QUOTES, 'UTF-8'); ?>" class="verifier-link verifier-logout">
                Sign Out
            </a>
        </nav>

        <a href="<?php echo htmlspecialchars($profileHref, ENT_QUOTES, 'UTF-8'); ?>" class="verifier-profile-btn" title="Profile" aria-label="Profile">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 12a4.5 4.5 0 1 0-4.5-4.5A4.5 4.5 0 0 0 12 12Zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5Z"/>
            </svg>
        </a>
    </div>
</header>

<style>
    .verifier-header {
        width: 100%;
        background-color: #9ED5B2;
        border-bottom: 1px solid rgba(15, 23, 42, 0.08);
    }

    .verifier-header-inner {
        max-width: 1360px;
        margin: 0 auto;
        padding: 10px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }

    .verifier-brand {
        display: inline-flex;
        align-items: center;
        text-decoration: none;
        flex-shrink: 0;
    }

    .verifier-logo {
        height: 58px;
        width: auto;
        display: block;
        border-radius: 4px;
    }

    .verifier-nav {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 24px;
        margin-left: auto;
    }

    .verifier-link {
        text-decoration: none;
        color: #1F2937;
        font-size: 0.96rem;
        font-weight: 600;
        padding: 6px 2px;
        border-bottom: 2px solid transparent;
        transition: color 0.15s ease, border-color 0.15s ease;
    }

    .verifier-link:hover,
    .verifier-link.is-active {
        color: #1B4332;
        border-bottom-color: #1B4332;
    }

    .verifier-logout {
        color: #991B1B;
    }

    .verifier-logout:hover {
        color: #7F1D1D;
        border-bottom-color: #7F1D1D;
    }

    .verifier-profile-btn {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        border: 2px solid #111827;
        color: #111827;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        flex-shrink: 0;
        background: transparent;
    }

    .verifier-profile-btn:hover {
        background: rgba(17, 24, 39, 0.08);
    }

    @media (max-width: 720px) {
        .verifier-header-inner {
            padding: 10px 14px;
            gap: 12px;
        }

        .verifier-logo {
            height: 44px;
        }

        .verifier-nav {
            gap: 14px;
        }

        .verifier-link {
            font-size: 0.9rem;
        }
    }
</style>