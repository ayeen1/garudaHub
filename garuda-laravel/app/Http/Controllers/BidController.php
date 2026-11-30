<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBidRequest;
use App\Models\Bid;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BidController extends Controller
{
    public function store(StoreBidRequest $request, Project $project)
    {
        if (! $project->isOpen()) {
            return back()->with('err', 'Lelang proyek ini sudah ditutup.');
        }

        $sudahBid = $project->bids()
            ->where('developer_id', $request->user()->id)
            ->exists();

        if ($sudahBid) {
            return back()->with('err', 'Kamu sudah mengajukan penawaran untuk proyek ini.');
        }

        $project->bids()->create([
            ...$request->validated(),
            'developer_id' => $request->user()->id,
        ]);

        return redirect()->route('projects.show', $project)
            ->with('ok', 'Penawaran berhasil dikirim.');
    }

    public function pick(Request $request, Project $project, Bid $bid)
    {
        abort_if($project->client_id !== $request->user()->id, 403, 'Ini bukan proyek kamu.');

        $berhasil = DB::transaction(function () use ($project, $bid) {
            $terkunci = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();

            if ($terkunci->winning_bid_id !== null) {
                return false;
            }

            $terkunci->update([
                'winning_bid_id' => $bid->id,
                'status'         => 'awarded',
            ]);

            return true;
        });

        if (! $berhasil) {
            return back()->with('err', 'Pemenang proyek ini sudah dipilih.');
        }

        return redirect()->route('projects.show', $project)
            ->with('ok', 'Pemenang berhasil dipilih.');
    }
}
