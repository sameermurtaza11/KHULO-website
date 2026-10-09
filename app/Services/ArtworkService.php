<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Strict upload pipeline: extension allow-list → size → MIME sniff (never trust the
 * client) → content checks (PDF script markers, SVG sanitising, image decode) →
 * optional ClamAV → random name on a private disk outside the web root.
 */
class ArtworkService
{
    public const ARTWORK_MAX_KB = 25 * 1024;

    public const PROOF_MAX_KB = 25 * 1024;

    public const RECEIPT_MAX_KB = 8 * 1024;

    /** ext => allowed sniffed MIME types */
    private const ARTWORK_TYPES = [
        'pdf' => ['application/pdf'],
        'ai' => ['application/pdf', 'application/postscript', 'application/illustrator'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'svg' => ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain'],
    ];

    private const RECEIPT_TYPES = [
        'pdf' => ['application/pdf'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
    ];

    public function __construct(private SvgSanitizer $svg)
    {
    }

    /** @return array{path:string, original_name:string, mime:string, size:int} */
    public function storeArtwork(UploadedFile $file, string $dir, string $field = 'artwork'): array
    {
        return $this->store($file, $dir, self::ARTWORK_TYPES, self::ARTWORK_MAX_KB, $field);
    }

    /** @return array{path:string, original_name:string, mime:string, size:int} */
    public function storeReceipt(UploadedFile $file, string $dir, string $field = 'screenshot'): array
    {
        return $this->store($file, $dir, self::RECEIPT_TYPES, self::RECEIPT_MAX_KB, $field);
    }

    private function store(UploadedFile $file, string $dir, array $types, int $maxKb, string $field): array
    {
        if (! $file->isValid()) {
            $this->fail($field, 'The upload failed — please try again.');
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (! isset($types[$ext])) {
            $this->fail($field, 'File type not allowed. Please upload '.strtoupper(implode(', ', array_keys($types))).'.');
        }
        if ($file->getSize() > $maxKb * 1024) {
            $this->fail($field, 'File is too large (max '.($maxKb / 1024).' MB).');
        }
        if ($file->getSize() === 0) {
            $this->fail($field, 'The file is empty.');
        }

        $real = $file->getRealPath();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($real) ?: '';
        if (! in_array($mime, $types[$ext], true)) {
            $this->fail($field, 'The file content does not match its extension.');
        }

        $contents = null;
        if ($ext === 'svg') {
            try {
                $contents = $this->svg->sanitize(file_get_contents($real));
            } catch (\InvalidArgumentException $e) {
                $this->fail($field, $e->getMessage());
            }
            $mime = 'image/svg+xml';
        } elseif (in_array($ext, ['pdf', 'ai'], true) && $mime === 'application/pdf') {
            $head = file_get_contents($real, false, null, 0, 8 * 1024 * 1024);
            if (preg_match('#/(JavaScript|JS|Launch|EmbeddedFile)\b#', $head)) {
                $this->fail($field, 'PDF files with scripts or embedded files are not accepted. Please export a flattened print PDF.');
            }
        } elseif (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            if (@getimagesize($real) === false) {
                $this->fail($field, 'This image could not be read — it may be corrupt.');
            }
        }

        $this->scanForViruses($real, $field);

        $name = Str::random(40).'.'.($ext === 'jpeg' ? 'jpg' : $ext);
        $path = trim($dir, '/').'/'.$name;
        if ($contents !== null) {
            Storage::disk('local')->put($path, $contents);
        } else {
            Storage::disk('local')->putFileAs(trim($dir, '/'), $file, $name);
        }

        return [
            'path' => $path,
            'original_name' => Str::limit(preg_replace('/[^\w\s.\-()]+/u', '_', $file->getClientOriginalName()), 120, ''),
            'mime' => $mime,
            'size' => Storage::disk('local')->size($path),
        ];
    }

    private function scanForViruses(string $path, string $field): void
    {
        if (! config('khulo.clamav.enabled')) {
            return;
        }
        $r = Process::timeout(60)->run([config('khulo.clamav.binary', 'clamdscan'), '--no-summary', '--fdpass', $path]);
        if ($r->exitCode() === 1) {
            $this->fail($field, 'This file was flagged by our virus scanner and was rejected.');
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
