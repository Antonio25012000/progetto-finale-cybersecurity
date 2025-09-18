<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index() {
        $hashLength = strlen(auth()->user()->password ?? '');
        return view('profile.index', compact('hashLength'));
    }

    public function edit() {
        return view('profile.edit');
    }

    public function update(Request $request) {
        $user = Auth::user();

        // Nessuna validazione per simulare vulnerabilità
        $user->update($request->only(['name', 'email', 'password']));

        return redirect()->route('profile.index')->with('success', 'Profile Updated');
    }
} 
