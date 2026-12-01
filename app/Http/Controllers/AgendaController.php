<?php

namespace App\Http\Controllers;

use App\Http\Requests\AgendaRequest;
use App\Models\Appointment;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\View\View;

class AgendaController extends Controller
{
    public function index(AgendaRequest $request): View
    {
        $filters = $request->validated();
        $mode = $filters['view'] ?? 'week';
        $selectedDate = isset($filters['date'])
            ? CarbonImmutable::parse($filters['date'])
            : CarbonImmutable::today();
        $start = $mode === 'week' ? $selectedDate->startOfWeek(CarbonInterface::MONDAY) : $selectedDate;
        $length = $mode === 'week' ? 7 : 1;
        $end = $start->addDays($length);

        $appointmentsByDay = $request->user()->employee->appointments()
            ->with(['patient:id,user_id', 'patient.user:id,name,first_name,prefix,last_name', 'treatment:id,name'])
            ->where('starts_at', '>=', $start)
            ->where('starts_at', '<', $end)
            ->orderBy('starts_at')
            ->get(['id', 'patient_id', 'treatment_id', 'starts_at', 'ends_at'])
            ->groupBy(fn (Appointment $appointment): string => $appointment->starts_at->toDateString());

        $days = array_map(
            fn (int $offset): CarbonImmutable => $start->addDays($offset),
            range(0, $length - 1),
        );

        return view('agenda.index', [
            'mode' => $mode,
            'selectedDate' => $selectedDate,
            'start' => $start,
            'end' => $end,
            'previousDate' => $selectedDate->subDays($length),
            'nextDate' => $selectedDate->addDays($length),
            'days' => $days,
            'appointmentsByDay' => $appointmentsByDay,
            'colleagues' => Employee::query()
                ->with('user:id,name,first_name,prefix,last_name')
                ->whereKeyNot($request->user()->employee->getKey())
                ->get(['id', 'user_id']),
        ]);
    }
}
