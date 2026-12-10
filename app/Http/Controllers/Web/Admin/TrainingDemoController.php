<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Platform\PlatformAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrainingDemoController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:100', 'date' => 'nullable|date_format:Y-m-d']);
        $query = DB::table('training_requests')->orderByDesc('scheduled_at');
        if (! empty($data['search'])) {
            $search = '%'.$data['search'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $search)->orWhere('email', 'like', $search)->orWhere('mobile', 'like', $search));
        }
        if (! empty($data['date'])) {
            $query->where('slot_id', 'like', str_replace('-', '', $data['date']).'%');
        }

        return view('admin-panel.training-demo', ['timings' => DB::table('training_demo_timings')->orderBy('id')->get(), 'bookings' => $query->paginate(25)->withQueryString()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['times' => 'required|array|size:3', 'times.*' => 'required|date_format:H:i|distinct', 'reason' => 'required|string|min:10|max:500']);
        DB::transaction(function () use ($request, $data) {
            $rows = DB::table('training_demo_timings')->orderBy('id')->lockForUpdate()->get();
            foreach ($rows as $i => $row) {
                DB::table('training_demo_timings')->where('id', $row->id)->update(['time' => array_values($data['times'])[$i], 'updated_at' => now()]);
            }
            app(PlatformAuditLogger::class)->record($request, 'training_demo.timings.updated', 'TrainingDemoTiming', 'daily', $rows->toArray(), ['times' => $data['times']], $data['reason']);
        });

        return back()->with('success', 'Three daily group-training slots updated. Existing bookings retain their original time.');
    }
}
