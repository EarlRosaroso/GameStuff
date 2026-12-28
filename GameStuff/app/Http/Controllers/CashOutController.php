<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CashOutRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class CashOutController extends Controller
{
    /**
     * Show all cashout requests (admin view)
     */
    public function adminView()
    {
        $requests = CashOutRequest::with('user')->latest()->get();
        return view('admin.view-cashouts', compact('requests'));
    }

    /**
     * Show form for creating a new cashout request
     */
    public function create()
    {
        return view('user.cashout-request')->with([
            'success' => session('success'),
            'errors' => session('errors')
        ]);
    }
    /**
     * Show form for viewing cashout request history
     */
    public function history()
    {
    $cashouts = CashOutRequest::where('user_id', Auth::id())
        ->orderBy('created_at', 'desc')
        ->get();

    return view('user.cashout-history', compact('cashouts'));
    }
    /**
     * Store a new cashout request
     */
    public function store(Request $request)
    {
        $request->validate([
            'gcash_number' => [
                'required',
                'regex:/^(09|\+639)\d{9}$/',
            ],
            'amount' => [
                'required',
                'numeric',
                Rule::in([100, 200, 500, 1000]),
            ],
        ], [
            'gcash_number.required' => 'Please enter your GCash number.',
            'gcash_number.regex'    => 'Enter a valid GCash number (09XXXXXXXXX or +639XXXXXXXXX).',
            'amount.required'       => 'Please select a cashout amount.',
            'amount.in'             => 'Invalid cashout amount selected.',
        ]);

        $user = Auth::user();

        // Check if there’s an existing pending request
        $existing = CashOutRequest::where('user_id', $user->id)
            ->where('status', 'pending')
            ->exists();

        if ($existing) {
            return back()->withErrors([
                'error' => 'You already have a pending cashout request. Please wait for it to be processed.'
            ]);
        }

        // Check if user has enough GS Coins
        if ($user->gs_coins < $request->amount) {
            return back()->withErrors([
                'error' => 'Insufficient GS Coins for this cashout.'
            ]);
        }

        // Use a transaction for safety
        DB::beginTransaction();

        try {
            // Deduct from available coins and lock them
            $user->gs_coins -= $request->amount;
            $user->locked_gscoins += $request->amount;
            $user->save();

            // Create new cashout request
            CashOutRequest::create([
                'user_id'      => $user->id,
                'gcash_number' => $request->gcash_number,
                'amount'       => $request->amount,
                'status'       => 'pending',
            ]);

            DB::commit();

            return redirect()->back()->with('success', 'Cashout request submitted successfully!');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Something went wrong while processing your cashout. Please try again.'
            ]);
        }
    }
    /**
     * Update a cashout request status (admin only)
     */
    public function update(Request $request, $id)
    {
        $cashout = CashOutRequest::findOrFail($id);
        $validStatuses = ['pending', 'completed', 'rejected'];

        if (!in_array($request->status, $validStatuses)) {
            return redirect()->back()->with('error', 'Invalid status value.');
        }

        // Prevent reprocessing an already finalized request
        if ($cashout->status !== 'pending') {
            return redirect()->back()->with('error', 'This request has already been processed.');
        }

        $user = $cashout->user;

        if ($request->status === 'completed') {
            // Deduct locked GS Coins permanently since payout succeeded
            if ($user->locked_gscoins >= $cashout->amount) {
                $user->locked_gscoins -= $cashout->amount;
            } else {
                return redirect()->back()->with('error', 'Locked GS Coins mismatch. Cannot approve.');
            }
            $cashout->status = 'completed';
            $cashout->save();
            $user->save();

            return redirect()->back()->with('success', "Cashout request #{$id} has been approved and marked as completed.");
        }

        if ($request->status === 'rejected') {
            // Return locked coins to spendable GS Coins
            $user->locked_gscoins -= $cashout->amount;
            $user->gs_coins += $cashout->amount;
            $cashout->status = 'rejected';
            $cashout->save();
            $user->save();

            return redirect()->back()->with('success', "Cashout request #{$id} has been rejected and GS Coins refunded.");
        }

        return redirect()->back()->with('success', "Cashout request #{$id} status updated.");
    }
}