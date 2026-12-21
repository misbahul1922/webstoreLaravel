<?php

declare(strict_types=1);

namespace App\Filesystem;

use Illuminate\Support\Facades\DB;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\Visibility;
use League\MimeTypeDetection\FinfoMimeTypeDetector;

class DatabaseFilesystemAdapter implements FilesystemAdapter
{
    protected string $table = 'stored_files';

    protected string $urlPrefix = '/demo-media';

    protected FinfoMimeTypeDetector $mimeDetector;

    public function __construct(?string $urlPrefix = null, ?string $table = null)
    {
        if ($urlPrefix) {
            $this->urlPrefix = rtrim($urlPrefix, '/');
        }
        if ($table) {
            $this->table = $table;
        }
        $this->mimeDetector = new FinfoMimeTypeDetector();
    }

    public function getUrl(string $path): string
    {
        return $this->urlPrefix.'/'.$this->normalize($path);
    }

    protected function normalize(string $path): string
    {
        return ltrim(str_replace('\\', '/', $path), '/');
    }

    public function fileExists(string $path): bool
    {
        return DB::table($this->table)
            ->where('path', $this->normalize($path))
            ->exists();
    }

    public function directoryExists(string $path): bool
    {
        $prefix = rtrim($this->normalize($path), '/');
        if ($prefix === '') {
            return true;
        }

        return DB::table($this->table)
            ->where('path', 'like', $prefix.'/%')
            ->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $normalized = $this->normalize($path);
        $mimeType = $this->mimeDetector->detectMimeType($normalized, $contents)
            ?: $this->mimeDetector->detectMimeTypeFromPath($normalized)
            ?: 'application/octet-stream';

        $now = now();

        DB::table($this->table)->updateOrInsert(
            ['path' => $normalized],
            [
                'contents' => base64_encode($contents),
                'mime_type' => $mimeType,
                'size' => strlen($contents),
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $data = stream_get_contents($contents);
        $this->write($path, $data === false ? '' : $data, $config);
    }

    public function read(string $path): string
    {
        $normalized = $this->normalize($path);
        $row = DB::table($this->table)
            ->select('contents')
            ->where('path', $normalized)
            ->first();

        if (! $row) {
            throw UnableToReadFile::fromLocation($path, 'File not found in database storage.');
        }

        $decoded = base64_decode((string) $row->contents, true);
        if ($decoded === false) {
            throw UnableToReadFile::fromLocation($path, 'Corrupted file payload in database storage.');
        }

        return $decoded;
    }

    public function readStream(string $path)
    {
        $data = $this->read($path);
        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $data);
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        DB::table($this->table)
            ->where('path', $this->normalize($path))
            ->delete();
    }

    public function deleteDirectory(string $path): void
    {
        $prefix = rtrim($this->normalize($path), '/');
        if ($prefix === '') {
            return;
        }

        DB::table($this->table)
            ->where('path', $prefix)
            ->orWhere('path', 'like', $prefix.'/%')
            ->delete();
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Virtual directories are implicit in key-value path storage.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        // Public visibility is handled by the /demo-media route.
    }

    public function visibility(string $path): FileAttributes
    {
        if (! $this->fileExists($path)) {
            throw UnableToRetrieveMetadata::visibility($path, 'File not found.');
        }

        return new FileAttributes($this->normalize($path), null, Visibility::PUBLIC);
    }

    public function mimeType(string $path): FileAttributes
    {
        $normalized = $this->normalize($path);
        $row = DB::table($this->table)
            ->select('mime_type')
            ->where('path', $normalized)
            ->first();

        if (! $row) {
            throw UnableToRetrieveMetadata::mimeType($path, 'File not found.');
        }

        return new FileAttributes($normalized, null, null, null, (string) $row->mime_type);
    }

    public function lastModified(string $path): FileAttributes
    {
        $normalized = $this->normalize($path);
        $row = DB::table($this->table)
            ->select('updated_at')
            ->where('path', $normalized)
            ->first();

        if (! $row) {
            throw UnableToRetrieveMetadata::lastModified($path, 'File not found.');
        }

        $timestamp = $row->updated_at ? strtotime((string) $row->updated_at) : time();

        return new FileAttributes($normalized, null, null, $timestamp ?: time());
    }

    public function fileSize(string $path): FileAttributes
    {
        $normalized = $this->normalize($path);
        $row = DB::table($this->table)
            ->select('size')
            ->where('path', $normalized)
            ->first();

        if (! $row) {
            throw UnableToRetrieveMetadata::fileSize($path, 'File not found.');
        }

        return new FileAttributes($normalized, (int) $row->size);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $prefix = rtrim($this->normalize($path), '/');
        $query = DB::table($this->table)->select('path', 'size', 'mime_type', 'updated_at');

        if ($prefix !== '') {
            $query->where('path', 'like', $prefix.'/%');
        }

        foreach ($query->get() as $row) {
            $itemPath = (string) $row->path;
            if (! $deep) {
                $relative = $prefix !== '' ? substr($itemPath, strlen($prefix) + 1) : $itemPath;
                if (str_contains($relative, '/')) {
                    continue;
                }
            }

            $timestamp = $row->updated_at ? strtotime((string) $row->updated_at) : time();

            yield new FileAttributes(
                $itemPath,
                (int) $row->size,
                Visibility::PUBLIC,
                $timestamp ?: time(),
                (string) $row->mime_type,
            );
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        try {
            $this->copy($source, $destination, $config);
            $this->delete($source);
        } catch (\Throwable $e) {
            throw UnableToMoveFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $row = DB::table($this->table)
            ->where('path', $this->normalize($source))
            ->first();

        if (! $row) {
            throw UnableToCopyFile::fromLocationTo($source, $destination);
        }

        $now = now();

        DB::table($this->table)->updateOrInsert(
            ['path' => $this->normalize($destination)],
            [
                'contents' => $row->contents,
                'mime_type' => $row->mime_type,
                'size' => $row->size,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
