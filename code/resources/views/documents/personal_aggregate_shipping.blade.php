<!DOCTYPE html>
<html lang="it">
    <head>
        <style>
            table {
                border-spacing: 0;
                border-collapse: collapse;
            }

            table th, table td {
                padding: 5px;
            }
        </style>

        <meta charset="utf-8">
    </head>

    <body>
        <h3>{{ __('texts.orders.files.order.shipping') }}<br/>
            @if($aggregate->orders()->count() <= aggregatesConvenienceLimit())
                @foreach($aggregate->orders as $order)
                    {{ $order->supplier->name }} {{ $order->internal_number }}<br/>
                @endforeach
            @endif
        </h3>

        @php
        $valid_bookings = 0;
        $super_total_booked = 0;
        $super_total_delivered = 0;
        $allAggregatedModifiers = [];
        $allSummary = [];
        @endphp

        @foreach($bookings as $super_booking)
            @if($super_booking->getValue('booked', false) == 0 && $super_booking->getValue('delivered', false) == 0)
                @continue
            @endif

            @php
            $booked_cell_value = $delivered_cell_value = 0;
            @endphp

            <table border="1" style="width: 100%" nobr="true">
                <thead>
                    <tr>
                        <th scope="col" colspan="5">
                            <strong>{{ $super_booking->user->printableName() }}</strong>
                        </th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($super_booking->bookings as $booking)
                        @if($booking->products->isEmpty() == false)
                            @php

                            $booked = $booking->getValue('booked', false, true);
                            $delivered = $booking->getValue('delivered', false, true);
                            $booked_cell_value += $booked;
                            $delivered_cell_value += $delivered;
                            $super_total_booked += $booked;
                            $super_total_delivered += $delivered;

                            $valid_bookings++;

                            $supplier_name = $booking->order->supplier->printableName();
                            if (!isset($allSummary[$supplier_name])) {
                                $allSummary[$supplier_name] = [];
                            }

                            $local_values = [];

                            foreach ($booking->products as $product) {
                                if ($product->variants->isEmpty() == false) {
                                    foreach ($product->variants as $variant) {
                                        if (!empty($variant->quantity) || !empty($variant->delivered)) {
                                            $local_values[] = [
                                                $product->product,
                                                sprintf('%s - %s', $product->product->printableName(), $variant->printableName()),
                                                $variant->quantity,
                                                $variant->quantityValue(),
                                                $variant->delivered,
                                                $variant->deliveredValue(),
                                            ];
                                        }
                                    }
                                }
                                else {
                                    if (!empty($product->quantity) || !empty($product->delivered)) {
                                        $local_values[] = [
                                            $product->product,
                                            $product->product->printableName(),
                                            $product->quantity,
                                            $product->getValue('booked'),
                                            $product->delivered,
                                            $product->getValue('delivered'),
                                        ];
                                    }
                                }
                            }

                            $local_rows = [];

                            foreach($local_values as $value) {
                                $product = $value[0];
                                $name = $value[1];

                                if (!isset($allSummary[$supplier_name][$name])) {
                                    $allSummary[$supplier_name][$name] = [
                                        $product,
                                        $name,
                                        0,
                                        0,
                                        0,
                                        0,
                                    ];
                                }

                                $allSummary[$supplier_name][$name][2] += $value[2];
                                $allSummary[$supplier_name][$name][3] += $value[3];
                                $allSummary[$supplier_name][$name][4] += $value[4];
                                $allSummary[$supplier_name][$name][5] += $value[5];

                                $local_rows[] = [
                                    $name,
                                    printableQuantity($value[2], $product->measure->discrete, 2, ','),
                                    printablePriceCurrency($value[3], ','),
                                    printableQuantity($value[4], $product->measure->discrete, 2, ','),
                                    printablePriceCurrency($value[5], ','),
                                ];
                            }

                            @endphp

                            <tr>
                                <td colspan="5"><strong>{{ $supplier_name }}</strong></td>
                            </tr>

                            <tr>
                                <td width="40%"><strong>{{ __('texts.products.name') }}</strong></td>
                                <td width="15%"><strong>{{ __('texts.orders.booking.statuses.booked') }}</strong></td>
                                <td width="15%">&nbsp;</td>
                                <td width="15%"><strong>{{ __('texts.orders.booking.statuses.shipped') }}</strong></td>
                                <td width="15%">&nbsp;</td>
                            </tr>

                            @foreach($local_rows as $row)
                                <tr>
                                    @foreach($row as $value)
                                        <td>{{ $value }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endif
                    @endforeach

                    @if(!empty($booking->notes))
                        <tr>
                            <td colspan="5">{!! nl2br($booking->notes) !!}</td>
                        </tr>
                    @endif

                    @php
                    $booking_modifiers = $booking->aggregatedModifiers();
                    $allAggregatedModifiers = App\ModifiedValue::mergeAggregated($allAggregatedModifiers, $booking_modifiers);
                    @endphp

                    @foreach($booking_modifiers as $am)
                        <tr>
                            <th scope="row" colspan="5"><strong>{{ $am->name }}: {{ App\ModifiedValue::printAggregated($am) }}</th>
                        </tr>
                    @endforeach

                    <tr>
                        <th scope="row" colspan="5"><strong>{{ __('texts.orders.totals.booked') }}: {{ printablePriceCurrency($booked_cell_value, ',') }}</strong></th>
                    </tr>
                    <tr>
                        <th scope="row" colspan="5"><strong>{{ __('texts.orders.totals.shipped') }}: {{ printablePriceCurrency($delivered_cell_value, ',') }}</strong></th>
                    </tr>
                </tbody>
            </table>

            <p>&nbsp;</p>
        @endforeach

        @if($valid_bookings > 1)
            <hr>
            <p>&nbsp;</p>

            @php
            ksort($allSummary);
            @endphp

            <table border="1" style="width: 100%" nobr="true">
                <thead>
                    <tr>
                        <th scope="col" colspan="5">
                            <strong>{{ __('texts.supplier.all') }}</strong>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($allSummary as $supplier_name => $products)
                        @php
                        ksort($products);
                        @endphp

                        <tr>
                            <td colspan="5"><strong>{{ $supplier_name }}</strong></td>
                        </tr>
                        <tr>
                            <td width="40%"><strong>{{ __('texts.products.name') }}</strong></td>
                            <td width="15%"><strong>{{ __('texts.orders.booking.statuses.booked') }}</strong></td>
                            <td width="15%">&nbsp;</td>
                            <td width="15%"><strong>{{ __('texts.orders.booking.statuses.shipped') }}</strong></td>
                            <td width="15%">&nbsp;</td>
                        </tr>

                        @foreach($products as $row)
                            <tr>
                                <td>{{ $row[1] }}</td>
                                <td>{{ printableQuantity($row[2], $row[0]->measure->discrete, 2, ',') }}</td>
                                <td>{{ printablePriceCurrency($row[3], ',') }}</td>
                                <td>{{ printableQuantity($row[4], $row[0]->measure->discrete, 2, ',') }}</td>
                                <td>{{ printablePriceCurrency($row[5], ',') }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
            <p>&nbsp;</p>

            <table border="1" style="width: 100%" nobr="true">
                <thead>
                    <tr>
                        <th scope="col" colspan="5">
                            <strong>{{ __('texts.orders.totals.total') }}</strong>
                        </th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($allAggregatedModifiers as $am)
                        <tr>
                            <th scope="row" colspan="5"><strong>{{ $am->name }}: {{ App\ModifiedValue::printAggregated($am) }}</th>
                        </tr>
                    @endforeach

                    <tr>
                        <th scope="row" colspan="5"><strong>{{ __('texts.orders.totals.booked') }}: {{ printablePriceCurrency($super_total_booked, ',') }}</strong></th>
                    </tr>
                    <tr>
                        <th scope="row" colspan="5"><strong>{{ __('texts.orders.totals.shipped') }}: {{ printablePriceCurrency($super_total_delivered, ',') }}</strong></th>
                    </tr>
                </tbody>
            </table>
        @endif
    </body>
</html>
