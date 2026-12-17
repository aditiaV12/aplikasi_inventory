<?php
// app/Models/User.php
namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', // Laravel otomatis hash saat diisi plain text
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class, 'user_id');
    }

    public function postedTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class, 'posted_by');
    }

    public function cancelledTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class, 'cancelled_by');
    }
}
