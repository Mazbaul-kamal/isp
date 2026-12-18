<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(): View
    {
        $changelog = is_file(base_path('CHANGELOG.md'))
            ? Str::markdown((string) file_get_contents(base_path('CHANGELOG.md')), ['html_input' => 'escape', 'allow_unsafe_links' => false])
            : '';

        return view('core.about', ['changelog' => $changelog]);
    }
}
