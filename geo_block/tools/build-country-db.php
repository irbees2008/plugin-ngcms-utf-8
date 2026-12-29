<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
if ($argc !== 4) {
    fwrite(STDERR, "Usage: php build-country-db.php ip2country-v4.tsv.gz ip2country-v6.tsv.gz output.csv\n");
    exit(1);
}
$countryCodes = file(__DIR__ . '/../data/countries.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if ($countryCodes === false) {
    throw new RuntimeException('Cannot read country list');
}
$countryCodes = array_fill_keys($countryCodes, true);
$output = fopen($argv[3], 'xb');
if ($output === false) {
    throw new RuntimeException('Cannot create output; choose a path that does not exist');
}
try {
    foreach (['4' => $argv[1], '6' => $argv[2]] as $family => $path) {
        $input = gzopen($path, 'rb');
        if ($input === false) {
            throw new RuntimeException('Cannot open input: ' . $path);
        }
        try {
            $previous = null;
            $count = 0;
            while (($line = gzgets($input)) !== false) {
                $parts = explode("\t", trim($line));
                if (count($parts) !== 3) {
                    throw new RuntimeException('Invalid input row');
                }
                if (in_array($parts[2], ['None', 'Unknown'], true)) {
                    continue;
                }
                $first = inet_pton($parts[0]);
                $last = inet_pton($parts[1]);
                if ($first === false || $last === false || strlen($first) !== ($family === 4 ? 4 : 16)
                    || strlen($first) !== strlen($last) || !preg_match('/^[A-Z]{2}$/D', $parts[2])) {
                    throw new RuntimeException('Invalid input range or country code');
                }
                if (!isset($countryCodes[$parts[2]])) {
                    throw new RuntimeException('Country code missing from selection list: ' . $parts[2]);
                }
                $first = str_pad(bin2hex($first), 32, '0', STR_PAD_LEFT);
                $last = str_pad(bin2hex($last), 32, '0', STR_PAD_LEFT);
                if (strcmp($first, $last) > 0 || ($previous !== null && strcmp($previous, $first) >= 0)) {
                    throw new RuntimeException('Input ranges are not sorted or overlap');
                }
                $previous = $last;
                $record = $family . ',' . $first . ',' . $last . ',' . $parts[2] . "\n";
                if (strlen($record) !== 71 || fwrite($output, $record) !== 71) {
                    throw new RuntimeException('Cannot write database');
                }
                $count++;
            }
            if ($count === 0) {
                throw new RuntimeException('Input contains no known country ranges: ' . $path);
            }
        } finally {
            gzclose($input);
        }
    }
    if (!fflush($output)) {
        throw new RuntimeException('Cannot flush database');
    }
} catch (Throwable $exception) {
    fclose($output);
    if (!unlink($argv[3])) {
        fwrite(STDERR, "Cannot remove incomplete output: " . $argv[3] . "\n");
    }
    throw $exception;
}
fclose($output);
echo "Database created: " . $argv[3] . PHP_EOL;
