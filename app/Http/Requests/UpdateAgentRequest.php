<?php

namespace App\Http\Requests;

use App\Services\JobDesk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room' => ['nullable', 'string', Rule::exists('rooms', 'key')],
            'status' => ['nullable', 'string', Rule::in(config('office.statuses'))],
            'task' => ['nullable', 'string', 'max:255'],
            // Tugas baru wajib menyebut jenisnya, dan jenis itu harus ada di job desk agent.
            'task_type' => ['nullable', 'string', Rule::in(array_keys(config('jobdesk.task_types'))), 'required_with:task'],
            'x' => ['nullable', 'numeric', 'between:-14,14', 'required_with:z'],
            'z' => ['nullable', 'numeric', 'between:-8,8', 'required_with:x'],
        ];
    }

    public function messages(): array
    {
        return [
            'task_type.required_with' => 'Pilih jenis tugas agar bisa dicek dengan job desk agent.',
            'task_type.in' => 'Jenis tugas tidak dikenal.',
        ];
    }

    /** Tolak tugas yang tidak termasuk job desk agent. */
    public function after(): array
    {
        return [
            function ($validator) {
                $type = $this->input('task_type');
                $agent = $this->route('agent');
                if (! $type || ! $agent || $validator->errors()->has('task_type')) {
                    return;
                }
                $jobs = app(JobDesk::class);
                if (! $jobs->allows($agent, $type)) {
                    $validator->errors()->add('task_type', $jobs->rejectionMessage($agent, $type));
                }
            },
        ];
    }
}
