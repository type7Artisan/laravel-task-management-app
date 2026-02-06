<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    /**
     * Create a new project
     */
    public function create(array $data, User $user): Project
    {
        return DB::transaction(function () use ($data, $user) {
            $project = Project::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'active',
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'created_by' => $user->id,
            ]);

            // Add creator as owner
            $project->members()->attach($user->id, ['role' => 'owner']);

            // Add other members if provided
            if (isset($data['members']) && is_array($data['members'])) {
                $members = array_filter($data['members'], fn($id) => $id != $user->id);
                if (!empty($members)) {
                    $project->members()->attach($members, ['role' => 'member']);
                }
            }

            ActivityLog::log('created', $project, $user, "Project '{$project->name}' was created");

            return $project->load('members', 'creator');
        });
    }

    /**
     * Update a project
     */
    public function update(Project $project, array $data, User $user): Project
    {
        return DB::transaction(function () use ($project, $data, $user) {
            $oldData = $project->toArray();
            
            $project->update([
                'name' => $data['name'] ?? $project->name,
                'description' => $data['description'] ?? $project->description,
                'status' => $data['status'] ?? $project->status,
                'start_date' => $data['start_date'] ?? $project->start_date,
                'end_date' => $data['end_date'] ?? $project->end_date,
            ]);

            // Update members if provided
            if (isset($data['members']) && is_array($data['members'])) {
                $project->members()->sync($data['members']);
            }

            $changes = array_diff_assoc($project->toArray(), $oldData);
            ActivityLog::log('updated', $project, $user, "Project '{$project->name}' was updated", $changes);

            return $project->load('members', 'creator');
        });
    }

    /**
     * Delete a project
     */
    public function delete(Project $project, User $user): bool
    {
        return DB::transaction(function () use ($project, $user) {
            ActivityLog::log('deleted', $project, $user, "Project '{$project->name}' was deleted");
            
            return $project->delete();
        });
    }
}
