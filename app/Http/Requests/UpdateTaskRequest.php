<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'status' => 'sometimes|in:planned,in_progress,done',
            'completed_at' => 'nullable|date',
            'assignee_id' => 'nullable|exists:users,id',
            'attachment' => 'nullable|file|max:10240',
        ];
    }

    public function messages(): array
    {
        return [
            'title.max' => 'Заголовок не должен превышать 255 символов.',
            'status.in' => 'Статус должен быть одним из: planned, in_progress, done.',
            'completed_at.date' => 'Дата завершения должна быть валидной датой.',
            'assignee_id.exists' => 'Указанный исполнитель не найден.',
            'attachment.file' => 'Вложение должно быть файлом.',
            'attachment.max' => 'Размер файла не должен превышать 10MB.',
        ];
    }
}
