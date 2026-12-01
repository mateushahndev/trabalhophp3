<?php

namespace Opcoes\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = null;

    protected $table = 'usuarios';
    public $timestamps = false;

    protected $fillable = ['nome', 'email', 'senha_hash'];
    protected $hidden = ['senha_hash'];

    protected $casts = [
        'criado_em' => 'timestamp',
    ];

    public function getAuthPasswordName(): string
    {
        return 'senha_hash';
    }

    public function getRememberTokenName(): ?string
    {
        return null;
    }

    public function senhaConfere(string $senha): bool
    {
        return Hash::check($senha, $this->senha_hash);
    }

    public static function porEmail(string $email): ?self
    {
        return static::whereRaw('lower(email) = lower(?)', [trim($email)])->first();
    }
}