<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReviewRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProcessRequestController extends Controller
{
    public function pending()
    {
        return view('admin.pending', [
            'requests' => ReviewRequest::open()->with(['student', 'category'])->oldest()->oldest('id')->get(),
        ]);
    }

    public function index()
    {
        return view('admin.requests', [
            'requests' => ReviewRequest::with(['student', 'category'])->latest()->latest('id')->get(),
        ]);
    }

    public function edit(ReviewRequest $reviewRequest)
    {
        if (! $reviewRequest->canBeProcessed()) {
            return $this->alreadyProcessed($reviewRequest);
        }

        ReviewRequest::whereKey($reviewRequest->id)->open()->update([
            'status' => ReviewRequest::IN_PROGRESS,
            'updated_at' => now(),
        ]);

        return view('admin.process', ['reviewRequest' => $reviewRequest->refresh()->load(['student', 'category'])]);
    }

    public function cancel(ReviewRequest $reviewRequest)
    {
        ReviewRequest::whereKey($reviewRequest->id)
            ->where('status', ReviewRequest::IN_PROGRESS)
            ->update(['status' => ReviewRequest::PENDING, 'updated_at' => now()]);

        return redirect()->route('admin.requests.pending');
    }

    public function update(Request $request, ReviewRequest $reviewRequest)
    {
        if (! $reviewRequest->canBeProcessed()) {
            return $this->alreadyProcessed($reviewRequest);
        }

        $data = $request->validate([
            'decision' => ['required', Rule::in([ReviewRequest::APPROVED, ReviewRequest::REJECTED])],
            'admin_remarks' => ['nullable', 'string', 'max:500', 'required_if:decision,'.ReviewRequest::REJECTED],
        ], [
            'decision.required' => 'Please choose Approve or Reject.',
            'decision.in' => 'Please choose Approve or Reject.',
            'admin_remarks.required_if' => 'Please give a reason when rejecting a request.',
            'admin_remarks.max' => 'Remarks must be 500 characters or fewer.',
        ]);

        $updated = ReviewRequest::whereKey($reviewRequest->id)->open()->update([
            'status' => $data['decision'],
            'admin_remarks' => $data['admin_remarks'] ?: null,
            'processed_by' => $request->user()->id,
            'processed_at' => now(),
            'updated_at' => now(),
        ]);

        if (! $updated) {
            return redirect()->route('admin.requests.pending')
                ->with('error', 'This request was already processed by someone else.');
        }

        $status = strtolower($data['decision']);

        return redirect()->route('admin.requests.pending')->with('success',
            "Request from {$reviewRequest->student->name} ({$reviewRequest->subject_code}) {$status}.");
    }

    private function alreadyProcessed(ReviewRequest $reviewRequest)
    {
        $status = strtolower($reviewRequest->status);

        return redirect()->route('admin.requests.pending')
            ->with('error', "This request has already been {$status}.");
    }
}