<!doctype html><html lang="{{ $lang }}" dir="{{ $dir }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('piping_class.title') }}</title>@include('partials.shell')</head><body><div class="app">@include('partials.sidebar')<div class="wrap">@include('partials.topbar')<section style="max-width:1100px;padding:20px;overflow-wrap:anywhere">
<h1>{{ __('piping_class.title') }}</h1>
<p style="color:var(--muted);line-height:1.7">{{ __('piping_class.subtitle') }}</p>
<p style="font-size:12px;color:var(--muted)">{{ __('piping_class.note') }}</p>
<p><a href="/projects/{{ $project->code }}/piping/workspace?lang={{ $lang }}" style="color:var(--accent)">← {{ __('piping_class.back') }}</a></p>

@if(session('status'))<div role="status" style="margin:12px 0;padding:10px 12px;border-radius:8px;border:1px solid #14532d;background:rgba(20,83,45,.15);color:#166534">{{ session('status') }}</div>@endif
@if($errors->any())<div role="alert" style="margin:12px 0;padding:10px 12px;border-radius:8px;border:1px solid #7f1d1d;background:rgba(127,29,29,.12);color:#7f1d1d">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

@if($classes->isEmpty())
<p style="padding:12px;border:1px dashed var(--line);border-radius:8px;color:var(--muted)">{{ __('piping_class.empty') }}</p>
@else
<table data-tt border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr><th data-sort="text">{{ __('piping_class.code') }}</th><th data-sort="text">{{ __('piping_class.state') }}</th><th>DN span</th><th>{{ __('piping_class.design_basis') }}</th><th></th></tr></thead><tbody>
@foreach($classes as $c)
<tr>
<td class="mono">{{ $c->code }}</td>
<td><span style="padding:2px 8px;border-radius:999px;font-size:11px;border:1px solid {{ $c->isPublished() ? '#86efac' : '#fde68a' }};background:{{ $c->isPublished() ? '#f0fdf4' : '#fffbeb' }}">{{ $c->state }}</span></td>
<td class="mono">{{ $c->dn_span }}</td>
<td style="font-size:12px">{{ $c->design_pressure_mpa !== null ? $c->design_pressure_mpa.' MPa / '.$c->design_temperature_c.' °C' : '—' }} · {{ $c->fluid_service_category ?? '—' }}</td>
<td><a href="/projects/{{ $project->code }}/piping/classes/{{ $c->id }}?lang={{ $lang }}" style="color:var(--accent)">open →</a></td>
</tr>
@endforeach
</tbody></table>
@endif

@if($canManage)
<hr style="margin:24px 0;border:0;border-top:1px solid var(--line)">
<h2>{{ __('piping_class.create') }}</h2>
<form method="POST" action="/projects/{{ $project->code }}/piping/classes?lang={{ $lang }}" style="display:grid;gap:10px;max-width:720px;border:1px solid var(--line);border-radius:10px;padding:14px;background:var(--card)">
@csrf
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
<label>{{ __('piping_class.code') }}<input name="code" required maxlength="40" style="width:100%;padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)"></label>
<label>DN from<input name="span_from" type="number" min="1" required style="width:100%;padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)"></label>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
<label>{{ __('piping_class.name_en') }}<input name="name_en" required maxlength="120" style="width:100%;padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)"></label>
<label>{{ __('piping_class.name_fa') }}<input name="name_fa" required maxlength="120" style="width:100%;padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)"></label>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
<label>DN to<input name="span_to" type="number" min="2" required style="width:100%;padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)"></label>
<div style="align-self:end;color:var(--muted);font-size:11px">{{ __('piping_class.span') }} — half-open [from, to)</div>
</div>
<button type="submit" style="padding:8px 14px;background:#2563eb;color:#fff;border:0;border-radius:6px;width:fit-content">{{ __('piping_class.create') }}</button>
</form>
@else
<p style="margin-top:18px;color:var(--muted);font-size:12px">Read-only (not owner or project archived / not entitled).</p>
@endif
</section></div></div></body></html>
