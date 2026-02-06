<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display the dashboard
     */
    public function index()
    {
        $user = auth()->user();

        // Statistics
        $stats = [
            'total_projects' => $this->getTotalProjects($user),
            'total_tasks' => $this->getTotalTasks($user),
            'pending_tasks' => $this->getPendingTasks($user),
            'overdue_tasks' => $this->getOverdueTasks($user),
            'completed_tasks' => $this->getCompletedTasks($user),
        ];

        // Recent tasks
        $recentTasks = $this->getRecentTasks($user);

        // Tasks by status
        $tasksByStatus = $this->getTasksByStatus($user);

        // Recent activity
        $recentActivity = $this->getRecentActivity($user);

        // Projects
        $projects = $this->getUserProjects($user);

        if (request()->expectsJson()) {
            return response()->json([
                'stats' => $stats,
                'recent_tasks' => $recentTasks,
                'tasks_by_status' => $tasksByStatus,
                'recent_activity' => $recentActivity,
                'projects' => $projects,
            ]);
        }

        return view('dashboard.index', compact('stats', 'recentTasks', 'tasksByStatus', 'recentActivity', 'projects'));
    }

    private function getTotalProjects(User $user): int
    {
        if ($user->isAdmin()) {
            return Project::count();
        }
        return Project::where('created_by', $user->id)
            ->orWhereHas('members', fn($q) => $q->where('user_id', $user->id))
            ->count();
    }

    private function getTotalTasks(User $user): int
    {
        return $this->getTasksQuery($user)->count();
    }

    private function getPendingTasks(User $user): int
    {
        return $this->getTasksQuery($user)->where('status', 'pending')->count();
    }

    private function getOverdueTasks(User $user): int
    {
        return $this->getTasksQuery($user)->overdue()->count();
    }

    private function getCompletedTasks(User $user): int
    {
        return $this->getTasksQuery($user)->where('status', 'completed')->count();
    }

    private function getTasksQuery(User $user)
    {
        $query = Task::query();
        
        if (!$user->isAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                  ->orWhereHas('assignedUsers', fn($q) => $q->where('user_id', $user->id))
                  ->orWhereHas('project.members', fn($q) => $q->where('user_id', $user->id));
            });
        }
        
        return $query;
    }

    private function getRecentTasks(User $user, int $limit = 10)
    {
        return $this->getTasksQuery($user)
            ->with(['project', 'assignedUsers', 'creator'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    private function getTasksByStatus(User $user): array
    {
        return $this->getTasksQuery($user)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }

    private function getRecentActivity(User $user, int $limit = 10)
    {
        $query = \App\Models\ActivityLog::with('user')
            ->latest()
            ->limit($limit);

        if (!$user->isAdmin()) {
            // Filter activity for user's projects and tasks
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhereHasMorph('model', [Task::class], function ($q) use ($user) {
                      $q->where('created_by', $user->id)
                        ->orWhereHas('assignedUsers', fn($q) => $q->where('user_id', $user->id))
                        ->orWhereHas('project.members', fn($q) => $q->where('user_id', $user->id));
                  })
                  ->orWhereHasMorph('model', [Project::class], function ($q) use ($user) {
                      $q->where('created_by', $user->id)
                        ->orWhereHas('members', fn($q) => $q->where('user_id', $user->id));
                  });
            });
        }

        return $query->get();
    }

    private function getUserProjects(User $user, int $limit = 5)
    {
        $query = Project::with(['creator', 'members', 'tasks']);

        if (!$user->isAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                  ->orWhereHas('members', fn($q) => $q->where('user_id', $user->id));
            });
        }

        return $query->latest()->limit($limit)->get();
    }
}
