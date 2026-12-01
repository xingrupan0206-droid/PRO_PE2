<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role?->name === 'admin', 403, 'Je hebt geen toegang tot het medewerkeroverzicht.');

        $employees = Employee::query()
            ->with('user:id,name,first_name,prefix,last_name,email')
            ->get(['id', 'user_id', 'function'])
            ->sortBy(fn (Employee $employee): string => $employee->user->name, SORT_NATURAL | SORT_FLAG_CASE);

        return view('employees.index', ['employees' => $employees]);
    }
}
