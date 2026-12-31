<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use App\Models\Notification;
use App\Mail\AdminReportResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Services\ChatServer;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    /**
     * Show all reports (admins see all, users only their own)
     */
    public function index()
    {
        $query = Report::with(['user', 'reportedUser'])->latest();

        // Non-admins only see their own reports
        if (!(auth()->user()->is_admin ?? false)) {
            $query->where('user_id', auth()->id());
        }

        $reports = $query->get();

        // Separate view for general reports
        return view('user.create-reports-gen', compact('reports'));
    }

    /**
     * Show form to create a user report
     */
    public function createUserReport(Request $request)
    {
        $reportedUser = User::find($request->query('reported_user_id'));

        if (!$reportedUser) {
            return redirect()->back()->with('error', 'User not found.');
        }

        return view('user.create-reports-user', compact('reportedUser'));
    }

    /**
     * Show form to create a general report (bug, listing, purchase)
     */
    public function createGeneralReport()
    {
        return view('user.create-reports-gen');
    }

    /**
     * Store a new report (works for both user and general reports)
     */
    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required|string',
            'description' => 'required|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,bmp,webp|max:2048', // no svg: it can contain scripts
            'reported_user_id' => 'nullable|exists:users,id',
        ]);

        // Handle image
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('reports', 'local'); // not public: only admins may open it
        }

        // Create report
        $report = Report::create([
            'user_id' => auth()->id(),
            'reported_user_id' => $request->reported_user_id ?? null,
            'type' => $request->type,
            'description' => $request->description,
            'image_url' => $imagePath,
            'status' => 0,
        ]);

        // Type mapping
        $typeLabels = [
            'bugs' => 'Bugs',
            'listing_problem' => 'Listing Problem',
            'purchase' => 'Purchase',
            'harassment' => 'Harassment / Abuse',
            'fraud' => 'Fraud / Scamming',
            'spam' => 'Spam / Advertising',
            'impersonation' => 'Impersonation',
            'inappropriate_content' => 'Inappropriate Content',
        ];

        $reportTypeLabel = $typeLabels[$report->type] ?? ucfirst($report->type);

        $message = sprintf(
            "Report #%d: %s (UID %d) submitted a new report of type '%s'",
            $report->id,
            auth()->user()->username,
            $report->user_id,
            $reportTypeLabel
        );

        // Notify admins
        $admins = \App\Models\User::where('is_admin', 1)->get();

        foreach ($admins as $admin) {
            \App\Models\Notification::create([
                'user_id' => $admin->id,
                'type' => 'user_report',
                'data' => [
                    'report_id' => $report->id,
                    'reporter_id' => $report->user_id,
                    'reporter_name' => auth()->user()->username,
                    'report_type' => $reportTypeLabel,
                    'message' => $message,
                ],
                'is_read' => false,
            ]);

            ChatServer::emit('emit-report', [
                'userId' => $admin->id,
                'payload' => [
                    'report_id' => $report->id,
                    'reporter_id' => $report->user_id,
                    'reporter_name' => auth()->user()->username,
                    'report_type' => $reportTypeLabel,
                    'message' => $message,
                ],
                'type' => 'user_report',
            ]);
        }

        // ✅ Return JSON if it's an AJAX request
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Report submitted successfully.',
                'report_id' => $report->id,
            ]);
        }

        // ✅ Otherwise fallback to normal redirect
        return redirect()->route('reports.index')->with('success', 'Report submitted successfully.');
    }

    public function adminIndex()
    {
        $reports = Report::with(['user', 'reportedUser'])->latest()->get();
        return view('admin.view-reports', compact('reports'));
    }

    public function image($id)
    {
        $path = Report::findOrFail($id)->image_url;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        // Not $disk->response(): PreventBackHistory, which forbids caching, cannot handle streamed responses
        return response($disk->get($path), 200, [
            'Content-Type' => $disk->mimeType($path),
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox', // svg was once accepted and can contain scripts
        ]);
    }

    public function respond(Request $request, $id)
    {
        $report = Report::findOrFail($id);

        // Block if already resolved
        if ($report->status == 1) {
            return redirect()->back()->with('error', 'Cannot respond. Report is already resolved.');
        }

        // Validate input
        $request->validate([
            'message' => 'required|string',
        ]);

        $recipientEmail = $report->user?->email;

        if (!$recipientEmail) {
            return redirect()->back()->with('error', 'Submitter does not have a valid email.');
        }

        // Send plain text email
        try {
            Mail::raw($request->message, function ($mail) use ($recipientEmail, $report) {
                $mail->to($recipientEmail)
                    ->subject("Response to your report #{$report->id}");
            });
        } catch (\Throwable $e) {
            report($e);

            return redirect()->back()->withInput()->with('error', 'The email could not be sent. The mail server may have refused the address.');
        }

        return redirect()->back()->with('success', 'Email sent to the submitter successfully.');
    }

    public function resolve($id)
    {
        $report = Report::findOrFail($id);

        // Block if already resolved
        if ($report->status == 1) {
            return redirect()->back()->with('error', 'Report is already resolved.');
        }

        $report->status = 1;
        $report->save();

        return redirect()->back()->with('success', 'Report marked as resolved.');
    }
}
