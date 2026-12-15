<?php
declare(strict_types=1);

/**
 * Halaman 6: Dasbor Aktivitas GitHub Otomatis - Holo (Holo7799)
 * Menampilkan data aktivitas coding Harian, Bulanan, dan Tahunan langsung dari GitHub.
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

$series = [];
$now = new DateTimeImmutable('now');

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
    $monthNamesId = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $monthNamesEn = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $names = $lang === 'en' ? $monthNamesEn : $monthNamesId;
    for ($m = 1; $m <= 12; $m++) {
        $series[] = [
            'label' => $names[$m - 1],
            'full'  => $names[$m - 1] . ' ' . $currentYear,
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
        gap: 16px;
        margin-bottom: 34px;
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
        margin-bottom: 44px;
    }
    .kpi-cell { padding: 24px 20px 24px 0; }
    .kpi-cell + .kpi-cell {
        padding-left: 24px;
        border-left: 1px solid var(--line-soft);
    }
    .kpi-label { font-size: 12.5px; font-weight: 500; color: var(--muted); margin-bottom: 8px; }
    .kpi-value { font-size: 32px; font-weight: 800; letter-spacing: -1px; color: var(--ink); }
    .kpi-value.accent { color: var(--accent); }
    .kpi-value.small-text { font-size: 19px; letter-spacing: -0.3px; padding-top: 8px; }

    .chart-block { margin-bottom: 48px; }
    .chart-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 16px;
    }
    .chart-title { font-size: 18px; font-weight: 700; color: var(--ink); }
    .chart-svg-wrap { width: 100%; overflow-x: auto; padding: 10px 0; }
    .chart-svg { width: 100%; min-width: 560px; height: auto; display: block; }

    .split-bottom {
        display: grid;
        grid-template-columns: 1.15fr 1fr;
        gap: 44px;
        padding-top: 32px;
        border-top: 1px solid var(--line);
    }
    .sub-heading { font-size: 17px; font-weight: 700; color: var(--ink); margin-bottom: 16px; }
    .data-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .data-table th {
        text-align: left;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: var(--muted);
        padding: 10px 8px;
        border-bottom: 1px solid var(--line);
    }
    .data-table td { padding: 11px 8px; border-bottom: 1px solid var(--line-soft); color: var(--ink); }
    .num-col { text-align: right; font-variant-numeric: tabular-nums; }
    .bar-mini-track {
        width: 84px;
        height: 6px;
        background-color: var(--line-soft);
        border-radius: 999px;
        overflow: hidden;
        display: inline-block;
        vertical-align: middle;
    }
    .bar-mini-fill { height: 100%; background-color: var(--accent); border-radius: 999px; }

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
    .recent-time { font-size: 12px; color: var(--muted); white-space: nowrap; }

    @media (max-width: 820px) {
        .kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .kpi-cell:nth-child(3) { padding-left: 0; border-left: none; border-top: 1px solid var(--line-soft); }
        .kpi-cell:nth-child(4) { border-top: 1px solid var(--line-soft); }
        .split-bottom { grid-template-columns: 1fr; gap: 36px; }
    }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker">GitHub Live Telemetry &middot; <?= e($ghUser) ?></span>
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
            <span>@<?= e($ghUser) ?> &middot; <?= e($gh['fetched_at'] ?? date('Y-m-d H:i:s')) ?></span>
            <a class="btn-outline" href="/dasbor.php?periode=<?= e($period) ?>&amp;refresh=1"><?= e(t('dash_refresh')) ?></a>
        </div>
    </div>

    <section class="kpi-strip" aria-label="Ringkasan GitHub">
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
            <a href="https://github.com/<?= e(rawurlencode($ghUser)) ?>" target="_blank" rel="noopener noreferrer" style="font-size:13px;font-weight:600;color:var(--accent);text-decoration:none;">
                github.com/<?= e($ghUser) ?> &rarr;
            </a>
        </div>

        <div class="chart-svg-wrap">
            <?php
            $svgWidth = 860;
            $svgHeight = 270;
            $padLeft = 38;
            $padRight = 18;
            $padTop = 24;
            $padBottom = 38;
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
            <h3 class="sub-heading"><?= e(t('dash_table_title')) ?></h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th class="num-col"><?= e(t('dash_total_contrib')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($series as $row): ?>
                        <?php $pct = $maxVal > 0 ? (int) round(($row['count'] / $maxVal) * 100) : 0; ?>
                        <tr>
                            <td><?= e($row['full']) ?></td>
                            <td class="num-col">
                                <span style="margin-right:10px;font-weight:700;"><?= $row['count'] ?></span>
                                <span class="bar-mini-track" aria-hidden="true">
                                    <span class="bar-mini-fill" style="width:<?= $pct ?>%;"></span>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div>
            <h3 class="sub-heading"><?= e(t('dash_recent')) ?></h3>
            <ul class="recent-list">
                <?php if (!empty($events)): ?>
                    <?php foreach (array_slice($events, 0, 7) as $ev): ?>
                        <?php
                        $evType = str_replace('Event', '', (string) ($ev['type'] ?? 'Activity'));
                        $repoName = (string) ($ev['repo']['name'] ?? $ghUser);
                        $evDate = !empty($ev['created_at']) ? date('d M H:i', strtotime((string) $ev['created_at'])) : '';
                        ?>
                        <li class="recent-item">
                            <div>
                                <span class="badge-act"><?= e($evType) ?></span>
                                <span><?= e($repoName) ?></span>
                            </div>
                            <span class="recent-time"><?= e($evDate) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php elseif (!empty($repos)): ?>
                    <?php foreach (array_slice($repos, 0, 7) as $repo): ?>
                        <li class="recent-item">
                            <div>
                                <span class="badge-act"><?= e((string) ($repo['language'] ?? 'Repo')) ?></span>
                                <a href="<?= e((string) $repo['html_url']) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--ink);text-decoration:none;font-weight:600;">
                                    <?= e((string) $repo['name']) ?>
                                </a>
                            </div>
                            <span class="recent-time"><?= e(date('d M Y', strtotime((string) ($repo['updated_at'] ?? 'now')))) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li style="color:var(--muted);font-size:14px;padding:14px 0;">
                        <?= e($lang === 'en' ? 'Connected to @' . $ghUser . '. Activity will appear automatically as repositories and commits are pushed.' : 'Terhubung otomatis ke @' . $ghUser . '. Aktivitas akan langsung muncul saat repositori dan commit di-push.') ?>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </section>
</main>
<?php
render_page_end('dasbor');
