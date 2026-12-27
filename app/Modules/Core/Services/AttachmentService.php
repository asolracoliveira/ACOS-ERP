<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AttachmentService
{
    public const MAX_SIZE_BYTES = 10 * 1024 * 1024;

    /**
     * @var list<string>
     */
    public const ALLOWED_EXTENSIONS = [
        'pdf',
        'jpg',
        'jpeg',
        'png',
        'webp',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'xml',
        'txt',
        'csv',
    ];

    /**
     * Store an uploaded file privately and register the attachment.
     *
     * @throws ValidationException
     */
    public function storeUploadedFile(Model $attachable, UploadedFile $file, ?User $user = null): Attachment
    {
        $companyId = $this->companyId($attachable);
        $originalName = $this->sanitizeOriginalName($file->getClientOriginalName());
        $extension = strtolower($file->getClientOriginalExtension() ?: (string) $file->extension());

        $this->assertAllowedExtension($extension);
        $this->assertAllowedSize((int) $file->getSize());

        $directory = sprintf(
            'attachments/%s/%s/%s',
            $companyId,
            $this->folderFor($attachable),
            $attachable->getKey(),
        );

        $storedPath = $file->storeAs($directory, Str::uuid().'.'.$extension, 'local');

        if (! is_string($storedPath) || $storedPath === '') {
            throw ValidationException::withMessages(['path' => 'Não foi possível armazenar o anexo.']);
        }

        $mimeType = $file->getMimeType();

        return $this->createAttachment(
            $attachable,
            $companyId,
            $storedPath,
            $originalName,
            (int) $file->getSize(),
            is_string($mimeType) && $mimeType !== '' ? $mimeType : 'application/octet-stream',
            $user,
        );
    }

    /**
     * Register a file already stored on the private local disk.
     *
     * @throws ValidationException
     */
    public function registerStoredFile(Model $attachable, string $path, string $originalName, ?User $user = null): Attachment
    {
        $companyId = $this->companyId($attachable);
        $path = ltrim($path, '/');

        if (str_contains($path, '..') || ! str_starts_with($path, "attachments/{$companyId}/")) {
            throw ValidationException::withMessages([
                'path' => 'O arquivo precisa estar no diretório privado da empresa.',
            ]);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            throw ValidationException::withMessages(['path' => 'Arquivo não encontrado no armazenamento.']);
        }

        $size = (int) $disk->size($path);
        $this->assertAllowedSize($size);
        $originalName = $this->sanitizeOriginalName($originalName !== '' ? $originalName : basename($path));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION) ?: pathinfo($path, PATHINFO_EXTENSION));
        $this->assertAllowedExtension($extension);

        if (! method_exists($attachable, 'attachments')) {
            throw new RuntimeException('O registro informado não aceita anexos.');
        }

        $mimeType = $disk->mimeType($path);

        return $this->createAttachment(
            $attachable,
            $companyId,
            $path,
            $originalName,
            $size,
            is_string($mimeType) && $mimeType !== '' ? $mimeType : 'application/octet-stream',
            $user,
        );
    }

    protected function createAttachment(
        Model $attachable,
        string $companyId,
        string $path,
        string $originalName,
        int $size,
        string $mimeType,
        ?User $user = null,
    ): Attachment {
        return $attachable->attachments()->create([
            'company_id' => $companyId,
            'original_name' => $originalName,
            'path' => $path,
            'mime_type' => $mimeType,
            'size' => $size,
            'uploaded_by' => $user?->getKey() ?? auth()->id(),
        ]);
    }

    public function delete(Attachment $attachment): void
    {
        $attachment->delete();
    }

    protected function companyId(Model $attachable): string
    {
        $companyId = $attachable->getAttribute('company_id');

        if (! is_string($companyId) || $companyId === '') {
            throw new RuntimeException('O registro informado não pertence a uma empresa.');
        }

        return $companyId;
    }

    protected function folderFor(Model $attachable): string
    {
        return Str::plural(Str::kebab(class_basename($attachable)));
    }

    /**
     * @throws ValidationException
     */
    public function assertAllowedExtension(string $extension): void
    {
        if (! in_array(strtolower($extension), self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'path' => 'Tipo de arquivo não permitido. Use PDF, imagem, XML ou documento do Office.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    public function assertAllowedSize(int $size): void
    {
        if ($size <= 0 || $size > self::MAX_SIZE_BYTES) {
            throw ValidationException::withMessages([
                'path' => 'O arquivo deve ter até 10 MB.',
            ]);
        }
    }

    protected function sanitizeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = trim($name);

        if ($name === '' || $name === '.' || $name === '..') {
            return 'arquivo';
        }

        return Str::limit($name, 255, '');
    }
}
