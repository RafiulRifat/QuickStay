<?php

namespace App\Services;

use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Stay
{
    public function __construct(public array $data, public array $dates) {}

    public static function from(array $input): self
    {
        foreach (['persion', 'number_of_rooms', 'children'] as $field) {
            if (isset($input[$field]) && is_string($input[$field]) && preg_match('/^\d{1,3}$/D', $input[$field])) {
                $input[$field] = (int) $input[$field];
            }
        }
        $data = validator($input + ['persion' => 1, 'number_of_rooms' => 1], [
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Dhaka')->toDateString()],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'children' => 'sometimes|integer|min:0|max:20',
            'persion' => ['required', 'integer', 'between:1,40'],
            'number_of_rooms' => ['required', 'integer', 'between:1,10'],
        ])->validate();

        $data['children'] ??= 0;
        $start = CarbonImmutable::parse($data['check_in'], 'Asia/Dhaka');
        $end = CarbonImmutable::parse($data['check_out'], 'Asia/Dhaka');
        if ($end->greaterThan($start->addDays(30))) {
            throw ValidationException::withMessages(['check_out' => 'Choose a stay of 30 nights or less.']);
        }
        $dates = [];
        for ($day = $start; $day->lt($end); $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }
        return new self($data, $dates);
    }

    public function units(Room $room, bool $lock = false): array
    {
        if (!$room->status || $this->data['children'] > (int)$room->total_child * $this->data['number_of_rooms'] || $this->data['persion'] > (int) $room->total_adult * $this->data['number_of_rooms']) {
            return [];
        }
        // Existing stays lack verified physical assignments. Fail closed until reconciled.
        if (DB::table('bookings')->where('rooms_id', $room->id)->whereNull('reference')
            ->where('check_in', '<', $this->data['check_out'])->where('check_out', '>', $this->data['check_in'])->exists()) {
            return [];
        }
        $query = $room->room_numbers()->where('condition', '!=', 'maintenance')->whereNotIn('id', DB::table('unit_nights')
            ->select('room_number_id')->whereIn('stay_date', $this->dates))->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->pluck('id')->all();
    }

    public function price(Room $room): int
    {
        return $this->quote($room)['total'];
    }

    public function quote(Room $room, array $options = []): array
    {
        $plan = $options['plan'] ?? 'flexible';
        $coupon = strtoupper(trim($options['coupon'] ?? ''));
        $extras = $options['extras'] ?? [];
        $qty = $this->data['number_of_rooms'];
        if (!preg_match('/^([0-9]{1,7})(?:\.([0-9]{1,2}))?$/D', (string) $room->price, $matches)
            || $room->discount < 0 || $room->discount > 100) {
            throw ValidationException::withMessages(['price' => 'The room rate needs review.']);
        }
        $paisa = 100 * (int) $matches[1] + (int) str_pad($matches[2] ?? '', 2, '0');
        $amount = 0;
        foreach ($this->dates as $date) {
            $season = $date >= Hotel::setting('season_start', '9999-01-01') && $date <= Hotel::setting('season_end', '');
            $rate = $season ? (int)Hotel::setting('season_percent', 0) : 0;
            $base = intdiv($paisa * $qty * (100 + $rate) + 50, 100);
            $amount += intdiv($base * (100 - $room->discount) + 50, 100);
        }
        $discount = match($plan) {
            'advance'=>10,
            'weekend'=>12,
            'extended'=>15,
            'boishakh'=>14,
            default=>0,
        };
        $arrival=CarbonImmutable::parse($this->dates[0],'Asia/Dhaka');
        if (($plan==='weekend' && !$arrival->isFriday() && !$arrival->isSaturday())
            || ($plan==='extended' && count($this->dates)<5)
            || ($plan==='boishakh' && $arrival->format('m-d')!=='04-14')) {
            throw ValidationException::withMessages(['plan'=>__('These dates do not qualify for this offer.')]);
        }
        if ($coupon !== '') {
            if ($coupon !== Hotel::setting('coupon', 'DHAKA10') || $discount) {
                throw ValidationException::withMessages(['coupon'=>'Invalid coupon or incompatible rate.']);
            }
            $discount = (int)Hotel::setting('coupon_percent',10);
        }
        $lines = ['Accommodation' => $amount, 'Discount' => -intdiv($amount * $discount + 50, 100)];
        $n = count($this->dates);
        if ($plan === 'breakfast') {
            $lines['Breakfast'] = $this->data['persion'] * $n * 85000;
        }
        foreach (['Airport pickup'=>220000,'Extra bed'=>150000*$n,'Early arrival'=>120000,'Late departure'=>120000] as $label=>$fee) {
            if (in_array($label, $extras, true)) {
                $lines[$label] = $fee;
            }
        }
        $lines['Service charge'] = intdiv(array_sum($lines) * (int)Hotel::setting('service_percent',0) + 50,100);
        $lines['VAT'] = intdiv(array_sum($lines) * (int)Hotel::setting('vat_percent',0) + 50,100);
        return compact('plan','coupon','extras','lines') + ['children'=>$this->data['children'],'total'=>array_sum($lines)];
    }
}
