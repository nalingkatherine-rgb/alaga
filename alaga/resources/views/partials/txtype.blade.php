@php $map = ['receipt' => ['Receipt', 'text-bg-success'], 'issue' => ['Issue', 'text-bg-primary'], 'adjustment' => ['Adjustment', 'text-bg-secondary']]; @endphp
<span class="badge {{ $map[$t][1] ?? 'text-bg-light' }}">{{ isset($map[$t]) ? __($map[$t][0]) : $t }}</span>
