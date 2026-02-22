<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            Tag::where('user_id', $request->user()->id)->orderBy('name')->get()
        );
    }
}
