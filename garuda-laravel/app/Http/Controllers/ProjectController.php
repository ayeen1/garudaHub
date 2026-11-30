<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Models\Category;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('q', ''));

        $projects = Project::with(['client', 'category'])
            ->withCount('bids')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    // 252410102083 - Narendra Wisnu Mahaputra | Anti SQL Injection: $cari tidak disambung ke teks SQL, tapi dikirim terpisah sebagai parameter binding (prepared statement)
                    $q->where('title', 'like', "%{$cari}%")
                      ->orWhereHas('category', fn ($k) => $k->where('name', 'like', "%{$cari}%"));
                });
            })
            ->latest('id')
            ->get();

        return view('projects.index', compact('projects', 'cari'));
    }

    public function show(Project $project)
    {
        $project->load([
            'client',
            'category',
            'winningBid.developer',
            'rating',
            'bids' => fn ($q) => $q->with(['developer' => fn ($d) => $d
                ->withAvg('ratingsReceived', 'score')
                ->withCount('ratingsReceived')])
                ->orderBy('price'),
        ]);

        return view('projects.show', compact('project'));
    }


    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('projects.create', compact('categories'));
    }

    public function store(StoreProjectRequest $request)
    {
        $project = $request->user()->projects()->create($request->validated());

        return redirect()->route('projects.show', $project)
            ->with('ok', 'Proyek berhasil dipasang.');
    }

    public function edit(Request $request, Project $project)
    {
        $this->pastikanPemilik($request, $project);

        if ($project->winning_bid_id !== null) {
            return redirect()->route('projects.show', $project)
                ->with('err', 'Proyek yang sudah ada pemenangnya tidak bisa diubah.');
        }

        $categories = Category::orderBy('name')->get();

        return view('projects.edit', compact('project', 'categories'));
    }

    public function update(StoreProjectRequest $request, Project $project)
    {
        $this->pastikanPemilik($request, $project);

        if ($project->winning_bid_id !== null) {
            return redirect()->route('projects.show', $project)
                ->with('err', 'Proyek yang sudah ada pemenangnya tidak bisa diubah.');
        }

        // hanya kolom yang lolos validasi yang disimpan (client_id, status, winning_bid_id tidak bisa disusupkan)
        $project->update($request->validated());

        return redirect()->route('projects.show', $project)
            ->with('ok', 'Proyek berhasil diperbarui.');
    }

    public function destroy(Request $request, Project $project)
    {
        $this->pastikanPemilik($request, $project);

        // penawaran dan rating ikut terhapus lewat cascadeOnDelete di migration
        $project->delete();

        return redirect()->route('dashboard')
            ->with('ok', 'Proyek berhasil dihapus.');
    }

    private function pastikanPemilik(Request $request, Project $project): void
    {
        abort_if($project->client_id !== $request->user()->id, 403, 'Ini bukan proyek kamu.');
    }
}
