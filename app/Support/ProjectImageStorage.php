<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Project imagery lives in the public web root so it is committed to Git and
 * copied verbatim into dist/ by the static exporter.
 */
final class ProjectImageStorage
{
    public const ROOT = 'images/projects';

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_FILE_SIZE_KB = 4096;

    /**
     * Store an uploaded image as a sanitized, predictable slug-based filename.
     *
     * @return string Relative path, e.g. images/projects/my-project/cover-20261130120000-a1b2c3.png
     */
    public static function store(UploadedFile $file, string $slug, string $kind): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: (string) $file->guessExtension());

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $extension = strtolower((string) $file->guessExtension());
        }

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $extension = 'png';
        }

        $directorySlug = Str::slug($slug) ?: 'project';
        $filename = sprintf(
            '%s-%s-%s-%s.%s',
            $directorySlug,
            Str::slug($kind) ?: 'image',
            now()->format('YmdHis'),
            Str::lower(Str::random(6)),
            $extension,
        );

        $directory = public_path(self::ROOT.'/'.$directorySlug);
        File::ensureDirectoryExists($directory, 0755);
        File::put($directory.DIRECTORY_SEPARATOR.$filename, File::get($file->getRealPath()));

        return self::ROOT.'/'.$directorySlug.'/'.$filename;
    }

    /**
     * Normalize any stored value into a clean root-relative path.
     */
    public static function normalize(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $path = trim(str_replace('\\', '/', $path));

        if (preg_match('#^https?://#i', $path) === 1) {
            $parsedPath = parse_url($path, PHP_URL_PATH);
            $path = is_string($parsedPath) ? $parsedPath : '';
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'public/images/')) {
            $path = Str::after($path, 'public/');
        } elseif (str_contains($path, '/public/images/')) {
            $path = 'images/'.Str::after($path, '/public/images/');
        } elseif (str_starts_with($path, 'storage/')) {
            $path = Str::after($path, 'storage/');

            if (! str_starts_with($path, 'images/')) {
                $path = 'images/'.$path;
            }
        }

        if (str_starts_with($path, self::ROOT.'/')) {
            return $path;
        }

        if (str_starts_with($path, 'projects/')) {
            return 'images/'.$path;
        }

        if (str_starts_with($path, 'images/')) {
            return $path;
        }

        return self::ROOT.'/'.basename($path);
    }

    /**
     * Root-relative URL that behaves the same on localhost and GitHub Pages.
     */
    public static function url(?string $path): ?string
    {
        $relative = self::normalize($path);

        return $relative === null ? null : '/'.$relative;
    }

    public static function exists(?string $path): bool
    {
        $relative = self::normalize($path);

        return $relative !== null && File::exists(public_path($relative));
    }

    public static function delete(?string $path): void
    {
        $relative = self::normalize($path);

        if ($relative !== null && File::exists(public_path($relative))) {
            File::delete(public_path($relative));
        }
    }

    /**
     * Move a stored image when a project slug changes (including its filename prefix).
     */
    public static function relocatePath(?string $path, ?string $fromSlug, string $toSlug): ?string
    {
        $relative = self::normalize($path);

        if ($relative === null || ! $fromSlug || $fromSlug === $toSlug) {
            return $relative;
        }

        $prefix = self::ROOT.'/'.$fromSlug.'/';

        if (! str_starts_with($relative, $prefix)) {
            return $relative;
        }

        $target = self::ROOT.'/'.$toSlug.'/'.Str::after($relative, $prefix);
        $sourceAbsolute = public_path($relative);
        $targetAbsolute = public_path($target);

        if (File::exists($sourceAbsolute)) {
            File::ensureDirectoryExists(dirname($targetAbsolute), 0755);
            File::move($sourceAbsolute, $targetAbsolute);
        }

        self::deleteEmptyDirectory($fromSlug);

        return $target;
    }

    /**
     * @param  array<int, mixed>  $galleryPaths
     */
    public static function deleteProjectImages(?string $thumbnailPath, array $galleryPaths, string $slug): void
    {
        self::delete($thumbnailPath);

        foreach ($galleryPaths as $path) {
            self::delete(is_string($path) ? $path : null);
        }

        self::deleteEmptyDirectory($slug);
    }

    public static function deleteEmptyDirectory(string $slug): void
    {
        $directory = public_path(self::ROOT.'/'.Str::slug($slug));

        if (File::isDirectory($directory) && File::files($directory) === []) {
            File::deleteDirectory($directory);
        }
    }

    /**
     * @return array<int, string> Sorted relative paths of files in a project directory.
     */
    public static function filesIn(string $slug): array
    {
        $directory = public_path(self::ROOT.'/'.Str::slug($slug));

        if (! File::isDirectory($directory)) {
            return [];
        }

        $files = array_values(array_filter(
            File::files($directory),
            fn (\SplFileInfo $file): bool => in_array(strtolower($file->getExtension()), [...self::ALLOWED_EXTENSIONS, 'svg'], true),
        ));

        usort($files, fn (\SplFileInfo $left, \SplFileInfo $right): int => strcmp($left->getFilename(), $right->getFilename()));

        return array_map(
            fn (\SplFileInfo $file): string => self::ROOT.'/'.Str::slug($slug).'/'.$file->getFilename(),
            $files,
        );
    }
}
