<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZohoLeadSource extends Model
{
    protected $table = 'zoho_lead_sources';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'display_value',
        'sequence_number',
        'reference_value',
        'colour_code',
        'actual_value',
        'type',
    ];

    /**
     * Resolve zoho_lead_sources.id from a lead-source name
     * (customers.zoho_lead_source stores the name, queries.lead_source stores the id).
     */
    public static function idFromName(?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        $row = static::query()
            ->where(function ($q) use ($name) {
                $q->where('display_value', $name)
                    ->orWhere('actual_value', $name)
                    ->orWhere('reference_value', $name);
            })
            ->orderBy('sequence_number')
            ->first(['id']);

        if ($row) {
            return (string) $row->id;
        }

        $row = static::query()
            ->where(function ($q) use ($name) {
                $q->whereRaw('LOWER(display_value) = ?', [strtolower($name)])
                    ->orWhereRaw('LOWER(actual_value) = ?', [strtolower($name)])
                    ->orWhereRaw('LOWER(reference_value) = ?', [strtolower($name)]);
            })
            ->orderBy('sequence_number')
            ->first(['id']);

        return $row ? (string) $row->id : null;
    }
}
