<?php
/*
 * Reads CSV and XLSX files without external libraries.
 * XLSX is a zip of XML files: the first worksheet and the shared strings are read.
 */

function spreadsheet_read(string $path, string $originalName): array
{
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext === 'csv' || $ext === 'txt') {
        return csv_read($path);
    }
    if ($ext === 'xlsx') {
        return xlsx_read($path);
    }
    throw new RuntimeException('Use a .csv or .xlsx file.');
}

function csv_read(string $path): array
{
    $rows = [];
    $fh = fopen($path, 'r');
    $first = fgets($fh);
    $delim = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ',';
    rewind($fh);
    while (($r = fgetcsv($fh, 0, $delim)) !== false) {
        if ($rows === [] && isset($r[0])) {
            $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $r[0]);
        }
        $rows[] = array_map(fn($v) => trim((string) $v), $r);
    }
    fclose($fh);
    return $rows;
}

function xlsx_col_index(string $ref): int
{
    $letters = preg_replace('/\d/', '', $ref);
    $n = 0;
    foreach (str_split($letters) as $ch) {
        $n = $n * 26 + (ord($ch) - 64);
    }
    return $n - 1;
}

function xlsx_read(string $path): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('The XLSX file could not be opened.');
    }
    $shared = [];
    $ss = $zip->getFromName('xl/sharedStrings.xml');
    if ($ss !== false) {
        $x = simplexml_load_string($ss, 'SimpleXMLElement', LIBXML_NONET);
        foreach ($x->si as $si) {
            if (isset($si->t)) {
                $shared[] = (string) $si->t;
            } else {
                $txt = '';
                foreach ($si->r as $run) {
                    $txt .= (string) $run->t;
                }
                $shared[] = $txt;
            }
        }
    }
    $sheetPath = 'xl/worksheets/sheet1.xml';
    $wb = $zip->getFromName('xl/workbook.xml');
    $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($wb !== false && $rels !== false) {
        $wbx = simplexml_load_string($wb, 'SimpleXMLElement', LIBXML_NONET);
        $relx = simplexml_load_string($rels, 'SimpleXMLElement', LIBXML_NONET);
        $first = $wbx->sheets->sheet[0] ?? null;
        if ($first) {
            $rid = (string) $first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            foreach ($relx->Relationship as $rel) {
                if ((string) $rel['Id'] === $rid) {
                    $target = ltrim((string) $rel['Target'], '/');
                    $sheetPath = strpos($target, 'xl/') === 0 ? $target : 'xl/' . $target;
                }
            }
        }
    }
    $sheet = $zip->getFromName($sheetPath);
    $zip->close();
    if ($sheet === false) {
        throw new RuntimeException('The first worksheet could not be found.');
    }
    $sx = simplexml_load_string($sheet, 'SimpleXMLElement', LIBXML_NONET);
    $rows = [];
    foreach ($sx->sheetData->row as $r) {
        $line = [];
        foreach ($r->c as $c) {
            $idx = xlsx_col_index((string) $c['r']);
            $t = (string) $c['t'];
            if ($t === 's') {
                $v = $shared[(int) $c->v] ?? '';
            } elseif ($t === 'inlineStr') {
                $v = (string) $c->is->t;
            } else {
                $v = (string) $c->v;
            }
            $line[$idx] = trim($v);
        }
        if ($line) {
            $max = max(array_keys($line));
            $full = [];
            for ($i = 0; $i <= $max; $i++) {
                $full[] = $line[$i] ?? '';
            }
            $rows[] = $full;
        }
    }
    return $rows;
}
