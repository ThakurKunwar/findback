@props(['report'])
<x-ui.badge :tone="$report->status->tone()" :dot="true" {{ $attributes }}>{{ $report->status->label() }}</x-ui.badge>
