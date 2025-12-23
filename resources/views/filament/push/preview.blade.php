<div class="space-y-2">
    <div class="text-sm text-gray-500">
        This is a visual preview of how the notification might look on a device.
    </div>

    <div class="rounded-xl border px-4 py-3 bg-gray-900 text-white max-w-sm">
        <div class="text-xs text-gray-400 mb-1">
            Moja Zgrada • now
        </div>
        <div class="font-semibold">
            {{ $getRecord()?->title ?? 'Notification title' }}
        </div>
        <div class="text-sm text-gray-200">
            {{ $getRecord()?->body ?? 'Notification body preview...' }}
        </div>
    </div>
</div>
