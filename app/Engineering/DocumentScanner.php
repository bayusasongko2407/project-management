<?php

namespace App\Engineering;

use Illuminate\Http\UploadedFile;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\RuntimeException;

final class DocumentScanner
{
    private const EXTENSIONS = [
        'application/pdf' => ['pdf'],
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg'],
    ];

    public function inspect(UploadedFile $file): string
    {
        $mime = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::EXTENSIONS[$mime] ?? [], true)) {
            throw ValidationException::withMessages(['file' => 'Pilih berkas PDF, PNG, atau JPEG dengan ekstensi yang sesuai.']);
        }

        $socket = config('engineering.clamd_socket');
        $code = is_string($socket) && $socket !== ''
            ? (new ClamdStream)->scan($socket, $file->getPathname())
            : $this->scanLocally($file->getPathname());

        if ($code === 1) {
            throw ValidationException::withMessages(['file' => 'Berkas ditolak oleh pemeriksaan keamanan.']);
        }
        abort_unless($code === 0, 503, 'Pemindai dokumen belum tersedia. Coba lagi nanti.');

        return $mime;
    }

    private function scanLocally(string $path): ?int
    {
        if (! function_exists('proc_open')) {
            return null;
        }

        try {
            $scan = Cache::store('file')->lock('engineering-document-scan', 40)->get(
                fn () => Process::timeout(30)->run([
                    config('engineering.clamscan_binary'),
                    '--no-summary', '--alert-encrypted=yes', '--alert-exceeds-max=yes',
                    '--max-filesize='.max(1, (int) ceil(filesize($path) / 1048576)).'M', '--', $path,
                ]),
            );

            return $scan === false ? null : $scan->exitCode();
        } catch (ProcessTimedOutException|RuntimeException) {
            return null;
        }
    }
}
