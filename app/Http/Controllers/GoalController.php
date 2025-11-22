<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use App\Models\GoalUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GoalController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Get all goals with statistics
     * GET /api/goals
     */
    public function index()
    {
        try {
            $user = Auth::user();
            $goals = $user->goals()
                ->orderBy('end_date', 'asc')
                ->get();

            // Calculate statistics
            $stats = $this->calculateStatistics($goals);

            return response()->json([
                'success' => true,
                'data' => $goals,
                'statistics' => $stats,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching goals',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create new goal
     * POST /api/goals
     */
    public function store(Request $request)
    {
        try {
            // Validate input
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'category' => 'required|string|max:50',
                'description' => 'nullable|string|max:1000',
                'type' => 'required|in:Automatic,Manual,Semi-Automatic',
                'metric' => 'nullable|string|max:50',
                'target_value' => 'required|numeric|min:0.01',
                'start_value' => 'nullable|numeric|min:0',
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after:start_date',
                'frequency' => 'nullable|string|in:Daily,Weekly,Monthly,Yearly',
                'reminders_enabled' => 'boolean',
            ]);

            // Begin transaction
            DB::beginTransaction();

            // Create goal
            $goal = Auth::user()->goals()->create([
                'title' => $validated['title'],
                'category' => $validated['category'],
                'description' => $validated['description'] ?? null,
                'type' => $validated['type'],
                'metric' => $validated['metric'] ?? null,
                'target_value' => $validated['target_value'],
                'start_value' => $validated['start_value'] ?? 0,
                'current_value' => $validated['start_value'] ?? 0,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'frequency' => $validated['frequency'] ?? null,
                'reminders_enabled' => $validated['reminders_enabled'] ?? false,
                'status' => 'ongoing',
                'deadline' => Carbon::parse($validated['end_date'])->format('M d, Y'),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Goal created successfully',
                'data' => $goal,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error creating goal',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get single goal with all details
     * GET /api/goals/{id}
     */
    public function show(Goal $goal)
    {
        try {
            // Check authorization
            if (Auth::user()->id !== $goal->user_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            // Load relationships
            $goal->load('updates');

            // Calculate additional metrics
            $goalData = $goal->toArray();
            $goalData['progress_percentage'] = $goal->progress_percentage;
            $goalData['remaining_value'] = max(0, $goal->target_value - $goal->current_value);
            $goalData['days_remaining'] = Carbon::parse($goal->end_date)->diffInDays(now(), false);
            $goalData['total_updates'] = $goal->updates->count();

            return response()->json([
                'success' => true,
                'data' => $goalData,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching goal',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update goal
     * PUT /api/goals/{id}
     */
    public function update(Request $request, Goal $goal)
    {
        try {
            // Check authorization
            if (Auth::user()->id !== $goal->user_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            // Validate input
            $validated = $request->validate([
                'title' => 'sometimes|string|max:255',
                'category' => 'sometimes|string|max:50',
                'description' => 'sometimes|nullable|string|max:1000',
                'type' => 'sometimes|in:Automatic,Manual,Semi-Automatic',
                'metric' => 'sometimes|nullable|string|max:50',
                'target_value' => 'sometimes|numeric|min:0.01',
                'start_date' => 'sometimes|date',
                'end_date' => 'sometimes|date',
                'frequency' => 'sometimes|nullable|string|in:Daily,Weekly,Monthly,Yearly',
                'reminders_enabled' => 'sometimes|boolean',
                'status' => 'sometimes|in:ongoing,completed,paused',
            ]);

            DB::beginTransaction();

            // Update deadline if end_date changes
            if (isset($validated['end_date'])) {
                $validated['deadline'] = Carbon::parse($validated['end_date'])->format('M d, Y');
            }

            // Update goal
            $goal->update($validated);

            // Check if goal should be marked as completed
            if ($goal->current_value >= $goal->target_value && $goal->status !== 'completed') {
                $goal->update(['status' => 'completed']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Goal updated successfully',
                'data' => $goal,
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating goal',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete goal
     * DELETE /api/goals/{id}
     */
    public function destroy(Goal $goal)
    {
        try {
            // Check authorization
            if (Auth::user()->id !== $goal->user_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            DB::beginTransaction();

            // Delete related updates
            $goal->updates()->delete();

            // Soft delete goal
            $goal->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Goal deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error deleting goal',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update goal progress
     * POST /api/goals/{id}/progress
     */
    public function updateProgress(Request $request, Goal $goal)
    {
        try {
            // Check authorization
            if (Auth::user()->id !== $goal->user_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            // Validate input
            $validated = $request->validate([
                'value' => 'required|numeric|min:0',
                'notes' => 'nullable|string|max:500',
            ]);

            DB::beginTransaction();

            // Determine if increment or set value
            $newValue = $validated['value'];

            // Create update record
            GoalUpdate::create([
                'goal_id' => $goal->id,
                'value' => $newValue,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Update current value
            $goal->update(['current_value' => $newValue]);

            // Auto-complete if reached target
            if ($goal->current_value >= $goal->target_value && $goal->status !== 'completed') {
                $goal->update(['status' => 'completed']);
            }

            // Check if exceeded target
            if ($goal->current_value > $goal->target_value && $goal->type === 'automatic') {
                // Keep it at target to prevent over-accumulation
                $goal->update(['current_value' => $goal->target_value]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Progress updated successfully',
                'data' => [
                    'goal' => $goal,
                    'progress_percentage' => $goal->progress_percentage,
                    'remaining_value' => max(0, $goal->target_value - $goal->current_value),
                    'is_completed' => $goal->status === 'completed',
                ],
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating progress',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get upcoming deadlines
     * GET /api/goals-upcoming-deadlines
     */
    public function upcomingDeadlines()
    {
        try {
            $deadlines = Auth::user()->goals()
                ->where('status', '!=', 'completed')
                ->whereDate('end_date', '>=', now())
                ->orderBy('end_date', 'asc')
                ->select('id', 'title', 'deadline', 'status', 'type', 'current_value', 'target_value', 'end_date')
                ->take(10)
                ->get()
                ->map(function ($goal) {
                    return [
                        'id' => $goal->id,
                        'title' => $goal->title,
                        'deadline' => $goal->deadline,
                        'days_remaining' => Carbon::parse($goal->end_date)->diffInDays(now(), false),
                        'status' => $goal->status,
                        'type' => $goal->type,
                        'progress_percentage' => $goal->progress_percentage,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $deadlines,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching deadlines',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get goals by category
     * GET /api/goals-by-category/{category}
     */
    public function byCategory($category)
    {
        try {
            $goals = Auth::user()->goals()
                ->where('category', $category)
                ->orderBy('end_date', 'asc')
                ->get();

            if ($goals->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'message' => 'No goals found for this category',
                ], 200);
            }

            return response()->json([
                'success' => true,
                'category' => $category,
                'count' => $goals->count(),
                'data' => $goals,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching goals by category',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get detailed statistics
     * GET /api/goals-statistics
     */
    public function statistics()
    {
        try {
            $user = Auth::user();
            $goals = $user->goals()->get();

            // Calculate all statistics
            $stats = $this->calculateStatistics($goals);

            // Additional detailed metrics
            $stats['completion_rate'] = $goals->count() > 0 
                ? round(($stats['completed_goals'] / $goals->count()) * 100, 2) 
                : 0;

            $stats['by_category'] = $goals->groupBy('category')
                ->map(function ($group) {
                    return [
                        'total' => $group->count(),
                        'completed' => $group->where('status', 'completed')->count(),
                        'ongoing' => $group->where('status', 'ongoing')->count(),
                    ];
                });

            $stats['by_type'] = $goals->groupBy('type')
                ->map(function ($group) {
                    return [
                        'total' => $group->count(),
                        'completed' => $group->where('status', 'completed')->count(),
                    ];
                });

            return response()->json([
                'success' => true,
                'statistics' => $stats,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error calculating statistics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper: Calculate statistics
     */
    private function calculateStatistics($goals)
    {
        $totalGoals = $goals->count();
        $completedGoals = $goals->where('status', 'completed')->count();
        $ongoingGoals = $goals->where('status', 'ongoing')->count();
        $pausedGoals = $goals->where('status', 'paused')->count();

        // Calculate overall progress
        $totalProgress = 0;
        foreach ($goals as $goal) {
            $totalProgress += $goal->progress_percentage;
        }
        $overallProgress = $totalGoals > 0 ? round($totalProgress / $totalGoals, 2) : 0;

        return [
            'total_goals' => $totalGoals,
            'completed_goals' => $completedGoals,
            'ongoing_goals' => $ongoingGoals,
            'paused_goals' => $pausedGoals,
            'overall_progress' => $overallProgress,
        ];
    }
}