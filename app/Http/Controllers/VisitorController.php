<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Visitor;
use App\Models\VisitorGuest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Carbon\Carbon;
use Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Brian2694\Toastr\Facades\Toastr;
use Storage;


class VisitorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $departments  = Department::orderBy('name')->get();
        $employees    = Employee::where('status', 1)->orderBy('name')->get();
        $visitorTypes = Visitor::select('visitor_type')->distinct()->pluck('visitor_type');

        return view("backend.admin.visitor.index", compact("departments", "employees", "visitorTypes"));
    }

    public function getData(Request $request)
    {
        $query = Visitor::with('employee')->withCount([
            'guests',
            'guests as pending_guests_count' => function ($q) {
                $q->where('is_checkout', false);
            }
        ]);

        // Custom filters passed from the filter form via DataTables ajax.data
        if ($request->filled('date_from')) {
            $query->whereDate('in_time', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('in_time', '<=', $request->date_to);
        }
        if ($request->filled('status') && $request->status !== '') {
            $query->where('checkout', $request->status);
        }
        if ($request->filled('visitor_type')) {
            $query->where('visitor_type', $request->visitor_type);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $totalData     = Visitor::count();
        $totalFiltered = $query->count();

        // DataTables global search box
        $searchValue = $request->input('search.value');
        if (!empty($searchValue)) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('name', 'like', "%{$searchValue}%")
                  ->orWhere('phone', 'like', "%{$searchValue}%")
                  ->orWhere('organization', 'like', "%{$searchValue}%")
                  ->orWhere('visitor_card_id', 'like', "%{$searchValue}%");
            });
            $totalFiltered = $query->count();
        }

        // Column ordering (col 9 = guests_count, col 10 = to whom, col 11 = reason, col 12 = action)
        $columnMap = [
            2 => 'visitor_card_id',
            3 => 'name',
            4 => 'organization',
            5 => 'phone',
            6 => 'in_time',
            7 => 'in_time',
            8 => 'out_time',
            11 => 'reason',
        ];
        $orderColIdx = (int) $request->input('order.0.column', 6);
        $orderDir    = $request->input('order.0.dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $orderCol    = $columnMap[$orderColIdx] ?? 'in_time';
        $query->orderBy($orderCol, $orderDir);

        $start   = (int) $request->input('start', 0);
        $length  = (int) $request->input('length', 25);
        $records = $query->skip($start)->take($length)->get();

        $data = [];
        foreach ($records as $i => $v) {
            $image = '<img src="' . e($v->photo_url) . '" style="height:60px;" alt="">';
            $guestCount = $v->guests_count ?? 0;
            $pendingGuestCount = $v->pending_guests_count ?? 0;
            $guestBadge = '<span class="badge" style="background:#337ab7;color:#fff;padding:3px 7px;border-radius:10px;">T: ' . $guestCount . '</span>';
            $guestBadge .= ' <span class="badge" style="background:' . ($pendingGuestCount > 0 ? '#d9534f' : '#777') . ';color:#fff;padding:3px 7px;border-radius:10px;">P: ' . $pendingGuestCount . '</span>';

            $actions = '<a href="' . route('visitors.show', $v->id) . '" class="btn btn-info waves-effect btn-sm" title="View"><i class="material-icons">visibility</i> View</a>';
            if ($guestCount > 0) {
                $actions .= ' <button type="button" class="btn btn-primary waves-effect btn-sm guest-list-btn"
                    data-visitor-id="' . $v->id . '"
                    data-visitor-name="' . e($v->name) . '"
                    title="Guests"><i class="material-icons">group</i> Guests</button>';
            }
            if (!$v->checkout) {
                $actions .= ' <button type="button" class="btn btn-danger waves-effect btn-sm checkout-btn"
                    data-delete-id="' . $v->id . '"
                    data-guest-count="' . $guestCount . '"
                    data-visitor-name="' . e($v->name) . '"
                    title="Checkout"><i class="material-icons">exit_to_app</i> Checkout</button>';
            }
            $data[] = [
                $start + $i + 1,
                $image,
                e($v->visitor_card_id ?? ''),
                e($v->name),
                e($v->organization),
                e($v->phone ?? ''),
                $v->in_time ? date('d-m-Y', strtotime($v->in_time)) : '',
                $v->in_time ? date('h:i a', strtotime($v->in_time)) : '',
                $v->out_time
                    ? date('d-m-Y h:i a', strtotime($v->out_time))
                    : "<span class='text-danger'>Pending Checkout</span>",
                $guestBadge,
                $v->employee ? e($v->employee->name) : '',
                e($v->reason ?? ''),
                $actions,
            ];
        }

        return response()->json([
            'draw'            => intval($request->input('draw')),
            'recordsTotal'    => $totalData,
            'recordsFiltered' => $totalFiltered,
            'data'            => $data,
        ]);
    }

    public function pending(Request $request)
    {
        $departments = Department::orderBy('name')->get();
        $employees   = Employee::where('status', 1)->orderBy('name')->get();

        return view("backend.admin.visitor.pending", compact("departments", "employees"));
    }



    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $employees = Employee::where('status', 1)->get();
        return view('backend.admin.visitor.create', compact('employees'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $request->validate([
            'employee' => ['required', 'integer', Rule::exists('employees', 'id')->where('status', 1)],
            'name' => 'required|max:255',
            'organization' => 'required|max:255',
            'visitor_type' => ['required', Rule::in(['brand', 'factory', 'trade-union', 'official'])],
            'phone' => ['required', 'regex:/^[0-9\s\-\+\(\)]*$/', 'min:10'],
            'address' => 'required|max:1000',
            'visitor_card' => [
                'required',
                'max:255',
                function ($attribute, $value, $fail) {
                    $holder = Visitor::cardHolder($value);
                    if ($holder === 'visitor') {
                        $fail('This visitor card ID is already in use.');
                    } elseif ($holder === 'guest') {
                        $fail('This card ID is currently in use by a guest visitor.');
                    }
                },
            ],
            'email' => 'nullable|email',
            'reason' => 'required|max:1000',
            'image' => ['nullable', 'regex:/^data:image\/(png|jpe?g);base64,[A-Za-z0-9+\/=]+$/', 'max:6000000'],
        ], [
            'image.regex' => 'Visitor photo is invalid, please retake it.',
        ]);

        // Save the webcam photo (already validated as a base64 PNG/JPEG data URI)
        $file = 'no-image.png';
        if ($request->filled('image')) {
            $folderPath = 'uploads/visitors/';
            $path = $folderPath . Str::slug($request->name) . '-' . time() . '.png';
            [, $base64] = explode(';base64,', $request->image, 2);

            if ((is_dir($folderPath) || @mkdir($folderPath, 0755, true))
                && @file_put_contents($path, base64_decode($base64)) !== false) {
                $file = $path;
            } else {
                Log::error('Admin visitor photo could not be saved', ['path' => $path, 'error' => error_get_last()['message'] ?? null]);
            }
        }

        $employee = Employee::find($request->employee);

        $data = $request->only(['name', 'visitor_type', 'organization', 'phone', 'email', 'address', 'reason']);
        $data["image"] = $file;
        $data["employee_id"] = $request->employee;
        $data["in_time"] = Carbon::now();
        $data["department_id"] = $employee->department_id;
        $data["visitor_card_id"] = $request->visitor_card;

        // Same lock as the kiosk so the admin form and kiosks can't hand out the same card at once
        $lock = Cache::lock('visitor-card-registration', 10);
        try {
            $lock->block(5);

            if (Visitor::cardHolder($data['visitor_card_id'])) {
                return redirect()->back()
                    ->withErrors(['visitor_card' => 'This card ID was just taken. Please use a different card.'])
                    ->withInput();
            }

            Visitor::create($data);
        } catch (LockTimeoutException $e) {
            Toastr::error('The system is busy. Please try again.', 'Error');
            return redirect()->back()->withInput();
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Error creating visitor from admin form: ' . $e->getMessage());
            Toastr::error('Failed to save visitor. Please check the submitted data and try again.', 'Error');
            return redirect()->back()->withInput();
        } finally {
            $lock->release();
        }

        Toastr::success(' Succesfully Saved ', 'Success');
        return redirect()->route('visitors.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $visitor = Visitor::findOrFail($id);
        return view('backend.admin.visitor.show', compact('visitor'));
    }

    public function checkout($id, Request $request)
    {
        $visitor = Visitor::find($id);
        if (!$visitor) {
            return response()->json(["message" => "Visitor not found", "status" => 404], 404);
        }

        if ($visitor->checkout) {
            return response()->json(["message" => "Visitor already checked out", "status" => 200]);
        }

        $now = Carbon::now();
        $visitor->out_time = $now;
        $visitor->checkout = 1;
        $visitor->save();

        // Checkout associated guests only if checkbox was checked (default: true)
        if ($request->boolean('with_guests', true)) {
            $visitor->guests()
                ->where('is_checkout', false)
                ->update(['is_checkout' => true, 'out_time' => $now]);
        }

        return response()->json([
            "message" => "Success",
            "status" => 201
        ]);
    }

    public function checkoutGuest($id)
    {
        $guest = VisitorGuest::find($id);
        if (!$guest) {
            return response()->json(["message" => "Guest not found", "status" => 404], 404);
        }

        if ($guest->is_checkout) {
            return response()->json(["message" => "Guest already checked out", "status" => 200]);
        }

        $guest->is_checkout = true;
        $guest->out_time = Carbon::now();
        $guest->save();

        return response()->json([
            "message" => "Guest checkout successful",
            "status" => 201
        ]);
    }

    public function guestList($id)
    {
        $visitor = Visitor::with('guests')->find($id);
        if (!$visitor) {
            return response()->json(["message" => "Visitor not found", "status" => 404], 404);
        }

        return response()->json([
            "status" => 200,
            "visitor" => [
                "id" => $visitor->id,
                "name" => $visitor->name,
                "checkout" => (bool) $visitor->checkout,
            ],
            "guests" => $visitor->guests->map(function ($guest) {
                return [
                    "id" => $guest->id,
                    "name" => $guest->name,
                    "visitor_card_id" => $guest->visitor_card_id,
                    "organization" => $guest->organization,
                    "phone" => $guest->phone,
                    "is_checkout" => (bool) $guest->is_checkout,
                    "in_time" => $guest->in_time ? date('d-m-Y h:i a', strtotime($guest->in_time)) : null,
                    "out_time" => $guest->out_time ? date('d-m-Y h:i a', strtotime($guest->out_time)) : null,
                ];
            }),
        ]);
    }

}
