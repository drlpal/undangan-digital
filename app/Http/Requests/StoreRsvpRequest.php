<?php

namespace App\Http\Requests;

use App\Models\Invitation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRsvpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('attendance_status') === 'tidak_hadir') {
            $this->merge([
                'pax_count' => 0,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxPax = $this->resolveMaxPax();
        $minPax = $this->input('attendance_status') === 'hadir' ? 1 : 0;

        return [
            'website' => ['nullable', 'max:0'],
            'guest_name' => ['required', 'string', 'max:80'],
            'attendance_status' => ['required', 'string', Rule::in(['hadir', 'tidak_hadir', 'ragu'])],
            'pax_count' => ['required', 'integer', "min:{$minPax}", "max:{$maxPax}"],
            'session_label' => ['nullable', 'string', 'max:80'],
            'message' => ['nullable', 'string', 'max:500'],
            'guest_token' => ['nullable', 'string', 'max:24'],
        ];
    }

    private function resolveMaxPax(): int
    {
        $slug = (string) $this->route('slug', '');
        $guestToken = trim((string) $this->input('guest_token', ''));

        if ($slug === '' || $guestToken === '') {
            return 5;
        }

        $invitation = Invitation::query()
            ->where('slug', $slug)
            ->first();

        if ($invitation === null) {
            return 5;
        }

        $guest = $invitation->guests()
            ->where('token', $guestToken)
            ->first();

        return $guest?->max_pax ?? 5;
    }
}
