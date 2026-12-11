<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AvatarStorage
{
    /**
     * Replace or remove a user's profile photo. Photos are kept on the private disk
     * and served through the logged-in `avatars.show` route.
     */
    public function apply(User $user, ?UploadedFile $file, bool $remove = false): void
    {
        if ($file) {
            $this->delete($user);
            $user->avatar_path = $file->store('avatars', 'local');
            $user->save();
        } elseif ($remove && $user->avatar_path) {
            $this->delete($user);
            $user->avatar_path = null;
            $user->save();
        }
    }

    private function delete(User $user): void
    {
        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
        }
    }
}
