<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'phone' => 'required|string|max:20',
                'visit_date' => 'required|date|after:today',
            ]);

            $booking = Booking::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'visit_date' => $validated['visit_date'],
                'email' => null,
                'number_of_guests' => 1,
                'message' => null,
            ]);

            $this->sendSMS($booking);

            return redirect()->route('visit')->with('success', 'Your booking has been submitted! You will receive a confirmation SMS shortly.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            \Log::error('Booking error', ['message' => $e->getMessage()]);
            return redirect()->back()->withErrors(['error' => 'There was an error processing your booking. Please try again.'])->withInput();
        }
    }

    private function sendSMS(Booking $booking): void
    {
        $apiKey = (string) config('services.semaphore.key', '');
        $senderName = (string) config('services.semaphore.sender_name', 'METTACITY');

        if ($apiKey === '') {
            return;
        }

        $message = "Hello {$booking->name}! Your booking at Mettacity for {$booking->visit_date->format('M d, Y')} has been received. We'll confirm your reservation soon. Thank you!";

        try {
            Http::timeout(10)->asForm()->post('https://api.semaphore.co/api/v4/messages', [
                'apikey' => $apiKey,
                'number' => $booking->phone,
                'message' => $message,
                'sendername' => $senderName,
            ])->throw();
        } catch (\Throwable $e) {
            \Log::error('SMS sending failed', ['message' => $e->getMessage(), 'booking_id' => $booking->id]);
        }
    }
}
