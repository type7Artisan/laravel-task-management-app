<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\Project;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function __construct(
        protected TaskService $taskService
    ) {}

    /**
     * Display a listing of tasks
     */
    public function index(Request $request)
    {
        $query = Task::with(['project', 'creator', 'assignedUsers']);

        // Filter by project
        if ($request->has('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by priority
        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        // Filter by assigned user
        if ($request->has('assigned_to')) {
            $query->whereHas('assignedUsers', function ($q) use ($request) {
                $q->where('user_id', $request->assigned_to);
            });
        }

        // Search
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        // For non-admins, filter by access
        if (!auth()->user()->isAdmin()) {
            $query->where(function ($q) {
                $q->where('created_by', auth()->id())
                  ->orWhereHas('assignedUsers', function ($q) {
                      $q->where('user_id', auth()->id());
                  })
                  ->orWhereHas('project.members', function ($q) {
                      $q->where('user_id', auth()->id());
                  });
            });
        }

        $tasks = $query->latest()->paginate(15);

        if ($request->expectsJson()) {
            return response()->json($tasks);
        }

        return view('tasks.index', compact('tasks'));
    }

    /**
     * Show the form for creating a new task
     */
    public function create(Request $request)
    {
        Gate::authorize('create', Task::class);

        $project = null;
        if ($request->has('project_id')) {
            $project = Project::findOrFail($request->project_id);
            Gate::authorize('view', $project);
        }

        $projects = Project::where(function ($q) {
            if (!auth()->user()->isAdmin()) {
                $q->where('created_by', auth()->id())
                  ->orWhereHas('members', function ($q) {
                      $q->where('user_id', auth()->id());
                  });
            }
        })->get();

        $users = \App\Models\User::all();

        return view('tasks.create', compact('projects', 'users', 'project'));
    }

    /**
     * Store a newly created task
     */
    public function store(StoreTaskRequest $request)
    {
        $project = Project::findOrFail($request->project_id);
        Gate::authorize('view', $project);

        $task = $this->taskService->create($request->validated(), auth()->user());

        if ($request->expectsJson()) {
            return response()->json($task, 201);
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Task created successfully.');
    }

    /**
     * Display the specified task
     */
    public function show(Task $task)
    {
        Gate::authorize('view', $task);

        $task->load([
            'project.members',
            'creator',
            'assignedUsers',
            'comments.user',
            'attachments.uploader'
        ]);

        if (request()->expectsJson()) {
            return response()->json($task);
        }

        return view('tasks.show', compact('task'));
    }

    /**
     * Show the form for editing the specified task
     */
    public function edit(Task $task)
    {
        Gate::authorize('update', $task);

        $projects = Project::where(function ($q) {
            if (!auth()->user()->isAdmin()) {
                $q->where('created_by', auth()->id())
                  ->orWhereHas('members', function ($q) {
                      $q->where('user_id', auth()->id());
                  });
            }
        })->get();

        $users = \App\Models\User::all();
        $task->load('assignedUsers');

        return view('tasks.edit', compact('task', 'projects', 'users'));
    }

    /**
     * Update the specified task
     */
    public function update(UpdateTaskRequest $request, Task $task)
    {
        Gate::authorize('update', $task);

        $task = $this->taskService->update($task, $request->validated(), auth()->user());

        if ($request->expectsJson()) {
            return response()->json($task);
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Task updated successfully.');
    }

    /**
     * Remove the specified task
     */
    public function destroy(Task $task)
    {
        Gate::authorize('delete', $task);

        $this->taskService->delete($task, auth()->user());

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Task deleted successfully.'], 200);
        }

        return redirect()->route('tasks.index')
            ->with('success', 'Task deleted successfully.');
    }
}
