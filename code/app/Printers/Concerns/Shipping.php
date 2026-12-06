<?php

/*
    Per la formattazione del Dettaglio Consegne
*/

namespace App\Printers\Concerns;

use App\Helpers\CirclesFilter;
use App\Formatters\User as UserFormatter;
use App\Formatters\Order as OrderFormatter;
use App\Printers\PrintParams;
use App\ModifiedValue;

trait Shipping
{
    private function collectModifiersTotal($booking, $aggregate_data, $params)
    {
        $isolate_friends = $params->isolate_friends;
        $extra_modifiers = $params->extra_modifiers;

        $total_modifiers = 0;
        $labels = [];

        if ($isolate_friends) {
            $modifiers = $booking->applyModifiers($aggregate_data, false);
        }
        else {
            $modifiers = $booking->applyModifiersWithFriends($aggregate_data);
        }

        $modifiers = $this->filterExtraModifiers($modifiers, $extra_modifiers);

        $aggregated_modifiers = ModifiedValue::aggregateByType($modifiers);
        foreach ($aggregated_modifiers as $am) {
            $labels[$am->name] = printablePrice($am->total_amount);
            $total_modifiers += $am->amount;
        }

        return [$labels, $total_modifiers];
    }

    /*
        All'occorrenza, qui "falsifico" temporaneamente lo stato della
        prenotazione per far tornare i conti in fase di valutazione dei
        modificatori
    */
    private function fakeBookingStatus($status, $isolate_friends, $booking)
    {
        $original_booking_status = null;

        if ($status == 'pending' && ($booking->status == 'shipped' || $booking->status == 'saved')) {
            $original_booking_status = $booking->status;
            $booking->status = $status;

            if ($isolate_friends === false) {
                foreach ($booking->friends_bookings as $friend) {
                    $friend->status = $status;
                }
            }
        }

        return $original_booking_status;
    }

    private function restoreBookingStatus($original_booking_status, $isolate_friends, $booking)
    {
        if ($original_booking_status != null) {
            $booking->status = $original_booking_status;

            if ($isolate_friends === false) {
                foreach ($booking->friends_bookings as $friend) {
                    $friend->status = $original_booking_status;
                }
            }
        }
    }

    public function formatShipping($order, PrintParams $params, CirclesFilter $circles)
    {
        $ret = (object) [
            'headers' => $params->fields->headers,
            'contents' => [],
            'products' => [],
        ];

        $formattable_product = OrderFormatter::formattableColumns('shipping');
        $internal_formattable_product = OrderFormatter::formattableColumns('system');
        $internal_offsets = $this->offsetsByStatus($params->status);

        $bookings = $params->getBookings($order);
        $bookings = $circles->sortBookings($bookings);
        $listed_products = [];

        $modifiers = $order->involvedModifiers(true);
        $aggregate_data = $order->minimumRedux($modifiers);

        foreach ($bookings as $booking) {
            $obj = (object) [
                'user_id' => $booking->user->id,

                /*
                    Questi parametri vengono usati per riordinare le
                    prenotazioni rastrellate da diversi ordini, quando genero il
                    documento di Dettaglio Consegne per un aggregato
                */
                'user_sorting' => $booking->user->lastname,
                'gas_sorting' => $booking->user->gas_id,
                'circles_sorting' => $circles->bookingSorting($booking),

                'user' => UserFormatter::format($booking->user, $params->fields->user_columns, $order->aggregate),
                'supplier' => $order->supplier,
                'products' => [],
                'totals' => [],
                'notes' => ! empty($booking->notes) ? [$booking->notes] : [],
            ];

            $products = $params->getProducts($booking);

            foreach ($products as $booked) {
                if (isset($listed_products[$booked->product_id])) {
                    $product = $listed_products[$booked->product_id];
                    $booked->setRelation('product', $product);
                }
                else {
                    $product = $booked->product;
                    $listed_products[$booked->product_id] = $product;
                }

                $summary = $booked->as_summary;

                $row = $this->formatProduct($params->fields->product_columns, $formattable_product, $summary->products[$booked->product->id], $product, $internal_offsets);
                if (! empty($row)) {
                    $obj->products = array_merge($obj->products, $row);

                    if ($params->include_products_summary) {
                        $finalproducts = $this->formatProduct([
                            'name', 'plain_quantity', 'plain_price'
                        ], $internal_formattable_product, $summary->products[$booked->product->id], $product, $internal_offsets);

                        foreach($finalproducts as $finalproduct) {
                            $name = $finalproduct[0];
                            if (!isset($ret->products[$name])) {
                                $ret->products[$name] = $finalproduct;
                            }
                            else {
                                $ret->products[$name][1] += $finalproduct[1];
                                $ret->products[$name][2] += $finalproduct[2];
                            }
                        }
                    }
                }
            }

            if (empty($obj->products)) {
                continue;
            }

            $original_booking_status = $this->fakeBookingStatus($params->status, $params->isolate_friends, $booking);

            [$labels_modifiers, $total_modifiers] = $this->collectModifiersTotal($booking, $aggregate_data, $params);
            $obj->totals = array_merge($obj->totals, $labels_modifiers);
            $obj->totals['total'] = $booking->getValue($internal_offsets->by_booking, $params->isolate_friends === false) + $total_modifiers;

            $this->restoreBookingStatus($original_booking_status, $params->isolate_friends, $booking);

            $ret->contents[] = $obj;
        }

        ksort($ret->products);
        foreach($ret->products as $index => $row) {
            $ret->products[$index][2] = printablePrice($row[2]);
        }

        return $ret;
    }
}
