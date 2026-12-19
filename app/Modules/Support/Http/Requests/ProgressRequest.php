<?php

namespace App\Modules\Support\Http\Requests;

use App\Modules\Support\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class ProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('tickets.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(array_keys(Ticket::STATUSES))],
            'note' => [Rule::requiredIf(in_array($this->input('status'), [Ticket::STATUS_RESOLVED, Ticket::STATUS_ON_HOLD], true)), 'nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return list<UploadedFile>
     */
    public function photos(): array
    {
        return array_values(array_filter((array) $this->file('photos', []), fn (mixed $f): bool => $f instanceof UploadedFile));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['photos.*' => __('Photo'), 'note' => __('Note')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['note.required' => __('Write what was done (or why it is on hold).')];
    }
}
