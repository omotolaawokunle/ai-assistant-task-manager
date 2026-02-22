<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            Project::where('user_id', $request->user()->id)->orderBy('name')->get()
        );
    }
}
