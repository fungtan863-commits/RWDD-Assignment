<?php
declare(strict_types=1);
require_once __DIR__ . '/navRole.php'; 
// session_start();

require_once __DIR__ . '/dbconn.php';

// Active user account ID (falls back to account #1 for demo/assignment preview)
$accountId = isset($_SESSION['account_id']) ? (int) $_SESSION['account_id'] : 1;

// Build the 13-month window: last year's October through this year's October
$now = new DateTimeImmutable('now');
$thisYear = (int) $now->format('Y');
$lastYear = $thisYear - 1;

$rangeStart = new DateTimeImmutable(sprintf('%d-10-01 00:00:00', $lastYear));
$rangeEnd   = new DateTimeImmutable(sprintf('%d-10-31 23:59:59', $thisYear));

// Weekly window: rolling last 7 days (inclusive of today)
$weekStart = $now->modify('-6 days')->setTime(0, 0, 0);
$weekEnd   = $now->setTime(23, 59, 59);

// Initialize monthly buckets (ensures all 13 months appear even with zero rides)
$monthKeys   = [];
$monthLabels = [];
$co2Monthly  = [];
$congMonthly = [];

$cursor = $rangeStart;
while ($cursor <= $rangeEnd) {
    $key = $cursor->format('Y-m');
    $monthKeys[]   = $key;
    $monthLabels[] = $cursor->format("M 'y");
    $co2Monthly[$key]  = 0.0;
    $congMonthly[$key] = 0.0;
    $cursor = $cursor->modify('+1 month');
}

// Default display values
$userFullName     = 'Guest User';
$weeklyCo2        = 0.0;
$weeklyCongestion = 0.0;
$yearlyCo2Total   = 0.0;
$yearlyCongTotal  = 0.0;
$dbError          = null;

try {
    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new RuntimeException('Database connection ($conn) was not initialized by dbconn.php.');
    }

    mysqli_set_charset($conn, 'utf8mb4');

    // 1. Fetch user's full name (first name + last name)
    $userStmt = $conn->prepare(
        'SELECT full_name
         FROM accounts
         WHERE account_id = ?
         LIMIT 1'
    );
    if ($userStmt === false) {
        throw new RuntimeException('Failed to prepare user query: ' . $conn->error);
    }
    $userStmt->bind_param('i', $accountId);
    $userStmt->execute();
    $userRow = $userStmt->get_result()->fetch_assoc();
    $userStmt->close();

    if ($userRow && !empty($userRow['full_name'])) {
        $userFullName = trim((string) $userRow['full_name']);
    }

    // 2. Fetch weekly CO2 (kg) and congestion saved (minutes)
    $weekStartStr = $weekStart->format('Y-m-d H:i:s');
    $weekEndStr   = $weekEnd->format('Y-m-d H:i:s');

    $weeklyStmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(rv.co2_saved_kg), 0) AS weekly_co2,
            COALESCE(SUM(rv.congestion_saved_minutes), 0) AS weekly_congestion
         FROM ride_verifications rv
         INNER JOIN ride_requests rr ON rv.ride_id = rr.ride_id
         WHERE (rr.commuter_account_id = ? OR rr.driver_account_id = ?)
           AND rv.verification_status = 'VERIFIED'
           AND rv.verified_at >= ?
           AND rv.verified_at <= ?"
    );
    if ($weeklyStmt === false) {
        throw new RuntimeException('Failed to prepare weekly query: ' . $conn->error);
    }
    $weeklyStmt->bind_param('iiss', $accountId, $accountId, $weekStartStr, $weekEndStr);
    $weeklyStmt->execute();
    $weeklyRow = $weeklyStmt->get_result()->fetch_assoc();
    $weeklyStmt->close();

    if ($weeklyRow) {
        $weeklyCo2        = (float) $weeklyRow['weekly_co2'];
        $weeklyCongestion = (float) $weeklyRow['weekly_congestion'];
    }

    // 3. Fetch monthly CO2 and congestion saved (Oct last year – Oct this year)
    $rangeStartStr = $rangeStart->format('Y-m-d H:i:s');
    $rangeEndStr   = $rangeEnd->format('Y-m-d H:i:s');

    $monthlyStmt = $conn->prepare(
        "SELECT
            DATE_FORMAT(rv.verified_at, '%Y-%m') AS month_key,
            COALESCE(SUM(rv.co2_saved_kg), 0) AS total_co2,
            COALESCE(SUM(rv.congestion_saved_minutes), 0) AS total_congestion
         FROM ride_verifications rv
         INNER JOIN ride_requests rr ON rv.ride_id = rr.ride_id
         WHERE (rr.commuter_account_id = ? OR rr.driver_account_id = ?)
           AND rv.verification_status = 'VERIFIED'
           AND rv.verified_at >= ?
           AND rv.verified_at <= ?
         GROUP BY DATE_FORMAT(rv.verified_at, '%Y-%m')
         ORDER BY month_key ASC"
    );
    if ($monthlyStmt === false) {
        throw new RuntimeException('Failed to prepare monthly query: ' . $conn->error);
    }
    $monthlyStmt->bind_param('iiss', $accountId, $accountId, $rangeStartStr, $rangeEndStr);
    $monthlyStmt->execute();
    $monthlyResult = $monthlyStmt->get_result();

    while ($row = $monthlyResult->fetch_assoc()) {
        $key = (string) $row['month_key'];
        if (array_key_exists($key, $co2Monthly)) {
            $co2Monthly[$key]  = round((float) $row['total_co2'], 2);
            $congMonthly[$key] = round((float) $row['total_congestion'], 2);
        }
    }
    $monthlyStmt->close();

    $yearlyCo2Total  = array_sum($co2Monthly);
    $yearlyCongTotal = array_sum($congMonthly);
} catch (Throwable $e) {
    error_log('Homepage.php database error: ' . $e->getMessage());
    $dbError = 'Unable to load live ride data right now. Please verify your database connection.';
}

// Prepare JSON payload safely for JavaScript charts
$chartPayload = [
    'labels'     => $monthLabels,
    'co2'        => array_values($co2Monthly),
    'congestion' => array_values($congMonthly),
    'rangeText'  => sprintf('Oct %d – Oct %d', $lastYear, $thisYear),
];
$chartJson = json_encode(
    $chartPayload,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homepage — Impact Dashboard</title>
    <style>
        :root {
            --bg-page: #1B4332;
            --bg-header: #264653;
            --text-header: #FAF7F2;
            --text-header-muted: rgba(250, 247, 242, 0.8);
            --bg-chart: #FAFAFA;
            --bar-color: #0F172A;
            --bar-hover: #334155;
            --text-chart: #18181B;
            --text-chart-muted: #52525B;
            --grid-line: rgba(24, 24, 27, 0.1);
            --border-subtle: rgba(24, 24, 27, 0.08);
            --radius-lg: 16px;
            --radius-md: 12px;
            --shadow-card: 0 12px 30px rgba(0, 0, 0, 0.22);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background-color: var(--bg-page);
            color: var(--text-header);
            font-family: "Segoe UI", system-ui, -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .page-shell {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 16px 14px 36px;
        }

        /* Top welcome & weekly summary section (#264653) */
        .hero-card {
            background-color: var(--bg-header);
            color: var(--text-header);
            border-radius: var(--radius-lg);
            padding: 22px 18px;
            box-shadow: var(--shadow-card);
            margin-bottom: 20px;
        }

        .welcome-heading {
            margin: 0 0 16px;
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--text-header);
            overflow-wrap: anywhere;
        }

        .weekly-label {
            margin: 0 0 12px;
            font-size: 0.85rem;
            font-weight: 500;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: var(--text-header-muted);
        }

        /* Mobile-first (< 430px): stats stacked neatly */
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .stat-box {
            background-color: rgba(250, 247, 242, 0.08);
            border: 1px solid rgba(250, 247, 242, 0.14);
            border-radius: var(--radius-md);
            padding: 14px 16px;
        }

        .stat-title {
            font-size: 0.85rem;
            color: var(--text-header-muted);
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 1.65rem;
            font-weight: 700;
            color: var(--text-header);
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }

        .stat-unit {
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--text-header);
            margin-left: 4px;
        }

        /* Graceful DB error banner */
        .notice-banner {
            background-color: #FEF3C7;
            color: #78350F;
            border-radius: var(--radius-md);
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Charts container — Mobile (< 430px): stacked vertically */
        .charts-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .chart-card {
            background-color: var(--bg-chart);
            color: var(--text-chart);
            border-radius: var(--radius-lg);
            padding: 18px 14px 16px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-subtle);
            position: relative;
            min-width: 0;
        }

        .chart-header {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-bottom: 14px;
        }

        .chart-title {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text-chart);
        }

        .chart-subtitle {
            margin: 0;
            font-size: 0.82rem;
            color: var(--text-chart-muted);
        }

        .chart-total {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-chart);
            font-variant-numeric: tabular-nums;
        }

        .chart-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 4px;
        }

        .bar-chart {
            position: relative;
            display: grid;
            grid-template-columns: 38px 1fr;
            gap: 8px;
            min-width: 340px;
            height: 240px;
            align-items: stretch;
        }

        .y-axis {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: right;
            font-size: 0.7rem;
            color: var(--text-chart);
            padding: 2px 0 36px;
            font-variant-numeric: tabular-nums;
            user-select: none;
        }

        .plot-area {
            position: relative;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .bars-stage {
            position: relative;
            flex: 1;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 4px;
            border-bottom: 1.5px solid var(--text-chart);
            border-left: 1px solid var(--grid-line);
            padding: 6px 4px 0;
        }

        .grid-lines {
            position: absolute;
            inset: 6px 0 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            pointer-events: none;
        }

        .grid-line {
            width: 100%;
            border-top: 1px dashed var(--grid-line);
        }

        .grid-line:last-child {
            border-top-color: transparent;
        }

        .bar-col {
            position: relative;
            flex: 1;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            z-index: 1;
            min-width: 0;
        }

        .bar {
            width: 100%;
            max-width: 28px;
            min-height: 2px;
            background-color: var(--bar-color);
            border-radius: 5px 5px 0 0;
            cursor: pointer;
            transition: height 0.55s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.15s ease, transform 0.15s ease;
            outline: none;
            border: 0;
            padding: 0;
            display: block;
        }

        .bar:hover,
        .bar:focus-visible {
            background-color: var(--bar-hover);
            transform: translateY(-2px);
        }

        .bar:focus-visible {
            box-shadow: 0 0 0 2px var(--bg-chart), 0 0 0 4px var(--bar-color);
        }

        .bar-zero {
            opacity: 0.22;
        }

        .x-axis {
            display: flex;
            justify-content: space-between;
            gap: 4px;
            padding: 6px 4px 0;
            height: 36px;
        }

        .x-label {
            flex: 1;
            text-align: center;
            font-size: 0.65rem;
            color: var(--text-chart);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: clip;
            transform: rotate(-38deg);
            transform-origin: top center;
            margin-top: 4px;
            user-select: none;
        }

        .chart-tooltip {
            position: fixed;
            pointer-events: none;
            background-color: #18181B;
            color: #FAFAFA;
            font-size: 0.78rem;
            font-weight: 500;
            padding: 6px 10px;
            border-radius: 8px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
            z-index: 1000;
            opacity: 0;
            transform: translate(-50%, -115%);
            transition: opacity 0.12s ease;
            white-space: nowrap;
        }

        .chart-tooltip.visible {
            opacity: 1;
        }

        .chart-empty-note {
            margin: 8px 0 0;
            font-size: 0.78rem;
            color: var(--text-chart-muted);
            text-align: center;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* Desktop view: 430px and above */
        @media (min-width: 430px) {
            .page-shell {
                padding: 24px 20px 44px;
            }

            .hero-card {
                padding: 28px 28px;
                margin-bottom: 24px;
            }

            .welcome-heading {
                font-size: 1.85rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 16px;
            }

            .stat-value {
                font-size: 1.9rem;
            }

            .charts-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 20px;
            }

            .chart-card {
                padding: 22px 20px 18px;
            }

            .chart-header {
                flex-direction: row;
                align-items: baseline;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 8px;
            }

            .chart-title {
                font-size: 1.15rem;
            }

            .bar-chart {
                height: 270px;
            }
        }
    </style>
</head>
<body>
    <main class="page-shell">
        <section class="hero-card" aria-label="Welcome and weekly savings summary">
            <h1 class="welcome-heading">
                Welcome, <?php echo htmlspecialchars($userFullName, ENT_QUOTES, 'UTF-8'); ?>
            </h1>

            <p class="weekly-label">Your savings this week</p>
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-title">CO2 Saved</div>
                    <div class="stat-value">
                        <?php echo number_format($weeklyCo2, 2); ?><span class="stat-unit">kg</span>
                    </div>
                </div>

                <div class="stat-box">
                    <div class="stat-title">Congestion Saved</div>
                    <div class="stat-value">
                        <?php echo number_format($weeklyCongestion, 1); ?><span class="stat-unit">min</span>
                    </div>
                </div>
            </div>
        </section>

        <?php if ($dbError !== null): ?>
            <div class="notice-banner" role="alert">
                <?php echo htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <section class="charts-grid" aria-label="Monthly savings bar charts">
            <article class="chart-card">
                <header class="chart-header">
                    <div>
                        <h2 class="chart-title">CO2 Saved by Month</h2>
                        <p class="chart-subtitle">Oct <?php echo $lastYear; ?> – Oct <?php echo $thisYear; ?> (kg)</p>
                    </div>
                    <span class="chart-total">Total: <?php echo number_format($yearlyCo2Total, 2); ?> kg</span>
                </header>
                <div class="chart-scroll">
                    <div id="co2Chart" class="bar-chart" role="img" aria-label="Bar chart showing monthly CO2 saved in kilograms from October <?php echo $lastYear; ?> to October <?php echo $thisYear; ?>"></div>
                </div>
                <p id="co2EmptyNote" class="chart-empty-note" hidden>No verified CO2 savings recorded in this period yet.</p>
            </article>

            <article class="chart-card">
                <header class="chart-header">
                    <div>
                        <h2 class="chart-title">Congestion Saved by Month</h2>
                        <p class="chart-subtitle">Oct <?php echo $lastYear; ?> – Oct <?php echo $thisYear; ?> (minutes)</p>
                    </div>
                    <span class="chart-total">Total: <?php echo number_format($yearlyCongTotal, 1); ?> min</span>
                </header>
                <div class="chart-scroll">
                    <div id="congestionChart" class="bar-chart" role="img" aria-label="Bar chart showing monthly congestion saved in minutes from October <?php echo $lastYear; ?> to October <?php echo $thisYear; ?>"></div>
                </div>
                <p id="congEmptyNote" class="chart-empty-note" hidden>No verified congestion savings recorded in this period yet.</p>
            </article>
        </section>
    </main>

    <div id="chartTooltip" class="chart-tooltip" role="tooltip" aria-hidden="true"></div>

    <script>
        (function () {
            'use strict';

            const data = <?php echo $chartJson; ?>;
            const tooltip = document.getElementById('chartTooltip');

            function showTooltip(event, text) {
                tooltip.textContent = text;
                tooltip.classList.add('visible');
                tooltip.setAttribute('aria-hidden', 'false');

                const target = event.currentTarget;
                const rect = target.getBoundingClientRect();
                const x = rect.left + rect.width / 2;
                const y = rect.top;

                tooltip.style.left = Math.max(60, Math.min(window.innerWidth - 60, x)) + 'px';
                tooltip.style.top = Math.max(40, y) + 'px';
            }

            function hideTooltip() {
                tooltip.classList.remove('visible');
                tooltip.setAttribute('aria-hidden', 'true');
            }

            function niceMax(value) {
                if (value <= 0) {
                    return 4;
                }
                const magnitude = Math.pow(10, Math.floor(Math.log10(value)));
                const normalized = value / magnitude;
                let nice;
                if (normalized <= 1) nice = 1;
                else if (normalized <= 2) nice = 2;
                else if (normalized <= 4) nice = 4;
                else if (normalized <= 5) nice = 5;
                else if (normalized <= 8) nice = 8;
                else nice = 10;
                return nice * magnitude;
            }

            function formatTick(val) {
                return Number.isInteger(val) ? String(val) : val.toFixed(1);
            }

            function renderBarChart(containerId, emptyNoteId, labels, values, unit, decimals) {
                const container = document.getElementById(containerId);
                const emptyNote = document.getElementById(emptyNoteId);
                if (!container) return;

                const rawMax = Math.max(...values, 0);
                const hasData = rawMax > 0;
                const yMax = niceMax(rawMax);

                if (!hasData && emptyNote) {
                    emptyNote.hidden = false;
                }

                // Y-axis ticks (4 intervals)
                const yAxis = document.createElement('div');
                yAxis.className = 'y-axis';
                for (let i = 4; i >= 0; i--) {
                    const tick = document.createElement('span');
                    tick.textContent = formatTick((yMax / 4) * i);
                    yAxis.appendChild(tick);
                }

                const plotArea = document.createElement('div');
                plotArea.className = 'plot-area';

                const barsStage = document.createElement('div');
                barsStage.className = 'bars-stage';

                // Horizontal dashed gridlines
                const gridLines = document.createElement('div');
                gridLines.className = 'grid-lines';
                for (let i = 0; i < 5; i++) {
                    const line = document.createElement('div');
                    line.className = 'grid-line';
                    gridLines.appendChild(line);
                }
                barsStage.appendChild(gridLines);

                const xAxis = document.createElement('div');
                xAxis.className = 'x-axis';

                const barsToAnimate = [];

                labels.forEach(function (label, index) {
                    const val = Number(values[index] || 0);
                    const pct = yMax > 0 ? Math.max(0, Math.min(100, (val / yMax) * 100)) : 0;
                    const formatted = val.toFixed(decimals) + ' ' + unit;
                    const tooltipText = label + ': ' + formatted;

                    const col = document.createElement('div');
                    col.className = 'bar-col';

                    const bar = document.createElement('button');
                    bar.type = 'button';
                    bar.className = val > 0 ? 'bar' : 'bar bar-zero';
                    bar.style.height = '0%';
                    bar.setAttribute('aria-label', tooltipText);

                    bar.addEventListener('mouseenter', function (e) { showTooltip(e, tooltipText); });
                    bar.addEventListener('focus', function (e) { showTooltip(e, tooltipText); });
                    bar.addEventListener('mouseleave', hideTooltip);
                    bar.addEventListener('blur', hideTooltip);

                    col.appendChild(bar);
                    barsStage.appendChild(col);

                    barsToAnimate.push({ el: bar, targetPct: val > 0 ? Math.max(pct, 2) : 0 });

                    const xLbl = document.createElement('span');
                    xLbl.className = 'x-label';
                    xLbl.textContent = label;
                    xAxis.appendChild(xLbl);
                });

                plotArea.appendChild(barsStage);
                plotArea.appendChild(xAxis);

                container.innerHTML = '';
                container.appendChild(yAxis);
                container.appendChild(plotArea);

                // Animate bars smoothly after initial paint
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        barsToAnimate.forEach(function (item) {
                            item.el.style.height = item.targetPct + '%';
                        });
                    });
                });
            }

            renderBarChart('co2Chart', 'co2EmptyNote', data.labels, data.co2, 'kg', 2);
            renderBarChart('congestionChart', 'congEmptyNote', data.labels, data.congestion, 'min', 1);
            window.addEventListener('scroll', hideTooltip, { passive: true });
        })();
    </script>
</body>
</html>
