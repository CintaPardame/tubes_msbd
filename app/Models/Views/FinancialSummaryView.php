<?php

namespace App\Models\Views;

use Illuminate\Database\Eloquent\Model;

class FinancialSummaryView extends Model
{
    protected $table = 'vw_financial_summary';

    public $timestamps = false;

    public $incrementing = false;

    protected $guarded = ['*'];
}
