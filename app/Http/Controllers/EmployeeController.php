<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\Department;
use Brian2694\Toastr\Facades\Toastr;
use Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $employees = Employee::with('department')->orderByDesc('status')->orderBy('name')->get();
        return view('backend.admin.employee.index')->with(compact('employees'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $departments = Department::all();
        return view('backend.admin.employee.create')->with(compact('departments'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'department'    => 'required|integer',
            'name'          => 'required|max:255',
            'designation'   => 'required|max:255',
            'date_of_join'  => '',
            'phone'         => 'required|max:30',
            'email'         => 'required|email|max:255',
            'about'         => '',
            'employee_id'   => 'required',
            'image'         => 'image',
        ]);

        
        //return $request->all();
        $slug = Str::slug($request->name);

        if($request->hasFile('image')) {
            $manager = new ImageManager(new Driver());

            $image       = $request->file('image');
            $filename    = $slug . "-". time().'.'.$image->getClientOriginalExtension();
            $img = $manager->read($image);
            $img = $img->resize(400, 400);
            $img->save('images/employee/' .$filename);

        }else{
            $filename = 'no-image.png';
        }

        $employee = new Employee();

        $employee->name     = $request->name;
        $employee->department_id     = $request->department;
        $employee->designation     = $request->designation;
        $employee->emply_id     = $request->employee_id;
        $employee->date_of_join     = $request->date_of_join;
        $employee->phone     = $request->phone;
        $employee->status     = 1;
        $employee->email     = $request->email;
        $employee->about     = $request->about;
        $employee->image     = $filename;
        $employee->save();

        Toastr::success(' Succesfully Saved ', 'Success');
        return redirect()->route('employees.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $employee = Employee::findOrFail($id);
        return view('backend.admin.employee.show')->with(compact('employee'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        
        $departments = Department::all();
        $employee = Employee::findOrFail($id);
        return view('backend.admin.employee.edit')->with(compact('employee', 'departments'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'department'    => 'required|integer',
            'name'          => 'required|max:255',
            'designation'   => 'required|max:255',
            'date_of_join'  => '',
            'date_of_resign'  => '',
            'phone'         => 'required|max:30',
            'email'         => 'required|email|max:255',
            'about'         => '',
            'image'         => 'image',
        ]);
    

        $transections = false;//Transection::where('employee_id', '=', $id )->exists();

        if( $transections ) {
            Toastr::error('Update Resticted  ', 'Error');
        } else {
        
            
            $employee = Employee::findOrFail($id);
            $slug = Str::slug($request->name);

            if($request->hasFile('image')) {
   
                $manager = new ImageManager(new Driver());

                $image       = $request->file('image');
                $filename    = $slug . "-". time().'.'.$image->getClientOriginalExtension();
                $img = $manager->read($image);
                $img = $img->resize(400, 400);
                $img->save('images/employee/' .$filename);

                
                // Never delete the shared placeholder that photo-less employees point to
                $oldImage = 'images/employee/' . $employee->image;
                if ($employee->image && $employee->image !== 'no-image.png' && is_file($oldImage)) {
                    unlink($oldImage);
                }
                
            }else{
                $filename = $employee->image;
            }


            

            $employee->name             = $request->name;
            $employee->department_id    = $request->department;
            $employee->designation      = $request->designation;
            $employee->date_of_join     = $request->date_of_join;
            $employee->resign_date      = $request->date_of_resign;
            $employee->phone            = $request->phone;
            $employee->email            = $request->email;
            $employee->about            = $request->about;
            $employee->image            = $filename;
            $employee->save();

            Toastr::success('Succesfully Saved ', 'Success');
        }

        return redirect()->route('employees.index');
    }

    /**
     * Toggle the employee between active (1) and inactive (0).
     */
    public function updateStatus(Request $request, string $id)
    {
        $employee = Employee::findOrFail($id);
        $employee->status = $employee->status == 1 ? 0 : 1;
        $employee->save();

        $message = $employee->name . ' has been ' . ($employee->status == 1 ? 'enabled' : 'disabled');

        // AJAX request from the employee list: update the row in place
        if ($request->expectsJson()) {
            return response()->json([
                'status'   => 'success',
                'message'  => $message,
                'employee' => [
                    'id'     => $employee->id,
                    'status' => (int) $employee->status,
                ],
                'counts'   => [
                    'total'    => Employee::count(),
                    'active'   => Employee::where('status', 1)->count(),
                    'inactive' => Employee::where('status', '!=', 1)->count(),
                ],
            ]);
        }

        // Fallback for a normal form submit (e.g. JavaScript disabled)
        Toastr::success($message, 'Success');

        return redirect()->route('employees.index');
    }
}
