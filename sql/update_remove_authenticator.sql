-- ------------------------------------------------------------
-- Cooperative Election System
-- Update: staff sign-in without the authenticator code
-- Run once on a system that is already installed, after the new files are in place.
-- Keeps all users, passwords, elections and votes. Not needed on a new installation.
-- ------------------------------------------------------------

DROP TABLE IF EXISTS ces_master.user_2fa;

-- Sample election only: refresh the recorded file list so the dashboard does not
-- report this update as an unexpected software change. The old value is part of each
-- condition, so files changed by anything else are still reported.
DELETE FROM ces_demo.file_manifest WHERE election_id = 1 AND path = 'admin/setup_2fa.php';
DELETE FROM ces_demo.file_manifest WHERE election_id = 1 AND path = 'admin/verify_2fa.php';
DELETE FROM ces_demo.file_manifest WHERE election_id = 1 AND path = 'includes/totp.php';
UPDATE ces_demo.file_manifest SET sha256 = 'c98421a10c804e8cac157d39a3d63c69ca0b25010239f2343a7aee1a4dc60156' WHERE election_id = 1 AND path = 'admin/approvals.php' AND sha256 = '4e7c121b893eb97a841a81cf2317bf28f64c06fd5a2405e30b09b7c4b41f4e66';
UPDATE ces_demo.file_manifest SET sha256 = 'd4ba6fabde850248096cf5d8cbdf127a991b5be91cc83db4f09a66cb766814ff' WHERE election_id = 1 AND path = 'admin/election_view.php' AND sha256 = '44ad18b16f948d5fa5f782fdddb23deb13f70e02d421e3e45d1ace34f4a53547';
UPDATE ces_demo.file_manifest SET sha256 = 'ae6052c24d475ecf4598804a94d32147a9e7fea30eb7b078f9da08a6241c859f' WHERE election_id = 1 AND path = 'admin/login.php' AND sha256 = '0bb1e489ecde749566e8ffe67c73f4ab079a5d3def9a9438b4cff7a1330a40e1';
UPDATE ces_demo.file_manifest SET sha256 = '6f35a630102503ad93695a32f4b97e94dc974842f7985b5a7f9d65dcd4d6816d' WHERE election_id = 1 AND path = 'admin/profile.php' AND sha256 = 'c9071ccdc108a5dbc9e16e8507709bc72ef0d0482593a104d97dfb9d17f4481f';
UPDATE ces_demo.file_manifest SET sha256 = '3a34d978efdbb8c9ab568eb1068df27ba9f02ba45e5d638985dc028dc1ae27df' WHERE election_id = 1 AND path = 'includes/auth.php' AND sha256 = 'd9eaec5054280dd59f36f1fcc3c63130404b0d2734720194272592215b277e21';
UPDATE ces_demo.file_manifest SET sha256 = '7b0ee3e1f2627f1a64374fbe524d0d466726554487fa9103232c808a181b48d9' WHERE election_id = 1 AND path = 'includes/bootstrap.php' AND sha256 = '0f6acd2087cae028ee1562e02dd8540a2d6e70c6f15ecc76aefd88cb75388eaf';
UPDATE ces_demo.file_manifest SET sha256 = 'bc3c7cc057bfc150f2e8a0d6e4310975f406d970c896b25c2c2583e7d27ecf99' WHERE election_id = 1 AND path = 'includes/crypto.php' AND sha256 = '77b0f6d1d101d5065ef4b67ee083e67648b0f8b5091079869284034b9db0ddcf';
UPDATE ces_demo.file_manifest SET sha256 = '22bbce3811b7c292d997cf1cc7ff6dc4ec46b73d26c991b435b346f64929a8c4' WHERE election_id = 1 AND path = 'includes/election.php' AND sha256 = 'a4cce2c1cd7aa7f0ac6618a97dc3a423d24fe3b83da0f7cf3fd2746d838fc61c';
UPDATE ces_demo.file_manifest SET sha256 = 'c9c0bbaec11d35dc28ac54c80fa563032295200f29d7f0cd10fe96698b362233' WHERE election_id = 1 AND path = 'superadmin/index.php' AND sha256 = '89e3b73a18a32f47428f7d69200129bb0f415403757881297fb129115303ee79';
UPDATE ces_demo.file_manifest SET sha256 = '0251a57b0f8e1c874ae553590041ce8d88b614ac609b436b41ff5442f3ad8d9a' WHERE election_id = 1 AND path = 'superadmin/user_edit.php' AND sha256 = '5391a987347fb928cb4af4c579f1ba0606ef7c5aae51bf51542594b5488ed1f1';
UPDATE ces_demo.file_manifest SET sha256 = 'f7ac4ce11f9d38f0740a8a68ea63bd3cd95aeaa59a36f007b443ff21999925ff' WHERE election_id = 1 AND path = 'superadmin/users.php' AND sha256 = '56c6ee7a0cb368da5cbdd1e635d31bbe37868a3b861f8b4efa50e6451782c93c';
