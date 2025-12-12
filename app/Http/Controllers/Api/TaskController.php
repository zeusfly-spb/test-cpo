<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Notifications\TaskCreatedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Task::with(['assignee', 'creator']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('assignee_id')) {
            $query->where('assignee_id', $request->assignee_id);
        }

        if ($request->has('completed_at')) {
            $query->whereDate('completed_at', $request->completed_at);
        }

        $tasks = $query->latest()->get();

        $tasks->each->append('attachment_url');

        return response()->json([
            'data' => $tasks,
            'count' => $tasks->count(),
        ]);
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $task = Task::create([
                'title' => $request->title,
                'description' => $request->description,
                'status' => $request->status ?? 'planned',
                'completed_at' => $request->completed_at,
                'assignee_id' => $request->assignee_id,
                'created_by' => $request->user()->id,
            ]);

            if ($request->hasFile('attachment')) {
                $task->addMediaFromRequest('attachment')
                    ->usingDisk('public')
                    ->toMediaCollection('attachments');
            }

            if ($task->assignee_id) {
                $task->assignee->notify(new TaskCreatedNotification($task));
            }

            DB::commit();

            $task->load(['assignee', 'creator']);
            $task->append('attachment_url');

            return response()->json([
                'message' => 'Задача успешно создана',
                'data' => $task,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Ошибка при создании задачи',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        $task = Task::with(['assignee', 'creator'])->find($id);

        if (!$task) {
            return response()->json([
                'message' => 'Задача не найдена',
            ], 404);
        }

        $task->append('attachment_url');

        return response()->json([
            'data' => $task,
        ]);
    }

    public function update(UpdateTaskRequest $request, string $id): JsonResponse
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json([
                'message' => 'Задача не найдена',
            ], 404);
        }

        DB::beginTransaction();
        try {
            $task->update($request->only([
                'title',
                'description',
                'status',
                'completed_at',
                'assignee_id',
            ]));

            if ($request->hasFile('attachment')) {
                $task->clearMediaCollection('attachments');
                $task->addMediaFromRequest('attachment')
                    ->usingDisk('public')
                    ->toMediaCollection('attachments');
            }

            DB::commit();

            $task->load(['assignee', 'creator']);
            $task->append('attachment_url');

            return response()->json([
                'message' => 'Задача успешно обновлена',
                'data' => $task,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Ошибка при обновлении задачи',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json([
                'message' => 'Задача не найдена',
            ], 404);
        }

        try {
            $task->clearMediaCollection('attachments');
            $task->delete();

            return response()->json([
                'message' => 'Задача успешно удалена',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Ошибка при удалении задачи',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
