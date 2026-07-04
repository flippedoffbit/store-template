<div class="grid grid-cols-2 gap-4">
    <div>
        <h3 class="text-sm font-semibold mb-2">Raw payload</h3>
        <pre class="text-xs whitespace-pre-wrap break-words bg-gray-50 dark:bg-gray-800 rounded p-3">{{ json_encode($record->raw_payload, JSON_PRETTY_PRINT) }}</pre>
    </div>
    <div>
        <h3 class="text-sm font-semibold mb-2">Normalized</h3>
        <pre class="text-xs whitespace-pre-wrap break-words bg-gray-50 dark:bg-gray-800 rounded p-3">{{ json_encode($record->normalized, JSON_PRETTY_PRINT) }}</pre>
    </div>
    @if ($record->validation_errors)
        <div class="col-span-2">
            <h3 class="text-sm font-semibold mb-2 text-danger-600">Validation errors</h3>
            <pre class="text-xs whitespace-pre-wrap break-words bg-danger-50 dark:bg-danger-950 rounded p-3">{{ json_encode($record->validation_errors, JSON_PRETTY_PRINT) }}</pre>
        </div>
    @endif
</div>
