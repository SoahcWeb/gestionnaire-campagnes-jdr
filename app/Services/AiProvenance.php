<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class AiProvenance
{
    public static function issue(Request $request, string $scope): string
    {
        return Crypt::encryptString(self::identity($request, $scope));
    }

    public static function verifies(Request $request, string $scope): bool
    {
        $token = $request->input('ai_proof');
        if (! is_string($token) || strlen($token) > 1024) {
            return false;
        }

        try {
            return Crypt::decryptString($token) === self::identity($request, $scope);
        } catch (DecryptException) {
            return false;
        }
    }

    public static function rememberImage(Request $request, string $scope, string $bytes): void
    {
        Cache::put(self::imageKey($request, $scope, hash('sha256', $bytes)), true, now()->addDay());
    }

    public static function isGeneratedImage(Request $request, string $scope, mixed $file): bool
    {
        if (! $file instanceof UploadedFile) {
            return false;
        }
        $digest = hash_file('sha256', $file->getPathname());

        return $digest !== false && Cache::get(self::imageKey($request, $scope, $digest), false) === true;
    }

    private static function imageKey(Request $request, string $scope, string $digest): string
    {
        return 'ai-image:'.self::identity($request, $scope).':'.$digest;
    }

    private static function identity(Request $request, string $scope): string
    {
        return $request->user()->getAuthIdentifier().':'.$scope;
    }
}
