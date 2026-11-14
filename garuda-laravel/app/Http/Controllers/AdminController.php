<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function index()
    {
        $users = User::withCount(['projects', 'bids'])->orderBy('name')->get();

        $projects = Project::with(['client', 'category'])
            ->withCount('bids')
            ->latest('id')
            ->get();

        return view('admin.index', compact('users', 'projects'));
    }

    public function updateRole(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403, 'Tidak bisa mengubah peran akun sendiri.');

        $data = $request->validate([
            'role' => ['required', Rule::in(['client', 'developer', 'admin'])],
        ]);

        $user->update(['role' => $data['role']]);

        return back()->with('ok', "Peran {$user->name} diubah menjadi {$user->role}.");
    }

    public function destroyUser(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403, 'Tidak bisa menghapus akun sendiri.');

        DB::transaction(function () use ($user) {
            Project::whereIn('winning_bid_id', $user->bids()->pluck('id'))
                ->update(['winning_bid_id' => null, 'status' => 'open']);

            $user->delete();
        });

        return back()->with('ok', "User {$user->name} dihapus.");
    }

    public function destroyProject(Project $project)
    {
        $project->delete();

        return back()->with('ok', "Proyek \"{$project->title}\" dihapus.");
    }
}
