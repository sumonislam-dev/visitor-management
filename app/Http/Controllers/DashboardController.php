<?php

namespace App\Http\Controllers;

use App\Models\Visitor;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $total = Visitor::count();
        $uncheckout = Visitor::active()->count();

        $visitors30 = Visitor::checkedInBetween(Carbon::today()->subDays(30))->count();
        $visitors7 = Visitor::checkedInBetween(Carbon::today()->subDays(7))->count();
        $yesterday = Visitor::checkedInBetween(Carbon::yesterday(), Carbon::yesterday())->count();
        $todayVisitors = Visitor::with('employee')->withCount([
            'guests',
            'guests as pending_guests_count' => function ($q) {
                $q->where('is_checkout', false);
            }
        ])->checkedInBetween(Carbon::today(), Carbon::today())->latest('in_time')->get();
        $todayCount = $todayVisitors->count();

        return view("backend/admin/dashboard", compact("total", "visitors30", "visitors7", "uncheckout", "yesterday", "todayVisitors", "todayCount"));

    }
}
