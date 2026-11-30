<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function proyekTanpaRating(): Project
    {
        // proyek 7 punya pemenang tapi belum dirating (lihat RatingSeeder)
        return Project::with('winningBid')->find(7);
    }

    public function test_klien_pemilik_bisa_memberi_rating(): void
    {
        $project = $this->proyekTanpaRating();

        $this->actingAs($project->client)
            ->post(route('ratings.store', $project), ['score' => 4, 'comment' => 'Bagus'])
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('ratings', [
            'project_id'   => $project->id,
            'developer_id' => $project->winningBid->developer_id,
            'score'        => 4,
        ]);
    }

    public function test_skor_di_luar_1_sampai_5_ditolak(): void
    {
        $project = $this->proyekTanpaRating();

        $this->actingAs($project->client)
            ->post(route('ratings.store', $project), ['score' => 9])
            ->assertSessionHasErrors('score');

        $this->assertDatabaseMissing('ratings', ['project_id' => $project->id]);
    }

    public function test_klien_lain_tidak_bisa_merating_proyek_orang(): void
    {
        $project = $this->proyekTanpaRating();
        $klienLain = User::where('role', 'client')->where('id', '!=', $project->client_id)->first();

        $this->actingAs($klienLain)
            ->post(route('ratings.store', $project), ['score' => 1])
            ->assertForbidden();
    }

    public function test_developer_tidak_bisa_memberi_rating(): void
    {
        $project = $this->proyekTanpaRating();

        $this->actingAs($project->winningBid->developer)
            ->post(route('ratings.store', $project), ['score' => 5])
            ->assertForbidden();
    }

    public function test_rating_hanya_sekali_per_proyek(): void
    {
        $project = Project::find(3); // sudah dirating di seeder

        $this->actingAs($project->client)
            ->post(route('ratings.store', $project), ['score' => 1]);

        $this->assertDatabaseCount('ratings', 2);
    }

    public function test_proyek_tanpa_pemenang_tidak_bisa_dirating(): void
    {
        $project = Project::whereNull('winning_bid_id')->first();

        $this->actingAs($project->client)
            ->post(route('ratings.store', $project), ['score' => 5]);

        $this->assertDatabaseMissing('ratings', ['project_id' => $project->id]);
    }

    public function test_ulasan_berisi_script_tampil_sebagai_teks(): void
    {
        $project = $this->proyekTanpaRating();

        $this->actingAs($project->client)
            ->post(route('ratings.store', $project), ['score' => 5, 'comment' => '<script>alert(1)</script>']);

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
