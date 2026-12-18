<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Profile pages. Saving goes through Fortify's /user/* endpoints
 * (profile information, password, two-factor authentication).
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('core.profile.edit', ['user' => $request->user()]);
    }

    public function security(Request $request): View
    {
        return view('core.profile.security', ['user' => $request->user()]);
    }
}
