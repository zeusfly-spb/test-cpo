<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'status' => 'nullable|in:planned,in_progress,done',
            'completed_at' => 'nullable|date',
            'assignee_id' => 'nullable|exists:users,id',
            'attachment' => 'nullable|file|max:10240',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Заголовок задачи обязателен для заполнения.',
            'title.max' => 'Заголовок не должен превышать 255 символов.',
            'description.required' => 'Описание задачи обязательно для заполнения.',
            'status.in' => 'Статус должен быть одним из: planned, in_progress, done.',
            'completed_at.date' => 'Дата завершения должна быть валидной датой.',
            'assignee_id.exists' => 'Указанный исполнитель не найден.',
            'attachment.file' => 'Вложение должно быть файлом.',
            'attachment.max' => 'Размер файла не должен превышать 10MB.',
        ];
    }
}
