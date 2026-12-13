@extends('admin.admin_dashboard')
@section('admin')
<div class="page-content">
    <h1>Reservations</h1>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Reference</th><th>Guest</th><th>Arrival</th><th>Departure</th><th>Rooms</th><th>Total (BDT)</th><th>Front desk</th></tr></thead>
            <tbody>
            @forelse($allData as $booking)
                <tr>
                    <td>{{ $booking->code }} · {{ $booking->stay_status ?? 'Legacy' }}</td>
                    <td>{{ $booking->name }}</td>
                    <td>{{ $booking->check_in }}</td>
                    <td>{{ $booking->check_out }}</td>
                    <td>{{ $booking->number_of_rooms }}</td>
                    <td>{{ number_format(is_null($booking->total_paisa) ? $booking->total_price : $booking->total_paisa/100, 2) }} · {{ $booking->payment_status }}</td>
                    <td>
                        @if($booking->reference)
                        <form action="{{ route('desk.update', $booking->reference) }}" method="post">
                            @csrf
                            @if($booking->stay_status === 'confirmed' && $booking->check_in <= now('Asia/Dhaka')->toDateString() && $booking->check_out > now('Asia/Dhaka')->toDateString())
                                <button class="btn btn-primary" name="action" value="arrive">Check in</button>
                            @elseif($booking->stay_status === 'checked_in' && $booking->payment_status === 'unpaid')
                                <button class="btn btn-success" name="action" value="collect">Record full cash payment</button>
                            @elseif($booking->stay_status === 'checked_in' && $booking->payment_status === 'paid')
                                <button class="btn btn-primary" name="action" value="depart">Check out</button>
                            @endif
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">No reservations yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $allData->links() }}
</div>
@endsection
