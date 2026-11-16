<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareerApplication;
use App\Models\Contact;
use App\Models\Insight;
use App\Models\News;
use App\Models\Visitor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // === News & Blog/Event Counts ===
        $totalInsight = Insight::count();
        $blogCount = Insight::whereHas('category', fn ($q) => $q->where('name', 'blog'))->count();
        $eventCount = Insight::whereHas('category', fn ($q) => $q->where('name', 'event'))->count();

        // === Application Statistics ===
        $filter = $request->get('filter', 'all');
        $now = Carbon::now();

        switch ($filter) {
            case 'today':
                $applicationsCount = CareerApplication::whereDate('created_at', $now)->count();
                $previousCount = CareerApplication::whereDate('created_at', $now->copy()->subDay())->count();
                $filterLabel = 'Today';
                break;

            case 'month':
                $applicationsCount = CareerApplication::whereMonth('created_at', $now->month)
                    ->whereYear('created_at', $now->year)
                    ->count();
                $previousCount = CareerApplication::whereMonth('created_at', $now->copy()->subMonth()->month)
                    ->whereYear('created_at', $now->copy()->subMonth()->year)
                    ->count();
                $filterLabel = 'This Month';
                break;

            case 'year':
                $applicationsCount = CareerApplication::whereYear('created_at', $now->year)->count();
                $previousCount = CareerApplication::whereYear('created_at', $now->copy()->subYear()->year)->count();
                $filterLabel = 'This Year';
                break;

            default:
                $applicationsCount = CareerApplication::count();
                $previousCount = 0;
                $filterLabel = 'All Time';
        }

        if ($previousCount > 0) {
            $applicationsChange = (($applicationsCount - $previousCount) / $previousCount) * 100;
        } else {
            $applicationsChange = $applicationsCount > 0 ? 100 : 0;
        }

        $careerApplication = Gate::allows('applications.view') ? CareerApplication::latest()->take(5)->get() : collect();

        $latestInsights = Gate::allows('insights.update') ? Insight::latest()->take(5)->get() : Insight::where('status', 'published')->latest()->take(5)->get();

        $mailReceived = Gate::allows('contacts.view') ? Contact::latest()->take(5)->get() : collect();

        $todayCount = Visitor::whereDate('visited_at', Carbon::today())->count();
        $monthCount = Visitor::whereMonth('visited_at', Carbon::now()->month)->count();
        $yearCount = Visitor::whereYear('visited_at', Carbon::now()->year)->count();
        $totalCount = Visitor::count();

        $visitors = Gate::allows('analytics.view') ? Visitor::orderBy('visited_at', 'desc')->get() : collect();

        // Get last 7 days visitors for chart
        $last7Days = collect(range(6, 0))->map(fn ($i) => Carbon::now()->subDays($i)->format('Y-m-d'));
        $last7Counts = $last7Days->map(fn ($date) => Visitor::whereDate('visited_at', $date)->count()
        );

        // === Return View ===
        return view('admin.dashboard', compact(

            'totalInsight',
            'blogCount',
            'eventCount',
            'applicationsCount',
            'applicationsChange',
            'filterLabel',
            'user',
            'careerApplication',
            'latestInsights',
            'mailReceived',
            'todayCount',
            'monthCount',
            'totalCount',
            'visitors',
            'yearCount',
            'last7Days',
            'last7Counts'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
