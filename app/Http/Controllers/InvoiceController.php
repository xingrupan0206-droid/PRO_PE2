<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /**
     * Dutch labels for the invoice statuses.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'draft' => 'Concept',
        'outstanding' => 'Openstaand',
        'paid' => 'Betaald',
        'overdue' => 'Verlopen',
    ];

    /**
     * Happy: a staff member sees all invoices with number, patient name, date, amount and payment status.
     * Unhappy: when the invoices cannot be loaded from the database a clear message is shown instead.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('zoek', ''));
        $status = (string) $request->query('status', '');

        if (! array_key_exists($status, self::STATUS_LABELS)) {
            $status = '';
        }

        try {
            $invoices = Invoice::query()
                ->with('patient.user')
                ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $searchQuery) use ($search): void {
                        $searchQuery->where('invoice_number', 'like', "%{$search}%")
                            ->orWhereHas('patient.user', function (Builder $userQuery) use ($search): void {
                                $userQuery->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhere('name', 'like', "%{$search}%");
                            });
                    });
                })
                ->orderByDesc('invoice_date')
                ->orderByDesc('invoice_number')
                ->paginate(15)
                ->withQueryString();

            $summary = $this->summary();
        } catch (QueryException $exception) {
            Log::error('Facturatieoverzicht kon niet worden geladen.', ['exception' => $exception]);

            return view('invoices.index', [
                'invoices' => null,
                'summary' => null,
                'search' => $search,
                'status' => $status,
                'statusLabels' => self::STATUS_LABELS,
                'loadError' => 'Het facturatieoverzicht kan niet worden geladen. Probeer het later opnieuw.',
            ]);
        }

        return view('invoices.index', [
            'invoices' => $invoices,
            'summary' => $summary,
            'search' => $search,
            'status' => $status,
            'statusLabels' => self::STATUS_LABELS,
            'loadError' => null,
        ]);
    }

    /**
     * Number of invoices and total amount for all invoices and per payment status.
     *
     * @return array<string, array{label: string, count: int, amount: float}>
     */
    private function summary(): array
    {
        $totalsPerStatus = Invoice::query()
            ->selectRaw('status, COUNT(*) as invoice_count, SUM(total_amount) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $summary = [
            'all' => [
                'label' => 'Totaal gefactureerd',
                'count' => (int) $totalsPerStatus->sum('invoice_count'),
                'amount' => (float) $totalsPerStatus->sum('amount'),
            ],
        ];

        foreach (['outstanding', 'overdue', 'paid'] as $statusKey) {
            $summary[$statusKey] = [
                'label' => self::STATUS_LABELS[$statusKey],
                'count' => (int) ($totalsPerStatus[$statusKey]->invoice_count ?? 0),
                'amount' => (float) ($totalsPerStatus[$statusKey]->amount ?? 0),
            ];
        }

        return $summary;
    }
}
