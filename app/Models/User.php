<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'prodi_id',
        'status',
        'nim',
        'nip',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'status' => 'boolean',
    ];

    public function prodi()
    {
        return $this->belongsTo(Prodi::class);
    }

    public function prodiYangDiampu()
    {
        return $this->belongsToMany(
            Prodi::class,
            'instruktur_prodi',
            'instruktur_id',
            'prodi_id'
        );
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function asesmenMahasiswa()
    {
        return $this->hasMany(Asesmens::class, 'user_id');
    }

    public function asesmenSebagaiInstruktur()
    {
        return $this->hasMany(Asesmens::class, 'instruktur_id');
    }

    public function asesmens()
    {
        return $this->hasMany(Asesmens::class, 'user_id');
    }
}
