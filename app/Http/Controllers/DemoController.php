<?php

namespace App\Http\Controllers;

use Database\Seeders\DemoDataSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class DemoController extends Controller
{
    public function seed(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Admin'), 403);
        $count = (int) $request->input('count', 5000);
        $count = max(1, min($count, 20000));
        $seeded = (new DemoDataSeeder())->run($count);
        if (!$seeded) {
            return back()->with('success', 'بيانات التجربة موجودة بالفعل ولم يتم تكرارها. امسحها أولًا لو عايز تولّدها من جديد.');
        }
        return back()->with('success', "تم توليد {$count} شحنة تجريبية.");
    }

    public function clear()
    {
        abort_unless(auth()->user()->hasRole('Admin'), 403);
        Artisan::call('demo:clear');
        return back()->with('success', 'تم مسح بيانات التجربة. ' . trim(Artisan::output()));
    }
}
