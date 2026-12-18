<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class MotivationalQuote extends Model
{
    protected $table = 'motivational_quotes';

    protected $fillable = [
        'department',
        'quote_type',
        'quote',
        'quote_date',
        'month_year',
        'is_active',
    ];

    protected $casts = [
        'quote_date' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($quote) {
            if (empty($quote->month_year) && $quote->quote_date) {
                $quote->month_year = $quote->quote_date->format('Y-m');
            }
        });

        static::updating(function ($quote) {
            if ($quote->isDirty('quote_date') && $quote->quote_date) {
                $quote->month_year = $quote->quote_date->format('Y-m');
            }
        });
    }

    /**
     * Get today's active quote for a department by type
     *
     * @param string $department
     * @param string $quoteType (morning|afternoon)
     * @return MotivationalQuote|null
     */
    public static function getTodayQuote($department, $quoteType = 'morning')
    {
        $today = Carbon::today();

        // If today is Saturday or Sunday, do not show quote
        if ($today->isWeekend()) {
            return null;
        }

        $startOfMonth = $today->copy()->startOfMonth();
        $workingDayNumber = 0;

        for ($date = $startOfMonth; $date->lte($today); $date->addDay()) {
            if ($date->isWeekday()) {
                $workingDayNumber++;
            }
        }

        // Try to get quote for today with specific type
        $quote = self::where('department', $department)
            ->where('quote_type', $quoteType)
            ->where('day', $workingDayNumber)
            ->where('is_active', true)
            ->first();

        // If no quote found for today, get the latest active quote for this department and type
        if (!$quote) {
            $quote = self::where('department', $department)
                ->where('quote_type', $quoteType)
                ->where('is_active', true)
                ->orderBy('day', 'asc')
                ->first();
        }

        return $quote;
    }

    /**
     * Scope to filter by department
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $department
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForDepartment($query, $department)
    {
        return $query->where('department', $department);
    }

    /**
     * Scope to filter active quotes
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by quote type
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('quote_type', $type);
    }
}

