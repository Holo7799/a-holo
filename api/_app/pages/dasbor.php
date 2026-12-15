<?php
declare(strict_types=1);

/**
 * Halaman 6: Dasbor Aktivitas - Holo
 * Kalender interaktif tanpa refresh halaman + grafik SVG responsif.
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/github.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$lang = current_lang();
$ghUser = $config['github_username'];
$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';

$validPeriods = ['harian', 'bulanan', 'tahunan'];
$period = isset($_GET['periode']) ? trim((string) $_GET['periode']) : 'harian';
if (!in_array($period, $validPeriods, true)) {
    $period = 'harian';
}

$gh = gh_fetch_dashboard_data($ghUser, $config['github_token'], $forceRefresh);
$contributions = $gh['contributions'] ?? [];
$yearlyTotals  = $gh['yearly'] ?? [];
$repos         = $gh['repos'] ?? [];
$events        = $gh['events'] ?? [];
$profile       = $gh['user'] ?? [];

$now = new DateTimeImmutable('now');

// Bulan terpilih untuk tampilan kalender harian
$calMonthParam = isset($_GET['bulan']) ? trim((string) $_GET['bulan']) : $now->format('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $calMonthParam)) {
    $calMonthParam = $now->format('Y-m');
}

// Endpoint JSON opsional jika kalender meminta bulan dari tahun lain tanpa refresh halaman
if (isset($_GET['ajax']) && $_GET['ajax'] === 'calendar') {
    header('Content-Type: application/json; charset=UTF-8');
    $reqYear = substr($calMonthParam, 0, 4);
    if (!isset($yearlyTotals[$reqYear])) {
        $html = gh_http_get("https://github.com/users/" . rawurlencode($ghUser) . "/contributions?from={$reqYear}-01-01&to={$reqYear}-12-31", false, '');
        $yearMap = is_string($html) ? gh_parse_contributions_html($html) : [];
        foreach ($yearMap as $d => $cnt) {
            if (str_starts_with($d, $reqYear . '-')) {
                $contributions[$d] = $cnt;
            }
        }
    }
    $monthContrib = [];
    foreach ($contributions as $d => $cnt) {
        if (str_starts_with($d, $calMonthParam . '-')) {
            $monthContrib[$d] = (int) $cnt;
        }
    }
    echo json_encode(['ok' => true, 'bulan' => $calMonthParam, 'counts' => $monthContrib], JSON_UNESCAPED_SLASHES);
    exit;
}

$calFirstDay = DateTimeImmutable::createFromFormat('Y-m-d', $calMonthParam . '-01') ?: new DateTimeImmutable('first day of this month');
$calPrevMonth = $calFirstDay->modify('-1 month')->format('Y-m');
$calNextMonth = $calFirstDay->modify('+1 month')->format('Y-m');

$monthFullId = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$monthFullEn = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$calMonthNum = (int) $calFirstDay->format('n');
$calYearStr  = $calFirstDay->format('Y');
$calHeading  = ($lang === 'en' ? $monthFullEn[$calMonthNum] : $monthFullId[$calMonthNum]) . ' ' . $calYearStr;

$monthNamesId = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$monthNamesEn = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$monthNames = $lang === 'en' ? $monthNamesEn : $monthNamesId;

$series = [];
if ($period === 'harian') {
    for ($i = 13; $i >= 0; $i--) {
        $dt = $now->modify("-{$i} days");
        $key = $dt->format('Y-m-d');
        $series[] = [
            'label' => $dt->format('d/m'),
            'full'  => $dt->format('d M Y'),
            'count' => (int) ($contributions[$key] ?? 0),
        ];
    }
} elseif ($period === 'bulanan') {
    $currentYear = $now->format('Y');
    $monthly = array_fill(1, 12, 0);
    foreach ($contributions as $dateStr => $cnt) {
        if (str_starts_with($dateStr, $currentYear . '-')) {
            $m = (int) substr($dateStr, 5, 2);
            if ($m >= 1 && $m <= 12) {
                $monthly[$m] += (int) $cnt;
            }
        }
    }
    for ($m = 1; $m <= 12; $m++) {
        $series[] = [
            'label' => $monthNames[$m - 1],
            'full'  => $monthNames[$m - 1] . ' ' . $currentYear,
            'count' => $monthly[$m],
        ];
    }
} else {
    if (empty($yearlyTotals)) {
        $yearlyTotals[$now->format('Y')] = 0;
    }
    ksort($yearlyTotals);
    foreach ($yearlyTotals as $yr => $cnt) {
        $series[] = [
            'label' => (string) $yr,
            'full'  => (string) $yr,
            'count' => (int) $cnt,
        ];
    }
}

$totalContrib = 0;
$activeSlots = 0;
$maxVal = 1;
$peakLabel = '-';
$peakVal = -1;

foreach ($series as $row) {
    $totalContrib += $row['count'];
    if ($row['count'] > 0) {
        $activeSlots++;
    }
    if ($row['count'] > $maxVal) {
        $maxVal = $row['count'];
    }
    if ($row['count'] > $peakVal) {
        $peakVal = $row['count'];
        $peakLabel = $row['count'] > 0 ? $row['full'] : '-';
    }
}

$publicReposCount = (int) ($profile['public_repos'] ?? count($repos));

render_page_start('dasbor');
?>
<style>
    .dash-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 32px;
    }
    .period-tabs {
        display: inline-flex;
        border: 1px solid var(--line);
        border-radius: 999px;
        padding: 4px;
        background-color: var(--surface);
    }
    .period-tabs a {
        padding: 7px 18px;
        border-radius: 999px;
        font-size: 13.5px;
        font-weight: 500;
        color: var(--muted);
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .period-tabs a.active {
        background-color: var(--ink);
        color: #ffffff;
    }

    .gh-sync-bar {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: var(--muted);
    }

    .kpi-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        border-top: 1px solid var(--line);
        border-bottom: 1px solid var(--line);
        margin-bottom: 40px;
    }
    .kpi-cell { padding: 22px 18px 22px 0; }
    .kpi-cell + .kpi-cell {
        padding-left: 22px;
        border-left: 1px solid var(--line-soft);
    }
    .kpi-label { font-size: 12.5px; font-weight: 500; color: var(--muted); margin-bottom: 8px; }
    .kpi-value { font-size: clamp(24px, 3vw, 32px); font-weight: 800; letter-spacing: -1px; color: var(--ink); }
    .kpi-value.accent { color: var(--accent); }
    .kpi-value.small-text { font-size: clamp(16px, 2vw, 19px); letter-spacing: -0.3px; padding-top: 8px; }

    .chart-block { margin-bottom: 44px; min-width: 0; }
    .chart-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 16px;
    }
    .chart-title { font-size: 18px; font-weight: 700; color: var(--ink); }
    .chart-svg-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding: 8px 0;
    }
    .chart-svg { width: 100%; min-width: 480px; height: auto; display: block; }

    /* Kalender Aktivitas & Pembaruan */
    .split-bottom {
        display: grid;
        grid-template-columns: minmax(0, 1.3fr) minmax(0, 0.9fr);
        gap: 40px;
        padding-top: 32px;
        border-top: 1px solid var(--line);
    }
    .cal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }
    .sub-heading { font-size: 17px; font-weight: 700; color: var(--ink); }
    .cal-nav {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 13.5px;
        font-weight: 600;
        color: var(--ink);
    }
    .cal-nav-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid var(--line);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        color: var(--ink);
        background-color: #ffffff;
        cursor: pointer;
        font-size: 16px;
        line-height: 1;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .cal-nav-btn:hover { background-color: var(--surface); border-color: #cbd5e1; }

    /* Kalender Bulanan 7-Kolom */
    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 6px;
        transition: opacity 0.15s ease;
    }
    .cal-weekday {
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--muted);
        padding-bottom: 6px;
    }
    .cal-cell {
        min-height: 54px;
        border-radius: 10px;
        border: 1px solid var(--line-soft);
        background-color: #ffffff;
        padding: 6px 8px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .cal-cell.empty {
        border-color: transparent;
        background-color: transparent;
    }
    .cal-cell.lvl-1 { background-color: #eff6ff; border-color: #bfdbfe; }
    .cal-cell.lvl-2 { background-color: #dbeafe; border-color: #93c5fd; }
    .cal-cell.lvl-3 { background-color: #2563eb; border-color: #2563eb; color: #ffffff; }
    .cal-cell.today { box-shadow: inset 0 0 0 1.5px var(--ink); }
    .cal-cell.lvl-3.today { box-shadow: inset 0 0 0 2px #ffffff; }

    .cal-day-num { font-size: 12px; font-weight: 600; color: inherit; }
    .cal-day-count { font-size: 11px; font-weight: 700; align-self: flex-end; color: var(--accent); }
    .cal-cell.lvl-3 .cal-day-count { color: #ffffff; }

    /* Grid Kalender 12 Bulan / Multi-Tahun */
    .cal-matrix {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    .cal-tile {
        padding: 14px 16px;
        border-radius: 12px;
        border: 1px solid var(--line-soft);
        background-color: var(--surface);
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .cal-tile.has-data { background-color: #eff6ff; border-color: #bfdbfe; }
    .cal-tile-name { font-size: 13px; font-weight: 700; color: var(--ink); }
    .cal-tile-val { font-size: 20px; font-weight: 800; color: var(--accent); }
    .cal-tile-sub { font-size: 11.5px; color: var(--muted); }

    .cal-legend {
        margin-top: 12px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        font-size: 11.5px;
        color: var(--muted);
    }
    .leg-box {
        width: 12px;
        height: 12px;
        border-radius: 3px;
        border: 1px solid var(--line-soft);
        display: inline-block;
    }

    .recent-list { list-style: none; }
    .recent-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px 0;
        border-bottom: 1px solid var(--line-soft);
        font-size: 13.5px;
    }
    .recent-left { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .badge-act {
        display: inline-block;
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
        background-color: var(--accent-soft);
        color: var(--accent);
        margin-right: 8px;
    }
    .recent-time { font-size: 12px; color: var(--muted); white-space: nowrap; flex-shrink: 0; }

    @media (max-width: 860px) {
        .kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .kpi-cell { padding: 18px 14px 18px 0; }
        .kpi-cell + .kpi-cell { padding-left: 16px; }
        .kpi-cell:nth-child(3) { padding-left: 0; border-left: none; border-top: 1px solid var(--line-soft); }
        .kpi-cell:nth-child(4) { border-top: 1px solid var(--line-soft); }
        .split-bottom { grid-template-columns: 1fr; gap: 36px; }
    }

    @media (max-width: 540px) {
        .period-tabs { width: 100%; justify-content: space-between; }
        .period-tabs a { flex: 1; text-align: center; padding: 7px 10px; font-size: 13px; }
        .calendar-grid { gap: 4px; }
        .cal-cell { min-height: 42px; padding: 4px 5px; border-radius: 8px; }
        .cal-day-num { font-size: 11px; }
        .cal-day-count { font-size: 10px; }
        .cal-matrix { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker"><?= e(t('dash_kicker')) ?></span>
        <h1 class="page-title"><?= e(t('dash_title')) ?></h1>
        <p class="page-subtitle"><?= e(t('dash_sub')) ?></p>
    </div>

    <div class="dash-controls">
        <nav class="period-tabs" aria-label="Periode Data">
            <a class="<?= $period === 'harian' ? 'active' : '' ?>" href="/dasbor.php?periode=harian"><?= e(t('dash_daily')) ?></a>
            <a class="<?= $period === 'bulanan' ? 'active' : '' ?>" href="/dasbor.php?periode=bulanan"><?= e(t('dash_monthly')) ?></a>
            <a class="<?= $period === 'tahunan' ? 'active' : '' ?>" href="/dasbor.php?periode=tahunan"><?= e(t('dash_yearly')) ?></a>
        </nav>

        <div class="gh-sync-bar">
            <span><?= e($gh['fetched_at'] ?? date('Y-m-d H:i:s')) ?></span>
            <a class="btn-outline" href="/dasbor.php?periode=<?= e($period) ?>&amp;bulan=<?= e($calMonthParam) ?>&amp;refresh=1"><?= e(t('dash_refresh')) ?></a>
        </div>
    </div>

    <section class="kpi-strip" aria-label="Ringkasan Aktivitas">
        <div class="kpi-cell">
            <div class="kpi-label"><?= e(t('dash_total_contrib')) ?></div>
            <div class="kpi-value accent"><?= $totalContrib ?></div>
        </div>
        <div class="kpi-cell">
            <div class="kpi-label"><?= e(t('dash_total_repos')) ?></div>
            <div class="kpi-value"><?= $publicReposCount ?></div>
        </div>
        <div class="kpi-cell">
            <div class="kpi-label"><?= e(t('dash_active_days')) ?></div>
            <div class="kpi-value"><?= $activeSlots ?></div>
        </div>
        <div class="kpi-cell">
            <div class="kpi-label"><?= e(t('dash_peak')) ?></div>
            <div class="kpi-value small-text"><?= e($peakLabel) ?></div>
        </div>
    </section>

    <section class="chart-block">
        <div class="chart-head">
            <h2 class="chart-title"><?= e(t('dash_chart_title')) ?></h2>
        </div>

        <div class="chart-svg-wrap">
            <?php
            $svgWidth = 860;
            $svgHeight = 260;
            $padLeft = 36;
            $padRight = 16;
            $padTop = 24;
            $padBottom = 36;
            $plotW = $svgWidth - $padLeft - $padRight;
            $plotH = $svgHeight - $padTop - $padBottom;
            $count = max(1, count($series));
            $slotW = $plotW / $count;
            $barW = min(32, max(12, $slotW * 0.55));
            $ySteps = 4;
            $ceilMax = max(4, (int) (ceil($maxVal / 2) * 2));
            ?>
            <svg class="chart-svg" viewBox="0 0 <?= $svgWidth ?> <?= $svgHeight ?>" role="img" aria-label="<?= e(t('dash_chart_title')) ?>">
                <?php for ($s = 0; $s <= $ySteps; $s++): ?>
                    <?php
                    $yVal = (int) round(($ceilMax / $ySteps) * $s);
                    $yPos = $padTop + $plotH - (($s / $ySteps) * $plotH);
                    ?>
                    <line x1="<?= $padLeft ?>" y1="<?= $yPos ?>" x2="<?= $svgWidth - $padRight ?>" y2="<?= $yPos ?>" stroke="#f1f5f9" stroke-dasharray="<?= $s === 0 ? 'none' : '4 4' ?>" />
                    <text x="<?= $padLeft - 8 ?>" y="<?= $yPos + 4 ?>" text-anchor="end" font-size="11" fill="#94a3b8"><?= $yVal ?></text>
                <?php endfor; ?>

                <?php foreach ($series as $idx => $item): ?>
                    <?php
                    $cx = $padLeft + ($idx * $slotW) + ($slotW / 2);
                    $hBar = ($item['count'] / $ceilMax) * $plotH;
                    $yBar = $padTop + $plotH - $hBar;
                    $xBar = $cx - ($barW / 2);
                    ?>
                    <g>
                        <?php if ($item['count'] > 0): ?>
                            <rect x="<?= $xBar ?>" y="<?= $yBar ?>" width="<?= $barW ?>" height="<?= max(3, $hBar) ?>" rx="5" fill="#2563eb">
                                <title><?= e($item['full'] . ': ' . $item['count']) ?></title>
                            </rect>
                            <text x="<?= $cx ?>" y="<?= $yBar - 6 ?>" text-anchor="middle" font-size="11" font-weight="700" fill="#0f172a"><?= $item['count'] ?></text>
                        <?php else: ?>
                            <rect x="<?= $xBar ?>" y="<?= $padTop + $plotH - 2 ?>" width="<?= $barW ?>" height="2" rx="1" fill="#e2e8f0" />
                        <?php endif; ?>
                        <text x="<?= $cx ?>" y="<?= $svgHeight - 12 ?>" text-anchor="middle" font-size="11.5" fill="#64748b"><?= e($item['label']) ?></text>
                    </g>
                <?php endforeach; ?>
            </svg>
        </div>
    </section>

    <section class="split-bottom">
        <div>
            <div class="cal-header">
                <h3 class="sub-heading"><?= e(t('dash_cal_title')) ?></h3>
                <?php if ($period === 'harian'): ?>
                    <div class="cal-nav">
                        <a id="cal-prev" class="cal-nav-btn" href="/dasbor.php?periode=harian&amp;bulan=<?= e($calPrevMonth) ?>" data-month="<?= e($calPrevMonth) ?>" aria-label="Previous Month">&lsaquo;</a>
                        <span id="cal-heading" style="min-width:118px;text-align:center;"><?= e($calHeading) ?></span>
                        <a id="cal-next" class="cal-nav-btn" href="/dasbor.php?periode=harian&amp;bulan=<?= e($calNextMonth) ?>" data-month="<?= e($calNextMonth) ?>" aria-label="Next Month">&rsaquo;</a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($period === 'harian'): ?>
                <?php
                $weekdays = $lang === 'en'
                    ? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
                    : ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
                $startOffset = ((int) $calFirstDay->format('N')) - 1;
                $daysInMonth = (int) $calFirstDay->format('t');
                $todayStr = $now->format('Y-m-d');
                ?>
                <div id="cal-grid" class="calendar-grid" role="grid" aria-label="<?= e($calHeading) ?>">
                    <?php foreach ($weekdays as $wd): ?>
                        <div class="cal-weekday"><?= e($wd) ?></div>
                    <?php endforeach; ?>

                    <?php for ($blank = 0; $blank < $startOffset; $blank++): ?>
                        <div class="cal-cell empty"></div>
                    <?php endfor; ?>

                    <?php for ($d = 1; $d <= $daysInMonth; $d++): ?>
                        <?php
                        $dateKey = $calFirstDay->format('Y-m-') . sprintf('%02d', $d);
                        $cnt = (int) ($contributions[$dateKey] ?? 0);
                        $lvl = $cnt === 0 ? '' : ($cnt <= 2 ? ' lvl-1' : ($cnt <= 5 ? ' lvl-2' : ' lvl-3'));
                        $isToday = ($dateKey === $todayStr) ? ' today' : '';
                        ?>
                        <div class="cal-cell<?= $lvl . $isToday ?>" title="<?= e($dateKey . ': ' . $cnt) ?>">
                            <span class="cal-day-num"><?= $d ?></span>
                            <?php if ($cnt > 0): ?>
                                <span class="cal-day-count"><?= $cnt ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
                <div class="cal-legend">
                    <span><?= e($lang === 'en' ? 'Less' : 'Rendah') ?></span>
                    <i class="leg-box" style="background:#ffffff;"></i>
                    <i class="leg-box" style="background:#eff6ff;border-color:#bfdbfe;"></i>
                    <i class="leg-box" style="background:#dbeafe;border-color:#93c5fd;"></i>
                    <i class="leg-box" style="background:#2563eb;border-color:#2563eb;"></i>
                    <span><?= e($lang === 'en' ? 'High' : 'Tinggi') ?></span>
                </div>

                <script>
                (function () {
                    const contribMap = <?= json_encode($contributions, JSON_UNESCAPED_SLASHES) ?>;
                    const monthNames = <?= json_encode($lang === 'en' ? $monthFullEn : $monthFullId, JSON_UNESCAPED_UNICODE) ?>;
                    const weekdays = <?= json_encode($weekdays, JSON_UNESCAPED_UNICODE) ?>;
                    const todayStr = <?= json_encode($todayStr) ?>;
                    const loadedYears = new Set(Object.keys(contribMap).map(d => d.slice(0, 4)));

                    const gridEl = document.getElementById('cal-grid');
                    const headingEl = document.getElementById('cal-heading');
                    const prevEl = document.getElementById('cal-prev');
                    const nextEl = document.getElementById('cal-next');
                    if (!gridEl || !headingEl || !prevEl || !nextEl) return;

                    function shiftMonth(ym, delta) {
                        const [y, m] = ym.split('-').map(Number);
                        const d = new Date(Date.UTC(y, m - 1 + delta, 1));
                        return d.getUTCFullYear() + '-' + String(d.getUTCMonth() + 1).padStart(2, '0');
                    }

                    function renderMonth(ym) {
                        const [y, m] = ym.split('-').map(Number);
                        const first = new Date(Date.UTC(y, m - 1, 1));
                        const daysInMonth = new Date(Date.UTC(y, m, 0)).getUTCDate();
                        const startOffset = (first.getUTCDay() + 6) % 7;

                        headingEl.textContent = (monthNames[m] || '') + ' ' + y;
                        const prevYm = shiftMonth(ym, -1);
                        const nextYm = shiftMonth(ym, 1);
                        prevEl.dataset.month = prevYm;
                        nextEl.dataset.month = nextYm;
                        prevEl.href = '/dasbor.php?periode=harian&bulan=' + prevYm;
                        nextEl.href = '/dasbor.php?periode=harian&bulan=' + nextYm;

                        const parts = [];
                        for (const wd of weekdays) {
                            parts.push('<div class="cal-weekday">' + wd + '</div>');
                        }
                        for (let b = 0; b < startOffset; b++) {
                            parts.push('<div class="cal-cell empty"></div>');
                        }
                        for (let d = 1; d <= daysInMonth; d++) {
                            const key = ym + '-' + String(d).padStart(2, '0');
                            const cnt = Number(contribMap[key] || 0);
                            const lvl = cnt === 0 ? '' : (cnt <= 2 ? ' lvl-1' : (cnt <= 5 ? ' lvl-2' : ' lvl-3'));
                            const todayCls = key === todayStr ? ' today' : '';
                            parts.push(
                                '<div class="cal-cell' + lvl + todayCls + '" title="' + key + ': ' + cnt + '">' +
                                '<span class="cal-day-num">' + d + '</span>' +
                                (cnt > 0 ? '<span class="cal-day-count">' + cnt + '</span>' : '') +
                                '</div>'
                            );
                        }
                        gridEl.innerHTML = parts.join('');
                        if (window.history && window.history.replaceState) {
                            window.history.replaceState(null, '', '/dasbor.php?periode=harian&bulan=' + ym);
                        }
                    }

                    async function goMonth(ym) {
                        const yr = ym.slice(0, 4);
                        if (!loadedYears.has(yr)) {
                            gridEl.style.opacity = '0.55';
                            try {
                                const res = await fetch('/dasbor.php?ajax=calendar&bulan=' + encodeURIComponent(ym));
                                const data = await res.json();
                                if (data && data.ok && data.counts) {
                                    Object.assign(contribMap, data.counts);
                                    loadedYears.add(yr);
                                }
                            } catch (err) {}
                            gridEl.style.opacity = '1';
                        }
                        renderMonth(ym);
                    }

                    prevEl.addEventListener('click', function (ev) {
                        ev.preventDefault();
                        goMonth(prevEl.dataset.month);
                    });
                    nextEl.addEventListener('click', function (ev) {
                        ev.preventDefault();
                        goMonth(nextEl.dataset.month);
                    });
                })();
                </script>
            <?php else: ?>
                <div class="cal-matrix">
                    <?php foreach ($series as $row): ?>
                        <div class="cal-tile<?= $row['count'] > 0 ? ' has-data' : '' ?>">
                            <span class="cal-tile-name"><?= e($row['full']) ?></span>
                            <span class="cal-tile-val"><?= $row['count'] ?></span>
                            <span class="cal-tile-sub"><?= e($lang === 'en' ? 'Contributions' : 'Kontribusi') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div>
            <h3 class="sub-heading" style="margin-bottom:16px;"><?= e(t('dash_recent')) ?></h3>
            <ul class="recent-list">
                <?php if (!empty($events)): ?>
                    <?php foreach (array_slice($events, 0, 7) as $ev): ?>
                        <?php
                        $evType = str_replace('Event', '', (string) ($ev['type'] ?? 'Activity'));
                        $repoName = (string) ($ev['repo']['name'] ?? $ghUser);
                        $evDate = !empty($ev['created_at']) ? date('d M H:i', strtotime((string) $ev['created_at'])) : '';
                        ?>
                        <li class="recent-item">
                            <div class="recent-left">
                                <span class="badge-act"><?= e($evType) ?></span>
                                <span><?= e($repoName) ?></span>
                            </div>
                            <span class="recent-time"><?= e($evDate) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php elseif (!empty($repos)): ?>
                    <?php foreach (array_slice($repos, 0, 7) as $repo): ?>
                        <li class="recent-item">
                            <div class="recent-left">
                                <span class="badge-act"><?= e((string) ($repo['language'] ?? 'Repo')) ?></span>
                                <span style="font-weight:600;color:var(--ink);"><?= e((string) $repo['name']) ?></span>
                            </div>
                            <span class="recent-time"><?= e(date('d M Y', strtotime((string) ($repo['updated_at'] ?? 'now')))) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li style="color:var(--muted);font-size:14px;padding:14px 0;">
                        <?= e($lang === 'en' ? 'Activity records will appear here automatically as projects are updated.' : 'Catatan pembaruan proyek akan tampil otomatis di sini.') ?>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </section>
</main>
<?php
render_page_end('dasbor');
