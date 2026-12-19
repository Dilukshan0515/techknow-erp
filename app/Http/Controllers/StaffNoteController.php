<?php

namespace App\Http\Controllers;

use App\Models\StaffNote;
use Illuminate\Http\Request;

class StaffNoteController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:200']]);

        StaffNote::create(['user_id' => $request->user()->id, 'body' => $data['body']]);

        return back();
    }

    public function destroy(Request $request, StaffNote $note)
    {
        abort_unless($note->user_id === $request->user()->id || $request->user()->hasRole('Admin'), 403);

        $note->delete();

        return back();
    }
}
