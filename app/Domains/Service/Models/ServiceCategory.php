<?php

namespace App\Domains\Service\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class ServiceCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'last_order_time'];

    public function services()
    {
        return $this->hasMany(Service::class);
    }

    /**
     * Check if this category has passed its last order time today.
     */
    public function isPastLastOrderToday(): bool
    {
        if (empty($this->last_order_time)) {
            return false;
        }

        $nowStr = Carbon::now()->format('H:i');
        $lastOrderStr = substr($this->last_order_time, 0, 5);

        return $nowStr >= $lastOrderStr;
    }

    /**
     * Get clean formatted last order string (e.g. "20:00 WIB").
     */
    public function formattedLastOrder(): ?string
    {
        if (empty($this->last_order_time)) {
            return null;
        }

        return substr($this->last_order_time, 0, 5) . ' WIB';
    }
}
