<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

class RatingSeeder extends Seeder
{
    public function run(): void
    {
        // proyek 3 dan 6 sudah punya pemenang (lihat BidSeeder), proyek 7 sengaja belum dirating untuk demo
        $ratings = [
            [3, 5, 'Desain rapi dan revisi cepat. Sangat direkomendasikan.'],
            [6, 4, 'Sistem jalan baik, hanya telat 2 hari dari jadwal.'],
        ];

        foreach ($ratings as [$projectId, $score, $comment]) {
            $project = Project::with('winningBid')->find($projectId);

            $project->rating()->create([
                'client_id'    => $project->client_id,
                'developer_id' => $project->winningBid->developer_id,
                'score'        => $score,
                'comment'      => $comment,
            ]);
        }
    }
}
