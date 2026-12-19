<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class AssignContactInquiryRequest extends FormRequest
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // [SK-SEC-015 | 2026-12-19] assignee usi school ka school-admin ho (pehle kisi bhi user ka id chalta tha)
            'assigned_to' => ['required', function (string $attribute, mixed $value, \Closure $fail) {
                $inquiry = $this->route('inquiry');
                $assignee = User::find($value);

                if (! $assignee || ! $assignee->hasRole('school-admin') || (int) $assignee->school_id !== (int) $inquiry->school_id) {
                    $fail('The selected assignee must be a school admin of this inquiry school.');
                }
            }],
        ];
    }
}
