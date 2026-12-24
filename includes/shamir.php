<?php
/*
 * Shamir's Secret Sharing over GF(256), byte by byte.
 * Splits the election private key so that any k of n Election Committee
 * members can rebuild it, and fewer than k learn nothing.
 */

function gf256_mul_slow(int $a, int $b): int
{
    $p = 0;
    while ($b) {
        if ($b & 1) {
            $p ^= $a;
        }
        $a <<= 1;
        if ($a & 0x100) {
            $a ^= 0x11b;
        }
        $b >>= 1;
    }
    return $p;
}

function gf256_tables(): array
{
    static $t = null;
    if ($t !== null) {
        return $t;
    }
    $exp = array_fill(0, 512, 0);
    $log = array_fill(0, 256, 0);
    $x = 1;
    for ($i = 0; $i < 255; $i++) {
        $exp[$i] = $x;
        $log[$x] = $i;
        $x = gf256_mul_slow($x, 3);
    }
    for ($i = 255; $i < 512; $i++) {
        $exp[$i] = $exp[$i - 255];
    }
    return $t = [$exp, $log];
}

function gf256_mul(int $a, int $b): int
{
    if ($a === 0 || $b === 0) {
        return 0;
    }
    [$exp, $log] = gf256_tables();
    return $exp[$log[$a] + $log[$b]];
}

function gf256_div(int $a, int $b): int
{
    if ($b === 0) {
        throw new InvalidArgumentException('Division by zero in GF(256)');
    }
    if ($a === 0) {
        return 0;
    }
    [$exp, $log] = gf256_tables();
    return $exp[($log[$a] - $log[$b] + 255) % 255];
}

/** @return array<int,string> share x => share bytes */
function shamir_split(string $secret, int $n, int $k): array
{
    if ($k < 2 || $n < $k || $n > 255) {
        throw new InvalidArgumentException('Invalid share settings');
    }
    $shares = [];
    for ($x = 1; $x <= $n; $x++) {
        $shares[$x] = '';
    }
    $len = strlen($secret);
    for ($i = 0; $i < $len; $i++) {
        $coeffs = [ord($secret[$i])];
        for ($c = 1; $c < $k; $c++) {
            $coeffs[] = random_int(0, 255);
        }
        for ($x = 1; $x <= $n; $x++) {
            $y = 0;
            for ($c = $k - 1; $c >= 0; $c--) {
                $y = gf256_mul($y, $x) ^ $coeffs[$c];
            }
            $shares[$x] .= chr($y);
        }
    }
    return $shares;
}

/** @param array<int,string> $shares share x => share bytes */
function shamir_combine(array $shares): string
{
    $xs = array_keys($shares);
    $len = strlen((string) reset($shares));
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $acc = 0;
        foreach ($xs as $xi) {
            $num = 1;
            $den = 1;
            foreach ($xs as $xj) {
                if ($xj === $xi) {
                    continue;
                }
                $num = gf256_mul($num, $xj);
                $den = gf256_mul($den, $xj ^ $xi);
            }
            $acc ^= gf256_mul(ord($shares[$xi][$i]), gf256_div($num, $den));
        }
        $out .= chr($acc);
    }
    return $out;
}
