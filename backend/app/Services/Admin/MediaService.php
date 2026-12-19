<?php

namespace App\Services\Admin;

use App\Models\BlogPost;
use App\Models\MediaAsset;
use App\Models\ServiceCategory;
use App\Models\SiteSetting;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores site-content images only. The client never chooses the destination or
 * file name; type and size come from the actual file content, not its name.
 */
class MediaService
{
    private const TYPES = [IMAGETYPE_JPEG => ['image/jpeg', 'jpg'], IMAGETYPE_PNG => ['image/png', 'png'], IMAGETYPE_WEBP => ['image/webp', 'webp']];

    public function store(UploadedFile $file, string $altText): MediaAsset
    {
        $info = @getimagesize($file->getRealPath());

        if ($info === false || ! isset(self::TYPES[$info[2]])) {
            throw ValidationException::withMessages(['file' => ['The file is not a valid JPEG, PNG or WebP image.']]);
        }

        [$mime, $extension] = self::TYPES[$info[2]];
        $max = (int) config('prachaar.media.max_dimension');

        if ($info[0] < 1 || $info[1] < 1 || $info[0] > $max || $info[1] > $max) {
            throw ValidationException::withMessages(['file' => ["Image dimensions must be between 1 and {$max} pixels."]]);
        }

        $path = Storage::disk('public')->putFileAs(
            'media/'.now()->format('Y/m'), $file, Str::uuid()->toString().'.'.$extension,
        );

        if ($path === false) {
            abort(503, 'The image could not be stored.');
        }

        try {
            return MediaAsset::query()->create([
                'path' => $path, 'mime_type' => $mime, 'size_bytes' => (int) $file->getSize(),
                'width' => $info[0], 'height' => $info[1], 'alt_text' => $altText,
            ])->refresh();
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }
    }

    /** @return bool false when the image is still referenced */
    public function delete(MediaAsset $asset): bool
    {
        try {
            $deleted = DB::transaction(function () use ($asset) {
                if ($this->isReferenced($asset)) {
                    return false;
                }

                $asset->delete();

                return true;
            });
        } catch (QueryException) {
            // A concurrent reference won the race; the FK restriction protected the row.
            return false;
        }

        if ($deleted) {
            Storage::disk('public')->delete($asset->path);
        }

        return $deleted;
    }

    private function isReferenced(MediaAsset $asset): bool
    {
        $id = $asset->getKey();

        return ServiceCategory::query()->where('image_id', $id)->exists()
            || BlogPost::query()->where('featured_image_id', $id)->exists()
            || SiteSetting::query()->where(fn ($q) => $q->where('logo_id', $id)->orWhere('favicon_id', $id)->orWhere('default_share_image_id', $id))->exists();
    }
}
