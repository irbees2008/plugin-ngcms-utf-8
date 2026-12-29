<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('NGCMS', true);
require dirname(__DIR__) . '/helpers.php';
$path = geo_block_database_path('');
$file = fopen($path, 'rb');
if ($file === false) throw new RuntimeException('Cannot open bundled database');
$size = fstat($file)['size'];
if ($size === 0 || $size % 71 !== 0) throw new RuntimeException('Invalid database size');
$count = intdiv($size, 71);
$countryCodes = array_fill_keys(geo_block_country_codes(), true);
$previous = '';
$index = 0;
while (($row = fread($file, 71)) !== '') {
    if (!preg_match('/^([46]),([0-9a-f]{32}),([0-9a-f]{32}),([A-Z]{2})\n$/D', $row, $match)) {
        throw new RuntimeException('Invalid row ' . $index);
    }
    $start = $match[1] . ',' . $match[2];
    $end = $match[1] . ',' . $match[3];
    if (($previous !== '' && strcmp($previous, $start) >= 0) || strcmp($start, $end) > 0 || !isset($countryCodes[$match[4]])) {
        throw new RuntimeException('Unsorted, overlapping or unselectable range ' . $index);
    }
    if ($index % 3000 === 0 || $index === $count - 1) {
        foreach ([$match[2], $match[3]] as $hex) {
            $packed = hex2bin($match[1] === '4' ? substr($hex, -8) : $hex);
            $ip = inet_ntop($packed);
            if (geo_block_local_country($ip, '') !== $match[4]) {
                throw new RuntimeException('Incorrect range boundary lookup: ' . $ip);
            }
        }
    }
    $previous = $end;
    $index++;
}
fclose($file);
if ($index !== $count) throw new RuntimeException('Truncated database');
echo "geo_block database: {$count} ranges verified\n";
