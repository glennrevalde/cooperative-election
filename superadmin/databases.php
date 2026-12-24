<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_tabs.php';
require_superadmin();

function db_form_input(): array
{
    return [
        'code' => strtolower(clean_text((string) post('code'), 40)),
        'label' => clean_text((string) post('label'), 150),
        'db_name' => clean_text((string) post('db_name'), 64),
        'db_host' => clean_text((string) post('db_host'), 100),
        'db_port' => post_int('db_port', 3306) ?: 3306,
        'db_user' => clean_text((string) post('db_user'), 80),
        'notes' => clean_text((string) post('notes'), 255),
    ];
}

function db_form_errors(array $f, ?int $editId = null): array
{
    $err = [];
    if (!v_code($f['code'])) {
        $err[] = 'Code: 2 to 40 lower-case letters, numbers, dash or underscore. It appears in member links.';
    } elseif (val('SELECT id FROM election_databases WHERE code = ? AND id <> ?', [$f['code'], (int) $editId], mdb())) {
        $err[] = 'Another database already uses this code.';
    }
    if ($f['label'] === '') {
        $err[] = 'Enter a label.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $f['db_name'])) {
        $err[] = 'Database name: letters, numbers and underscore only.';
    }
    return $err;
}

if (is_post()) {
    $action = post('action');
    $id = post_int('id');
    try {
        if ($action === 'register' || $action === 'create') {
            $f = db_form_input();
            $pass = (string) ($_POST['db_pass'] ?? '');
            $err = db_form_errors($f);
            if ($err) {
                flash('error', implode(' ', $err));
                redirect('superadmin/databases.php#add');
            }
            $row = $f + ['db_pass_enc' => $f['db_user'] !== '' && $pass !== '' ? secret_encrypt($pass) : '', 'is_active' => 1, 'is_default' => 0, 'created_by' => staff_user()['id'], 'created_at' => now()];
            if ($action === 'create') {
                $source = post('source') === 'demo' ? 'schema_demo.sql' : 'schema_clean.sql';
                $pdo = provision_pdo($f);
                $exists = $pdo->query("SHOW DATABASES LIKE " . $pdo->quote($f['db_name']))->fetchColumn();
                if ($exists) {
                    flash('error', 'A database named ' . $f['db_name'] . ' already exists on the server. Use Register instead, or choose another name.');
                    redirect('superadmin/databases.php#add');
                }
                $pdo->exec('CREATE DATABASE `' . $f['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $pdo->exec('USE `' . $f['db_name'] . '`');
                $sql = file_get_contents(CES_ROOT . '/sql/' . $source);
                $n = sql_import($pdo, $sql);
                if ($f['db_user'] !== '') {
                    flash('info', 'Remember to grant the MySQL user ' . $f['db_user'] . ' access to ' . $f['db_name'] . ' (see README, section on MySQL users).');
                }
                master_audit('database_created', ['code' => $f['code'], 'db_name' => $f['db_name'], 'source' => $source, 'statements' => $n]);
            }
            $newId = insert('election_databases', $row, mdb());
            try {
                $test = db_connect_row(registry_by_id($newId));
                $test->query('SELECT COUNT(*) FROM cooperatives')->fetchColumn();
            } catch (Throwable $e) {
                flash('warn', 'The database was added, but the connection test failed: ' . $e->getMessage());
            }
            if (!val('SELECT COUNT(*) FROM election_databases WHERE is_default = 1', [], mdb())) {
                update('election_databases', ['is_default' => 1], 'id = ?', [$newId], mdb());
            }
            master_audit('database_registered', ['code' => $f['code'], 'db_name' => $f['db_name']]);
            flash('success', 'Database ' . $f['label'] . ' was added. Give users access to it under Users or Access by database.');
            redirect('superadmin/databases.php');
        }
        $d = registry_by_id($id);
        if (!$d) {
            abort(404);
        }
        if ($action === 'edit') {
            $f = db_form_input();
            $err = db_form_errors($f, $id);
            if ($err) {
                flash('error', implode(' ', $err));
                redirect('superadmin/databases.php', ['edit' => $id]);
            }
            $pass = (string) ($_POST['db_pass'] ?? '');
            $data = $f + ['updated_at' => now()];
            if ($f['db_user'] === '') {
                $data['db_pass_enc'] = '';
            } elseif ($pass !== '') {
                $data['db_pass_enc'] = secret_encrypt($pass);
            }
            update('election_databases', $data, 'id = ?', [$id], mdb());
            master_audit('database_updated', ['code' => $f['code']]);
            flash('success', 'Saved.');
        } elseif ($action === 'toggle') {
            $on = (int) $d['is_active'] ? 0 : 1;
            update('election_databases', ['is_active' => $on, 'updated_at' => now()], 'id = ?', [$id], mdb());
            master_audit($on ? 'database_switched_on' : 'database_switched_off', ['code' => $d['code']]);
            flash('success', $d['label'] . ($on ? ' is switched on.' : ' is switched off. Members, kiosks and staff without Super Admin rights can no longer open it.'));
        } elseif ($action === 'default') {
            q('UPDATE election_databases SET is_default = 0', [], mdb());
            update('election_databases', ['is_default' => 1, 'is_active' => 1], 'id = ?', [$id], mdb());
            master_audit('database_default', ['code' => $d['code']]);
            flash('success', $d['label'] . ' is now the default for members and kiosks.');
        } elseif ($action === 'test') {
            $pdo = db_connect_row($d);
            $coop = $pdo->query('SELECT name FROM cooperatives ORDER BY id LIMIT 1')->fetchColumn();
            $elections = $pdo->query('SELECT COUNT(*) FROM elections')->fetchColumn();
            flash('success', 'Connected. Cooperative: ' . ($coop ?: 'not set') . '. Elections: ' . $elections . '.');
        } elseif ($action === 'remove') {
            if (post('confirm_code') !== $d['code']) {
                flash('error', 'Type the code of the database to confirm.');
            } else {
                q('DELETE FROM election_databases WHERE id = ?', [$id], mdb());
                if ((int) ($_SESSION['db_id'] ?? 0) === $id) {
                    unset($_SESSION['db_id']);
                }
                master_audit('database_removed', ['code' => $d['code'], 'db_name' => $d['db_name']]);
                flash('success', $d['label'] . ' was removed from the list. The MySQL database itself was not deleted.');
            }
        }
    } catch (Throwable $e) {
        flash('error', 'Failed: ' . $e->getMessage());
    }
    redirect('superadmin/databases.php');
}

$dbs = registry_all();
$editing = get_int('edit') ? registry_by_id(get_int('edit')) : null;

staff_header('Databases', '<a class="btn" href="#add">Add database</a>', ['wide' => true]);
echo superadmin_tabs('databases');
?>
<div class="card">
  <p class="mb-0">Each election database holds one cooperative's members, elections and ballots. Switch a database off to close it to members, kiosks and staff. The default database opens when a link has no database code.</p>
</div>
<div class="card">
  <div class="table-wrap"><table class="table stack-sm">
    <thead><tr><th>Label</th><th>Code</th><th>MySQL database</th><th>Status</th><th>Member link</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($dbs as $d): ?>
      <tr>
        <td data-label="Label"><strong><?= e($d['label']) ?></strong><?= (int) $d['is_default'] ? '<div class="small muted">Default</div>' : '' ?><?= $d['notes'] ? '<div class="small muted">' . e($d['notes']) . '</div>' : '' ?></td>
        <td data-label="Code" class="mono"><?= e($d['code']) ?></td>
        <td data-label="MySQL database" class="mono"><?= e($d['db_name']) ?><?= $d['db_host'] ? '<div class="small muted">' . e($d['db_host'] . ':' . $d['db_port']) . '</div>' : '' ?></td>
        <td data-label="Status"><?= (int) $d['is_active'] ? '<span class="text-ok">On</span>' : '<span class="text-bad">Off</span>' ?></td>
        <td data-label="Member link" class="small break"><?= e(url('vote/index.php', ['db' => $d['code']])) ?></td>
        <td class="actions">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm <?= (int) $d['is_active'] ? 'btn-light' : '' ?>"><?= (int) $d['is_active'] ? 'Switch off' : 'Switch on' ?></button></form>
          <?php if (!(int) $d['is_default']): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="action" value="default"><button class="btn btn-sm btn-light">Make default</button></form>
          <?php endif; ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="action" value="test"><button class="btn btn-sm btn-light">Test</button></form>
          <a class="btn btn-sm btn-light" href="<?= e(url('superadmin/databases.php', ['edit' => $d['id']])) ?>">Edit</a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$dbs): ?><tr><td colspan="6" class="muted">No databases yet. Add one below.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>

<?php if ($editing): ?>
<div class="card" id="edit">
  <h2>Edit <?= e($editing['label']) ?></h2>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <div class="fields-3">
      <div class="field"><label>Label</label><input type="text" name="label" required value="<?= e($editing['label']) ?>"></div>
      <div class="field"><label>Code</label><input type="text" name="code" required value="<?= e($editing['code']) ?>"><div class="help">Changing it breaks member links and registered kiosks.</div></div>
      <div class="field"><label>MySQL database name</label><input type="text" name="db_name" required value="<?= e($editing['db_name']) ?>"></div>
      <div class="field"><label>Host</label><input type="text" name="db_host" value="<?= e($editing['db_host']) ?>" placeholder="Same as master"></div>
      <div class="field"><label>Port</label><input type="number" name="db_port" value="<?= (int) $editing['db_port'] ?>"></div>
      <div class="field"><label>MySQL user</label><input type="text" name="db_user" value="<?= e($editing['db_user']) ?>" placeholder="Same as master"></div>
      <div class="field"><label>MySQL password</label><input type="password" name="db_pass" placeholder="Leave blank to keep"></div>
      <div class="field"><label>Notes</label><input type="text" name="notes" value="<?= e($editing['notes']) ?>"></div>
    </div>
    <div class="form-actions"><a class="btn btn-light" href="<?= e(url('superadmin/databases.php')) ?>">Cancel</a><button class="btn">Save</button></div>
  </form>
  <hr>
  <h3>Remove from the list</h3>
  <p class="small muted">Removes the entry and all access grants for it. The MySQL database and its data stay on the server.</p>
  <form method="post" class="row" data-confirm="Remove this database from the list?">
    <?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <input type="text" name="confirm_code" placeholder="Type <?= e($editing['code']) ?> to confirm" class="inline-input">
    <button class="btn btn-danger btn-sm">Remove</button>
  </form>
</div>
<?php endif; ?>

<div class="grid grid-2" id="add">
  <div class="card">
    <h2>Create a new database</h2>
    <p class="small muted">Creates the MySQL database and loads the structure. Needs a MySQL account allowed to create databases (provision_db or master_db in the configuration).</p>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="fields-2">
        <div class="field"><label>Label</label><input type="text" name="label" required placeholder="Sample MPC 2027 Election"></div>
        <div class="field"><label>Code</label><input type="text" name="code" required placeholder="samplempc"></div>
        <div class="field"><label>MySQL database name</label><input type="text" name="db_name" required placeholder="ces_samplempc"></div>
        <div class="field"><label>Start with</label><select name="source"><option value="clean">Clean database (no members)</option><option value="demo">Sample data</option></select></div>
      </div>
      <details><summary class="small">Different server or MySQL user</summary>
        <div class="fields-2 mt">
          <div class="field"><label>Host</label><input type="text" name="db_host" placeholder="Same as master"></div>
          <div class="field"><label>Port</label><input type="number" name="db_port" value="3306"></div>
          <div class="field"><label>MySQL user</label><input type="text" name="db_user" placeholder="Same as master"></div>
          <div class="field"><label>MySQL password</label><input type="password" name="db_pass"></div>
        </div>
      </details>
      <div class="form-actions"><button class="btn">Create database</button></div>
    </form>
  </div>
  <div class="card">
    <h2>Register an existing database</h2>
    <p class="small muted">For a database you already loaded from sql/schema_clean.sql or sql/schema_demo.sql, or restored from a backup.</p>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="action" value="register">
      <div class="fields-2">
        <div class="field"><label>Label</label><input type="text" name="label" required></div>
        <div class="field"><label>Code</label><input type="text" name="code" required></div>
        <div class="field"><label>MySQL database name</label><input type="text" name="db_name" required></div>
        <div class="field"><label>Host</label><input type="text" name="db_host" placeholder="Same as master"></div>
        <div class="field"><label>Port</label><input type="number" name="db_port" value="3306"></div>
        <div class="field"><label>MySQL user</label><input type="text" name="db_user" placeholder="Same as master"></div>
        <div class="field"><label>MySQL password</label><input type="password" name="db_pass"></div>
        <div class="field"><label>Notes</label><input type="text" name="notes"></div>
      </div>
      <div class="form-actions"><button class="btn">Register</button></div>
    </form>
  </div>
</div>
<?php
staff_footer();
