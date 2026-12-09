<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function display(): View
    {
        return view('display');
    }

    public function patient(): View
    {
        return view('patient');
    }

    public function admin(): View
    {
        return view('admin', ['isAdmin' => (bool) session()->get('admin_logged_in', false)]);
    }
}
