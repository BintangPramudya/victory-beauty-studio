<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Permission;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::withCount('roles')->orderBy('group')->orderBy('name')->get()->groupBy('group');
        return view('permissions.index', compact('permissions'));
    }
}
