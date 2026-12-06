<?php

namespace App\Data;

use Illuminate\Http\UploadedFile;

/**
 * Evidencia de un entregable o adjunto de una aprobación: un archivo subido o un enlace (FR-010, FR-011).
 */
final readonly class Evidence
{
    private function __construct(
        public string $type,
        public ?string $url = null,
        public ?UploadedFile $file = null,
    ) {}

    public static function link(string $url): self
    {
        return new self('link', url: $url);
    }

    public static function file(UploadedFile $file): self
    {
        return new self('file', file: $file);
    }

    public function isFile(): bool
    {
        return $this->type === 'file';
    }

    /**
     * Guarda el archivo (si lo hay) en el disco privado y devuelve el subdocumento que se persiste.
     *
     * @return array{type: string, url?: string|null, path?: string, original_name?: string, mime?: string|null, size?: int|false}
     */
    public function persist(string $projectId): array
    {
        if ($this->file === null) {
            return ['type' => 'link', 'url' => $this->url];
        }

        return self::storeFile($this->file, $projectId);
    }

    /**
     * Guarda un archivo de evidencia o adjunto en `storage/app/private/evidence/{proyecto}` (research R6).
     *
     * @return array{type: string, path: string, original_name: string, mime: string|null, size: int|false}
     */
    public static function storeFile(UploadedFile $file, string $projectId): array
    {
        $path = $file->store('evidence/'.$projectId, 'local');

        return [
            'type' => 'file',
            'path' => (string) $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ];
    }
}
