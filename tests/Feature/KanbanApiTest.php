<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Board;
use App\Models\Task;
use App\Models\Project;

class KanbanApiTest extends TestCase
{
    use RefreshDatabase; // I-reset ang database kada test para malinis

    /**
     * Test 1: Matagumpay na Registration at Token Generation
     */
    public function test_user_can_register_and_get_token()
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure(['access_token']);
    }

    /**
     * Test 2: Ang Project Creation ay dapat automatic gumawa ng Boards
     */
    public function test_creating_project_generates_default_boards()
    {
        // 1. Login muna (actingAs)
        $user = User::factory()->create();
        
        // 2. Mag-request ng Project Creation
        $response = $this->actingAs($user)->postJson('/api/projects', [
            'title' => 'Automated Project',
            'description' => 'Testing auto boards',
        ]);

        $response->assertStatus(201);

        // 3. Check kung nasa Database na ang Project
        $this->assertDatabaseHas('projects', ['title' => 'Automated Project']);

        // 4. Check kung nalikha ang 3 Boards (To Do, In Progress, Done)
        $projectID = $response->json('data.id');
        $this->assertDatabaseHas('boards', ['project_id' => $projectID, 'name' => 'To Do']);
        $this->assertDatabaseHas('boards', ['project_id' => $projectID, 'name' => 'In Progress']);
        $this->assertDatabaseHas('boards', ['project_id' => $projectID, 'name' => 'Done']);
    }

    /**
     * Test 3: Task Movement (Drag and Drop Logic)
     */
    public function test_user_can_move_task_between_boards()
    {
        // 1. Setup Data (User, Project, Boards, Task)
        $user = User::factory()->create();
        $project = Project::create([
            'title' => 'Kanban Pro', 
            'owner_id' => $user->id
        ]);
        
        // Manual creation ng boards para sigurado sa IDs
        $todoBoard = Board::create(['name' => 'To Do', 'project_id' => $project->id]);
        $doneBoard = Board::create(['name' => 'Done', 'project_id' => $project->id]);

        // Create Task sa 'To Do'
        $task = Task::create([
            'title' => 'Fix Bug',
            'board_id' => $todoBoard->id,
            'position' => 0
        ]);

        // 2. Act: Ilipat ang task papuntang 'Done' via API
        $response = $this->actingAs($user)->putJson("/api/tasks/{$task->id}/move", [
            'board_id' => $doneBoard->id,
            'position' => 0
        ]);

        // 3. Assert: Check kung success ang response
        $response->assertStatus(200);

        // 4. Database Check: Siguraduhing lumipat talaga siya sa Done Board
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'board_id' => $doneBoard->id // Dapat Done Board na ang ID nito
        ]);
    }

    /**
     * Test 4: Security Check (Bawal galawin ang project ng iba)
     */
    public function test_user_cannot_access_others_project()
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $project = Project::create(['title' => 'Secret', 'owner_id' => $owner->id]);

        // Subukan i-access ng Intruder ang project
        $response = $this->actingAs($intruder)->getJson("/api/projects/{$project->id}");

        // Dapat 403 Forbidden
        $response->assertStatus(403);
    }
}