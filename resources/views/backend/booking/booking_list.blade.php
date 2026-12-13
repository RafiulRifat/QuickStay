@extends('admin.admin_dashboard')
@section('admin')
<div class="page-content">
    <h1>Reservations</h1>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Reference</th><th>Guest</th><th>Arrival</th><th>Departure</th><th>Rooms</th><th>Total (BDT)</th></tr></thead>
            <tbody>
            @forelse($allData as $booking)
                <tr>
                    <td>{{ $booking->code }} · {{ $booking->stay_status ?? 'Legacy' }}</td>
                    <td>{{ $booking->name }}</td>
                    <td>{{ $booking->check_in }}</td>
                    <td>{{ $booking->check_out }}</td>
                    <td>{{ $booking->number_of_rooms }}</td>
                    <td>{{ number_format($booking->total_price, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No reservations yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $allData->links() }}
</div>
@endsection
