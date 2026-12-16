<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlenoController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Pemberdayaan::Pleno/Index', [
            'canManage' => $user ? $user->hasRole(['super_admin', 'admin_pemberdayaan']) : false,
        ]);
    }
}
