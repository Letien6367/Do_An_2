<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => ['user' => $request->user()?->only('id', 'ten', 'vai_tro')],
            'quyen' => [
                'xemHoSo' => Gate::allows('xem_ho_so'),
                'leTan' => Gate::allows('truy_cap_le_tan'),
                'quanTri' => Gate::allows('truy_cap_quan_tri'),
            ],
            'status' => fn () => $request->session()->get('status'),
        ];
    }
}
