<?php
if (!defined('NGCMS')) {
    die('HAL');
}

abstract class ServerQueries
{
    protected $resource = null;
    protected $raw = '';
    protected $connected = false;

    public function __destruct()
    {
        $this->disconnect();
    }

    public function connect($address, $port)
    {
        $this->disconnect();
        $host = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '[' . $address . ']' : $address;
        $errno = 0;
        $error = '';
        $this->resource = @stream_socket_client('udp://' . $host . ':' . (int)$port, $errno, $error, 1, STREAM_CLIENT_CONNECT);
        $this->connected = is_resource($this->resource);
        return $this->connected;
    }

    public function disconnect()
    {
        if (is_resource($this->resource)) {
            fclose($this->resource);
        }
        $this->resource = null;
        $this->connected = false;
    }

    protected function send($data)
    {
        if (!$this->connected || fwrite($this->resource, $data) !== strlen($data)) {
            throw new RuntimeException('Не удалось отправить UDP-запрос.');
        }
    }

    protected function take($length)
    {
        if ($length < 0 || strlen($this->raw) < $length) {
            throw new RuntimeException('Неполный ответ игрового сервера.');
        }
        $part = substr($this->raw, 0, $length);
        $this->raw = substr($this->raw, $length);
        return $part;
    }

    protected function getByte()
    {
        return ord($this->take(1));
    }

    protected function getShort()
    {
        return unpack('vvalue', $this->take(2))['value'];
    }

    protected function getLong()
    {
        $value = unpack('Vvalue', $this->take(4))['value'];
        return $value >= 2147483648 ? $value - 4294967296 : $value;
    }

    protected function getFloat()
    {
        return unpack('gvalue', $this->take(4))['value'];
    }

    protected function getString()
    {
        $end = strpos($this->raw, "\0");
        if ($end === false) {
            throw new RuntimeException('Некорректная строка в ответе сервера.');
        }
        $value = $this->take($end);
        $this->take(1);
        return $value;
    }
}
