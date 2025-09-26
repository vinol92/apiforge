<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function testConnection()
    {
        $users = DB::connection('usuarios')->select('SELECT COUNT(*) as total FROM usuarios');
        return response()->json(['total_users' => $users[0]->total]);
    }
}
