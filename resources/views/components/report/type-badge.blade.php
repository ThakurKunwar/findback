@props(['report'])
<x-ui.badge :tone="$report->type->value === 'lost' ? 'clay' : 'sage'" {{ $attributes }}>{{ $report->type->value === 'lost' ? 'Lost' : 'Found' }}</x-ui.badge>
