{{-- Add Academic Review Request / Update Academic Review Request --}}
@php $isEdit = (bool) $reviewRequest; @endphp
@extends('layouts.app', ['title' => $isEdit ? 'Update Request' : 'Add Request', 'active' => 'add'])

@section('content')
    <div class="page-head">
        <h1>{{ $isEdit ? 'Update Academic Review Request' : 'Add Academic Review Request' }}</h1>
    </div>

    <section class="card form-card">
        @if ($errors->any())
            <div class="alert alert-error" role="alert"><x-icon name="x" /><span>Please fix the highlighted fields.</span></div>
        @endif

        <form method="POST" novalidate data-loading-form
              action="{{ $isEdit ? route('student.requests.update', $reviewRequest->id) : route('student.requests.store') }}">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div class="field @error('subject_code') has-error @enderror">
                <label for="subject_code">Subject Code <span class="req" aria-hidden="true">*</span></label>
                <input id="subject_code" name="subject_code" type="text" maxlength="7" required autocomplete="off"
                       placeholder="e.g. DES3083" value="{{ old('subject_code', $reviewRequest?->subject_code) }}"
                       aria-describedby="subject_help @error('subject_code') subject_err @enderror"
                       @error('subject_code') aria-invalid="true" @enderror data-uppercase>
                <small id="subject_help" class="hint">3 letters followed by 4 digits.</small>
                @error('subject_code')<small id="subject_err" class="error-text">{{ $message }}</small>@enderror
            </div>

            <div class="field @error('review_category_id') has-error @enderror">
                <label for="review_category_id">Review Category <span class="req" aria-hidden="true">*</span></label>
                @php $selected = (string) old('review_category_id', $reviewRequest?->review_category_id); @endphp
                <select id="review_category_id" name="review_category_id" required
                        @error('review_category_id') aria-invalid="true" aria-describedby="cat_err" @enderror>
                    <option value="">-- Select category --</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($selected === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('review_category_id')<small id="cat_err" class="error-text">{{ $message }}</small>@enderror
            </div>


            <div class="field @error('justification') has-error @enderror">
                <label for="justification">Reason for Review <span class="req" aria-hidden="true">*</span></label>
                @php $reason = old('justification', $reviewRequest?->justification); @endphp
             <select id="justification" name="justification" required data-reason-select
                        @error('justification') aria-invalid="true" aria-describedby="just_err" @enderror>
                 <option value="">-- Select reason --</option>
                    @foreach ($categories as $category)
                        <optgroup label="{{ $category->name }}" data-category="{{ $category->id }}">
                            @foreach (\App\Models\ReviewRequest::reasonsFor($category->name) as $option)
                                <option value="{{ $option }}" @selected($reason === $option)>{{ $option }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('justification')<small id="just_err" class="error-text">{{ $message }}</small>@enderror
            </div>

            <div class="form-actions">
                <a class="btn btn-outline" href="{{ route('student.requests.index') }}">Cancel</a>
                <button type="submit" class="btn btn-primary" data-loading-text="{{ $isEdit ? 'Updating…' : 'Submitting…' }}">
                    {{ $isEdit ? 'Update' : 'Submit' }}
                </button>
            </div>
        </form>
    </section>
@endsection
