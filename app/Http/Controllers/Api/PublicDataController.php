<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tip;
use App\Models\Source;

class PublicDataController extends Controller
{
    public function activeTip()
    {
        $tip = Tip::where('is_active', true)->first() ?: Tip::first();
        return response()->json(['status' => 'success', 'data' => $tip]);
    }

    public function sources()
    {
        $sources = Source::all();
        return response()->json(['status' => 'success', 'data' => $sources]);
    }
}
