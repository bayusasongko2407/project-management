<?php

namespace App\Engineering;

final class ClamdStream
{
    public function scan(string $socketPath, string $filePath): ?int
    {
        if (! str_starts_with($socketPath, '/')) {
            return null;
        }

        $socket = @stream_socket_client('unix://'.$socketPath, $error, $message, 3);
        if ($socket === false) {
            return null;
        }

        try {
            stream_set_timeout($socket, 5);
            if (! $this->sendFile($socket, $filePath)) {
                return null;
            }
            stream_set_timeout($socket, 25);

            return $this->readVerdict($socket);
        } finally {
            fclose($socket);
        }
    }

    private function sendFile($socket, string $filePath): bool
    {
        $file = @fopen($filePath, 'rb');
        if ($file === false) {
            return false;
        }

        try {
            if (! $this->write($socket, "zINSTREAM\0")) {
                return false;
            }
            while (! feof($file)) {
                $chunk = fread($file, 65536);
                if ($chunk === false || ($chunk !== '' && ! $this->write($socket, pack('N', strlen($chunk)).$chunk))) {
                    return false;
                }
            }

            return $this->write($socket, pack('N', 0));
        } finally {
            fclose($file);
        }
    }

    private function readVerdict($socket): ?int
    {
        $reply = '';
        while (strlen($reply) < 4096) {
            $chunk = @fread($socket, 4096 - strlen($reply));
            if ($chunk === false || $chunk === '') {
                return null;
            }
            $reply .= $chunk;
            if (str_contains($reply, "\0")) {
                return match (true) {
                    $reply === "stream: OK\0" => 0,
                    str_starts_with($reply, 'stream: ') && str_ends_with($reply, " FOUND\0") => 1,
                    default => null,
                };
            }
        }

        return null;
    }

    private function write($socket, string $data): bool
    {
        while ($data !== '') {
            $written = @fwrite($socket, $data);
            if (! $written) {
                return false;
            }
            $data = substr($data, $written);
        }

        return true;
    }
}
