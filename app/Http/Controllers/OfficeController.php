<?php

namespace App\Http\Controllers;

use App\Services\OfficeScene;
use Illuminate\View\View;

/** Kantor 3D publik — hanya tampilan, semua kendali di HQ. */
class OfficeController extends Controller
{
    public function show(OfficeScene $scene): View
    {
        return view('office', ['scene' => $scene->payload()]);
    }
}
