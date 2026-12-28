<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Report;

class AdminController extends Controller
{
    public function index()
    {
        // Load reports with the user who submitted them
        // (adjust relations if you added other relations like 'reportedUser')
        $reports = Report::with('user')->latest()->get();

        return view('admin.dashboard', compact('reports'));
    }
}
