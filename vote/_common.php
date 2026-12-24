<?php
/* Shared helpers for the online voting pages. */

/** The election the member is voting in: ?e=ID or the first one open online. */
function vote_election(): ?array
{
    $id = get_int('e') ?: post_int('e');
    $list = array_values(array_filter(elections_public(), fn($x) => $x['status'] === 'open'));
    foreach ($list as $x) {
        if (!$id || (int) $x['id'] === $id) {
            return $x;
        }
    }
    return null;
}

function vote_message(string $title, string $text, bool $signOut = true): void
{
    public_header($title);
    echo '<div class="card"><p>' . e($text) . '</p><div class="btn-row">';
    echo '<a class="btn btn-light" href="' . e(purl('member/index.php')) . '">' . e(t('continue')) . '</a>';
    if ($signOut && member_current()) {
        echo '<a class="btn btn-light" href="' . e(purl('vote/logout.php')) . '">' . e(t('sign_out')) . '</a>';
    }
    echo '</div></div>';
    public_footer();
    exit;
}

function vote_refusal_text(array $elig): string
{
    switch ($elig['code']) {
        case 'already_voted':
            $vs = $elig['status'];
            return t('already_voted', ['date' => fmt_date($vs['voted_on']), 'channel' => t((string) $vs['channel'])]);
        case 'not_eligible':
            return t('not_eligible');
        default:
            return t('voting_closed');
    }
}

/** Selections from a POST body: sel[position_id][] = candidate_id */
function posted_selections(): array
{
    $out = [];
    foreach ((array) ($_POST['sel'] ?? []) as $pid => $ids) {
        $out[(int) $pid] = array_values(array_map('intval', (array) $ids));
    }
    return $out;
}

function hidden_selections(array $sel): string
{
    $h = '';
    foreach ($sel as $pid => $ids) {
        foreach ($ids as $cid) {
            $h .= '<input type="hidden" name="sel[' . (int) $pid . '][]" value="' . (int) $cid . '">';
        }
    }
    return $h;
}
