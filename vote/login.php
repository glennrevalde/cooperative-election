<?php
require __DIR__ . '/../includes/bootstrap.php';
use_public_db();

$open = array_values(array_filter(elections_public(), fn($e) => channel_open_now($e, 'online')));
$e = $open[0] ?? null;
if (get_int('e')) {
    foreach ($open as $x) {
        if ((int) $x['id'] === get_int('e')) {
            $e = $x;
        }
    }
}
$methods = $e ? $e['auth_methods'] : 'otp';
$channel = $e ? $e['otp_channel'] : 'sms';
$error = '';

// One-click personal link: identify the member, then confirm with a one-time code.
if (get('t') !== '') {
    $cred = link_lookup(get('t'));
    if ($cred) {
        $m = member_by_id((int) $cred['member_id']);
        $e2 = election_get((int) $cred['election_id']);
        if ($m && $e2 && !member_locked_until((int) $m['id'])) {
            $res = otp_issue($m, $e2['otp_channel']);
            $_SESSION['member_pending'] = ['id' => (int) $m['id'], 'at' => time(), 'cred_id' => (int) $cred['id'], 'election' => (int) $e2['id'], 'to' => $res['to'], 'method' => 'link'];
            if (!$res['ok']) {
                flash('error', $res['error']);
            }
            redirect('vote/otp.php', ['db' => db_current()['code']]);
        }
    }
    $error = t('wrong_login');
}

if (is_post()) {
    $memberNo = clean_text((string) post('member_no'), 40);
    $m = member_by_no($memberNo);
    $until = $m ? member_locked_until((int) $m['id']) : null;
    if ($until) {
        $error = t('locked_out', ['t' => date('g:i A', strtotime($until))]);
    } elseif (post('method') === 'pin' && $e && in_array($methods, ['pin', 'both'], true)) {
        $credId = $m ? pin_verify((int) $e['id'], (int) $m['id'], (string) post('pin')) : null;
        if ($m && $credId) {
            member_session_start($m, 'pin', $credId, (int) $e['id']);
            redirect('vote/ballot.php', ['db' => db_current()['code'], 'e' => $e['id']]);
        }
        if ($m) {
            $until = member_fail((int) $m['id'], 'wrong PIN');
        }
        $error = $until ? t('locked_out', ['t' => date('g:i A', strtotime($until))]) : t('wrong_login');
    } else {
        if ($m) {
            $res = otp_issue($m, $channel);
            if (!$res['ok']) {
                $error = $res['error'];
            } else {
                $_SESSION['member_pending'] = ['id' => (int) $m['id'], 'at' => time(), 'cred_id' => null, 'election' => $e ? (int) $e['id'] : null, 'to' => $res['to'], 'method' => 'otp'];
                redirect('vote/otp.php', ['db' => db_current()['code']]);
            }
        } else {
            // Same path as a real member so member numbers cannot be guessed from the reply.
            $_SESSION['member_pending'] = ['id' => 0, 'at' => time(), 'cred_id' => null, 'election' => null, 'to' => '', 'method' => 'otp'];
            redirect('vote/otp.php', ['db' => db_current()['code']]);
        }
    }
}

public_header(t('sign_in_title'));
if ($error) {
    echo '<div class="alert alert-error">' . e($error) . '</div>';
}
?>
<div class="grid grid-2">
  <form method="post" class="card" autocomplete="off">
    <?= csrf_field() ?>
    <div class="field"><label for="member_no"><?= e(t('member_no')) ?></label><input type="text" id="member_no" name="member_no" required autofocus value="<?= e(post('member_no')) ?>" inputmode="text"></div>
    <?php if (in_array($methods, ['otp', 'both'], true)): ?>
      <button class="btn btn-lg btn-block" name="method" value="otp"><?= e(t('send_code')) ?></button>
    <?php endif; ?>
    <?php if ($e && in_array($methods, ['pin', 'both'], true)): ?>
      <?php if ($methods === 'both'): ?><hr><?php endif; ?>
      <div class="field"><label for="pin"><?= e(t('pin')) ?></label><input type="text" id="pin" name="pin" autocomplete="off" placeholder="XXXXX-XXXXX" <?= $methods === 'pin' ? 'required' : '' ?>></div>
      <button class="btn btn-lg btn-block btn-light" name="method" value="pin"><?= e(t('use_pin')) ?></button>
    <?php endif; ?>
  </form>
  <div class="card flat">
    <h2><?= e(t('privacy_title')) ?></h2>
    <p class="small"><?= nl2br(e((string) coop()['privacy_notice'])) ?></p>
  </div>
</div>
<?php
public_footer();
