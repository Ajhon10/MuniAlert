<?php

namespace App\Services;

class UploadScanner
{
    public function scan(string $bytes): string
    {
        if (strlen($bytes) > 1024 * 1024) {
            return 'unavailable';
        }
        try {
            $reply = trim($this->exchange($bytes), "\0\r\n");
        } catch (\Throwable) {
            return 'unavailable';
        }
        if ($reply === 'stream: OK') {
            return 'clean';
        }

        return preg_match('/^stream: .+ FOUND$/D', $reply) ? 'infected' : 'unavailable';
    }

    public function configured(): bool
    {
        return $this->connection() !== null;
    }

    private function connection(): ?array
    {
        $host = config('security.clamav_host');
        $port = (int) config('security.clamav_port');
        if (! is_string($host) || $port < 1 || $port > 65535) {
            return null;
        }
        $ipv6 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        $address = ($ipv6 ? '['.$host.']' : $host).':'.$port;
        if (! config('security.clamav_tls')) {
            return in_array($host, ['127.0.0.1', '::1'], true) ? ['tcp://'.$address, []] : null;
        }
        if (! $ipv6 && ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return null;
        }
        $ssl = ['cafile' => config('security.clamav_tls_ca'), 'local_cert' => config('security.clamav_tls_cert'), 'local_pk' => config('security.clamav_tls_key')];
        foreach ($ssl as $file) {
            if (! is_string($file) || ! is_file($file) || ! is_readable($file)) {
                return null;
            }
        }

        return ['tls://'.$address, ['ssl' => $ssl + ['peer_name' => $host, 'verify_peer' => true,
            'verify_peer_name' => true, 'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT]]];
    }

    protected function exchange(string $bytes): string
    {
        [$endpoint, $options] = $this->connection() ?? throw new \RuntimeException('Invalid scanner configuration.');
        $timeout = config('security.scanner_timeout');
        $deadline = microtime(true) + $timeout;
        $socket = @stream_socket_client($endpoint, $errno, $error, $timeout, STREAM_CLIENT_CONNECT, stream_context_create($options));
        if (! $socket) {
            throw new \RuntimeException('Scanner unavailable.');
        }
        stream_set_timeout($socket, $timeout);
        try {
            $write = function (string $part) use ($socket, $deadline) {
                while ($part !== '') {
                    if (microtime(true) > $deadline) {
                        throw new \RuntimeException('Scanner timed out.');
                    }
                    $sent = @fwrite($socket, $part);
                    if (! $sent) {
                        throw new \RuntimeException('Scanner write failed.');
                    }
                    $part = substr($part, $sent);
                }
            };
            $write("zINSTREAM\0");
            foreach (str_split($bytes, 16384) as $chunk) {
                $write(pack('N', strlen($chunk)).$chunk);
            }
            $write(pack('N', 0));
            $reply = '';
            while (strlen($reply) < 4096 && ! str_contains($reply, "\0")) {
                if (microtime(true) > $deadline) {
                    throw new \RuntimeException('Scanner timed out.');
                }
                $part = @fread($socket, 512);
                if ($part === false || $part === '') {
                    throw new \RuntimeException('Scanner response incomplete.');
                }
                $reply .= $part;
            }
            if (! str_ends_with($reply, "\0")) {
                throw new \RuntimeException('Scanner response invalid.');
            }

            return $reply;
        } finally {
            fclose($socket);
        }
    }
}
