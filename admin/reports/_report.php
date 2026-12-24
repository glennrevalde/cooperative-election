<?php
/* Shared layout for printable reports. */

function report_start(string $title, array $e, string $back = ''): void
{
    $c = coop();
    render_head($title, 'report');
    echo '<main class="page report-page">';
    echo '<div class="pagebar no-print"><div class="pagebar-title"><h1>' . e($title) . '</h1></div><div class="pagebar-actions">';
    echo '<button class="btn" data-print>Print or save as PDF</button>';
    echo '<a class="btn btn-light" href="' . e($back ?: url('admin/reports/index.php', ['election' => $e['id']])) . '">Back</a></div></div>';
    echo '<div class="report-head">';
    if ($c['logo_file']) {
        echo '<img src="' . e(purl('image.php', ['k' => 'logo', 'f' => $c['logo_file']])) . '" alt="">';
    }
    echo '<div><div class="report-coop">' . e($c['name']) . '</div>';
    echo '<div class="small">' . e(trim($c['address'] . ($c['cda_reg_no'] ? '. CDA Reg. No. ' . $c['cda_reg_no'] : ''))) . '</div></div></div>';
    echo '<h1 class="report-title">' . e($title) . '</h1>';
    echo '<p class="report-sub">' . e($e['title']) . ($e['assembly_date'] ? ', ' . e(fmt_date($e['assembly_date'])) : '') . ($e['venue'] ? ', ' . e($e['venue']) : '') . '</p>';
    audit('print', ['report' => $title], ['election_id' => (int) $e['id']]);
}

function report_signatures(bool $watchers = true): void
{
    echo '<div class="signatures">';
    foreach (elecom_users() as $u) {
        $role = in_array(ROLE_CHAIR, $u['roles'], true) ? 'Election Committee Chair' : 'Election Committee Member';
        echo '<div class="sig"><div class="sig-line"></div><div><strong>' . e($u['name']) . '</strong></div><div class="small">' . $role . '</div></div>';
    }
    if ($watchers) {
        for ($i = 1; $i <= 3; $i++) {
            echo '<div class="sig"><div class="sig-line"></div><div>Watcher</div><div class="small">Name and signature</div></div>';
        }
    }
    echo '</div>';
}

function report_end(): void
{
    echo '<p class="small muted report-foot">Generated ' . e(fmt_date(now(), true)) . ' by the Cooperative Election System.</p></main></body></html>';
}
