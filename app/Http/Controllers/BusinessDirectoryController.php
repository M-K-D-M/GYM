<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use Illuminate\View\View;

class BusinessDirectoryController extends Controller
{
    public function index(): View
    {
        $gyms = Gym::query()
            ->whereHas('members')
            ->withCount('members')
            ->orderBy('name')
            ->get();

        return view('business-directory.index', compact('gyms'));
    }
}
