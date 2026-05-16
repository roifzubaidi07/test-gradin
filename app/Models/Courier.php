<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    /** @use HasFactory<\Database\Factories\CourierFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
        'level',
        'is_active',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Courier>  $query
     */
    public function scopeSearch(Builder $query, ?string $search): void
    {
        if ($search === null || trim($search) === '') {
            return;
        }

        $terms = preg_split('/[\s+]+/', trim($search)) ?: [];

        foreach ($terms as $term) {
            if ($term === '') {
                continue;
            }

            $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($term).'%']);
        }
    }

    /**
     * @param  Builder<Courier>  $query
     * @param  list<int>  $levels
     */
    public function scopeLevels(Builder $query, array $levels): void
    {
        if ($levels === []) {
            return;
        }

        $query->whereIn('level', $levels);
    }
}
