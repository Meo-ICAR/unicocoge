<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Notifications\Notifiable;
use Unico\Core\Models\User as CoreUser;

class User extends CoreUser implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Senza questo, Filament accetta gli utenti solo con APP_ENV=local e in produzione risponde 403.
     * Stesso comportamento di prima: ogni utente autenticato entra nel pannello.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function sendPasswordResetNotification($token): void
    {
        // 1. Generiamo l'URL che punta al pannello Filament
        // Se il tuo panel ha un ID diverso da 'admin', cambialo qui sotto
        $url = route('filament.admin.auth.password-reset.reset', [
            'token' => $token,
            'email' => $this->getEmailForPasswordReset(),
        ]);

        // 2. Usiamo la classe di notifica di Laravel, ma passando l'URL creato da noi
        $notification = new ResetPassword($token);

        // Questo trucco sovrascrive la generazione automatica dell'URL interna alla notifica
        $notification->createUrlUsing(fn ($user, $token) => $url);

        $this->notify($notification);
    }

    public function socialiteAccounts(): HasMany
    {
        return $this->hasMany(SocialiteUser::class);
    }

    /**
     * Profilo polimorfico dell'utente, usato dal motore RBAC condiviso
     * (vedi App\Models\EmployeeType e app/helpers.php).
     */
    public function profile(): MorphTo
    {
        return $this->morphTo();
    }

    public function canResetPassword(): bool
    {
        return true;  // Abilita reset password
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'microsoft_token',
        'microsoft_refresh_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ]);
    }
}
