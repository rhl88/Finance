<?php

namespace App\Apps\Finance\Controllers\User;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function index()
    {
        return view('finance::User.account.index');
    }

    public function overview()
    {
        return view('finance::User.overview.index');
    }

    public function transactions()
    {
        return view('finance::User.transaction.index');
    }
}
