<?php
/*
 * Member-facing text in several languages. English and Filipino are built in.
 * Other languages (for example Cebuano) are added in Settings > Translations,
 * which stores the text in the translations table. No code changes needed.
 */

function i18n_defaults(): array
{
    return [
        'en' => [
            'choose_language' => 'Choose your language',
            'welcome' => 'Welcome',
            'start' => 'Start',
            'continue' => 'Continue',
            'back' => 'Back',
            'delete' => 'Delete last letter',
            'next' => 'Next',
            'review' => 'Review my choices',
            'change' => 'Change',
            'cast' => 'Cast My Vote',
            'confirm_title' => 'Are you sure?',
            'confirm_text' => 'After you cast your vote you can no longer change it.',
            'confirm_yes' => 'Yes, cast my vote',
            'confirm_no' => 'No, go back',
            'choose_up_to' => 'Choose up to {n}',
            'selected_of' => '{x} of {n} selected',
            'max_reached' => 'You already chose {n}. Tap a chosen name to remove it first.',
            'undervote_warn' => 'You chose fewer than allowed for: {list}. You can still cast your vote.',
            'no_choice' => 'No choice',
            'view_profile' => 'View profile',
            'close' => 'Close',
            'your_choices' => 'Your choices',
            'thank_you' => 'Thank you for voting',
            'vote_recorded' => 'Your vote has been recorded.',
            'tracking_code' => 'Your tracking code',
            'tracking_help' => 'Keep this code. After the count you can check that your ballot was counted. It does not show your choices.',
            'print_slip' => 'Print my tracking code',
            'done' => 'Done',
            'enter_pass' => 'Enter your kiosk pass',
            'enter_pass_help' => 'Type the code printed on the slip from the officer.',
            'pass_invalid' => 'This pass is not valid. Please see the officer.',
            'need_help' => 'Need help?',
            'help_called' => 'An officer has been called and will come to you.',
            'still_there' => 'Are you still there?',
            'still_there_text' => 'Your session will end in {s} seconds. Your vote has not been cast.',
            'keep_voting' => 'Continue voting',
            'session_ended' => 'The session ended without casting a vote. Please see the officer.',
            'reconnecting' => 'Please wait, reconnecting',
            'text_size' => 'Text size',
            'read_aloud' => 'Read aloud',
            'position' => 'Position',
            'member_no' => 'Member number',
            'sign_in' => 'Sign in',
            'sign_in_title' => 'Sign in to vote',
            'pin' => 'Voting PIN',
            'send_code' => 'Send me a one-time code',
            'use_pin' => 'Use my voting PIN',
            'otp_title' => 'Enter the one-time code',
            'otp_sent_to' => 'We sent a 6-digit code to {to}. It is valid for {m} minutes.',
            'otp' => 'One-time code',
            'verify' => 'Verify',
            'resend' => 'Send a new code',
            'already_voted' => 'You voted on {date} through {channel}.',
            'not_eligible' => 'You are not on the list of eligible voters for this election.',
            'voting_closed' => 'Voting is not open right now.',
            'locked_out' => 'Too many wrong attempts. Try again after {t}.',
            'wrong_login' => 'The member number or code is not correct.',
            'privacy_title' => 'Privacy notice',
            'election_notice' => 'Election notice',
            'how_to_vote' => 'How to vote',
            'voting_period' => 'Voting period',
            'online' => 'online',
            'kiosk' => 'kiosk',
            'contact' => 'Problems or questions',
            'sign_out' => 'Sign out',
            'candidates' => 'Candidates',
            'results' => 'Results',
            'track' => 'Check my ballot',
            'track_title' => 'Check that your ballot was counted',
            'track_found' => 'This ballot is in the ballot box.',
            'track_counted' => 'It was included in the official count.',
            'track_not_found' => 'No ballot has this tracking code. Check the code and try again.',
            'qualifications' => 'Qualifications',
            'trainings' => 'Trainings and seminars',
            'positions_held' => 'Cooperative positions held',
            'other_quals' => 'Other qualifications',
            'statement' => 'Statement',
            'years_member' => 'Years as member',
            'years_as_member' => '{n} years as member',
            'education' => 'Education',
            'occupation' => 'Occupation',
            'area' => 'Area',
            'winners' => 'Winners',
            'votes' => 'Votes',
            'term' => 'Term',
            'years' => 'years',
        ],
        'fil' => [
            'choose_language' => 'Piliin ang wika',
            'welcome' => 'Maligayang pagdating',
            'start' => 'Magsimula',
            'continue' => 'Magpatuloy',
            'back' => 'Bumalik',
            'delete' => 'Burahin ang huling letra',
            'next' => 'Susunod',
            'review' => 'Suriin ang aking mga pinili',
            'change' => 'Baguhin',
            'cast' => 'Ipasa ang Aking Boto',
            'confirm_title' => 'Sigurado ka ba?',
            'confirm_text' => 'Kapag naipasa na ang boto, hindi na ito mababago.',
            'confirm_yes' => 'Oo, ipasa ang boto ko',
            'confirm_no' => 'Hindi, bumalik',
            'choose_up_to' => 'Pumili ng hanggang {n}',
            'selected_of' => '{x} sa {n} ang napili',
            'max_reached' => 'Nakapili ka na ng {n}. Pindutin muna ang napiling pangalan para alisin.',
            'undervote_warn' => 'Kulang sa pinapayagan ang napili mo para sa: {list}. Maaari mo pa ring ipasa ang boto.',
            'no_choice' => 'Walang napili',
            'view_profile' => 'Tingnan ang profile',
            'close' => 'Isara',
            'your_choices' => 'Ang iyong mga pinili',
            'thank_you' => 'Salamat sa iyong pagboto',
            'vote_recorded' => 'Naitala na ang iyong boto.',
            'tracking_code' => 'Ang iyong tracking code',
            'tracking_help' => 'Itago ang code na ito. Pagkatapos ng bilangan, masusuri mo kung nabilang ang iyong balota. Hindi nito ipinapakita ang iyong mga pinili.',
            'print_slip' => 'I-print ang tracking code',
            'done' => 'Tapos na',
            'enter_pass' => 'Ilagay ang iyong kiosk pass',
            'enter_pass_help' => 'I-type ang code na nakalimbag sa papel mula sa opisyal.',
            'pass_invalid' => 'Hindi wasto ang pass na ito. Lumapit sa opisyal.',
            'need_help' => 'Kailangan ng tulong?',
            'help_called' => 'Tinawag na ang opisyal at lalapit siya sa iyo.',
            'still_there' => 'Nandiyan ka pa ba?',
            'still_there_text' => 'Matatapos ang session sa loob ng {s} segundo. Hindi pa naipapasa ang iyong boto.',
            'keep_voting' => 'Ituloy ang pagboto',
            'session_ended' => 'Natapos ang session nang walang naipasang boto. Lumapit sa opisyal.',
            'reconnecting' => 'Sandali lang, kumokonekta muli',
            'text_size' => 'Laki ng letra',
            'read_aloud' => 'Basahin nang malakas',
            'position' => 'Posisyon',
            'member_no' => 'Numero ng miyembro',
            'sign_in' => 'Mag-sign in',
            'sign_in_title' => 'Mag-sign in para bumoto',
            'pin' => 'Voting PIN',
            'send_code' => 'Padalhan ako ng one-time code',
            'use_pin' => 'Gamitin ang aking voting PIN',
            'otp_title' => 'Ilagay ang one-time code',
            'otp_sent_to' => 'Nagpadala kami ng 6-digit na code sa {to}. Valid ito sa loob ng {m} minuto.',
            'otp' => 'One-time code',
            'verify' => 'Beripikahin',
            'resend' => 'Magpadala ng bagong code',
            'already_voted' => 'Bumoto ka noong {date} sa pamamagitan ng {channel}.',
            'not_eligible' => 'Wala ka sa listahan ng mga botanteng kwalipikado sa halalang ito.',
            'voting_closed' => 'Hindi bukas ang botohan sa ngayon.',
            'locked_out' => 'Napakaraming maling subok. Subukan muli pagkatapos ng {t}.',
            'wrong_login' => 'Mali ang numero ng miyembro o ang code.',
            'privacy_title' => 'Abiso sa privacy',
            'election_notice' => 'Abiso ng halalan',
            'how_to_vote' => 'Paano bumoto',
            'voting_period' => 'Panahon ng botohan',
            'online' => 'online',
            'kiosk' => 'kiosk',
            'contact' => 'Mga problema o tanong',
            'sign_out' => 'Mag-sign out',
            'candidates' => 'Mga kandidato',
            'results' => 'Resulta',
            'track' => 'Suriin ang aking balota',
            'track_title' => 'Suriin kung nabilang ang iyong balota',
            'track_found' => 'Nasa ballot box ang balotang ito.',
            'track_counted' => 'Kasama ito sa opisyal na bilang.',
            'track_not_found' => 'Walang balota na may ganitong tracking code. Suriin ang code at subukan muli.',
            'qualifications' => 'Mga kwalipikasyon',
            'trainings' => 'Mga pagsasanay at seminar',
            'positions_held' => 'Mga posisyong hinawakan sa kooperatiba',
            'other_quals' => 'Iba pang kwalipikasyon',
            'statement' => 'Pahayag',
            'years_member' => 'Taon bilang miyembro',
            'years_as_member' => '{n} taon bilang miyembro',
            'education' => 'Edukasyon',
            'occupation' => 'Trabaho',
            'area' => 'Lugar',
            'winners' => 'Mga nanalo',
            'votes' => 'Boto',
            'term' => 'Termino',
            'years' => 'taon',
        ],
    ];
}

function i18n_languages(): array
{
    $names = [];
    foreach (explode(',', setting('language_names')) as $pair) {
        $kv = explode('=', $pair, 2);
        if (count($kv) === 2) {
            $names[trim($kv[0])] = trim($kv[1]);
        }
    }
    $out = [];
    foreach (explode(',', setting('languages', 'en,fil')) as $code) {
        $code = trim($code);
        if ($code !== '') {
            $out[$code] = $names[$code] ?? strtoupper($code);
        }
    }
    return $out ?: ['en' => 'English'];
}

function lang_current(): string
{
    $req = get('lang');
    if ($req !== '' && preg_match('/^[a-z]{2,5}$/', $req)) {
        $_SESSION['lang'] = $req;
    }
    return $_SESSION['lang'] ?? 'en';
}

function i18n_table(string $lang): array
{
    static $cache = [];
    $key = (db_current()['code'] ?? '') . '|' . $lang;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $defaults = i18n_defaults();
    $table = $defaults['en'];
    if (isset($defaults[$lang])) {
        $table = array_merge($table, $defaults[$lang]);
    }
    if (db_current()) {
        try {
            foreach (rows('SELECT tkey, ttext FROM translations WHERE coop_id = ? AND lang = ?', [coop_id(), $lang]) as $r) {
                $table[$r['tkey']] = $r['ttext'];
            }
        } catch (Throwable $e) {
            error_log('[CES] translations: ' . $e->getMessage());
        }
    }
    return $cache[$key] = $table;
}

function t(string $key, array $vars = []): string
{
    $text = i18n_table(lang_current())[$key] ?? $key;
    foreach ($vars as $k => $v) {
        $text = str_replace('{' . $k . '}', (string) $v, $text);
    }
    return $text;
}
