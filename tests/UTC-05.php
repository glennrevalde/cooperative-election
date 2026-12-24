<?php
/**
 * Test Case ID: UTC-05
 * Module: Candidates
 * Unit: photo_store_path(), image_real_type()
 * Role: ElecCom Member
 * Description: Candidate photo upload rejects a PHP file renamed to .jpg.
 * Expected: The fake image is refused; a real JPEG is accepted, re-encoded and saved as a 600 x 750 portrait and a 240 x 300 thumbnail.
 *
 * Complete test steps, assertions, fixtures and doubles are contained in this file.
 * @standalone-utc v1
 */

define('CES_TEST', true);
require __DIR__ . '/../includes/bootstrap.php';
$GLOBALS['CES_CONFIG']['master_db']['name'] = cfg('test_db.master', 'ces_test_master');
$reg = registry_by_code('utc');
if (!$reg) {
    fwrite(STDERR, "Test databases are missing. Run: php tests/run_all.php\n");
    exit(2);
}
db_use($reg);
$_SESSION = [];
$GLOBALS['utc_fail'] = 0;

function check(bool $ok, string $what): void
{
    echo ($ok ? '  ok    ' : '  FAIL  ') . $what . "\n";
    if (!$ok) {
        $GLOBALS['utc_fail']++;
    }
}

function finish(string $id): void
{
    echo $GLOBALS['utc_fail'] ? "$id FAILED\n" : "$id PASSED\n";
    exit($GLOBALS['utc_fail'] ? 1 : 0);
}

// ---------- steps ----------
$fake = tempnam(sys_get_temp_dir(), 'utc05') . '.jpg';
file_put_contents($fake, "<?php system(\$_GET['c']); ?>");
$res = photo_store_path($fake);
check(!$res['ok'], 'PHP file named .jpg is refused');
check(strpos($res['error'] ?? '', 'JPG or PNG') !== false, 'clear error message');
$real = tempnam(sys_get_temp_dir(), 'utc05r') . '.jpg';
$im = imagecreatetruecolor(900, 900);
imagejpeg($im, $real, 90);
$ok = photo_store_path($real);
check($ok['ok'], 'real JPEG accepted');
$size = getimagesize(storage_path('uploads/photos/' . $ok['photo']));
check($size[0] === 600 && $size[1] === 750, 'portrait is 600 x 750');
$thumb = getimagesize(storage_path('uploads/photos/' . $ok['thumb']));
check($thumb[0] === 240 && $thumb[1] === 300, 'thumbnail is 240 x 300');
check((bool) preg_match('/^[0-9a-f]{24}\.jpg$/', $ok['photo']), 'saved under a random name');
@unlink(storage_path('uploads/photos/' . $ok['photo']));
@unlink(storage_path('uploads/photos/' . $ok['thumb']));
@unlink($fake);
@unlink($real);

finish('UTC-05');
