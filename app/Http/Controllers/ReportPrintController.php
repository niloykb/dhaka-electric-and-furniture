<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Shop;
use App\Support\ShopReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportPrintController extends Controller
{
    /** Printable cash collection and seller report. Employees always get their own shop. */
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'shop_id' => ['nullable', 'integer', 'exists:shops,id'],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date'],
        ]);

        $report = ShopReport::fromFilters($filters, $request->user());

        return view('reports.print', [
            'report' => $report,
            'shop' => $report->shopId ? Shop::find($report->shopId) : null,
            'sales' => $report->salesTotals(),
            'collected' => $report->collected(),
            'byType' => $report->collectionsBy('type'),
            'byMethod' => $report->collectionsBy('method'),
            'sellers' => $report->sellersQuery()->with('shop')->get(),
            'days' => $report->dailyCollections(),
            'due' => $report->outstandingDue(),
            'types' => Payment::TYPES,
            'methods' => Payment::METHODS,
        ]);
    }
}
