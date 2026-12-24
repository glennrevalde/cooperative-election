<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(array_merge(ROLES_ELECOM, ROLES_ADMIN));

const IMPORT_FIELDS = [
    'member_no' => ['member_no', 'member number', 'member no', 'member no.', 'memberno', 'id number', 'account no', 'member id'],
    'last_name' => ['last_name', 'last name', 'lastname', 'surname', 'family name'],
    'first_name' => ['first_name', 'first name', 'firstname', 'given name'],
    'middle_name' => ['middle_name', 'middle name', 'middlename', 'mi', 'middle initial'],
    'suffix' => ['suffix', 'ext', 'name extension'],
    'birth_date' => ['birth_date', 'birth date', 'birthdate', 'date of birth', 'dob', 'birthday'],
    'mobile' => ['mobile', 'mobile no', 'mobile number', 'cellphone', 'cp no', 'contact no', 'contact number', 'phone'],
    'email' => ['email', 'email address', 'e-mail'],
    'area' => ['area', 'branch', 'district', 'area code', 'zone', 'sector'],
    'membership_type' => ['membership_type', 'membership type', 'type', 'member type', 'membership'],
    'status' => ['status', 'member status'],
    'date_admitted' => ['date_admitted', 'date admitted', 'admitted', 'date of membership', 'membership date', 'date joined'],
    'share_capital' => ['share_capital', 'share capital', 'paid-up share capital', 'paid up capital', 'capital', 'shares'],
    'loan_status' => ['loan_status', 'loan status', 'loan'],
    'is_pwd' => ['is_pwd', 'pwd', 'person with disability'],
];

function import_map_headers(array $header): array
{
    $map = [];
    foreach ($header as $i => $h) {
        $h = strtolower(trim(preg_replace('/\s+/', ' ', (string) $h)));
        foreach (IMPORT_FIELDS as $field => $aliases) {
            if (in_array($h, $aliases, true) && !isset($map[$field])) {
                $map[$field] = $i;
            }
        }
    }
    return $map;
}

function import_normalize(array $raw, array $map): array
{
    $get = fn($f) => isset($map[$f]) ? trim((string) ($raw[$map[$f]] ?? '')) : '';
    $errors = [];
    $type = strtolower($get('membership_type'));
    $type = in_array($type, ['associate', 'a', 'assoc', 'associate member'], true) ? 'associate' : 'regular';
    $status = strtolower($get('status'));
    $statusMap = ['' => 'active', 'active' => 'active', 'a' => 'active', 'inactive' => 'inactive', 'suspended' => 'suspended', 'terminated' => 'terminated', 'expelled' => 'terminated', 'withdrawn' => 'terminated', 'deceased' => 'deceased', 'dead' => 'deceased'];
    $loan = strtolower($get('loan_status'));
    $loanMap = ['' => 'none', 'none' => 'none', 'no loan' => 'none', 'current' => 'current', 'good' => 'current', 'updated' => 'current', 'delinquent' => 'delinquent', 'past due' => 'delinquent', 'overdue' => 'delinquent'];
    $row = [
        'member_no' => mb_substr($get('member_no'), 0, 40),
        'last_name' => mb_substr($get('last_name'), 0, 80),
        'first_name' => mb_substr($get('first_name'), 0, 80),
        'middle_name' => mb_substr($get('middle_name'), 0, 80),
        'suffix' => mb_substr($get('suffix'), 0, 20),
        'birth_date' => parse_date_any($get('birth_date')),
        'mobile' => mb_substr($get('mobile'), 0, 20),
        'email' => mb_substr($get('email'), 0, 150),
        'area' => mb_substr($get('area'), 0, 150),
        'membership_type' => $type,
        'status' => $statusMap[$status] ?? null,
        'date_admitted' => parse_date_any($get('date_admitted')),
        'share_capital' => round((float) str_replace([',', ' '], '', $get('share_capital')), 2),
        'loan_status' => $loanMap[$loan] ?? null,
        'is_pwd' => in_array(strtolower($get('is_pwd')), ['yes', 'y', '1', 'true', 'pwd'], true) ? 1 : 0,
    ];
    if ($row['member_no'] === '') {
        $errors[] = 'no member number';
    }
    if ($row['last_name'] === '' || $row['first_name'] === '') {
        $errors[] = 'missing name';
    }
    if ($row['status'] === null) {
        $errors[] = 'unknown status "' . $get('status') . '"';
    }
    if ($row['loan_status'] === null) {
        $errors[] = 'unknown loan status "' . $get('loan_status') . '"';
    }
    if ($get('birth_date') !== '' && !$row['birth_date']) {
        $errors[] = 'birth date not readable';
    }
    if ($get('date_admitted') !== '' && !$row['date_admitted']) {
        $errors[] = 'admission date not readable';
    }
    if ($row['email'] !== '' && !v_email($row['email'])) {
        $row['email'] = '';
    }
    return [$row, $errors];
}

$tmpDir = storage_path('exports');
ensure_dir($tmpDir);

if (get('template')) {
    csv_download('member-import-template.csv', ['member_no', 'last_name', 'first_name', 'middle_name', 'suffix', 'birth_date', 'mobile', 'email', 'area', 'membership_type', 'status', 'date_admitted', 'share_capital', 'loan_status', 'is_pwd'], [
        ['2024-0001', 'Dela Cruz', 'Juan', 'Santos', '', '1958-04-12', '09171234567', 'juan@example.com', 'NORTH', 'regular', 'active', '2010-06-01', '5000.00', 'current', 'no'],
        ['2024-0002', 'Reyes', 'Maria', '', '', '1975-11-30', '09181234567', '', 'SOUTH', 'regular', 'active', '2015-01-15', '3200.50', 'none', 'no'],
    ]);
}

if (is_post() && post('action') === 'upload') {
    $f = $_FILES['file'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        flash('error', upload_error_text((int) ($f['error'] ?? UPLOAD_ERR_NO_FILE)));
        redirect('admin/member_import.php');
    }
    try {
        $rows = spreadsheet_read($f['tmp_name'], (string) $f['name']);
    } catch (Throwable $ex) {
        flash('error', $ex->getMessage());
        redirect('admin/member_import.php');
    }
    $headerIndex = 0;
    $map = [];
    foreach (array_slice($rows, 0, 10) as $i => $r) {
        $map = import_map_headers($r);
        if (isset($map['member_no'], $map['last_name'], $map['first_name'])) {
            $headerIndex = $i;
            break;
        }
    }
    if (!isset($map['member_no'], $map['last_name'], $map['first_name'])) {
        flash('error', 'Could not find the header row. The file needs columns for member number, last name and first name.');
        redirect('admin/member_import.php');
    }
    $valid = [];
    $rejected = [];
    $seen = [];
    foreach (array_slice($rows, $headerIndex + 1) as $n => $raw) {
        if (!array_filter($raw, fn($v) => trim((string) $v) !== '')) {
            continue;
        }
        [$row, $errors] = import_normalize($raw, $map);
        if (isset($seen[$row['member_no']]) && $row['member_no'] !== '') {
            $errors[] = 'member number repeated in the file';
        }
        $seen[$row['member_no']] = true;
        $line = $headerIndex + $n + 2;
        if ($errors) {
            $rejected[] = ['line' => $line, 'member_no' => $row['member_no'], 'name' => trim($row['last_name'] . ', ' . $row['first_name'], ', '), 'reason' => implode('; ', $errors)];
        } else {
            $valid[] = $row;
        }
    }
    $token = bin2hex(random_bytes(10));
    file_put_contents($tmpDir . '/import-' . $token . '.json', json_encode(['valid' => $valid, 'rejected' => $rejected, 'file' => mb_substr((string) $f['name'], 0, 120), 'columns' => array_keys($map)]));
    $_SESSION['member_import'] = $token;
    redirect('admin/member_import.php', ['preview' => 1]);
}

$token = $_SESSION['member_import'] ?? '';
$data = null;
if ($token && preg_match('/^[0-9a-f]{20}$/', $token) && is_file($tmpDir . '/import-' . $token . '.json')) {
    $data = json_decode((string) file_get_contents($tmpDir . '/import-' . $token . '.json'), true);
}

if (is_post() && post('action') === 'confirm' && $data) {
    $areas = [];
    foreach (rows('SELECT * FROM member_areas WHERE coop_id = ?', [coop_id()]) as $a) {
        $areas[mb_strtolower($a['code'])] = (int) $a['id'];
        $areas[mb_strtolower($a['name'])] = (int) $a['id'];
    }
    $createAreas = (bool) post('create_areas');
    $added = 0;
    $updated = 0;
    tx(function () use ($data, &$areas, $createAreas, &$added, &$updated) {
        foreach ($data['valid'] as $r) {
            $areaId = null;
            $key = mb_strtolower($r['area']);
            if ($key !== '') {
                if (!isset($areas[$key]) && $createAreas) {
                    $areas[$key] = insert('member_areas', ['coop_id' => coop_id(), 'code' => mb_strtoupper(mb_substr(preg_replace('/\s+/', '', $r['area']), 0, 30)), 'name' => $r['area']]);
                }
                $areaId = $areas[$key] ?? null;
            }
            $fields = $r;
            unset($fields['area']);
            $fields['area_id'] = $areaId;
            $existing = val('SELECT id FROM members WHERE coop_id = ? AND member_no = ?', [coop_id(), $r['member_no']]);
            if ($existing) {
                $fields['updated_at'] = now();
                update('members', $fields, 'id = ?', [$existing]);
                $updated++;
            } else {
                $fields['coop_id'] = coop_id();
                $fields['created_at'] = now();
                insert('members', $fields);
                $added++;
            }
        }
    });
    audit('config_change', ['what' => 'member import', 'file' => $data['file'], 'added' => $added, 'updated' => $updated, 'rejected' => count($data['rejected'])]);
    @unlink($tmpDir . '/import-' . $token . '.json');
    unset($_SESSION['member_import']);
    flash('success', "Import finished: $added added, $updated updated, " . count($data['rejected']) . ' rejected.');
    redirect('admin/members.php');
}

if (is_post() && post('action') === 'cancel') {
    if ($token) {
        @unlink($tmpDir . '/import-' . $token . '.json');
    }
    unset($_SESSION['member_import']);
    redirect('admin/member_import.php');
}

staff_header('Import members', '<a class="btn btn-light" href="' . e(url('admin/member_import.php', ['template' => 1])) . '">Download template</a><a class="btn btn-light" href="' . e(url('admin/members.php')) . '">Back to members</a>', ['wide' => true]);

if (get('preview') && $data):
    $existing = 0;
    foreach ($data['valid'] as $r) {
        if (val('SELECT id FROM members WHERE coop_id = ? AND member_no = ?', [coop_id(), $r['member_no']])) {
            $existing++;
        }
    }
    ?>
  <div class="grid grid-3">
    <div class="stat"><div class="stat-label">New members</div><div class="stat-value"><?= count($data['valid']) - $existing ?></div></div>
    <div class="stat"><div class="stat-label">Updates to existing members</div><div class="stat-value"><?= $existing ?></div></div>
    <div class="stat"><div class="stat-label">Rejected rows</div><div class="stat-value"><?= count($data['rejected']) ?></div></div>
  </div>
  <div class="card mt-lg">
    <p>File: <strong><?= e($data['file']) ?></strong>. Columns found: <?= e(implode(', ', $data['columns'])) ?>.</p>
    <form method="post" class="row-between">
      <?= csrf_field() ?>
      <label class="check"><input type="checkbox" name="create_areas" value="1" checked> Create areas that do not exist yet</label>
      <div class="btn-row"><button class="btn btn-light" name="action" value="cancel">Cancel</button><button class="btn" name="action" value="confirm">Import <?= count($data['valid']) ?> row(s)</button></div>
    </form>
  </div>
  <?php if ($data['rejected']): ?>
  <div class="card"><h2>Rejected rows</h2><p class="small muted">Fix these in the system after the import, or correct the file and import again.</p>
    <div class="table-wrap"><table class="table stack-sm"><thead><tr><th>Line</th><th>Member no.</th><th>Name</th><th>Reason</th></tr></thead><tbody>
    <?php foreach ($data['rejected'] as $r): ?><tr><td data-label="Line"><?= (int) $r['line'] ?></td><td data-label="Member no." class="mono"><?= e($r['member_no']) ?></td><td data-label="Name"><?= e($r['name']) ?></td><td data-label="Reason" class="text-bad"><?= e($r['reason']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
  <?php endif; ?>
  <div class="card"><h2>First rows to import</h2>
    <div class="table-wrap"><table class="table stack-sm"><thead><tr><th>Member no.</th><th>Name</th><th>Area</th><th>Type</th><th>Status</th><th>Admitted</th><th class="num">Share capital</th><th>Loan</th></tr></thead><tbody>
    <?php foreach (array_slice($data['valid'], 0, 50) as $r): ?><tr><td data-label="Member no." class="mono"><?= e($r['member_no']) ?></td><td data-label="Name"><?= e($r['last_name'] . ', ' . $r['first_name']) ?></td><td data-label="Area"><?= e($r['area']) ?></td><td data-label="Type"><?= e($r['membership_type']) ?></td><td data-label="Status"><?= e($r['status']) ?></td><td data-label="Admitted"><?= e(fmt_date($r['date_admitted'])) ?></td><td data-label="Share capital" class="num"><?= e(fmt_money($r['share_capital'])) ?></td><td data-label="Loan"><?= e($r['loan_status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
<?php else: ?>
  <div class="grid grid-2">
    <div class="card">
      <h2>Upload the member list</h2>
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="action" value="upload">
        <div class="field"><label for="file">CSV or Excel (.xlsx) file</label><input type="file" id="file" name="file" accept=".csv,.xlsx" required></div>
        <button class="btn">Read file and preview</button>
      </form>
      <p class="small muted mt">Nothing is saved until you confirm on the next screen. Members are matched by member number: existing members are updated, new ones are added.</p>
    </div>
    <div class="card">
      <h2>Columns</h2>
      <p class="small">The first sheet is read. Column names may differ; common names are recognised (for example "Member No", "Surname", "Date of Membership").</p>
      <ul class="small">
        <li>Required: member number, last name, first name</li>
        <li>Optional: middle name, suffix, birth date, mobile, email, area or branch, membership type (regular or associate), status, date admitted, share capital, loan status (none, current, delinquent), PWD (yes or no)</li>
        <li>Dates may be 2024-01-31, 01/31/2024 or Excel dates</li>
      </ul>
    </div>
  </div>
<?php endif;
staff_footer();
