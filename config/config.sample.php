<?php
/*
 * Cooperative Election System - configuration
 *
 * Copy this file to config.php and fill in the values.
 * In production keep the real file OUTSIDE the web root, either:
 *   - one folder above the project as ces-config.php, or
 *   - anywhere, with its full path in the CES_CONFIG environment variable.
 *
 * Generate the two keys with:  php cli/make_keys.php
 */
return [
    // 'development' shows errors and one-time codes on screen for testing.
    // Always use 'production' on the live server.
    'env' => 'development',

    // Full address of the project folder, no trailing slash.
    'base_url' => 'http://localhost/cooperative-election',

    'timezone' => 'Asia/Manila',

    // 64 hex characters each. Never share or commit these.
    'secret_key' => 'CHANGE_ME',
    'backup_key' => 'CHANGE_ME',

    // Master database: staff accounts, database list and access grants.
    'master_db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'ces_master',
        'user' => 'root',
        'pass' => '',
    ],

    // Administrative MySQL account used only by the Super Admin when creating
    // a brand-new election database from the SQL files. Leave user empty to
    // use the master account above.
    'provision_db' => [
        'user' => '',
        'pass' => '',
    ],

    'storage_path' => __DIR__ . '/../storage',

    // Second disk or network folder that also receives every backup. Optional.
    'backup_copy_dir' => '',

    'session_name' => 'CESSID',

    // Used only by tests/run_all.php, which drops and recreates them.
    // Never point these at real databases.
    'test_db' => [
        'master' => 'ces_test_master',
        'election' => 'ces_test_election',
    ],

    // Redirect plain http to https and send HSTS. Turn on in production.
    'force_https' => false,
];
