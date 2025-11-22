<?php

namespace App\Http\Controllers;
use App\Models\NoteEntry;

use Illuminate\Http\Request;

class NoteController extends Controller
{
       public function index(Request $request)
    {
        return NoteEntry::where('user_id', 1)
            ->orderBy('entry_date', 'desc')
            ->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'required|string',
        ]);

        $validated['user_id'] = 1;
        $validated['entry_date'] = now();

        return NoteEntry::create($validated);
    }

    public function show($id)
    {
        return NoteEntry::findOrFail($id);
    }

   public function update(Request $request, $id)
    {
        $note = NoteEntry::findOrFail($id);

        if ($note->user_id !== 1) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
        ]);

        $note->update(array_filter($validated, fn($value) => $value !== null));
        
        return $note->fresh();
    }

    public function destroy($id)
    {
        $note = NoteEntry::findOrFail($id);

        if ($note->user_id !== 1) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $note->delete();
        return response()->noContent();
    }
}
