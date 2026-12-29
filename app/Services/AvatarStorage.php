<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AvatarStorage
{
    /** Smaller copies: 96 px for the sidebar and lists, 256 px for the profile page. The stored picture is 512 px. */
    public const SIZES = [96, 256];

    /**
     * Replace or remove a user's profile photo. Photos are kept on the private disk
     * and served through the logged-in `avatars.show` route.
     */
    public function apply(User $user, ?UploadedFile $file, bool $remove = false): void
    {
        if ($file) {
            $this->delete($user);
            $user->avatar_path = $this->store($file);
            $user->save();
        } elseif ($remove && $user->avatar_path) {
            $this->delete($user);
            $user->avatar_path = null;
            $user->save();
        }
    }

    /**
     * The file to show for a photo at the requested size (96 or 256). Photos uploaded before the smaller copies
     * existed get theirs the first time they are asked for.
     */
    public function pathFor(User $user, ?int $size): ?string
    {
        $path = $user->avatar_path;
        $disk = Storage::disk('local');

        if (! $path || ! $disk->exists($path)) {
            return null;
        }

        if (! in_array($size, self::SIZES, true)) {
            return $path;
        }

        foreach (['jpg', 'png'] as $extension) {
            $variant = $this->variantPath($path, $size, $extension);
            if ($disk->exists($variant)) {
                return $variant;
            }
        }

        try {
            $rendered = (new AvatarImages())->render($disk->path($path), $size);
            if ($rendered !== null) {
                $variant = $this->variantPath($path, $size, $rendered['extension']);
                $disk->put($variant, $rendered['data']);

                return $variant;
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $path;
    }

    private function store(UploadedFile $file): string
    {
        $images = new AvatarImages();
        $source = (string) $file->getRealPath();

        try {
            $master = $images->render($source, 512);

            if ($master !== null) {
                $path = 'avatars/'.Str::random(40).'.'.$master['extension'];
                $disk = Storage::disk('local');
                $disk->put($path, $master['data']);

                foreach (self::SIZES as $size) {
                    $variant = $images->render($source, $size);
                    if ($variant !== null) {
                        $disk->put($this->variantPath($path, $size, $variant['extension']), $variant['data']);
                    }
                }

                return $path;
            }
        } catch (\Throwable $exception) {
            // The picture is stored as it was uploaded.
            report($exception);
        }

        return $file->store('avatars', 'local');
    }

    private function variantPath(string $path, int $size, string $extension): string
    {
        return (string) preg_replace('/\.[A-Za-z0-9]+$/', '', $path).'-'.$size.'.'.$extension;
    }

    private function delete(User $user): void
    {
        if (! $user->avatar_path) {
            return;
        }

        $disk = Storage::disk('local');
        $disk->delete($user->avatar_path);

        foreach (self::SIZES as $size) {
            foreach (['jpg', 'png'] as $extension) {
                $disk->delete($this->variantPath($user->avatar_path, $size, $extension));
            }
        }
    }
}
