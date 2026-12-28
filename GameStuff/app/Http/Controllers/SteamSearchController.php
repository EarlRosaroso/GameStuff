<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SteamItem; // Adjust to your actual model namespace

class SteamSearchController extends Controller
{
    // Show all listings (or could paginate)
    public function searchDB(Request $request)
    {
        $query = (string) $request->query('query', '');

        $items = \App\Models\SteamItem::with('user')
            ->when($query !== '', function ($q) use ($query) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($query) . '%']);
            })
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get(['name','tags','rarity','appid','price']);

        $items->loadMissing('user:id,username');

        return response()->json([
            'success' => true,
            'items' => $items,
        ]);
    }

    // In your SteamSearchController, or a new controller method
    public function searchAI(Request $request)
    {
        $query = $request->input('query');

        $python = 'python';
        $script = base_path('python\\search.py');

        // Escape the query for CLI safely
        $escapedQuery = escapeshellarg($query);

        // Run Python script and capture output
        $cmd = "$python $script $escapedQuery";
        $output = shell_exec($cmd);

        // Decode JSON results from Python
        $results = json_decode($output, true);

        return response()->json([
            'success' => true,
            'query' => $query,
            'results' => $results,
        ]);
    }
}
