<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class InvoiceWeeklyPo extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $appends = ['ref_no'];

    public function getRefNoAttribute()
    {
        return "P".$this->ref_id;
    }



    // Schema::create('invoice_weekly_pos', function (Blueprint $table) {
    //     $table->id();
    //     $table->integer('year');
    //     $table->integer('week_number');
    //     $table->date('week_start_date'); // 2025-01-01
    //     $table->date('week_end_date'); // 2025-01-07
    //     $table->date('date'); // 2025-01-07
    //     $table->timestamps();
    // });

    // Schema::create('invoice_weekly_po_details', function (Blueprint $table) {
    //     $table->id();
    //     $table->integer('invoice_weekly_po_id');
    //     $table->date('date');
    //     $table->integer('invoice_id')->nullable();
    //     $table->integer('detail_id')->nullable();
    //     $table->integer('type')->nullable();
    //     $table->string('detail')->nullable();
    //     $table->integer('unit_cost')->nullable();
    //     $table->integer('qty')->nullable();
    //     $table->integer('line_total')->nullable();
    //     $table->timestamps();
    // });
    protected $guarded = [];

    public function details()
    {
        return $this->hasMany(InvoiceWeeklyPoDetail::class, 'invoice_weekly_po_id');
    }

    public function getTotalAttribute()
    {
        return $this->details()->sum('line_total');
    }

    public function getTypeAttribute()
    {
        // Assuming type is stored in details, get the first type or most common
        $type = $this->details()->first();
        $type = @$type->type;
        return $type ? ($type == 1 ? 'Type 1' : 'Type 2') : 'N/A';
    }
}
