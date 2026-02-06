<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /**
     * Store a newly created attachment
     */
    public function store(Request $request, Task $task)
    {
        Gate::authorize('view', $task);

        $request->validate([
            'file' => ['required', 'file', 'max:10240'], // 10MB max
        ]);

        $file = $request->file('file');
        $filename = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('attachments', $filename, 'public');

        $attachment = Attachment::create([
            'filename' => $filename,
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'task_id' => $task->id,
            'uploaded_by' => auth()->id(),
        ]);

        ActivityLog::log('attached', $task, auth()->user(), "Uploaded file '{$attachment->original_filename}' to task '{$task->title}'");

        if ($request->expectsJson()) {
            return response()->json($attachment->load('uploader'), 201);
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'File uploaded successfully.');
    }

    /**
     * Download the attachment
     */
    public function download(Attachment $attachment)
    {
        Gate::authorize('view', $attachment->task);

        if (!Storage::disk('public')->exists($attachment->file_path)) {
            abort(404, 'File not found');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_filename);
    }

    /**
     * Remove the specified attachment
     */
    public function destroy(Attachment $attachment)
    {
        $task = $attachment->task;
        
        // Only the uploader, task creator, or admin can delete
        if ($attachment->uploaded_by !== auth()->id() && 
            $task->created_by !== auth()->id() && 
            !auth()->user()->isAdmin()) {
            abort(403);
        }

        // Delete file from storage
        Storage::disk('public')->delete($attachment->file_path);

        ActivityLog::log('deleted', $attachment, auth()->user(), "Deleted attachment '{$attachment->original_filename}' from task '{$task->title}'");

        $attachment->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Attachment deleted successfully.'], 200);
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Attachment deleted successfully.');
    }
}
