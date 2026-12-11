<?php

namespace App\Printers;

use PDF;

class AggregateBooking extends Printer
{
    private function validBooking($booking): bool
    {
        if ($booking->getValue('booked', false) == 0 && $booking->getValue('delivered', false) == 0) {
            return false;
        }

        return true;
    }

    private function getFilename($obj): string
    {
        $names = [];

        if ($obj->aggregate->orders->count() <= aggregatesConvenienceLimit()) {
            foreach ($obj->aggregate->orders as $order) {
                $names[] = sprintf('%s %s', $order->supplier->name, $order->internal_number);
            }
        }

        $names = implode(' / ', $names);
        return sanitizeFilename(__('texts.orders.documents.shipping.filename', ['suppliers' => $names]));
    }

    public function document($obj, $type, $request)
    {
        $bookings = [];

        if ($this->validBooking($obj)) {
            $bookings[] = $obj;
        }

        foreach ($obj->user->friends as $friend) {
            $friend_booking = $obj->aggregate->bookingBy($friend);
            if ($this->validBooking($friend_booking)) {
                $bookings[] = $friend_booking;
            }
        }

        $pdf = PDF::loadView('documents.personal_aggregate_shipping', [
            'aggregate' => $obj->aggregate,
            'bookings' => $bookings,
        ]);

        return $pdf->download($this->getFilename($obj));
    }
}
