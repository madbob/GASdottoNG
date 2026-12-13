@php
$vats = array_map(fn($entry) => $entry['vat_number'], $entries);
$local = App\Supplier::whereIn('vat', $vats)->get();
@endphp

<x-larastrap::modal size="fullscreen">
    <div class="wizard_page">
        <div class="row">
            <div class="col-12">
                <p>{{ __('texts.imports.help.remote_nodes_index') }}</p>
                <hr>
            </div>
            <div class="col-12">
                <input type="search" class="form-control div-text-filter" data-div-target="#remoteSuppliers">
                <hr>
            </div>

            <div class="row">
                <div class="col-4 fw-bold">{{ __('texts.generic.name') }}</div>
                <div class="col-2 fw-bold">{{ __('texts.supplier.vat') }}</div>
                <div class="col-1 fw-bold">{{ __('texts.export.data.lists') }}</div>
                <div class="col-2 fw-bold">{{ __('texts.imports.updated') }}</div>
                <div class="col-2 fw-bold">{{ __('texts.imports.last_read') }}</div>
                <div class="col-1 fw-bold text-end">{{ __('texts.imports.do') }}</div>
            </div>

            <hr>

            <div id="remoteSuppliers">
                @foreach($entries as $index => $entry)
                    @php
                    $mine = $local->firstWhere('vat', $entry['vat_number']);
                    $collapse_link = sprintf('supplier_details_%s', $index);
                    @endphp

                    <div class="row mb-1">
                        <div class="col-4">
                            <span class="text-filterable-cell">{{ $entry['name'] }}</span>
                        </div>
                        <div class="col-2">
                            <span class="text-filterable-cell">{{ $entry['vat_number'] }}</span>
                        </div>
                        <div class="col-1">
                            {{ count($entry['pricelists']) }}
                        </div>
                        <div class="col-2">
                            {{ printableDate($entry['updated_at']) }}
                        </div>
                        <div class="col-2">
                            {{ $mine ? printableDate($mine->remote_lastimport) : __('texts.generic.never') }}
                        </div>
                        <div class="col-1 text-end">
                            <x-ls::link :triggers_collapse="$collapse_link" tlabel="generic.details" />
                        </div>

                        <div class="col-12">
                            <x-ls::collapse :id="$collapse_link">
                                <div class="row">
                                    <div class="col-4 fw-bold">{{ __('texts.generic.name') }}</div>
                                    <div class="col-2 fw-bold">{{ __('texts.generic.gas') }}</div>
                                    <div class="col-2 fw-bold">{{ __('texts.products.list') }}</div>
                                    <div class="col-2 fw-bold">{{ __('texts.imports.updated') }}</div>
                                    <div class="col-2 fw-bold text-end">{{ __('texts.imports.do') }}</div>
                                </div>

                                <hr>

                                @foreach($entry['pricelists'] as $pricelist)
                                    <div class="row mb-1">
                                        <div class="col-4">
                                            <span class="text-filterable-cell">{{ $pricelist['name'] }}</span>
                                        </div>
                                        <div class="col-2">
                                            {{ count($pricelist['gas']) }}
                                        </div>
                                        <div class="col-2">
                                            {{ $pricelist['products'] }}
                                        </div>
                                        <div class="col-2">
                                            {{ printableDate($pricelist['updated_at']) }}
                                        </div>
                                        <div class="col-2 text-end">
                                            <form action="{{ route('import.gdxp', ['remoteid' => $pricelist['id']]) }}" method="POST">
                                                <input type="hidden" name="step" value="read">
                                                <input type="hidden" name="url" value="{{ $pricelist['links']['gdxp'] }}">
                                                @if($mine && $mine->remote_listid == $pricelist['id'])
                                                    <button type="submit" class="btn btn-sm btn-warning">{{ __('texts.generic.update') }}</button>
                                                @else
                                                    <button type="submit" class="btn btn-sm btn-success">{{ __('texts.imports.do') }}</button>
                                                @endif
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </x-ls::collapse>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-larastrap::modal>
