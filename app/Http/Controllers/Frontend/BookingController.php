<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Services\Stay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    private function owned(Request $request, string $reference)
    {
        $query=Booking::where('reference',$reference);
        if ($user=$request->user()) {
            return $query->where('user_id',$user->id);
        }
        abort_unless(in_array($reference,$request->session()->get('guest_receipts',[]),true),404);
        return $query->whereNull('user_id')->where('channel','guest');
    }

    public function BookingStore(Request $request)
    {
        $stay = Stay::from($request->all());
        $room = Room::findOrFail($request->validate(['room_id' => 'required|integer'])['room_id']);
        if (count($stay->units($room)) < $stay->data['number_of_rooms']) {
            throw ValidationException::withMessages(['room_id' => 'No longer available for these dates.']);
        }
        $options = $request->validate([
            'plan'=>'sometimes|string|in:flexible,advance,breakfast,weekend,extended,boishakh', 'coupon'=>'nullable|string|max:32',
             'channel'=>'sometimes|in:walk_in,phone,online',
            'extras'=>'sometimes|array|max:4', 'extras.*'=>'string|distinct|in:Airport pickup,Extra bed,Early arrival,Late departure',
        ]);
        $channel = $options['channel'] ?? 'online';
        abort_unless($channel==='online' || \App\Services\Hotel::can('reception'),403);
        $quote = $stay->quote($room, $options);
        $request->session()->put('book_date', $stay->data + [
            'channel'=>$channel,'room_id' => $room->id, 'total' => $quote['total'], 'quote'=>$quote,
            'reference' => (string) Str::uuid(), 'user_id' => $request->user()?->id,
        ]);
        return redirect()->route('checkout');
    }

    public function Checkout(Request $request)
    {
        $draft = $request->session()->get('book_date');
        if (!isset($draft['quote']) || $draft['user_id'] !== $request->user()?->id) {
            return redirect('/');
        }
        $room = Room::with('type')->findOrFail($draft['room_id']);
        return view('frontend.checkout.checkout', compact('draft', 'room'));
    }

    public function CheckoutStore(Request $request)
    {
        $contact = $request->validate([
            'reference' => 'required|uuid', 'name' => 'required|string|max:100',
            'phone' => ['required', 'string', 'regex:/^(?:01[3-9]\d{8}|\+[1-9]\d{7,14})$/D'],
            'terms' => 'accepted', 'requests'=>'nullable|string|max:500',
        ]);
        $user = $request->user();
        $ref = $contact['reference'];
        $receipt = redirect()->route('receipt', $ref);
        if (($user || in_array($ref,$request->session()->get('guest_receipts',[]),true)) && $this->owned($request,$ref)->exists()) {
            return $receipt;
        }
        $draft = $request->session()->get('book_date');
        abort_unless(isset($draft['quote']) && $draft['reference'] === $ref && $draft['user_id'] === $user?->id, 409);
        $desk = ($draft['channel'] ?? 'online')!=='online';
        if ($desk) {
            abort_unless(\App\Services\Hotel::can('reception'),403);
            $receipt=redirect('/booking/list');
        }
        $stay = Stay::from($draft);

        DB::transaction(function () use ($draft, $ref, $stay, $contact, $user, $desk) {
            $room = Room::lockForUpdate()->findOrFail($draft['room_id']);
            if (Booking::where('reference', $ref)->exists()) {
                return;
            }
            $units = $stay->units($room, true);
            $qty = $draft['number_of_rooms'];
            $quote = $stay->quote($room, $draft['quote']);
            $total = $quote['total'];
            if (count($units) < $qty || $quote !== $draft['quote']) {
                abort(409, 'Availability or price changed. Search again before confirming.');
            }
            $subtotal = (float) $room->price * $qty * count($stay->dates);
            $booking = Booking::create(collect($stay->data)->except('children')->all() + [
                'package'=>json_encode($quote, JSON_THROW_ON_ERROR), 'requests'=>$contact['requests'] ?? null,
                'channel'=>$user ? ($draft['channel'] ?? 'online') : 'guest',
                'rooms_id' => $room->id, 'user_id' => $desk ? null : $user?->id, 'reference' => $ref, 'code' => $ref,
                'name' => $contact['name'], 'email' => $desk ? null : $user?->email,
                'phone' => str_starts_with($contact['phone'], '0') ? '+88'.$contact['phone'] : $contact['phone'],
                'stay_status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'at_property',
                'total_night' => count($stay->dates), 'actual_price' => $room->price, 'subtotal' => $subtotal,
                'total_paisa' => $total, 'total_price' => $total / 100, 'discount' => (int) round(-$quote['lines']['Discount'] / 100),
            ]);
            if ($desk) {
                \App\Services\Hotel::log('desk.'.$draft['channel'],$ref);
            }
            $this->assign($booking,$stay,$units);
            if (!$desk && $user?->hasVerifiedEmail() && config('services.hotel.confirmations')) {
                \App\Jobs\SendStayConfirmation::dispatch($ref)->onConnection('database');
            }
        }, 3);
        if (!$user) {
            $refs=$request->session()->get('guest_receipts',[]);
            $refs[]=$ref;
            $request->session()->put('guest_receipts',array_slice(array_unique($refs),-5));
        }
        $request->session()->forget('book_date');
        return $receipt;
    }

    private function assign(Booking $booking, Stay $stay, array $units): void
    {
        $link = ['booking_id' => $booking->id, 'room_id' => $booking->rooms_id];
        $claims = [];
        foreach (array_slice($units, 0, $booking->number_of_rooms) as $unit) {
            DB::table('booking_room_lists')->insert($link + ['room_number_id' => $unit]);
            foreach ($stay->dates as $date) {
                $claims[] = ['booking_id' => $booking->id, 'room_number_id' => $unit, 'stay_date' => $date];
            }
        }
        DB::table('unit_nights')->insert($claims);
        foreach ($stay->dates as $date) {
            DB::table('room_booked_dates')->insert($link + ['book_date' => $date]);
        }
    }

    public function move(Request $request, string $reference)
    {
        $owned = Booking::where('reference',$reference)->where('user_id',auth()->id())->firstOrFail();
        return DB::transaction(function () use ($request,$owned,$reference) {
            $room = Room::lockForUpdate()->findOrFail($owned->rooms_id);
            $booking = Booking::lockForUpdate()->findOrFail($owned->id);
            $package = json_decode($booking->package??'{}',true);
            abort_unless($booking->stay_status==='confirmed' && $booking->payment_status==='unpaid'
                && $booking->check_in>now('Asia/Dhaka')->toDateString() && ($package['plan']??'')!=='advance',409);
            if (DB::table('hotel_orders')->where('booking_id',$booking->id)->whereIn('state',['requested','approved'])->exists()) {
                return redirect()->route('receipt',$reference)->withErrors(['day'=>__('Resolve linked service requests before changing dates.')]);
            }
            $stay = Stay::from($request->only('check_in','check_out')+[
                'persion'=>$booking->persion,'number_of_rooms'=>$booking->number_of_rooms,'children'=>$package['children']??0,
            ]);
            $quote = $stay->quote($room,$package);
            $digest = hash_hmac('sha256',json_encode([$reference,$booking->check_in,$booking->check_out,$stay->data,$quote]),config('app.key'));
            if (!$request->has('accept')) {
                return view('grand.move',compact('booking','stay','quote','digest'));
            }
            abort_unless(is_string($request->accept) && hash_equals($digest,$request->accept),409);
            // Roll back every release if any night is no longer available.
            foreach (['unit_nights','room_booked_dates','booking_room_lists'] as $table) {
                DB::table($table)->where('booking_id',$booking->id)->delete();
            }
            $units = $stay->units($room,true);
            abort_if(count($units)<$booking->number_of_rooms,409);
            \App\Services\Ledger::reverseDemo($booking);
            $booking->update([
                'check_in'=>$stay->data['check_in'],'check_out'=>$stay->data['check_out'],'package'=>json_encode($quote),
                'total_night'=>count($stay->dates),'actual_price'=>$room->price,
                'subtotal'=>$room->price*$booking->number_of_rooms*count($stay->dates),
                'total_paisa'=>$quote['total'],'total_price'=>$quote['total']/100,
                'discount'=>(int)round(-$quote['lines']['Discount']/100),
            ]);
            $this->assign($booking,$stay,$units);
            \App\Services\Hotel::log('guest.change_dates',$reference);
            return redirect()->route('receipt',$reference);
        },3);
    }

    public function simulate(Request $request, string $reference)
    {
        $data = $request->validate([
            'reference'=>'required|uuid','portion'=>'required|in:half,balance',
            'method'=>'required|in:bKash,Nagad,Rocket,Visa,Mastercard,bank',
            'result'=>'required|in:success,failure,timeout',
        ]);
        DB::transaction(function () use ($reference,$data,$request) {
            $stay = $this->owned($request,$reference)->lockForUpdate()->firstOrFail();
            \App\Services\Ledger::simulate($stay,$data);
        });
        return redirect()->route('receipt',$reference);
    }

    public function receipt(Request $request, string $reference)
    {
        $booking = $this->owned($request,$reference)->firstOrFail();
        return view('frontend.checkout.receipt', compact('booking'));
    }

    public function history(Request $request)
    {
        $bookings = Booking::where('user_id', $request->user()->id)->whereNotNull('reference')
            ->latest('id')->paginate(15);
        return view('frontend.checkout.history', compact('bookings'));
    }

    public function cancel(Request $request, string $reference)
    {
        $request->validate(['confirm' => 'accepted']);
        $owned = $this->owned($request,$reference)->firstOrFail();
        DB::transaction(function () use ($owned) {
            Room::lockForUpdate()->findOrFail($owned->rooms_id);
            $booking = Booking::lockForUpdate()->findOrFail($owned->id);
            if ($booking->stay_status === 'cancelled') {
                return;
            }
            abort_if((json_decode($booking->package ?? '{}', true)['plan'] ?? '') === 'advance', 409);
            abort_unless($booking->stay_status === 'confirmed' && $booking->payment_status === 'unpaid'
                && $booking->check_in > now('Asia/Dhaka')->toDateString(), 409);
            foreach (['unit_nights', 'booking_room_lists', 'room_booked_dates'] as $table) {
                DB::table($table)->where('booking_id', $booking->id)->delete();
            }
            \App\Services\Ledger::reverseDemo($booking);
            DB::table('hotel_orders')->where('booking_id',$booking->id)->whereIn('state',['requested','approved'])->update(['state'=>'cancelled','updated_at'=>now()]);
            $booking->update(['stay_status' => 'cancelled']);
        }, 3);
        return redirect()->route('receipt', $reference);
    }

    public function BookingList(Request $request)
    {
        $filter = $request->validate(['q'=>'nullable|string|max:100','date'=>'nullable|date_format:Y-m-d']);
        $allData = Booking::with('assign_rooms')->when($filter['q']??null,fn($q,$v)=>$q->where(fn($s)=>$s->where('code',$v)->orWhere('name','like','%'.$v.'%')))
            ->when($filter['date']??null,fn($q,$day)=>$q->where('check_in','<=',$day)->where('check_out','>=',$day))
            ->latest('id')->paginate(25)->withQueryString();
        return view('backend.booking.booking_list', compact('allData'));
    }
}
