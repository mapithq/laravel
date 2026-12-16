<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class ReportController
{
    private int $reports;

    public function __construct()
    {
        $this->reports = DB::table('reports')->count();
    }
}
