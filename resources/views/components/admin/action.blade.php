@props(['action'])
@php
    $labels = [
        'user.registered' => 'joined',
        'user.profile_updated' => 'updated their profile',
        'user.password_changed' => 'changed their password',
        'user.suspended' => 'suspended an account',
        'user.restored' => 'restored an account',
        'user.role_changed' => 'changed a role',
        'report.created' => 'posted a report',
        'report.updated' => 'edited a report',
        'report.closed' => 'closed a report',
        'report.renewed' => 'renewed a report',
        'report.flagged' => 'reported a listing',
        'report.hidden' => 'took a report down',
        'report.restored' => 'restored a report',
        'report.review_cleared' => 'cleared warning flags',
        'report.flags_dismissed' => 'dismissed flags',
        'claim.submitted' => 'sent a claim',
        'claim.approved' => 'approved a claim',
        'claim.rejected' => 'rejected a claim',
        'claim.withdrawn' => 'withdrew a claim',
        'claim.handover_completed' => 'confirmed a handover',
        'match.dismissed' => 'dismissed a match',
        'match.reviewed' => 'reviewed a match',
        'match.reopened' => 'reopened a match',
        'settings.updated' => 'changed settings',
    ];
@endphp
{{ $labels[$action] ?? str_replace('.', ' ', $action) }}
