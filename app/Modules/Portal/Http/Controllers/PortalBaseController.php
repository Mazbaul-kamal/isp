<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Support\Facades\Auth;

abstract class PortalBaseController extends Controller
{
    /**
     * The signed-in customer (subscriber guard; the default guard is "nobody" on portal pages).
     */
    protected function subscriber(): Subscriber
    {
        $subscriber = Auth::guard('subscriber')->user();
        abort_unless($subscriber instanceof Subscriber, 403);

        return $subscriber;
    }
}
