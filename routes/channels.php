<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('office.dashboard', fn (User $user): bool => $user->isActive() && ! $user->reseller_id && $user->can('dashboard.view'));
