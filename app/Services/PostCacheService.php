<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;

class PostCacheService
{
    private const VERSION_KEY = 'posts:index:version';

    public function rememberList(User $user, array $filters, Closure $resolver): array
    {
        $version = Cache::rememberForever(self::VERSION_KEY, fn () => 1);
        $identity = $this->cacheIdentity($user);
        $cacheKey = sprintf(
            'posts:index:%s:v%d:%s',
            $identity,
            $version,
            sha1(serialize($filters))
        );

        return Cache::remember(
            $cacheKey,
            now()->addSeconds((int) config('services.post_cache.ttl', 300)),
            $resolver
        );
    }

    public function bust(): void
    {
        $currentVersion = (int) Cache::get(self::VERSION_KEY, 1);
        Cache::forever(self::VERSION_KEY, $currentVersion + 1);
    }

    private function cacheIdentity(User $user): string
    {
        if ($user->hasRole('admin')) {
            return 'admin';
        }

        if ($user->hasRole('editor')) {
            return 'editor:'.$user->id;
        }

        return 'viewer:'.$user->id;
    }
}
