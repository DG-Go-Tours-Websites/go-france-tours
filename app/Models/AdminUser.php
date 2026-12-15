<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AdminUser extends Authenticatable
{
    use \App\Concerns\Versioned;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_EDITOR = 'editor';

    public const ROLES = [self::ROLE_ADMIN => 'Administrator', self::ROLE_EDITOR => 'Editor'];

    /**
     * Admin areas an Editor may use (route name segment after "admin."):
     * Packages, Pages and Posts (travel guides), Media, and the Categories and Tags
     * (tour types and destinations). Everything else is administrators only.
     */
    public const EDITOR_AREAS = ['packages', 'posts', 'pages', 'media', 'tour-types', 'destinations', 'travel-styles'];

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret_enc', 'two_factor_recovery_enc'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'last_login_at' => 'datetime', 'two_factor_confirmed_at' => 'datetime', 'password_changed_at' => 'datetime'];
    }

    public function isEditor(): bool
    {
        return $this->role === self::ROLE_EDITOR;
    }

    public function isAdministrator(): bool
    {
        return ! $this->isEditor();
    }

    /** Can this user open the given admin route (by route name)? */
    public function canAccessRoute(?string $routeName): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }
        // History is read-only for Editors: its restore routes and the Trash stay closed to them
        if (in_array($routeName, ['admin.dashboard', 'admin.logout', 'admin.history.index', 'admin.history.show'], true)) {
            return true;
        }
        // "My security" (own password, 2FA, passkeys) is for everyone
        if (str_starts_with((string) $routeName, 'admin.account.')) {
            return true;
        }
        $parts = explode('.', (string) $routeName);

        return ($parts[0] ?? '') === 'admin' && in_array($parts[1] ?? '', self::EDITOR_AREAS, true);
    }
}
