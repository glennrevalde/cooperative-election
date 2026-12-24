<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();

$p = $_SESSION['member_pending'] ?? null;
if (!$p || time() - $p['at'] > 15 * 60) {
    unset($_SESSION['member_pending']);
    redirect('vote/login.php', ['db' => db_current()['code']]);
}
$error = '';
$minutes = (int) setting('otp_minutes', '5');

if (is_post() && post('action') === 'resend') {
    $m = $p['id'] ? member_by_id($p['id']) : null;
    if ($m) {
        $e = $p['election'] ? election_get($p['election']) : null;
        $res = otp_issue($m, $e ? $e['otp_channel'] : 'sms');
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? t('otp_sent_to', ['to' => $res['to'], 'm' => $minutes]) : $res['error']);
    } else {
        flash('success', t('otp_sent_to', ['to' => '***', 'm' => $minutes]));
    }
    redirect('vote/otp.php', ['db' => db_current()['code']]);
}

if (is_post()) {
    $m = $p['id'] ? member_by_id($p['id']) : null;
    $until = $m ? member_locked_until((int) $m['id']) : null;
    if ($until) {
        $error = t('locked_out', ['t' => date('g:i A', strtotime($until))]);
    } elseif ($m && otp_verify((int) $m['id'], (string) post('code'))) {
        unset($_SESSION['member_pending']);
        member_session_start($m, $p['method'], $p['cred_id'], $p['election']);
        $next = $_SESSION['member_next'] ?? '';
        unset($_SESSION['member_next']);
        if ($next !== '' && $next[0] === '/' && strpos($next, '//') === false && strpos($next, '/candidate/') !== false) {
            header('Location: ' . $next);
            exit;
        }
        redirect('vote/ballot.php', ['db' => db_current()['code']] + ($p['election'] ? ['e' => $p['election']] : []));
    } else {
        if ($m) {
            $until = member_fail((int) $m['id'], 'wrong one-time code');
        }
        $error = $until ? t('locked_out', ['t' => date('g:i A', strtotime($until))]) : t('wrong_login');
    }
}

public_header(t('otp_title'));
if ($error) {
    echo '<div class="alert alert-error">' . e($error) . '</div>';
}
?>
<form method="post" class="card" autocomplete="off">
  <?= csrf_field() ?>
  <p><?= e(t('otp_sent_to', ['to' => $p['to'] ?: '***', 'm' => $minutes])) ?></p>
  <div class="field"><label for="code"><?= e(t('otp')) ?></label><input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" required autofocus autocomplete="one-time-code"></div>
  <button class="btn btn-lg"><?= e(t('verify')) ?></button>
</form>
<form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="action" value="resend"><button class="linklike"><?= e(t('resend')) ?></button></form>
<?php
public_footer();
