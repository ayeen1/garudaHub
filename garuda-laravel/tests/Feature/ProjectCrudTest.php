<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'title'       => 'Judul Baru',
            'category_id' => 1,
            'description' => 'Deskripsi baru',
            'budget_min'  => 1000000,
            'budget_max'  => 2000000,
            'deadline'    => now()->addMonth()->format('Y-m-d'),
        ], $ubah);
    }

    public function test_pemilik_bisa_membuka_form_ubah(): void
    {
        $project = Project::find(1);

        $this->actingAs($project->client)
            ->get(route('projects.edit', $project))
            ->assertOk()
            ->assertSee($project->title);
    }

    public function test_pemilik_bisa_mengubah_proyek(): void
    {
        $project = Project::find(1);

        $this->actingAs($project->client)
            ->put(route('projects.update', $project), $this->dataValid())
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('projects', ['id' => 1, 'title' => 'Judul Baru']);
    }

    public function test_ubah_dengan_data_tidak_valid_ditolak(): void
    {
        $project = Project::find(1);

        $this->actingAs($project->client)
            ->put(route('projects.update', $project), $this->dataValid(['title' => '', 'budget_max' => 1]))
            ->assertSessionHasErrors(['title', 'budget_max']);
    }

    public function test_klien_lain_tidak_bisa_mengubah_atau_menghapus(): void
    {
        $project = Project::find(1);
        $klienLain = User::where('role', 'client')->where('id', '!=', $project->client_id)->first();

        $this->actingAs($klienLain)
            ->put(route('projects.update', $project), $this->dataValid())
            ->assertForbidden();

        $this->actingAs($klienLain)
            ->delete(route('projects.destroy', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => 1]);
    }

    public function test_proyek_yang_sudah_ada_pemenang_tidak_bisa_diubah(): void
    {
        $project = Project::find(3);

        $this->actingAs($project->client)
            ->put(route('projects.update', $project), $this->dataValid());

        $this->assertDatabaseMissing('projects', ['id' => 3, 'title' => 'Judul Baru']);
    }

    public function test_pemilik_bisa_menghapus_proyek_beserta_penawarannya(): void
    {
        $project = Project::find(1);

        $this->actingAs($project->client)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('projects', ['id' => 1]);
        $this->assertDatabaseMissing('bids', ['project_id' => 1]);
    }
}
