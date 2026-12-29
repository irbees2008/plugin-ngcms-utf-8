<?php
if (!defined('NGCMS')) {
    die('HAL');
}

final class SourceServerQueries extends ServerQueries
{
    private $variant = null;
    private const MAX_RESPONSE = 1048576;

    private function packet($deadline)
    {
        $remaining = $deadline - microtime(true);
        if ($remaining <= 0) {
            throw new RuntimeException('Истекло время ожидания ответа.');
        }
        $seconds = (int)$remaining;
        stream_set_timeout($this->resource, $seconds, (int)(($remaining - $seconds) * 1000000));
        $packet = fread($this->resource, 65535);
        if ($packet === false || $packet === '') {
            throw new RuntimeException('Игровой сервер не ответил.');
        }
        return $packet;
    }

    private function response()
    {
        $deadline = microtime(true) + 1.5;
        $first = $this->packet($deadline);
        if (substr($first, 0, 4) === "\xff\xff\xff\xff") {
            return substr($first, 4);
        }
        if (substr($first, 0, 4) !== "\xfe\xff\xff\xff" || strlen($first) < 10) {
            throw new RuntimeException('Неизвестный формат ответа сервера.');
        }
        $id = substr($first, 4, 4);
        $source = $this->variant === 'source'
            || ($this->variant === null && ord($first[8]) >= 1 && ord($first[8]) <= 32 && ord($first[9]) < ord($first[8]));
        $parts = [];
        $total = null;
        $size = 0;
        $uncompressedSize = null;
        $crc = null;
        $compressed = $source && ((ord($id[3]) & 0x80) !== 0);
        $packet = $first;
        do {
            if (substr($packet, 0, 4) !== "\xfe\xff\xff\xff" || substr($packet, 4, 4) !== $id) {
                throw new RuntimeException('Несогласованные части ответа сервера.');
            }
            if ($source) {
                if (strlen($packet) < 12) {
                    throw new RuntimeException('Неполная часть ответа сервера.');
                }
                $count = ord($packet[8]);
                $number = ord($packet[9]);
                $offset = 12;
                if ($compressed && $number === 0) {
                    if (strlen($packet) < 20) {
                        throw new RuntimeException('Неполный заголовок сжатого ответа.');
                    }
                    $uncompressedSize = unpack('Vvalue', substr($packet, 12, 4))['value'];
                    $crc = unpack('Vvalue', substr($packet, 16, 4))['value'];
                    $offset = 20;
                }
            } else {
                $count = ord($packet[8]) & 15;
                $number = ord($packet[8]) >> 4;
                $offset = 9;
            }
            if ($count < 1 || $count > 32 || $number >= $count || ($total !== null && $count !== $total) || isset($parts[$number])) {
                throw new RuntimeException('Некорректная последовательность частей ответа.');
            }
            $total = $count;
            $parts[$number] = substr($packet, $offset);
            $size += strlen($parts[$number]);
            if ($size > self::MAX_RESPONSE) {
                throw new RuntimeException('Ответ игрового сервера слишком велик.');
            }
            if (count($parts) < $total) {
                $packet = $this->packet($deadline);
            }
        } while (count($parts) < $total);
        ksort($parts);
        $body = implode('', $parts);
        if ($compressed) {
            $body = $this->decompress($body, $uncompressedSize, $crc);
        }
        return substr($body, 0, 4) === "\xff\xff\xff\xff" ? substr($body, 4) : $body;
    }

    private function decompress($data, $expected, $crc)
    {
        if (!function_exists('bzopen')) {
            throw new RuntimeException('Для сжатого ответа требуется расширение PHP bz2.');
        }
        if ($expected === null || $expected > self::MAX_RESPONSE) {
            throw new RuntimeException('Некорректный размер сжатого ответа.');
        }
        $temp = tempnam(sys_get_temp_dir(), 'csmonitor_');
        if ($temp === false) {
            throw new RuntimeException('Не удалось создать временный файл.');
        }
        $stream = false;
        try {
            if (file_put_contents($temp, $data, LOCK_EX) !== strlen($data)) {
                throw new RuntimeException('Не удалось записать сжатый ответ.');
            }
            $stream = bzopen($temp, 'r');
            if ($stream === false) {
                throw new RuntimeException('Не удалось открыть сжатый ответ.');
            }
            $output = '';
            while (($chunk = bzread($stream, 8192)) !== '' && $chunk !== false) {
                $output .= $chunk;
                if (strlen($output) > self::MAX_RESPONSE) {
                    throw new RuntimeException('Распакованный ответ слишком велик.');
                }
            }
            if ($chunk === false || strlen($output) !== $expected || (int)sprintf('%u', crc32($output)) !== $crc) {
                throw new RuntimeException('Сжатый ответ повреждён.');
            }
        } finally {
            if ($stream !== false) {
                bzclose($stream);
            }
            if (!unlink($temp)) {
                error_log('CS monitor: unable to remove temporary compressed response.');
            }
        }
        return $output;
    }

    private function exchange($request, $challengeRequest = null)
    {
        $this->send("\xff\xff\xff\xff" . $request);
        $response = $this->response();
        if (isset($response[0]) && ord($response[0]) === 0x41) {
            if (strlen($response) !== 5) {
                throw new RuntimeException('Некорректный challenge игрового сервера.');
            }
            $this->send("\xff\xff\xff\xff" . ($challengeRequest ?? $request) . substr($response, 1, 4));
            $response = $this->response();
        }
        if ($response === '') {
            throw new RuntimeException('Пустой ответ игрового сервера.');
        }
        $this->raw = substr($response, 1);
        return ord($response[0]);
    }

    public function getInfo()
    {
        $type = $this->exchange("TSource Engine Query\0");
        if ($type === 0x49) {
            $this->variant = 'source';
            $this->getByte();
        } elseif ($type === 0x6d) {
            $this->variant = 'goldsource';
            $this->getString();
        } else {
            throw new RuntimeException('Неизвестный ответ A2S_INFO.');
        }
        $result = [
            'serverName' => $this->getString(),
            'mapName' => $this->getString(),
        ];
        $this->getString();
        $this->getString();
        if ($type === 0x49) {
            $this->getShort();
        }
        $result['playerNumber'] = $this->getByte();
        $result['maxPlayers'] = $this->getByte();
        return $result;
    }

    public function getPlayers()
    {
        $type = $this->exchange("\x55\xff\xff\xff\xff", "\x55");
        if ($type !== 0x44) {
            throw new RuntimeException('Неизвестный ответ A2S_PLAYER.');
        }
        $players = [];
        $count = $this->getByte();
        for ($i = 0; $i < $count; $i++) {
            $this->getByte();
            $name = $this->getString();
            $score = $this->getLong();
            $seconds = $this->getFloat();
            if (!is_finite($seconds) || $seconds < 0 || $seconds > 2147483647) {
                throw new RuntimeException('Некорректное время игрока.');
            }
            $seconds = (int)$seconds;
            $players[] = [
                'name' => $name, 'score' => $score,
                'time' => sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60),
            ];
        }
        return $players;
    }
}
