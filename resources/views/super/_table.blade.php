<div class="platform-table-scroll">
<table class="platform-table">
  <thead><tr><th>Institution</th><th>Students</th><th>Package</th><th>Licence expiry</th><th>Status</th><th>Billing</th>@if($manage)<th><span class="sr-only">Actions</span></th>@endif</tr></thead>
  <tbody>
  @forelse($rows as $s)
    @php($status = !$s->active ? 'suspended' : ($s->expires_on && $s->expires_on->lt(today()) ? 'expired' : 'active'))
    <tr>
      <td data-label="Institution"><strong>{{ $s->name }}</strong><small>{{ $s->admin->email ?? 'No admin assigned' }}</small><small>{{ ucfirst($s->institution_type ?: 'school') }} · {{ $s->created_at->format('d M Y') }}</small></td>
      <td data-label="Students">{{ number_format($s->student_count) }}@if($s->package?->student_limit) <small>of {{ number_format($s->package->student_limit) }}</small>@endif</td>
      <td data-label="Package">{{ $s->package->name ?? 'Unassigned' }}</td>
      <td data-label="Licence expiry">
        @if($s->expires_on)
          @php($days = (int) today()->diffInDays($s->expires_on, false))
          <strong>{{ $days < 0 ? 'Expired' : ($days === 0 ? 'Today' : $days.' day'.($days === 1 ? '' : 's').' left') }}</strong>
          <small>{{ $s->expires_on->format('d M Y') }}</small>
        @else
          <small>No expiry set</small>
        @endif
      </td>
      <td data-label="Status"><span class="platform-badge {{ $status }}">{{ ucfirst($status) }}</span></td>
      <td data-label="Billing"><strong>₹{{ number_format($s->billAmount($s->student_count)) }}</strong><small>per {{ ($s->package->period ?? 'monthly') === 'yearly' ? 'year' : 'month' }}</small></td>
      @if($manage)
      <td><button type="button" class="alt sm manage-school"
        data-id="{{ $s->id }}" data-name="{{ $s->name }}" data-package="{{ $s->package_id }}"
        data-price="{{ $s->custom_price }}" data-expires="{{ $s->expires_on?->toDateString() }}"
        data-active="{{ $s->active ? 1 : 0 }}">Manage</button></td>
      @endif
    </tr>
  @empty
    <tr><td colspan="{{ $manage ? 7 : 6 }}">No schools found.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
