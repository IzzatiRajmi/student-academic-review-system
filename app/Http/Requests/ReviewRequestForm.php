<?php

namespace App\Http\Requests;

use App\Models\ReviewCategory;
use App\Models\ReviewRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewRequestForm extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role is checked by the route middleware
    }

    /** Normalise subject code before validating: " des 3083" -> "DES3083". */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'subject_code' => strtoupper(preg_replace('/\s+/', '', (string) $this->input('subject_code'))),
            'justification' => trim((string) $this->input('justification')),
        ]);
    }

    public function rules(): array
    {
        return [
            'review_category_id' => ['required', 'integer', Rule::exists('review_categories', 'id')],
            'subject_code' => [
                'required',
                'regex:/^[A-Z]{3}[0-9]{4}$/',
                Rule::unique('review_requests', 'subject_code')
                    ->where('user_id', $this->user()->id)
                    ->whereIn('status', ReviewRequest::OPEN_STATUSES)
                    ->ignore($this->route('id')),
            ],
            'justification' => ['required', 'string', function ($attribute, $value, $fail) {
                $category = ReviewCategory::find($this->input('review_category_id'));
                if (! $category) {
                    return; // category error is already shown
                }
                if (! in_array($value, ReviewRequest::reasonsFor($category->name), true)) {
                    $fail('Please choose a reason that matches the review category.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'review_category_id.required' => 'Please choose a review category.',
            'review_category_id.integer' => 'Please choose a review category.',
            'review_category_id.exists' => 'Please choose a valid review category.',
            'subject_code.required' => 'Subject code is required.',
            'subject_code.regex' => 'Use 3 letters followed by 4 digits, e.g. DES3083.',
            'subject_code.unique' => 'You already have a pending request for this subject.',
            'justification.required' => 'Please choose a reason for review.',
        ];
    }
}
