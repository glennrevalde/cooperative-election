<?php
/*
 * Staff roles. Roles are granted per election database by the Super Admin.
 */

const ROLE_SYSADMIN = 'sysadmin';
const ROLE_CHAIR = 'elecom_chair';
const ROLE_ELECOM = 'elecom_member';
const ROLE_OFFICER = 'kiosk_officer';
const ROLE_AUDITOR = 'auditor';

const ROLES_ALL = [ROLE_SYSADMIN, ROLE_CHAIR, ROLE_ELECOM, ROLE_OFFICER, ROLE_AUDITOR];
const ROLES_ELECOM = [ROLE_CHAIR, ROLE_ELECOM];
const ROLES_READ = [ROLE_CHAIR, ROLE_ELECOM, ROLE_AUDITOR];
const ROLES_OFFICER = [ROLE_OFFICER];
const ROLES_ADMIN = [ROLE_SYSADMIN];

function role_labels(): array
{
    return [
        ROLE_SYSADMIN => 'System Administrator',
        ROLE_CHAIR => 'ElecCom Chair',
        ROLE_ELECOM => 'ElecCom Member',
        ROLE_OFFICER => 'Kiosk Officer',
        ROLE_AUDITOR => 'Watcher or Auditor',
    ];
}

function role_label(string $code): string
{
    return role_labels()[$code] ?? $code;
}

/** True when any of the user's roles is in the allowed list. An empty list allows any staff role. */
function roles_allow(array $userRoles, array $allowed): bool
{
    if (!$allowed) {
        return (bool) $userRoles;
    }
    return (bool) array_intersect($userRoles, $allowed);
}
