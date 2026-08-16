<?php

namespace App\Apps\Finance\Controllers\Admin;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function currencyTypeIndex()
    {
        return view('finance::Admin.currency_type.index');
    }

    public function currencyTypeForm()
    {
        return view('finance::Admin.currency_type.form');
    }

    public function accountIndex()
    {
        return view('finance::Admin.account.index');
    }

    public function accountAdjust()
    {
        return view('finance::Admin.account.adjust');
    }

    public function transactionIndex()
    {
        return view('finance::Admin.transaction.index');
    }

    public function sourceChannelIndex()
    {
        return view('finance::Admin.source_channel.index');
    }
}
