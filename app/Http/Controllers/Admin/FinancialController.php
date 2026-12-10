<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\TariffSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FinancialController extends Controller
{
    public const EXPENSE_CATEGORIES = [
        'Bensin/Solar',
        'Perawatan Armada',
        'Servis',
        'Gaji/Bonus Driver',
        'Tol/Uang Jalan',
        'Lainnya',
    ];

    public function index(Request $request): View
    {
        $query = FinancialTransaction::with(['order.customer', 'creator'])
            ->latest('transaction_date')
            ->latest('id');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('transaction_date', [$request->start_date, $request->end_date]);
        }

        $totalIncome = (float) FinancialTransaction::where('type', 'income')->sum('amount');
        $totalExpense = (float) FinancialTransaction::where('type', 'expense')->sum('amount');
        $netProfit = $totalIncome - $totalExpense;

        $expenseCategories = self::EXPENSE_CATEGORIES;
        $completedOrdersCount = Order::where('status', 'Selesai')->count();
        $pendingRevenue = (float) Order::whereIn('status', [
            'Pending',
            'Diproses',
            'Dikirim',
            'Pending Review',
            'Batal Terkendala',
        ])->sum('total_price');

        $expenseByCategory = FinancialTransaction::where('type', 'expense')
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($total): float => (float) $total);

        $transactions = $query->paginate(15)->withQueryString();

        return view('admin.financial.index', compact(
            'transactions',
            'totalIncome',
            'totalExpense',
            'netProfit',
            'expenseCategories',
            'completedOrdersCount',
            'pendingRevenue',
            'expenseByCategory'
        ));
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:1000'],
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:500'],
            'receipt_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $photoPath = null;
        if ($request->hasFile('receipt_photo')) {
            $photoPath = $request->file('receipt_photo')->store('receipts', 'public');
        }

        $expense = DB::transaction(function () use ($validated, $photoPath): FinancialTransaction {
            $transaction = FinancialTransaction::create([
                'type' => 'expense',
                'category' => $validated['category'],
                'amount' => $validated['amount'],
                'transaction_date' => $validated['transaction_date'],
                'description' => $validated['description'],
                'receipt_photo' => $photoPath,
                'created_by' => Auth::id(),
            ]);

            Expense::create([
                'category' => $validated['category'],
                'amount' => $validated['amount'],
                'transaction_date' => $validated['transaction_date'],
                'description' => $validated['description'],
                'receipt_photo' => $photoPath,
                'created_by' => Auth::id(),
            ]);

            return $transaction;
        });

        ActivityLog::log(
            'EXPENSE_CREATED',
            "Mencatat pengeluaran {$expense->category} sebesar Rp ".number_format((float) $expense->amount, 0, ',', '.')
        );

        return back()->with('success', 'Data pengeluaran berhasil dicatat.');
    }

    public function destroyExpense(FinancialTransaction $transaction): RedirectResponse
    {
        if ($transaction->type !== 'expense') {
            return back()->with('error', 'Pemasukan otomatis pesanan tidak dapat dihapus manual.');
        }

        $amount = number_format((float) $transaction->amount, 0, ',', '.');
        $cat = $transaction->category;

        DB::transaction(function () use ($transaction): void {
            $matchingExpense = Expense::query()
                ->where('category', $transaction->category)
                ->where('amount', $transaction->amount)
                ->whereDate('transaction_date', $transaction->transaction_date)
                ->where('description', $transaction->description)
                ->when($transaction->receipt_photo, fn (Builder $q, string $path) => $q->where('receipt_photo', $path))
                ->first();

            if ($matchingExpense) {
                $matchingExpense->delete();
            }

            if ($transaction->receipt_photo && Storage::disk('public')->exists($transaction->receipt_photo)) {
                Storage::disk('public')->delete($transaction->receipt_photo);
            }

            $transaction->delete();
        });

        ActivityLog::log('EXPENSE_DELETED', "Menghapus pengeluaran {$cat} (Rp {$amount}).");

        return back()->with('success', 'Data pengeluaran berhasil dihapus.');
    }

    public function reports(Request $request): View
    {
        $period = $this->resolvePeriodFilter($request, 'desc');
        $transactions = $period['query']->get();

        $totalIncome = (float) $transactions->where('type', 'income')->sum('amount');
        $totalExpense = (float) $transactions->where('type', 'expense')->sum('amount');
        $netProfit = $totalIncome - $totalExpense;

        $incomeByCategory = $transactions->where('type', 'income')
            ->groupBy('category')
            ->map(fn ($items): float => (float) $items->sum('amount'));

        $expenseByCategory = $transactions->where('type', 'expense')
            ->groupBy('category')
            ->map(fn ($items): float => (float) $items->sum('amount'));

        return view('admin.financial.reports', [
            'transactions' => $transactions,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netProfit' => $netProfit,
            'incomeByCategory' => $incomeByCategory,
            'expenseByCategory' => $expenseByCategory,
            'filterType' => $period['filterType'],
            'date' => $period['date'],
            'month' => $period['month'],
            'startDate' => $period['startDate'],
            'endDate' => $period['endDate'],
            'reportTitle' => $period['reportTitle'],
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $period = $this->resolvePeriodFilter($request, 'asc');
        $transactions = $period['query']->get();
        $totalIncome = (float) $transactions->where('type', 'income')->sum('amount');
        $totalExpense = (float) $transactions->where('type', 'expense')->sum('amount');
        $netProfit = $totalIncome - $totalExpense;
        $reportTitle = $period['reportTitle'];
        $tariff = TariffSetting::current();

        $pdf = Pdf::loadView('admin.financial.pdf', compact(
            'transactions',
            'totalIncome',
            'totalExpense',
            'netProfit',
            'reportTitle',
            'tariff'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('Laporan-Keuangan-'.date('Ymd-His').'.pdf');
    }

    public function exportExcel(Request $request): Response
    {
        $period = $this->resolvePeriodFilter($request, 'asc');
        $transactions = $period['query']->get();

        $filename = 'Laporan-Keuangan-'.date('Ymd-His').'.csv';

        $headers = [
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename={$filename}",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['ID', 'Tanggal', 'Tipe', 'Kategori', 'Pemasukan (Rp)', 'Pengeluaran (Rp)', 'Keterangan', 'Order Ref'];

        $callback = function () use ($transactions, $columns): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            $totalIncome = 0;
            $totalExpense = 0;

            foreach ($transactions as $t) {
                $income = $t->type === 'income' ? (float) $t->amount : 0;
                $expense = $t->type === 'expense' ? (float) $t->amount : 0;
                $totalIncome += $income;
                $totalExpense += $expense;

                fputcsv($file, [
                    $t->id,
                    $t->transaction_date->format('d/m/Y'),
                    ucfirst($t->type),
                    $t->category,
                    $income,
                    $expense,
                    $t->description,
                    $t->order ? $t->order->order_number : '-',
                ]);
            }

            fputcsv($file, ['', '', '', 'TOTAL', $totalIncome, $totalExpense, '', '']);
            fputcsv($file, ['', '', '', 'LABA BERSIH', $totalIncome - $totalExpense, '', '', '']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Build the filtered period query and metadata shared across report & exports.
     *
     * @return array{
     *     query: Builder<FinancialTransaction>,
     *     filterType: string,
     *     date: string,
     *     month: string,
     *     startDate: string,
     *     endDate: string,
     *     reportTitle: string
     * }
     */
    private function resolvePeriodFilter(Request $request, string $direction = 'desc'): array
    {
        $filterType = (string) $request->input('period', 'monthly');
        $today = Carbon::today();
        $date = (string) $request->input('date', $today->toDateString());
        $month = (string) $request->input('month', $today->format('Y-m'));

        $query = FinancialTransaction::with(['order.customer'])
            ->orderBy('transaction_date', $direction)
            ->orderBy('id', $direction);

        if ($filterType === 'daily') {
            $query->whereDate('transaction_date', $date);
            $reportTitle = 'Laporan Keuangan Harian - '.Carbon::parse($date)->translatedFormat('d F Y');
            $startDate = $date;
            $endDate = $date;
        } elseif ($filterType === 'monthly') {
            $cMonth = Carbon::parse($month.'-01');
            $startDate = $cMonth->copy()->startOfMonth()->toDateString();
            $endDate = $cMonth->copy()->endOfMonth()->toDateString();
            $query->whereBetween('transaction_date', [$startDate, $endDate]);
            $reportTitle = 'Laporan Keuangan Bulanan - '.$cMonth->translatedFormat('F Y');
        } else {
            $startDate = (string) $request->input('start_date', $today->copy()->subDays(30)->toDateString());
            $endDate = (string) $request->input('end_date', $today->toDateString());
            $query->whereBetween('transaction_date', [$startDate, $endDate]);
            $reportTitle = 'Laporan Keuangan Periode '.Carbon::parse($startDate)->format('d/m/Y').' s/d '.Carbon::parse($endDate)->format('d/m/Y');
        }

        return [
            'query' => $query,
            'filterType' => $filterType,
            'date' => $date,
            'month' => $month,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'reportTitle' => $reportTitle,
        ];
    }
}
