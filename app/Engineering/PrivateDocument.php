<?php

namespace App\Engineering;

use App\Models\EngineeringDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PrivateDocument
{
    public function __construct(private DocumentScanner $scanner) {}

    public function generated(string $bytes, string $name, string $mime, int $actor, array $parent): EngineeringDocument
    {
        abort_unless(strlen($bytes) > 0 && strlen($bytes) <= 20 * 1024 * 1024, 503, 'Dokumen hasil terlalu besar atau kosong.');
        $document = new EngineeringDocument($parent + ['uploaded_by' => $actor, 'storage_key' => (string) Str::uuid(),
            'original_name' => $name, 'mime' => $mime, 'size_bytes' => strlen($bytes), 'sha256' => hash('sha256', $bytes), 'created_at' => now()]);
        $disk = Storage::disk('local');
        DB::afterRollBack(static fn () => $disk->delete($document->storagePath()));
        abort_unless($disk->put($document->storagePath(), $bytes, 'private'), 503, 'Penyimpanan dokumen belum tersedia.');
        $document->save();

        return $document;
    }

    public function store(UploadedFile $file, int $actorId, string $digest, array $parent = []): EngineeringDocument
    {
        $mime = $this->scanner->inspect($file);
        $name = preg_replace('/[\p{Cc}\p{Cf}]/u', '', $file->getClientOriginalName()) ?? '';
        $stem = trim(str_replace(['/', '\\'], '_', pathinfo($name, PATHINFO_FILENAME)));
        $extension = strtolower($file->getClientOriginalExtension());
        $document = new EngineeringDocument($parent + [
            'uploaded_by' => $actorId,
            'storage_key' => (string) Str::uuid(),
            'original_name' => mb_substr($stem !== '' ? $stem : 'lampiran', 0, 175).'.'.$extension,
            'mime' => $mime,
            'size_bytes' => $file->getSize(),
            'sha256' => $digest,
            'created_at' => now(),
        ]);
        $disk = Storage::disk('local');
        DB::afterRollBack(static fn () => $disk->delete($document->storagePath()));
        abort_unless($disk->putFileAs('engineering-documents', $file, $document->storage_key, 'private'), 503, 'Penyimpanan dokumen belum tersedia.');

        $document->save();

        return $document;
    }
}
