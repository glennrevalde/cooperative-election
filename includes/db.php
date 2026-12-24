<?php
/*
 * Database access. Two kinds of connection:
 *   mdb() - the master database (staff, database list, access grants)
 *   db()  - the election database currently in use
 * Every query goes through prepared statements.
 */

function pdo_connect(string $host, int $port, string $name, string $user, string $pass): PDO
{
    $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $offset = (new DateTime())->format('P');
    $pdo->exec("SET time_zone = '" . $offset . "'");
    return $pdo;
}

function mdb(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = cfg('master_db');
        $pdo = pdo_connect((string) $c['host'], (int) ($c['port'] ?? 3306), (string) $c['name'], (string) $c['user'], (string) $c['pass']);
    }
    return $pdo;
}

/** Selects which election database db() talks to. $row is a row of election_databases. */
function db_use(array $row): void
{
    $GLOBALS['CES_DB_ROW'] = $row;
    unset($GLOBALS['CES_DB_PDO']);
    unset($GLOBALS['CES_COOP']);
}

function db_current(): ?array
{
    return $GLOBALS['CES_DB_ROW'] ?? null;
}

function db_connect_row(array $row): PDO
{
    $m = cfg('master_db');
    $host = $row['db_host'] !== '' ? $row['db_host'] : (string) $m['host'];
    $port = (int) ($row['db_port'] ?: ($m['port'] ?? 3306));
    $user = $row['db_user'] !== '' ? $row['db_user'] : (string) $m['user'];
    $pass = $row['db_user'] !== '' ? secret_decrypt((string) $row['db_pass_enc']) : (string) $m['pass'];
    return pdo_connect($host, $port, $row['db_name'], $user, (string) $pass);
}

function db(): PDO
{
    if (!isset($GLOBALS['CES_DB_PDO'])) {
        $row = db_current();
        if (!$row) {
            throw new RuntimeException('No election database selected.');
        }
        $GLOBALS['CES_DB_PDO'] = db_connect_row($row);
    }
    return $GLOBALS['CES_DB_PDO'];
}

function q(string $sql, array $params = [], ?PDO $pdo = null): PDOStatement
{
    $pdo = $pdo ?: db();
    $st = $pdo->prepare($sql);
    $st->execute(array_values($params));
    return $st;
}

function row(string $sql, array $params = [], ?PDO $pdo = null): ?array
{
    $r = q($sql, $params, $pdo)->fetch();
    return $r === false ? null : $r;
}

function rows(string $sql, array $params = [], ?PDO $pdo = null): array
{
    return q($sql, $params, $pdo)->fetchAll();
}

function val(string $sql, array $params = [], ?PDO $pdo = null)
{
    $v = q($sql, $params, $pdo)->fetchColumn();
    return $v === false ? null : $v;
}

function insert(string $table, array $data, ?PDO $pdo = null): int
{
    $pdo = $pdo ?: db();
    $cols = array_keys($data);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data), $pdo);
    return (int) $pdo->lastInsertId();
}

function update(string $table, array $data, string $where, array $whereParams = [], ?PDO $pdo = null): int
{
    $sets = [];
    foreach (array_keys($data) as $c) {
        $sets[] = $c . ' = ?';
    }
    $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where;
    return q($sql, array_merge(array_values($data), $whereParams), $pdo)->rowCount();
}

function in_placeholders(array $values): string
{
    return implode(',', array_fill(0, max(1, count($values)), '?'));
}

/** Runs $fn inside a transaction on $pdo and returns its result. */
function tx(callable $fn, ?PDO $pdo = null)
{
    $pdo = $pdo ?: db();
    $pdo->beginTransaction();
    try {
        $result = $fn($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/* ---------- election database registry (master) ---------- */

function registry_all(bool $activeOnly = false): array
{
    return rows('SELECT * FROM election_databases' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY is_default DESC, label', [], mdb());
}

function registry_by_id(int $id): ?array
{
    return row('SELECT * FROM election_databases WHERE id = ?', [$id], mdb());
}

function registry_by_code(string $code): ?array
{
    return row('SELECT * FROM election_databases WHERE code = ?', [$code], mdb());
}

function registry_default(): ?array
{
    return row('SELECT * FROM election_databases WHERE is_active = 1 ORDER BY is_default DESC, id LIMIT 1', [], mdb());
}

/**
 * Used by member, kiosk and public pages: chooses the database from
 * ?db=code, the member session, the kiosk cookie or the default.
 */
function use_public_db(?string $code = null): array
{
    $code = $code ?? (get('db') !== '' ? get('db') : ($_SESSION['public_db'] ?? ''));
    $row = $code !== '' ? registry_by_code($code) : registry_default();
    if (!$row || !(int) $row['is_active']) {
        abort(404, 'This election database is not available.');
    }
    $_SESSION['public_db'] = $row['code'];
    db_use($row);
    return $row;
}

/** The cooperative stored in the current election database. */
function coop(): array
{
    if (!isset($GLOBALS['CES_COOP'])) {
        $c = row('SELECT * FROM cooperatives ORDER BY id LIMIT 1');
        if (!$c) {
            throw new RuntimeException('This database has no cooperative profile yet.');
        }
        $GLOBALS['CES_COOP'] = $c;
    }
    return $GLOBALS['CES_COOP'];
}

function coop_id(): int
{
    return (int) coop()['id'];
}

/** Adds the current database code to public links. */
function purl(string $path, array $params = []): string
{
    $row = db_current();
    if ($row) {
        $params = ['db' => $row['code']] + $params;
    }
    return url($path, $params);
}
