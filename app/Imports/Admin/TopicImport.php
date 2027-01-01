<?php

namespace App\Imports\Admin;

use App\Enums\TopicStatus;
use App\Models\Topic;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithValidation;

class TopicImport implements SkipsOnError, ToModel, WithChunkReading, WithValidation
{
    use SkipsErrors;

    public function chunkSize(): int
    {
        return 100;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string',
            'description' => 'nullable|string',
            'status' => ['required', 'in:'.implode(',', TopicStatus::cases())],
        ];
    }

    public function model(array $row)
    {
        return new Topic([
            'title' => $row['title'],
            'description' => $row['description'] ?? null,
            'status' => $row['status'],
        ]);
    }
}
