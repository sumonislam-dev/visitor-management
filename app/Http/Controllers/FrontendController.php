<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVisitorRequest;
use App\Models\Employee;
use App\Models\Visitor;
use App\Services\VisitorRegistrar;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;


class FrontendController extends Controller
{
    /**
     * Get visitor data by phone number for autofill functionality
     */
    public function getVisitorByPhone(Request $request)
    {
        try {
            // Validate the phone number
            $validated = $request->validate([
                'phone' => 'required|regex:/^([0-9\s\-\+\(\)]*)$/|min:5'
            ], [
                'phone.required' => 'Phone number is required',
                'phone.regex' => 'Please enter a valid phone number',
                'phone.min' => 'Phone number is too short'
            ]);

            $phone = $validated['phone'];

            // Only the fields the kiosk form autofills; never the photo, reason, host or visit history
            $visitor = Visitor::where('phone', $phone)
                        ->orderBy('created_at', 'desc')
                        ->first(['name', 'email', 'organization', 'address', 'visitor_type']);

            if ($visitor) {
                return response()->json([
                    'status' => 'success',
                    'data' => $visitor
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'No visitor found with this phone number'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation Error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error in getVisitorByPhone: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while fetching visitor data'
            ], 500);
        }
    }

    public function index()
    {
        $employees = Employee::where('status', 1)->orderBy('name')->get();
        return view('frontend.visitor-register', compact('employees'));
    }

    /**
     * Redesigned kiosk page (preview). Posts to the same endpoints as index().
     */
    public function indexNew()
    {
        // Only what the "Whom to meet" search needs
        $employees = Employee::with('department')->where('status', 1)->orderBy('name')->get()
            ->map(fn (Employee $e) => [
                'id'   => $e->id,
                'name' => $e->name,
                'meta' => trim(($e->designation ? $e->designation . ' · ' : '') . ($e->department->short_name ?? '')),
            ])->values();

        return view('frontend.visitor-register-new', compact('employees'));
    }

    /**
     * Public kiosk registration. Validation lives in StoreVisitorRequest and saving
     * (card lock, photo, transaction) in VisitorRegistrar, shared with the admin form.
     */
    public function store(StoreVisitorRequest $request, VisitorRegistrar $registrar)
    {
        try {
            $registrar->register($request->visitorData(), $request->guests(), $request->input('image'));
        } catch (ValidationException $e) {
            throw $e; // 422 with field errors for the kiosk
        } catch (\Throwable $e) {
            report($e);
            $message = 'An error occurred while saving the visitor. Please try again.';

            if ($request->expectsJson()) {
                return response()->json(['status' => 500, 'message' => 'Server Error', 'error' => $message], 500);
            }

            Toastr::error($message, 'Error');
            return redirect()->back()->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Visitor registration successful', 'status' => 201]);
        }

        Toastr::success('Visitor registration successful', 'Success');
        return redirect()->route('home');
    }

    /**
     * Check if a visitor card ID is already in use
     */
    public function checkCardId(Request $request)
    {
        try {
            // Validate the card ID
            $validated = $request->validate([
                'card_id' => 'required'
            ]);

            $cardId = $validated['card_id'];

            // Same rule as the registration forms (see Visitor::cardHolder)
            $holder = Visitor::cardHolder($cardId);

            if ($holder) {
                return response()->json([
                    'status' => 'error',
                    'available' => false,
                    'message' => $holder === 'guest'
                        ? 'This card ID is currently in use by a guest visitor'
                        : 'This card ID is currently in use by another visitor'
                ]);
            }

            return response()->json([
                'status' => 'success',
                'available' => true,
                'message' => 'Card ID is available'
            ]);

        } catch (\Exception $e) {
            Log::error('Error in checkCardId: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'available' => false,
                'message' => 'An error occurred while checking the card ID'
            ], 500);
        }
    }
}
