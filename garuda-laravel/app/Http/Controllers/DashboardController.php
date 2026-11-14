<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return redirect()->route('projects.index');
        }

        $projects = $user->projects()
            ->with(['category', 'winningBid.developer'])
            ->withCount('bids')
            ->latest('id')
            ->get();

        $bids = $user->bids()
            ->with('project.client')
            ->latest('id')
            ->get();

        return view('dashboard', compact('user', 'projects', 'bids'));
    }
}
