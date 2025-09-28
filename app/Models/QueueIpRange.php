<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QueueIpRange extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'queue_ip_ranges';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'queue_name',
        'start_ip',
        'end_ip',
        'subnet',
        'description',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the child IPs within this range.
     */
    public function ips(): HasMany
    {
        return $this->hasMany(QueueIp::class, 'queue_ip_range_id');
    }
}


