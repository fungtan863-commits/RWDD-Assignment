<?php
/**
 * Commuter Site Header Component
 *
 * Renders the top navigation bar for Commuter users:
 *   - Left:   APU GreenCommute logo
 *   - Center: Commuter navigation hyperlinks (collapses into a menu drawer <= 430px)
 *   - Right:  User profile icon
 *
 * Breakpoint:
 *   - Phone mode:   <= 430px
 *   - Desktop mode: >= 431px
 */
?>
<style>
    html,
    body {
        margin: 0;
        padding: 0;
    }

    .commuter-header,
    .commuter-header * {
        box-sizing: border-box;
    }

    /* Desktop mode (above 430px) */
    .commuter-header {
        position: sticky;
        top: 0;
        left: 0;
        width: 100%;
        z-index: 1000;
        background-color: #95d5b2;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        box-shadow: 0 2px 6px rgba(20, 54, 40, 0.12);
    }

    .commuter-header__bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        min-height: 80px;
        padding: 10px 20px;
    }

    .commuter-header__logo-link,
    .commuter-header__profile-link {
        display: inline-flex;
        align-items: center;
        flex-shrink: 0;
        text-decoration: none;
    }

    .commuter-header__logo {
        height: 60px;
        width: auto;
        display: block;
        object-fit: contain;
        border-radius: 4px;
    }

    .commuter-header__nav {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: nowrap;
        gap: 4px;
        flex: 1 1 auto;
        min-width: 0;
        overflow-x: auto;
    }

    .commuter-header__link {
        color: #143628;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.2;
        padding: 8px 9px;
        border-radius: 6px;
        white-space: nowrap;
        transition: background-color 0.18s ease, color 0.18s ease;
    }

    .commuter-header__link:hover,
    .commuter-header__link:focus-visible {
        background-color: rgba(20, 54, 40, 0.12);
        outline: none;
    }

    .commuter-header__link.is-active {
        background-color: #1b4332;
        color: #ffffff;
    }

    .commuter-header__link--danger {
        color: #7a1c1c;
    }

    .commuter-header__link--danger:hover,
    .commuter-header__link--danger:focus-visible {
        background-color: rgba(122, 28, 28, 0.12);
    }

    .commuter-header__right {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    .commuter-header__profile {
        width: 48px;
        height: 48px;
        object-fit: contain;
        display: block;
        border-radius: 50%;
        transition: transform 0.18s ease;
    }

    .commuter-header__profile-link:hover .commuter-header__profile {
        transform: scale(1.06);
    }

    .commuter-header__toggle {
        display: none;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        padding: 0;
        border: 1.5px solid rgba(20, 54, 40, 0.35);
        border-radius: 8px;
        background-color: rgba(255, 255, 255, 0.25);
        color: #143628;
        cursor: pointer;
    }

    .commuter-header__toggle:hover,
    .commuter-header__toggle:focus-visible {
        background-color: rgba(20, 54, 40, 0.14);
        outline: none;
    }

    .commuter-header__quick-actions {
        display: none;
    }

    /* Phone mode (430px and below) */
    @media (max-width: 430px) {
        .commuter-header__bar {
            min-height: 72px;
            padding: 8px 14px;
            gap: 10px;
        }

        .commuter-header__logo {
            height: 50px;
            max-width: 175px;
        }

        .commuter-header__profile {
            width: 40px;
            height: 40px;
        }

        .commuter-header__toggle {
            display: inline-flex;
        }

        .commuter-header__quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            width: 100%;
            padding: 8px 14px 12px;
            background-color: #95d5b2;
            border-top: 1px solid rgba(20, 54, 40, 0.15);
        }

        .commuter-header__quick-actions .commuter-header__link {
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 13px;
            padding: 10px 8px;
            background-color: rgba(255, 255, 255, 0.45);
            border: 1.5px solid rgba(20, 54, 40, 0.25);
            border-radius: 8px;
            white-space: normal;
        }

        .commuter-header__quick-actions .commuter-header__link:hover,
        .commuter-header__quick-actions .commuter-header__link:focus-visible {
            background-color: rgba(20, 54, 40, 0.14);
        }

        .commuter-header__nav {
            display: none;
            flex-direction: column;
            align-items: stretch;
            gap: 4px;
            width: 100%;
            padding: 8px 14px 14px;
            background-color: #95d5b2;
            border-top: 1px solid rgba(20, 54, 40, 0.15);
        }

        .commuter-header__nav.is-open {
            display: flex;
        }

        .commuter-header__link {
            font-size: 15px;
            padding: 11px 12px;
        }
    }
</style>

<header class="commuter-header">
    <div class="commuter-header__bar">
        <a class="commuter-header__logo-link" href="commuter_index.php" aria-label="APU GreenCommute Home">
            <img
                class="commuter-header__logo"
                src="images/logo.png"
                alt="APU GreenCommute - APIIT Education Group"
            >
        </a>

        <nav id="commuter-nav" class="commuter-header__nav" aria-label="Commuter navigation">
            <a class="commuter-header__link commuter-header__link--primary" href="book_ride.php">Book a Ride</a>
            <a class="commuter-header__link commuter-header__link--primary" href="trip_history.php">Trip History</a>
            <a class="commuter-header__link commuter-header__link--primary" href="redeem_shop.php">Redeem Shop</a>
            <a class="commuter-header__link commuter-header__link--primary" href="achievements.php">Achievements/Badges</a>
            <a class="commuter-header__link" href="total_saved.php">Total Saved</a>
            <a class="commuter-header__link" href="login.php">Login as Driver</a>
            <a class="commuter-header__link" href="driver_register.php">Register as Driver</a>
            <a class="commuter-header__link" href="aboutus.php">About Us</a>
            <a class="commuter-header__link commuter-header__link--danger" href="signout.php">Sign Out</a>
        </nav>

        <div class="commuter-header__right">
            <button
                type="button"
                class="commuter-header__toggle"
                aria-controls="commuter-nav"
                aria-expanded="false"
                aria-label="Toggle navigation menu"
            >
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>

            <a class="commuter-header__profile-link" href="profile.php" aria-label="User Profile">
                <img
                    class="commuter-header__profile"
                    src="images/user-profile.png"
                    alt="User Profile"
                >
            </a>
        </div>
    </div>

    <div class="commuter-header__quick-actions" aria-label="Quick actions"></div>
</header>

<script>
    (function () {
        const header = document.querySelector('.commuter-header');
        if (!header) return;

        const toggle = header.querySelector('.commuter-header__toggle');
        const nav = header.querySelector('#commuter-nav');
        const quickActions = header.querySelector('.commuter-header__quick-actions');
        if (!toggle || !nav || !quickActions) return;

        // Move nav outside the flex bar and show the 4 primary links as buttons underneath on phone widths
        const bar = header.querySelector('.commuter-header__bar');
        const rightGroup = header.querySelector('.commuter-header__right');
        const primaryLinks = Array.from(nav.querySelectorAll('.commuter-header__link--primary'));
        const mq = window.matchMedia('(max-width: 430px)');

        function syncNavPlacement(e) {
            if (e.matches) {
                primaryLinks.forEach(function (link) {
                    if (link.parentElement !== quickActions) {
                        quickActions.appendChild(link);
                    }
                });
                if (nav.parentElement !== header) {
                    header.appendChild(nav);
                }
            } else {
                const firstSecondary = nav.querySelector('.commuter-header__link:not(.commuter-header__link--primary)');
                primaryLinks.forEach(function (link) {
                    if (link.parentElement !== nav) {
                        nav.insertBefore(link, firstSecondary);
                    }
                });
                if (nav.parentElement !== bar) {
                    bar.insertBefore(nav, rightGroup);
                }
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        }

        syncNavPlacement(mq);
        mq.addEventListener('change', syncNavPlacement);

        toggle.addEventListener('click', function () {
            const isOpen = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(isOpen));
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && nav.classList.contains('is-open')) {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
        });
    })();
</script>
