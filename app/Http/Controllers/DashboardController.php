<?php

namespace App\Http\Controllers;

use App\Support\StoreContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(StoreContext $context): View
    {
        return view('dashboard', ['store' => $context->store()]);
    }
}
