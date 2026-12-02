<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatModerationLog;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    public function index(Request $request)
    {
        $logs = ChatModerationLog::with(['user', 'conversation.store'])
            ->when($request->filled('risk'), fn ($q) => $q->where('risk_level', $request->string('risk')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.moderation.index', compact('logs'));
    }
}
