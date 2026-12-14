@php
    $inputId = $inputId ?? ('bobot_' . uniqid());
    $val = (int) ($value ?? 1);
    $pct = min(100, max(5, (int) round(($val / 20) * 100)));
@endphp
<div class="js-bobot-control">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <label class="form-label mb-0" for="{{ $inputId }}">Bobot Progres</label>
        <span class="mono-code js-bobot-badge" style="font-size: 0.74rem;">{{ $val }} / 20 ({{ $pct }}%)</span>
    </div>
    <div class="progress mb-2" style="height: 8px; background: #e2e8f0; border-radius: 999px;">
        <div
            class="progress-bar js-bobot-bar"
            role="progressbar"
            style="width: {{ $pct }}%; background-color: #0052cc; border-radius: 999px; transition: width 0.15s ease;"
            aria-valuenow="{{ $val }}"
            aria-valuemin="1"
            aria-valuemax="20"
        ></div>
    </div>
    <input
        type="range"
        name="bobot"
        id="{{ $inputId }}"
        min="1"
        max="20"
        value="{{ $val }}"
        class="form-range js-bobot-range"
    >
</div>
