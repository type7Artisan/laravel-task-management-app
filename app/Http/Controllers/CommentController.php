<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Task;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    /**
     * Store a newly created comment
     */
    public function store(StoreCommentRequest $request)
    {
        $task = Task::findOrFail($request->task_id);
        Gate::authorize('view', $task);

        $comment = Comment::create([
            'body' => $request->body,
            'task_id' => $task->id,
            'user_id' => auth()->id(),
        ]);

        ActivityLog::log('commented', $task, auth()->user(), "Added a comment to task '{$task->title}'");

        if ($request->expectsJson()) {
            return response()->json($comment->load('user'), 201);
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Comment added successfully.');
    }

    /**
     * Update the specified comment
     */
    public function update(Request $request, Comment $comment)
    {
        // Only the comment author can update
        if ($comment->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $comment->update(['body' => $request->body]);

        if ($request->expectsJson()) {
            return response()->json($comment->load('user'));
        }

        return redirect()->route('tasks.show', $comment->task)
            ->with('success', 'Comment updated successfully.');
    }

    /**
     * Remove the specified comment
     */
    public function destroy(Comment $comment)
    {
        // Only the comment author or admin can delete
        if ($comment->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            abort(403);
        }

        $task = $comment->task;
        $comment->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Comment deleted successfully.'], 200);
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Comment deleted successfully.');
    }
}
