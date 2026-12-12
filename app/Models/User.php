<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'google_id', 'role', 'university_id',
                           'balance', 'status', 'email_verified_at'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'balance' => 'integer'];
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\QueuedVerifyEmail);       // gửi qua queue
    }

    public function isGoogleAccount(): bool { return $this->google_id !== null; }

    public function homeUrl(): string
    {
        return match ($this->role) { 'admin' => '/admin', 'manager' => '/manager', default => '/' };
    }

    public function university()         { return $this->belongsTo(University::class); }
    public function creditTransactions() { return $this->hasMany(CreditTransaction::class); }
    public function appNotifications()   { return $this->hasMany(UserNotification::class); }   // tránh trùng $user->notifications của Laravel
}
