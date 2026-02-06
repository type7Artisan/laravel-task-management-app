<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function __construct(
        protected ProjectService $projectService
    ) {}

    /**
     * Display a listing of projects
     */
    public function index(Request $request)
    {
        $query = Project::with(['creator', 'members', 'tasks']);

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search by name
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // For non-admins, only show projects they're part of
        if (!auth()->user()->isAdmin()) {
            $query->where(function ($q) {
                $q->where('created_by', auth()->id())
                  ->orWhereHas('members', function ($q) {
                      $q->where('user_id', auth()->id());
                  });
            });
        }

        $projects = $query->latest()->paginate(15);

        if ($request->expectsJson()) {
            return response()->json($projects);
        }

        return view('projects.index', compact('projects'));
    }

    /**
     * Show the form for creating a new project
     */
    public function create()
    {
        Gate::authorize('create', Project::class);
        
        $users = \App\Models\User::where('id', '!=', auth()->id())->get();
        
        return view('projects.create', compact('users'));
    }

    /**
     * Store a newly created project
     */
    public function store(StoreProjectRequest $request)
    {
        $project = $this->projectService->create($request->validated(), auth()->user());

        if ($request->expectsJson()) {
            return response()->json($project, 201);
        }

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project created successfully.');
    }

    /**
     * Display the specified project
     */
    public function show(Project $project)
    {
        Gate::authorize('view', $project);

        $project->load(['creator', 'members', 'tasks.assignedUsers', 'tasks.creator']);

        if (request()->expectsJson()) {
            return response()->json($project);
        }

        return view('projects.show', compact('project'));
    }

    /**
     * Show the form for editing the specified project
     */
    public function edit(Project $project)
    {
        Gate::authorize('update', $project);

        $users = \App\Models\User::where('id', '!=', auth()->id())->get();
        $project->load('members');

        return view('projects.edit', compact('project', 'users'));
    }

    /**
     * Update the specified project
     */
    public function update(UpdateProjectRequest $request, Project $project)
    {
        Gate::authorize('update', $project);

        $project = $this->projectService->update($project, $request->validated(), auth()->user());

        if ($request->expectsJson()) {
            return response()->json($project);
        }

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project updated successfully.');
    }

    /**
     * Remove the specified project
     */
    public function destroy(Project $project)
    {
        Gate::authorize('delete', $project);

        $this->projectService->delete($project, auth()->user());

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Project deleted successfully.'], 200);
        }

        return redirect()->route('projects.index')
            ->with('success', 'Project deleted successfully.');
    }
}
