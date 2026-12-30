@php
    $currentStatus = (string) ($getState() ?? 'Processing');
    $recordKey = $getRecord()->getKey();
    $options = ['Processing', 'Packaging', 'Shipping', 'Delivered', 'Cancelled'];
@endphp

<div class="fi-ta-select w-full min-w-[140px]" wire:key="order-status-select-{{ $recordKey }}-{{ $currentStatus }}" x-data x-on:click.stop>
    <div class="fi-input-wrp flex rounded-lg shadow-sm ring-1 transition duration-75 bg-white dark:bg-white/5 ring-gray-950/10 dark:ring-white/20 focus-within:ring-2 focus-within:ring-primary-600 dark:focus-within:ring-primary-500">
        <select
            aria-label="Order Status"
            class="fi-select-input block w-full border-none bg-transparent py-1.5 ps-3 pe-8 text-sm text-gray-950 focus:ring-0 dark:text-white sm:text-sm sm:leading-6"
            x-on:change="
                const nextVal = $event.target.value;
                const prevVal = @js($currentStatus);
                if (nextVal && nextVal !== prevVal) {
                    $event.target.value = prevVal;
                    $wire.promptStatusChange(@js((string) $recordKey), nextVal);
                }
            "
        >
            @foreach ($options as $opt)
                <option value="{{ $opt }}" @selected($currentStatus === $opt) class="bg-white text-gray-950 dark:bg-gray-900 dark:text-white">
                    {{ $opt }}
                </option>
            @endforeach
        </select>
    </div>
</div>
