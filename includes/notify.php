<?php
/*
 * SMS and email notices: editable templates, a send queue and a delivery log.
 */

function notice_defaults(): array
{
    return [
        'election_notice' => [
            'label' => 'Election notice',
            'sms' => '{coop}: The {election} is on. Vote {period}. Online: {link}. Kiosks at {venue}. Questions: {contact}',
            'subject' => 'Notice of election: {election}',
            'email' => "Dear {member_name},\n\nThe {election} will be held as follows.\n\nVoting period: {period}\nHow to vote: online at {link}, or at the voting kiosks at {venue}. Senior citizens, PWDs and members who need help may use the kiosks.\n\nFor problems or questions, contact the Election Committee: {contact}\n\n{coop} Election Committee",
        ],
        'filing_period' => [
            'label' => 'Candidate filing period',
            'sms' => '{coop}: Filing of candidacy for the {election} is now open. See the Election Committee or file online at {link}.',
            'subject' => 'Filing of candidacy is open: {election}',
            'email' => "Dear {member_name},\n\nFiling of candidacy for the {election} is now open. Qualified members may file with the Election Committee or online at {link}.\n\n{coop} Election Committee",
        ],
        'screening_result' => [
            'label' => 'Screening result (to candidates)',
            'sms' => '{coop}: Your candidacy for {position} was screened. Result: {result}. {reason}',
            'subject' => 'Result of your candidacy screening',
            'email' => "Dear {member_name},\n\nThe Election Committee has screened your candidacy for {position}.\n\nResult: {result}\n{reason}\n\n{coop} Election Committee",
        ],
        'credentials' => [
            'label' => 'Voting link',
            'sms' => '{coop}: Your personal voting link for the {election}: {link} Do not share it. You will also receive a one-time code.',
            'subject' => 'Your voting link: {election}',
            'email' => "Dear {member_name},\n\nThis is your personal voting link for the {election}:\n{link}\n\nDo not share it. After opening it you will receive a one-time code to confirm it is you.\n\nVoting period: {period}\n\n{coop} Election Committee",
        ],
        'otp' => [
            'label' => 'One-time code',
            'sms' => '{coop}: Your one-time voting code is {code}. It expires in {minutes} minutes. Never share this code.',
            'subject' => 'Your one-time code',
            'email' => "Your one-time voting code is {code}.\nIt expires in {minutes} minutes. Never share this code with anyone.\n\n{coop}",
        ],
        'reminder' => [
            'label' => 'Reminder to vote',
            'sms' => '{coop}: Reminder: you have not voted yet in the {election}. Voting closes {closes}. Vote at {link}.',
            'subject' => 'Reminder: please vote in the {election}',
            'email' => "Dear {member_name},\n\nOur records show you have not voted yet in the {election}. Voting closes {closes}.\n\nVote online at {link} or at the kiosks at {venue}.\n\n{coop} Election Committee",
        ],
        'voting_closed' => [
            'label' => 'Voting closed',
            'sms' => '{coop}: Voting for the {election} is now closed. Thank you. Results will be announced after the canvass.',
            'subject' => 'Voting is closed: {election}',
            'email' => "Dear {member_name},\n\nVoting for the {election} is now closed. Thank you for taking part. The results will be announced after the canvass.\n\n{coop} Election Committee",
        ],
        'results' => [
            'label' => 'Results',
            'sms' => '{coop}: The results of the {election} are out. See {link}.',
            'subject' => 'Results of the {election}',
            'email' => "Dear {member_name},\n\nThe Election Committee has proclaimed the winners of the {election}. See the full results at {link}.\n\nYou can also check that your ballot was counted with your tracking code.\n\n{coop} Election Committee",
        ],
    ];
}

function notice_template(string $code, string $channel): array
{
    $d = notice_defaults()[$code] ?? ['sms' => '', 'subject' => '', 'email' => ''];
    $r = row('SELECT subject, body FROM notices WHERE coop_id = ? AND code = ? AND channel = ?', [coop_id(), $code, $channel]);
    if ($r) {
        return ['subject' => $r['subject'], 'body' => $r['body']];
    }
    return $channel === 'sms' ? ['subject' => '', 'body' => $d['sms']] : ['subject' => $d['subject'], 'body' => $d['email']];
}

function notice_render_text(string $code, string $channel, array $vars): array
{
    $t = notice_template($code, $channel);
    $map = [];
    foreach ($vars as $k => $v) {
        $map['{' . $k . '}'] = (string) $v;
    }
    return ['subject' => strtr($t['subject'], $map), 'body' => strtr($t['body'], $map)];
}

function election_period_text(int $electionId): string
{
    $parts = [];
    foreach (rows('SELECT * FROM channel_windows WHERE election_id = ? ORDER BY channel DESC', [$electionId]) as $w) {
        if ($w['opens_at'] && $w['closes_at']) {
            $parts[] = ($w['channel'] === 'online' ? 'online ' : 'at the kiosks ') . fmt_date($w['opens_at'], true) . ' to ' . fmt_date($w['closes_at'], true);
        }
    }
    return $parts ? implode('; ', $parts) : 'to be announced';
}

function notice_common_vars(array $election): array
{
    $c = coop();
    $closes = val('SELECT MAX(closes_at) FROM channel_windows WHERE election_id = ?', [$election['id']]);
    return [
        'coop' => $c['short_name'] ?: $c['name'],
        'election' => $election['title'],
        'period' => election_period_text((int) $election['id']),
        'closes' => $closes ? fmt_date($closes, true) : '',
        'venue' => $election['venue'] ?: 'the venue',
        'contact' => trim($c['contact_phone'] . ' ' . $c['contact_email']),
        'link' => purl('vote/index.php'),
    ];
}

/**
 * Queues one notice per member. $perMember(member) may return extra variables.
 * Returns the number queued.
 */
function notice_queue(array $election, string $code, string $channel, array $members, ?callable $perMember = null): int
{
    $common = notice_common_vars($election);
    $n = 0;
    foreach ($members as $m) {
        $to = $channel === 'sms' ? normalize_mobile((string) $m['mobile']) : (string) $m['email'];
        if ($to === '') {
            continue;
        }
        $vars = $common + ['member_name' => $m['first_name'] . ' ' . $m['last_name']];
        if ($perMember) {
            $vars = array_merge($vars, $perMember($m));
        }
        $text = notice_render_text($code, $channel, $vars);
        insert('notice_log', [
            'coop_id' => coop_id(), 'election_id' => $election['id'], 'notice_code' => $code, 'channel' => $channel,
            'member_id' => $m['id'], 'recipient' => $to, 'subject' => mb_substr($text['subject'], 0, 191),
            'body' => $text['body'], 'status' => 'queued', 'created_at' => now(),
        ]);
        $n++;
    }
    return $n;
}

/** Sends up to $limit queued messages. Returns [sent, failed, remaining]. */
function notice_process_queue(int $limit = 50): array
{
    $sent = 0;
    $failed = 0;
    foreach (rows('SELECT * FROM notice_log WHERE coop_id = ? AND status = ? ORDER BY id LIMIT ' . (int) $limit, [coop_id(), 'queued']) as $n) {
        $res = $n['channel'] === 'sms' ? sms_send($n['recipient'], $n['body']) : mail_send($n['recipient'], $n['subject'], $n['body']);
        $body = $n['notice_code'] === 'credentials' ? '(personal link removed after sending)' : $n['body'];
        update('notice_log', [
            'status' => $res['ok'] ? 'sent' : 'failed', 'error' => mb_substr($res['error'], 0, 255),
            'sent_at' => $res['ok'] ? now() : null, 'body' => $body,
            'recipient' => $n['channel'] === 'sms' ? mask_mobile($n['recipient']) : mask_email($n['recipient']),
        ], 'id = ?', [$n['id']]);
        $res['ok'] ? $sent++ : $failed++;
    }
    $remaining = (int) val('SELECT COUNT(*) FROM notice_log WHERE coop_id = ? AND status = ?', [coop_id(), 'queued']);
    return [$sent, $failed, $remaining];
}
