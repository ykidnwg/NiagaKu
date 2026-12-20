<?php

namespace App\Http\Controllers;

use App\Models\TransactionItem;
use App\Support\Format;
use App\Support\StoreContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    private const PERIODS = ['today', 'week', 'month'];

    public function __invoke(Request $request, StoreContext $context)
    {
        $store = $context->store();
        $now = Carbon::now();

        $period = (string) $request->query('period', 'month');
        if (! in_array($period, self::PERIODS, true)) {
            $period = 'month';
        }

        [$start, $end] = match ($period) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };

        $channels = $store->channels()->orderBy('name')->get();
        $channelId = (string) $request->query('channel_id', '');
        if ($channelId !== '' && ! $channels->contains('id', $channelId)) {
            $channelId = '';
        }

        $transactions = $store->transactions()
            ->whereDate('transaction_date', '>=', $start->toDateString())
            ->whereDate('transaction_date', '<=', $end->toDateString())
            ->when($channelId !== '', fn ($query) => $query->where('channel_id', $channelId));

        $summary = [
            'revenue' => (int) (clone $transactions)->sum('total_amount'),
            'transactions' => (clone $transactions)->count(),
            'products_sold' => (int) TransactionItem::query()
                ->whereIn('transaction_id', (clone $transactions)->select('id'))
                ->sum('quantity'),
        ];

        $revenueByDay = (clone $transactions)
            ->selectRaw('DATE(transaction_date) as day, SUM(total_amount) as revenue')
            ->groupBy('day')
            ->pluck('revenue', 'day');

        $trend = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $date = $day->toDateString();
            $trend[] = [
                'date' => $date,
                'label' => Format::date($day),
                'revenue' => (int) ($revenueByDay[$date] ?? 0),
            ];
        }

        $topProducts = TransactionItem::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->join('products', 'products.id', '=', 'transaction_items.product_id')
            ->where('transactions.store_id', $store->id)
            ->whereDate('transactions.transaction_date', '>=', $start->toDateString())
            ->whereDate('transactions.transaction_date', '<=', $end->toDateString())
            ->when($channelId !== '', fn ($query) => $query->where('transactions.channel_id', $channelId))
            ->selectRaw('transaction_items.product_id as id, products.name as name, SUM(transaction_items.quantity) as quantity, SUM(transaction_items.subtotal) as revenue')
            ->groupBy('transaction_items.product_id', 'products.name')
            ->orderByDesc('quantity')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'quantity' => (int) $row->quantity,
                'revenue' => (int) $row->revenue,
            ])
            ->all();

        return view('dashboard', [
            'store' => $store,
            'period' => $period,
            'periodLabel' => match ($period) {
                'today' => 'Hari Ini',
                'week' => 'Minggu Ini',
                default => 'Bulan Ini',
            },
            'channels' => $channels,
            'channelId' => $channelId,
            'summary' => $summary,
            'trend' => $trend,
            'topProducts' => $topProducts,
            'recentTransactions' => (clone $transactions)
                ->with(['channel', 'items.product'])
                ->orderByDesc('transaction_date')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'lowStockCount' => $store->products()->whereColumn('stock', '<=', 'min_stock')->count(),
            'hasAnyTransactions' => $store->transactions()->exists(),
            'hasFilteredTransactions' => (clone $transactions)->exists(),
        ]);
    }
}
