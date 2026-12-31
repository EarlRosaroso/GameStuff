<?php

namespace App\Http\Controllers;

use App\Models\Report;

class AdminController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', ['openReports' => Report::where('status', 0)->count()]);
    }
}
