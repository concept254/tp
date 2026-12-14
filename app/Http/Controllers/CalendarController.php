<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $tasks = Task::visibleTo($request->user())->withProgress()->with(['project', 'assignee'])
            ->whereNotNull('due_date')->limit(2000)->get();

        return Inertia::render('Calendar/Index', ['tasks' => $tasks->map->toCard()->values()]);
    }
}
