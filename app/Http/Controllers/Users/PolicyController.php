<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;

class PolicyController extends Controller
{
    public function index()
    {
        return view('users.pages.policy');
    }
}
