<?php

namespace App\Http\Requests\Analytics;

use App\Enums\OrderStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DateRangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $endDateRules = ['nullable', 'date'];

        if ($this->filled('start_date')) {
            $endDateRules[] = 'after_or_equal:start_date';
        }

        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => $endDateRules,
            'order_status' => ['nullable', Rule::enum(OrderStatus::class)],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function ($validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->filled('start_date') && ! $this->filled('end_date')) {
                    return;
                }

                $end = $this->filled('end_date')
                    ? Carbon::parse((string) $this->input('end_date'))
                    : now();

                $start = $this->filled('start_date')
                    ? Carbon::parse((string) $this->input('start_date'))
                    : $end->copy()->subDays(29);

                if ($start->lte($end) && $start->diffInDays($end) > 366) {
                    $validator->errors()->add('end_date', 'Rentang tanggal maksimal 366 hari.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.date' => 'Tanggal mulai tidak valid.',
            'end_date.date' => 'Tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
            'order_status.enum' => 'Status order tidak valid.',
        ];
    }

    public function endDate(): Carbon
    {
        if ($this->filled('end_date')) {
            return Carbon::parse((string) $this->input('end_date'))->endOfDay();
        }

        $end = now()->endOfDay();

        if ($this->filled('start_date')) {
            $start = Carbon::parse((string) $this->input('start_date'))->startOfDay();

            if ($start->gt($end)) {
                return $start->copy()->endOfDay();
            }
        }

        return $end;
    }

    public function startDate(): Carbon
    {
        if ($this->filled('start_date')) {
            return Carbon::parse((string) $this->input('start_date'))->startOfDay();
        }

        return $this->endDate()->copy()->subDays(29)->startOfDay();
    }

    public function orderStatus(): ?OrderStatus
    {
        if (! $this->filled('order_status')) {
            return null;
        }

        return OrderStatus::tryFrom((string) $this->input('order_status'));
    }
}
