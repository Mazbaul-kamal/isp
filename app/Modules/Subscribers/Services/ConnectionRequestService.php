<?php

namespace App\Modules\Subscribers\Services;

use App\Modules\Subscribers\Models\ConnectionRequest;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * New connection workflow: request → survey → installation → charge → done.
 * "done" is reached by creating the subscriber from the request (SubscriberService::create).
 */
class ConnectionRequestService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ConnectionRequest
    {
        return DB::transaction(function () use ($data): ConnectionRequest {
            $request = new ConnectionRequest($data);
            $request->forceFill(['stage' => 'request', 'created_by' => auth()->id()])->save();
            $request->forceFill(['number' => 'NC'.str_pad((string) $request->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();

            return $request;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function step(ConnectionRequest $request, string $step, array $data): void
    {
        if (! $request->isOpen()) {
            throw new InvalidArgumentException(__('This request is already closed.'));
        }

        $required = ['survey' => 'request', 'install' => 'survey', 'charge' => 'installation'][$step] ?? null;

        if ($required !== null && $request->stage !== $required) {
            throw new InvalidArgumentException(__('Complete the earlier steps first.'));
        }

        match ($step) {
            'survey' => $request->forceFill([
                'feasible' => (bool) $data['feasible'],
                'survey_note' => $data['survey_note'] ?? null,
                'stage' => $data['feasible'] ? 'survey' : ConnectionRequest::CANCELLED,
                'cancel_reason' => $data['feasible'] ? null : __('Not feasible: :note', ['note' => $data['survey_note'] ?? '']),
            ])->save(),
            'assign' => $request->forceFill(['technician_id' => $data['technician_id'], 'scheduled_at' => $data['scheduled_at']])->save(),
            'install' => $request->forceFill(['installation_note' => $data['installation_note'] ?? null, 'stage' => 'installation'])->save(),
            'charge' => $request->forceFill(['connection_charge' => $data['connection_charge'], 'charge_paid' => $data['charge_paid'], 'stage' => 'charge'])->save(),
            'cancel' => $request->forceFill(['stage' => ConnectionRequest::CANCELLED, 'cancel_reason' => $data['cancel_reason']])->save(),
            default => throw new InvalidArgumentException('Unknown step.'),
        };
    }
}
