<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->first();
        $manager = User::where('email', 'manager@example.com')->first();
        $members = User::where('role', 'team_member')->get();

        // Create projects
        $project1 = Project::create([
            'name' => 'Website Redesign',
            'description' => 'Complete redesign of the company website with modern UI/UX',
            'status' => 'active',
            'start_date' => now()->subDays(30),
            'end_date' => now()->addDays(60),
            'created_by' => $manager->id,
        ]);

        $project1->members()->attach([$manager->id, $members[0]->id, $members[1]->id]);

        $project2 = Project::create([
            'name' => 'Mobile App Development',
            'description' => 'Develop a new mobile application for iOS and Android',
            'status' => 'active',
            'start_date' => now()->subDays(15),
            'end_date' => now()->addDays(90),
            'created_by' => $admin->id,
        ]);

        $project2->members()->attach([$admin->id, $members[0]->id, $members[2]->id]);

        // Create tasks for project 1
        $task1 = Task::create([
            'title' => 'Design Homepage',
            'description' => 'Create modern and responsive homepage design',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => now()->addDays(7),
            'project_id' => $project1->id,
            'created_by' => $manager->id,
        ]);
        $task1->assignedUsers()->attach($members[0]->id);

        $task2 = Task::create([
            'title' => 'Implement User Authentication',
            'description' => 'Set up user login and registration system',
            'status' => 'pending',
            'priority' => 'urgent',
            'due_date' => now()->addDays(3),
            'project_id' => $project1->id,
            'created_by' => $manager->id,
        ]);
        $task2->assignedUsers()->attach([$members[0]->id, $members[1]->id]);

        // Create tasks for project 2
        $task3 = Task::create([
            'title' => 'Setup Development Environment',
            'description' => 'Configure development tools and environments',
            'status' => 'completed',
            'priority' => 'medium',
            'due_date' => now()->subDays(5),
            'project_id' => $project2->id,
            'created_by' => $admin->id,
        ]);
        $task3->assignedUsers()->attach($members[0]->id);

        $task4 = Task::create([
            'title' => 'API Integration',
            'description' => 'Integrate third-party APIs for payment processing',
            'status' => 'in_review',
            'priority' => 'high',
            'due_date' => now()->addDays(14),
            'project_id' => $project2->id,
            'created_by' => $admin->id,
        ]);
        $task4->assignedUsers()->attach($members[2]->id);
    }
}
