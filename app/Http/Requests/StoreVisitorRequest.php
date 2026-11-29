<?php

namespace App\Http\Requests;

use App\Models\Visitor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation shared by the public kiosk form (FrontendController) and the
 * admin "Add Visitor" form (VisitorController), so both apply the same rules.
 */
class StoreVisitorRequest extends FormRequest
{
    public const VISITOR_TYPES = ['brand', 'factory', 'trade-union', 'official'];

    private const PHONE_REGEX = '/^[0-9\s\-\+\(\)]*$/';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee'        => ['required', 'integer', Rule::exists('employees', 'id')->where('status', 1)],
            'name'            => 'required|max:255',
            'visitor_type'    => ['required', Rule::in(self::VISITOR_TYPES)],
            'organization'    => 'required|max:255',
            'phone'           => ['required', 'regex:' . self::PHONE_REGEX, 'min:10', function ($attribute, $value, $fail) {
                if (strlen(preg_replace('/\D/', '', $value)) < 7) {
                    $fail('Please enter a valid phone number.');
                }
            }],
            'address'         => 'required|max:1000',
            'visitor_card_id' => ['required', 'max:255', function ($attribute, $value, $fail) {
                $holder = Visitor::cardHolder($value);
                if ($holder === 'visitor') {
                    $fail('This visitor card ID is already in use');
                } elseif ($holder === 'guest') {
                    $fail('This card ID is currently in use by a guest visitor.');
                }
            }],
            'email'           => 'required_if:visitor_type,brand|nullable|email',
            'image'           => ['nullable', 'regex:/^data:image\/(png|jpe?g);base64,[A-Za-z0-9+\/=]+$/', 'max:6000000'],
            'reason'          => 'required|max:1000',

            // Accompanying guests (kiosk only)
            'is_guest'             => 'nullable|in:1,2',
            'guest_name'           => 'required_if:is_guest,1|array',
            'guest_name.*'         => 'required|max:255',
            'guest_card_no'        => 'required_if:is_guest,1|array',
            'guest_card_no.*'      => ['required', 'max:255', 'distinct', function ($attribute, $value, $fail) {
                if ($value === $this->input('visitor_card_id')) {
                    $fail('Guest card ID cannot be the same as the main visitor card ID.');
                    return;
                }
                $holder = Visitor::cardHolder($value);
                if ($holder === 'guest') {
                    $fail('Guest card ID "' . $value . '" is already in use by another guest.');
                } elseif ($holder === 'visitor') {
                    $fail('Guest card ID "' . $value . '" is already in use by another visitor.');
                }
            }],
            'guest_organization.*' => 'required|max:255',
            'guest_phone.*'        => ['required', 'regex:' . self::PHONE_REGEX],
            'guest_email.*'        => 'nullable|email',
            'guest_address.*'      => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'employee.required'       => 'Please select an employee to meet',
            'employee.exists'         => 'Selected employee does not exist or is no longer available',
            'name.required'           => 'Visitor name is required',
            'visitor_type.required'   => 'Visitor type is required',
            'visitor_type.in'         => 'Please select a valid visitor type',
            'organization.required'   => 'Organization name is required',
            'phone.required'          => 'Phone number is required',
            'phone.regex'             => 'Please enter a valid phone number',
            'phone.min'               => 'Phone number must be at least 10 digits',
            'address.required'        => 'Address is required',
            'visitor_card_id.required' => 'Visitor card ID is required',
            'email.required_if'       => 'Email is required for brand visitors',
            'email.email'             => 'Please enter a valid email address',
            'image.regex'             => 'Visitor photo is invalid, please retake it',
            'reason.required'         => 'Reason for visit is required',

            'guest_name.required_if'         => 'Guest information is required',
            'guest_name.*.required'          => 'Guest name is required for all guests',
            'guest_card_no.required_if'      => 'Guest card ID is required',
            'guest_card_no.*.required'       => 'Guest card ID is required for all guests',
            'guest_card_no.*.distinct'       => 'Duplicate guest card ID in the submitted guest list',
            'guest_organization.*.required'  => 'Guest organization is required for all guests',
            'guest_phone.*.required'         => 'Guest phone is required for all guests',
            'guest_phone.*.regex'            => 'Please enter a valid guest phone number',
            'guest_email.*.email'            => 'Please enter a valid guest email address',
            'guest_address.*.required'       => 'Guest address is required for all guests',
        ];
    }

    /**
     * Visitor columns to save. Only known fields: never checkout/out_time/remarks.
     */
    public function visitorData(): array
    {
        $data = $this->safe()->only([
            'name', 'visitor_type', 'organization', 'phone', 'email', 'address', 'reason', 'visitor_card_id',
        ]);
        $data['employee_id'] = (int) $this->validated('employee');

        return $data;
    }

    /**
     * Accompanying guests as rows for visitor_guests (empty unless is_guest = 1).
     */
    public function guests(): array
    {
        if ((string) $this->input('is_guest') !== '1') {
            return [];
        }

        return collect($this->input('guest_name', []))->values()->map(fn ($name, $i) => [
            'name'            => $name,
            'visitor_card_id' => $this->input("guest_card_no.$i"),
            'organization'    => $this->input("guest_organization.$i", ''),
            'phone'           => $this->input("guest_phone.$i", ''),
            'email'           => $this->input("guest_email.$i") ?: null,
            'address'         => $this->input("guest_address.$i", ''),
        ])->all();
    }
}
