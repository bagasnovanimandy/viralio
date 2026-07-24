@php
    /** @var \App\Models\UploadJob $job */
@endphp
<div class="space-y-2">
    <p class="text-sm text-gray-500">Attempts: {{ $job->attempts }}</p>
    <pre class="whitespace-pre-wrap rounded-lg bg-gray-100 p-4 text-sm text-danger-700 dark:bg-gray-800 dark:text-danger-400">{{ $job->error_message ?? 'No error message recorded.' }}</pre>
</div>
