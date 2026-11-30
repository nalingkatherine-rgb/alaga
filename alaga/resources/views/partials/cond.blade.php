@php $m = ['good' => 'text-bg-success', 'fair' => 'text-bg-info', 'needs_repair' => 'text-bg-warning', 'unserviceable' => 'text-bg-danger']; @endphp
<span class="badge {{ $m[$c] ?? 'text-bg-light' }}">{{ isset(\App\Models\Asset::CONDITIONS[$c]) ? __(\App\Models\Asset::CONDITIONS[$c]) : $c }}</span>
