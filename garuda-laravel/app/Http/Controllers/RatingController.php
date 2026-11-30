<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRatingRequest;
use App\Models\Project;

class RatingController extends Controller
{
    public function store(StoreRatingRequest $request, Project $project)
    {
        abort_if($project->client_id !== $request->user()->id, 403, 'Ini bukan proyek kamu.');

        if ($project->winningBid === null) {
            return back()->with('err', 'Pilih pemenang dulu sebelum memberi rating.');
        }

        if ($project->rating()->exists()) {
            return back()->with('err', 'Developer proyek ini sudah kamu beri rating.');
        }

        // developer_id diambil dari pemenang di database, bukan dari input form,
        // jadi klien tidak bisa memberi rating ke developer lain lewat form palsu
        $project->rating()->create([
            ...$request->validated(),
            'client_id'    => $request->user()->id,
            'developer_id' => $project->winningBid->developer_id,
        ]);

        return redirect()->route('projects.show', $project)
            ->with('ok', 'Terima kasih, rating developer tersimpan.');
    }
}
