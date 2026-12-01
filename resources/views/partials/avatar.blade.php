@php($who = $name ?? \App\Services\Jammo::displayName())
<span class="avatar {{ $size ?? '' }}" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim((string) $who) ?: 'J', 0, 1)) }}</span>
