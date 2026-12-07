@if ($req->status === 'failed')
    <span class="badge badge-red">Fallida</span>
@elseif ($req->status === 'pending')
    <span class="badge badge-amber">Pendiente</span>
@else
    @php($v = $req->latestVersion)
    @php($cls = ['approved' => 'badge-green', 'discarded' => 'badge-red', 'modified' => 'badge-violet', 'generated' => 'badge-blue', 'under_review' => 'badge-amber'][$v?->review_status] ?? '')
    <span class="badge {{ $cls }}">{{ $v?->reviewLabel() ?? 'Completada' }}</span>
@endif
