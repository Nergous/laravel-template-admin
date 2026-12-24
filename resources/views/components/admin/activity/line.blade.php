@props(['entry', 'link' => true])

{{-- One activity log entry: icon, who did what, when. entry — ActivityLogResource as an array. --}}
@php($visual = \App\Support\ActivityVisuals::for($entry['action']))

<span class="activity-icon activity-icon-{{ $visual['tone'] }}" aria-hidden="true">
    <i data-feather="{{ $visual['icon'] }}"></i>
</span>
<span class="dashboard-activity-text">
    <strong>{{ $entry['actor'] }}</strong> {{ mb_strtolower($entry['action_label']) }}
    @if ($link && $entry['subject_url'])
        <a href="{{ $entry['subject_url'] }}">{{ $entry['subject'] }}</a>
    @else
        {{ $entry['subject'] }}
    @endif
    @if ($entry['changes_count'])
        <span class="text-muted">· {{ $entry['changes_count'] }} изм.</span>
    @endif
</span>
@if ($entry['created_at'])
    <span class="dashboard-activity-time">
        <time datetime="{{ $entry['created_at'] }}">{{ \Illuminate\Support\Carbon::parse($entry['created_at'])->diffForHumans() }}</time>
    </span>
@endif
