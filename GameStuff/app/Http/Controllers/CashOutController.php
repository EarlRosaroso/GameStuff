<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CashOutRequest;
use App\Models\Notification;
use App\Models\User;
use App\Services\ChatServer;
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
        [$pending, $decided] = CashOutRequest::with('user')->latest()->latest('id')->get()->partition('status', 'pending');
        $requests = $pending->reverse()->concat($decided); // the oldest pending request waits longest

        return view('admin.view-cashouts', compact('requests'));
    }

    /**
     * Show form for creating a new cashout request
     */
    public function create()
    {
        $hasPending = CashOutRequest::where('user_id', Auth::id())
            ->where('status', 'pending')
            ->exists();

        return view('user.cashout-request', compact('hasPending'));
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
            'amount.required'       => 'Please select a cash-out amount.',
            'amount.in'             => 'Invalid cash-out amount selected.',
        ]);

        try {
            // Read before the transaction, so that the pending check below sees what was saved during the wait for the lock
            $adminIds = User::where('is_admin', 1)->pluck('id');

            $error = DB::transaction(function () use ($request, $adminIds) {
                // Lock the users first so simultaneous requests wait here. A notification locks its admin too.
                $user = User::lockInOrder([Auth::id(), ...$adminIds])[Auth::id()];

                // Check if there’s an existing pending request
                $existing = CashOutRequest::where('user_id', $user->id)
                    ->where('status', 'pending')
                    ->exists();

                if ($existing) {
                    return 'You already have a pending cash-out request. Please wait for it to be processed.';
                }

                // Check if user has enough GS Coins
                if (!$user->hasSufficientCoins($request->amount)) {
                    return 'Insufficient GSCoins for this cash-out.';
                }

                // Deduct from available coins and lock them
                $user->reserveCoins($request->amount);

                // Create new cashout request
                $cashout = CashOutRequest::create([
                    'user_id'      => $user->id,
                    'gcash_number' => $request->gcash_number,
                    'amount'       => $request->amount,
                    'status'       => 'pending',
                ]);

                $message = "{$user->username} asked to cash out PHP " . number_format($cashout->amount, 2) . " (request #{$cashout->id}).";
                foreach ($adminIds as $adminId) {
                    Notification::create([
                        'user_id' => $adminId,
                        'type' => 'cashout_request',
                        'data' => ['cashout_id' => $cashout->id, 'message' => $message],
                        'is_read' => false,
                    ]);

                    // Sent only after the commit. The chat server refuses this event without a report_id.
                    ChatServer::emit('emit-report', [
                        'userId' => $adminId,
                        'payload' => ['report_id' => $cashout->id, 'message' => $message],
                        'type' => 'cashout_request',
                    ]);
                }
            });
        } catch (\Exception $e) {
            $error = 'Something went wrong while processing your cash-out. Please try again.';
        }

        if ($error) {
            return back()->withErrors(['error' => $error]);
        }

        return redirect()->back()->with('success', 'Cash-out request submitted successfully!');
    }
    /**
     * Update a cashout request status (admin only)
     */
    public function update(Request $request, $id)
    {
        $validStatuses = ['pending', 'completed', 'rejected'];

        if (!in_array($request->status, $validStatuses, true)) {
            return redirect()->back()->with('error', 'Invalid status value.');
        }

        // Holds only the field that fits the decision
        $decision = $request->validate([
            'reject_reason' => ['exclude_unless:status,rejected', 'required', 'string', 'max:500'],
            'gcash_reference' => ['exclude_unless:status,completed', 'nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9 -]+$/D'],
        ], [
            'reject_reason.required' => 'Please give a reason for the rejection.',
            'reject_reason.max' => 'The reason can have 500 characters at most.',
            'gcash_reference.max' => 'The GCash reference can have 50 characters at most.',
            'gcash_reference.regex' => 'The GCash reference can only have letters, digits, spaces and dashes.',
        ]);

        [$type, $message] = DB::transaction(function () use ($request, $id, $decision) {
            $cashout = CashOutRequest::lockForUpdate()->findOrFail($id);

            // Prevent reprocessing an already finalized request
            if ($cashout->status !== 'pending') {
                return ['error', 'This request has already been processed.'];
            }

            if ($request->status === 'pending') {
                return ['success', "Cash-out request #{$id} status updated."];
            }

            $user = User::lockForUpdate()->findOrFail($cashout->user_id);

            if ($user->locked_gscoins < $cashout->amount) {
                return ['error', "Locked GSCoins mismatch. Cannot process request #{$id}."];
            }

            $cashout->update(['status' => $request->status] + $decision);

            $note = $cashout->decisionNote();
            Notification::create([
                'user_id' => $user->id,
                'type' => 'cashout',
                'data' => [
                    'cashout_id' => $cashout->id,
                    'status' => $cashout->status,
                    'message' => "Your cash-out #{$cashout->id} of PHP " . number_format($cashout->amount, 2)
                        . ($cashout->status === 'completed' ? ' was approved.' . ($note ? " {$note}." : '') : " was rejected and your GSCoins were returned. {$note}"),
                ],
                'is_read' => false,
            ]);

            if ($request->status === 'completed') {
                // Deduct locked GS Coins permanently since payout succeeded
                $user->decrement('locked_gscoins', $cashout->amount);

                return ['success', "Cash-out request #{$id} has been approved and marked as completed."];
            }

            // Return locked coins to spendable GS Coins
            $user->releaseCoins($cashout->amount);

            return ['success', "Cash-out request #{$id} has been rejected and the GSCoins were returned."];
        });

        return redirect()->back()->with($type, $message);
    }
}
