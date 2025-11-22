<?php

namespace App\Http\Controllers;

use App\Models\JournalEntry;

use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        return JournalEntry::where('user_id', 1) 
            ->orderBy('entry_date', 'desc')
            ->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'required|string',
            'mood' => 'nullable|string',
            'tags' => 'nullable|array',
        ]);

        $validated['user_id'] = 1;
        $validated['entry_date'] = now();

        return JournalEntry::create($validated);
    }

    public function show($id)
    {
        return JournalEntry::findOrFail($id);
    }

   public function update(Request $request, $id)
    {
        $entry = JournalEntry::findOrFail($id);
        
        // Check ownership instead of using policy
        if ($entry->user_id !== 1) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'mood' => 'nullable|string',
            'tags' => 'nullable|array',
        ]);

        $entry->update($validated);
        return $entry;
    }

    public function destroy($id)
    {
        $entry = JournalEntry::findOrFail($id);
        
        // Check ownership instead of using policy
        if ($entry->user_id !== 1) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $entry->delete();
        return response()->noContent();
    }
}
