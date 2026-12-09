<?php

namespace App\Http\Controllers;

use App\Models\JournalAction;

class JournalController extends Controller
{
    public function index()
    {
        return view('pages.admin.journal-actions', [
            'actions' => JournalAction::with('user')->latest()->paginate(30),
        ]);
    }
}
