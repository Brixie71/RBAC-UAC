<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load(['levels', 'roleAssignment.role']);

        return view('home', [
            'user' => $user,
        ]);
    }
}
