<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeadLetterJob;
use Illuminate\Http\Request;

class DeadLetterJobController extends Controller
{
    public function index()
    {
        return response()->json(DeadLetterJob::latest('failed_at')->get());
    }

    public function retry(DeadLetterJob $job)
    {
        if ($job->status === 'resolved') {
            return response()->json(['message' => 'Job already resolved.'], 409);
        }

        // In production: re-dispatch the job to the queue
        // Here: increment attempts and set retrying status
        $job->update([
            'status'   => $job->attempts >= 5 ? 'failed' : 'retrying',
            'attempts' => $job->attempts + 1,
        ]);

        return response()->json(['message' => 'Job queued for retry.', 'job' => $job]);
    }

    public function destroy(DeadLetterJob $job)
    {
        $job->delete();
        return response()->json(['message' => 'Dead letter job deleted.']);
    }

    public function resolve(DeadLetterJob $job)
    {
        $job->update(['status' => 'resolved', 'resolved_at' => now()]);
        return response()->json(['message' => 'Job marked as resolved.', 'job' => $job]);
    }
}
