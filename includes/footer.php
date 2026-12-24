<?php
/*
 * Page footers.
 */

function staff_footer(): void
{
    echo '</main><footer class="foot"><div class="foot-in"><span>Cooperative Election System ' . e(CES_VERSION) . '</span>';
    if (db_current()) {
        echo '<span>' . e(db_current()['label']) . '</span>';
    }
    echo '</div></footer></body></html>';
}

function public_footer(): void
{
    $contact = '';
    if (db_current()) {
        try {
            $c = coop();
            $contact = trim($c['contact_phone'] . '  ' . $c['contact_email']);
            $name = $c['name'];
        } catch (Throwable $e) {
            $name = '';
        }
    }
    echo '</main><footer class="foot"><div class="foot-in"><span>' . e($name ?? '') . '</span>';
    if ($contact !== '') {
        echo '<span>' . e(t('contact')) . ': ' . e($contact) . '</span>';
    }
    echo '</div></footer></body></html>';
}
