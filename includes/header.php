<?php
/*
 * Page layouts: staff pages, member (public) pages and the shared <head>.
 */

function hex_shade(string $hex, float $factor): string
{
    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    $f = function ($c) use ($factor) {
        return max(0, min(255, (int) round($factor < 1 ? $c * $factor : $c + (255 - $c) * ($factor - 1))));
    };
    return sprintf('#%02x%02x%02x', $f($r), $f($g), $f($b));
}

function coop_colors(): array
{
    $p = '#1f6f5c';
    $a = '#c8892b';
    if (db_current()) {
        try {
            $c = coop();
            $p = v_color($c['color_primary']) ? $c['color_primary'] : $p;
            $a = v_color($c['color_accent']) ? $c['color_accent'] : $a;
        } catch (Throwable $e) {
            // keep defaults
        }
    }
    return [$p, $a];
}

function render_head(string $title, string $bodyClass = '', array $css = ['css/app.css']): void
{
    [$p, $a] = coop_colors();
    $brand = 'Election System';
    if (db_current()) {
        try {
            $brand = coop()['short_name'] ?: coop()['name'];
        } catch (Throwable $e) {
            $brand = 'Election System';
        }
    }
    echo '<!doctype html><html lang="' . e(substr(lang_current(), 0, 5)) . '"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="robots" content="noindex">';
    echo '<title>' . e($title) . ' | ' . e($brand) . '</title>';
    foreach ($css as $c) {
        echo '<link rel="stylesheet" href="' . e(asset($c)) . '">';
    }
    echo '<style nonce="' . e(csp_nonce()) . '">:root{--primary:' . $p . ';--primary-dark:' . hex_shade($p, 0.78) . ';--primary-soft:' . hex_shade($p, 1.88) . ';--accent:' . $a . ';--accent-dark:' . hex_shade($a, 0.8) . ';}</style>';
    echo '<script src="' . e(asset('js/app.js')) . '" defer></script>';
    echo '</head><body class="' . e($bodyClass) . '">';
}

function brand_html(string $href): string
{
    $name = 'Election System';
    $logo = '';
    if (db_current()) {
        try {
            $c = coop();
            $name = $c['short_name'] ?: $c['name'];
            if ($c['logo_file']) {
                $logo = '<img src="' . e(purl('image.php', ['k' => 'logo', 'f' => $c['logo_file']])) . '" alt="">';
            }
        } catch (Throwable $e) {
            $name = 'Election System';
        }
    }
    if ($logo === '') {
        $logo = '<span class="monogram">' . e(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>';
    }
    return '<a class="brand" href="' . e($href) . '">' . $logo . '<span>' . e($name) . '</span></a>';
}

function staff_nav_items(): array
{
    $items = [];
    if (db_current()) {
        $items[] = ['Dashboard', 'admin/dashboard.php', []];
        $items[] = ['Elections', 'admin/elections.php', ROLES_READ];
        $items[] = ['Members', 'admin/members.php', array_merge(ROLES_ELECOM, ROLES_ADMIN)];
        $items[] = ['Kiosk Desk', 'officer/verify.php', ROLES_OFFICER];
        $items[] = ['Approvals', 'admin/approvals.php', ROLES_ELECOM];
        $items[] = ['Reports', 'admin/reports/index.php', ROLES_READ];
        $items[] = ['Notices', 'admin/notices.php', ROLES_ELECOM];
        $items[] = ['Audit', 'admin/audit_log.php', array_merge(ROLES_READ, ROLES_ADMIN)];
        $items[] = ['Setup', 'admin/settings.php', ROLES_ADMIN];
    }
    return $items;
}

function staff_header(string $title, string $actions = '', array $opts = []): void
{
    render_head($title, 'staff');
    $u = staff_user();
    $self = $_SERVER['SCRIPT_NAME'] ?? '';
    echo '<header class="topbar"><div class="topbar-in">';
    echo brand_html(db_current() ? url('admin/dashboard.php') : url('superadmin/index.php'));
    echo '<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mainnav">Menu</button>';
    echo '<nav class="mainnav" id="mainnav">';
    $roles = staff_roles();
    foreach (staff_nav_items() as [$label, $path, $need]) {
        if ($need && !roles_allow($roles, $need)) {
            continue;
        }
        if (!$roles && $path !== 'admin/dashboard.php') {
            continue;
        }
        $active = strpos($self, '/' . dirname($path) . '/') !== false && basename($self) === basename($path) ? ' class="active"' : '';
        $extra = '';
        if ($label === 'Approvals' && db_current()) {
            $n = (int) val("SELECT COUNT(*) FROM election_approvals a JOIN elections e ON e.id = a.election_id WHERE e.coop_id = ? AND a.status = 'pending'", [coop_id()]);
            $extra = $n ? ' <span class="count">' . $n . '</span>' : '';
        }
        echo '<a href="' . e(url($path)) . '"' . $active . '>' . e($label) . $extra . '</a>';
    }
    if (is_superadmin()) {
        echo '<a href="' . e(url('superadmin/index.php')) . '"' . (strpos($self, '/superadmin/') !== false ? ' class="active"' : '') . '>Super Admin</a>';
    }
    echo '</nav><div class="topbar-right">';
    if ($u) {
        $list = staff_database_list((int) $u['id']);
        if (count($list) > 1 || (count($list) === 1 && !db_current())) {
            echo '<form method="post" action="' . e(url('admin/select_db.php')) . '" class="db-switch">' . csrf_field();
            echo '<label class="sr-only" for="dbsw">Database</label><select id="dbsw" name="db_id" data-autosubmit>';
            if (!db_current()) {
                echo '<option value="">Choose database</option>';
            }
            foreach ($list as $d) {
                echo '<option value="' . (int) $d['id'] . '"' . selected($d['id'], db_current()['id'] ?? '') . '>' . e($d['label']) . ((int) $d['is_active'] ? '' : ' (off)') . '</option>';
            }
            echo '</select><noscript><button class="btn btn-light btn-sm">Go</button></noscript></form>';
        } elseif (db_current()) {
            echo '<span class="db-name">' . e(db_current()['label']) . '</span>';
        }
        echo '<div class="usermenu"><a href="' . e(url('admin/profile.php')) . '">' . e($u['full_name']) . '</a>';
        echo '<form method="post" action="' . e(url('admin/logout.php')) . '">' . csrf_field() . '<button class="linklike" type="submit">Sign out</button></form></div>';
    }
    echo '</div></div></header>';
    echo '<main class="page' . (!empty($opts['wide']) ? ' wide' : '') . '">';
    echo '<div class="pagebar"><div class="pagebar-title"><h1>' . e($title) . '</h1>';
    if (!empty($opts['sub'])) {
        echo '<p class="pagebar-sub">' . $opts['sub'] . '</p>';
    }
    echo '</div>';
    if ($actions !== '') {
        echo '<div class="pagebar-actions">' . $actions . '</div>';
    }
    echo '</div>';
    render_flashes();
}

function render_flashes(): void
{
    foreach (flashes() as $f) {
        echo '<div class="alert alert-' . e($f['type']) . '" role="status">' . e($f['message']) . '</div>';
    }
    foreach ($_SESSION['dev_notes'] ?? [] as $n) {
        echo '<div class="alert alert-dev" role="status">' . e($n) . '</div>';
    }
    unset($_SESSION['dev_notes']);
}

function public_header(string $title, array $opts = []): void
{
    render_head($title, 'public');
    echo '<header class="topbar public-top"><div class="topbar-in">';
    echo brand_html(purl('member/index.php'));
    echo '<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mainnav">Menu</button>';
    echo '<nav class="mainnav" id="mainnav">';
    $links = [
        [t('candidates'), 'member/candidates.php'],
        [t('results'), 'member/results.php'],
        [t('track'), 'member/track.php'],
        [t('sign_in'), 'vote/index.php'],
    ];
    if (member_current()) {
        $links[3] = [t('sign_out'), 'vote/logout.php'];
    }
    $self = $_SERVER['SCRIPT_NAME'] ?? '';
    foreach ($links as [$label, $path]) {
        $active = substr($self, -strlen($path)) === $path ? ' class="active"' : '';
        echo '<a href="' . e(purl($path)) . '"' . $active . '>' . e($label) . '</a>';
    }
    echo '</nav><div class="topbar-right">';
    $langs = i18n_languages();
    if (count($langs) > 1) {
        echo '<div class="langs">';
        foreach ($langs as $code => $name) {
            $params = $_GET;
            $params['lang'] = $code;
            $cur = lang_current() === $code ? ' aria-current="true" class="current"' : '';
            echo '<a href="?' . e(http_build_query($params)) . '"' . $cur . '>' . e($name) . '</a>';
        }
        echo '</div>';
    }
    echo '</div></div></header><main class="page narrow-page">';
    echo '<div class="pagebar"><div class="pagebar-title"><h1>' . e($title) . '</h1></div>';
    if (!empty($opts['actions'])) {
        echo '<div class="pagebar-actions">' . $opts['actions'] . '</div>';
    }
    echo '</div>';
    render_flashes();
}

function auth_header(string $title): void
{
    render_head($title, 'plain-body');
    echo '<main class="auth-card"><div class="auth-brand">' . brand_html(url('admin/login.php')) . '</div><div class="card">';
    echo '<h1 class="h-title">' . e($title) . '</h1>';
    render_flashes();
}

function auth_footer(): void
{
    echo '</div></main></body></html>';
}

/** Plain text status line, for example "Status: Qualified". */
function status_text(string $label, string $value, string $tone = ''): string
{
    return '<span class="status-text' . ($tone ? ' tone-' . e($tone) : '') . '">' . e($label) . ': <strong>' . e($value) . '</strong></span>';
}

function election_picker(array $elections, int $current, string $path): string
{
    if (count($elections) < 2) {
        return '';
    }
    $h = '<form method="get" action="' . e(url($path)) . '" class="inline-form"><label class="sr-only" for="epick">Election</label><select id="epick" name="election" data-autosubmit>';
    foreach ($elections as $e) {
        $h .= '<option value="' . (int) $e['id'] . '"' . selected($e['id'], $current) . '>' . e($e['title']) . '</option>';
    }
    return $h . '</select></form>';
}
