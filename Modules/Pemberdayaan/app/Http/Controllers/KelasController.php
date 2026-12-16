<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KelasController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Pemberdayaan::Kelas/Index', [
            'canManage' => $user ? $user->hasRole(['super_admin', 'admin_pemberdayaan']) : false,
        ]);
    }
}
