<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index()
    {
        $this->authorizeAdmin();

        $bookings = Booking::latest()->paginate(20);
        return view('admin.bookings.index', compact('bookings'));
    }

    public function show(Booking $booking)
    {
        $this->authorizeAdmin();

        return view('admin.bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,cancelled',
        ]);

        $booking->status = $validated['status'];
        $booking->save();

        return redirect()->back()->with('success', 'Booking status updated successfully!');
    }

    public function destroy(Booking $booking)
    {
        $this->authorizeAdmin();

        $booking->delete();
        return redirect()->route('admin.bookings.index')->with('success', 'Booking deleted successfully!');
    }

    private function authorizeAdmin(): void
    {
        $user = request()->user();

        if (!$user || !($user->is_admin ?? false)) {
            abort(403, 'Unauthorized action.');
        }
    }
}
