<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Services\Query\Filters\{DateRangeFilter, ExactMatchFilter, LikeFilter};
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Concerns\HasCrudModel;
use App\Models\Concerns\HasFilterable;
use App\Models\Concerns\HasSortable;
use App\Models\Concerns\HasRelationships;
use App\Models\Concerns\HasColumns;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasCrudModel, HasFilterable, HasSortable, HasRelationships, HasColumns;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Filterable fields mapping for the Query FilterManager.
     * @return array<string, array<string>>
     */
    public static function getFilterableFields(): array
    {
        return [
            'name' => [LikeFilter::class],
            'email' => [ExactMatchFilter::class],
            'created_at' => [DateRangeFilter::class],
        ];
    }

    /**
     * Sortable fields exposed by the CRUD system.
     * @return array<int, string>
     */
    public static function getSortableFields(): array
    {
        return ['id', 'name', 'email', 'created_at'];
    }

    /**
     * Allowed includes (relationships) for query includes.
     * @return array<int, string>
     */
    public static function getAllowedIncludes(): array
    {
        return [];
    }

    /**
     * Column metadata for UI introspection.
     * @return array<string, array>
     */
    public static function getColumns(): array
    {
        return [
            'id' => ['label' => 'ID', 'type' => 'number'],
            'name' => ['label' => 'Name', 'type' => 'string'],
            'email' => ['label' => 'Email', 'type' => 'string'],
            'created_at' => ['label' => 'Created At', 'type' => 'datetime'],
        ];
    }
}
