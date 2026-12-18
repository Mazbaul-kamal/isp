<?php

namespace App\Modules\Network\Http\Requests;

use App\Modules\Network\Models\NetworkNode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NetworkNodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('zones.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $node = $this->route('node');
        $id = $node instanceof NetworkNode ? $node->id : null;

        return [
            'type' => ['required', Rule::in(array_keys(NetworkNode::TYPES))],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'alpha_dash', 'max:30', Rule::unique('network_nodes')->ignore($id)],
            'zone_id' => ['nullable', 'exists:zones,id'],
            'parent_id' => ['nullable', 'exists:network_nodes,id', Rule::notIn(array_filter([$id]))],
            'total_ports' => ['nullable', 'integer', 'between:1,1024'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:20,27'],
            'longitude' => ['nullable', 'numeric', 'between:88,93'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['parent_id' => __('Connected from'), 'total_ports' => __('Total ports'), 'zone_id' => __('Zone')];
    }
}
