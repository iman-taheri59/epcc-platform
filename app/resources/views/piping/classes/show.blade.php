<!doctype html><html lang="{{ $lang }}" dir="{{ $dir }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $klass->code }} — {{ __('piping_class.title') }}</title>@include('partials.shell')</head><body><div class="app">@include('partials.sidebar')<div class="wrap">@include('partials.topbar')<section style="max-width:1200px;padding:20px;overflow-wrap:anywhere">
@php $fa = $lang==='fa'; @endphp
<h1 class="mono">{{ $klass->code }}</h1>
<p style="color:var(--muted)">{{ $fa ? $klass->name_fa : $klass->name_en }} · <span class="mono">{{ $klass->dn_span }}</span> · <span style="padding:2px 8px;border-radius:999px;font-size:11px;border:1px solid {{ $klass->isPublished() ? '#86efac' : '#fde68a' }};background:{{ $klass->isPublished() ? '#f0fdf4' : '#fffbeb' }}">{{ $klass->state }}</span></p>
<p><a href="/projects/{{ $project->code }}/piping/classes?lang={{ $lang }}" style="color:var(--accent)">← {{ __('piping_class.title') }}</a> · <a href="/projects/{{ $project->code }}/piping/workspace?lang={{ $lang }}" style="color:var(--accent)">{{ __('piping_class.back') }}</a></p>

@if(session('status'))<div role="status" style="margin:12px 0;padding:10px 12px;border-radius:8px;border:1px solid #14532d;background:rgba(20,83,45,.15);color:#166534">{{ session('status') }}</div>@endif
@if($errors->any())<div role="alert" style="margin:12px 0;padding:10px 12px;border-radius:8px;border:1px solid #7f1d1d;background:rgba(127,29,29,.12);color:#7f1d1d">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

{{-- design basis + fluid --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin:16px 0">
<div style="border:1px solid var(--line);border-radius:10px;padding:12px;background:var(--card)">
<h3 style="margin:0 0 8px">{{ __('piping_class.design_basis') }}</h3>
<p style="font-size:12px;color:var(--muted)">Current: {{ $klass->design_pressure_mpa ?? '—' }} MPa / {{ $klass->design_temperature_c ?? '—' }} °C</p>
@if($canManage)
<form method="POST" action="/projects/{{ $project->code }}/piping/classes/{{ $klass->id }}/design-basis?lang={{ $lang }}" style="display:grid;gap:8px">
@csrf
<div style="display:flex;gap:8px"><label style="flex:1">{{ __('piping_class.pressure') }}<input name="design_pressure_mpa" type="number" step="0.01" required value="{{ $klass->design_pressure_mpa }}" style="width:100%;padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)"></label>
<label style="flex:1">{{ __('piping_class.temperature') }}<input name="design_temperature_c" type="number" step="0.1" required value="{{ $klass->design_temperature_c }}" style="width:100%;padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)"></label></div>
<button style="padding:6px 12px;background:#2563eb;color:#fff;border:0;border-radius:6px;width:fit-content">save</button>
</form>
@endif
</div>
<div style="border:1px solid var(--line);border-radius:10px;padding:12px;background:var(--card)">
<h3 style="margin:0 0 8px">{{ __('piping_class.fluid') }}</h3>
<p style="font-size:12px;color:var(--muted)">Current: {{ $klass->fluid_service_category ?? '—' }}</p>
@if($canManage)
<form method="POST" action="/projects/{{ $project->code }}/piping/classes/{{ $klass->id }}/fluid-service?lang={{ $lang }}" style="display:grid;gap:8px">
@csrf
<select name="fluid_service_category" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
@foreach($fluidCategories as $cat)<option value="{{ $cat }}" @selected($klass->fluid_service_category===$cat)>{{ $cat }}</option>@endforeach
</select>
<button style="padding:6px 12px;background:#334155;color:#fff;border:0;border-radius:6px;width:fit-content">save</button>
</form>
@endif
</div>
</div>

@if($canManage && ! $klass->isPublished())
<div style="margin:10px 0;padding:10px 12px;border:1px solid #f59e0b;background:#fffbeb;border-radius:8px;display:flex;justify-content:space-between;align-items:center">
<div style="font-size:13px">{{ $klass->isPublished() ? __('piping_class.published') : __('piping_class.draft') }} — publish runs gap + flange B16.5 + pad B31.3 gates.</div>
<form method="POST" action="/projects/{{ $project->code }}/piping/classes/{{ $klass->id }}/publish?lang={{ $lang }}">@csrf<button style="padding:8px 14px;background:#059669;color:#fff;border:0;border-radius:6px"> {{ __('piping_class.publish') }} </button></form>
</div>
@endif
@if($klass->isPublished())<div style="margin:10px 0;padding:10px 12px;border:1px solid #86efac;background:#f0fdf4;border-radius:8px;font-size:13px">{{ __('piping_class.published') }}</div>@endif

{{-- rules --}}
<h2 id="rules">{{ __('piping_class.rules') }}</h2>
<p style="font-size:11px;color:var(--muted)">{{ __('piping_class.note') }}</p>
@if($rules->isEmpty())<p style="color:var(--muted);font-size:12px">— no rules yet —</p>
@else
<table data-tt border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:12px"><thead><tr><th data-sort="text">kind</th><th>DN range</th><th>value (json)</th><th>notes</th></tr></thead><tbody>
@foreach($rules as $r)<tr><td>{{ $r->rule_kind }}</td><td class="mono">{{ $r->dn_range }}</td><td style="max-width:420px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ json_encode($r->value, JSON_UNESCAPED_UNICODE) }}">{{ json_encode($r->value, JSON_UNESCAPED_UNICODE) }}</td><td style="font-size:11px;color:var(--muted)">{{ $r->note_en ?? $r->note_fa ?? '—' }}</td></tr>@endforeach
</tbody></table>
@endif
@if($canManage)
<details style="margin-top:12px;border:1px solid var(--line);border-radius:8px;padding:10px;background:var(--card)"><summary style="cursor:pointer;font-weight:600">{{ __('piping_class.add_rule') }}</summary>
<form method="POST" action="/projects/{{ $project->code }}/piping/classes/{{ $klass->id }}/rules?lang={{ $lang }}" style="display:grid;gap:8px;margin-top:10px">
@csrf
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
<select name="rule_kind" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">@foreach($ruleKinds as $k)<option value="{{ $k }}">{{ $k }}</option>@endforeach</select>
<input name="dn_from" type="number" min="1" placeholder="DN from" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
<input name="dn_to" type="number" min="2" placeholder="DN to" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
</div>
<textarea name="value_json" required rows="3" placeholder='{"schedule":"STD"}  or  {"spec":"A106","grade":"B"}  or  {"rating_class":150,"spec":"A105"}  or  {"ca_mm":1.5}' style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg);font-family:monospace;font-size:12px"></textarea>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
<input name="note_en" placeholder="note en" style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
<input name="note_fa" placeholder="یادداشت" style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
</div>
<button style="padding:6px 12px;background:#2563eb;color:#fff;border:0;border-radius:6px;width:fit-content">{{ __('piping_class.add_rule') }}</button>
</form>
</details>
@endif

{{-- branch --}}
<h2 id="branch" style="margin-top:22px">{{ __('piping_class.branch_rules') }}</h2>
<div style="border:1px solid var(--line);border-radius:8px;padding:10px;background:var(--card);margin:8px 0">
<div style="font-weight:600;font-size:12px">{{ __('piping_class.probe') }}</div>
<p style="font-size:11px;color:var(--muted)">{{ __('piping_class.probe_hint') }}</p>
<form method="GET" action="" style="display:flex;gap:8px;align-items:end">
<input type="hidden" name="lang" value="{{ $lang }}">
<label>DNₕ<input name="probe_h" type="number" min="1" value="{{ request('probe_h') }}" style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg);width:120px"></label>
<label>DN_b<input name="probe_b" type="number" min="1" value="{{ request('probe_b') }}" style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg);width:120px"></label>
<button style="padding:6px 12px;background:#334155;color:#fff;border:0;border-radius:6px">probe</button>
</form>
@php
$probe = null;
if(request()->filled('probe_h') && request()->filled('probe_b')){
  try { $probe = app(\App\Services\PipingClassService::class)->branchFor($klass, (int)request('probe_h'), (int)request('probe_b')); } catch(\Throwable $e){ $probe = $e->getMessage(); }
}
@endphp
@if($probe)
<div style="margin-top:8px;padding:8px;border:1px solid var(--line);border-radius:6px;background:var(--bg);font-size:12px;white-space:pre-wrap">@if(is_string($probe))<span style="color:#b91c1c">{{ $probe }}</span>@else<span class="mono">{{ $probe->header_range }} × {{ $probe->branch_range }} → {{ $probe->component_type }}{{ $probe->p2p_kind ? '('.$probe->p2p_kind.')' : '' }} {{ $probe->reinforcement }}{{ $probe->pad_thickness ? ' '. $probe->pad_thickness.'mm' : '' }} prio {{ $probe->priority }}</span>@endif</div>
@endif
</div>

@if($branchRules->isEmpty())<p style="color:var(--muted);font-size:12px">— no branch rules yet —</p>
@else
<table data-tt border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:12px"><thead><tr><th>header</th><th>branch</th><th>type</th><th>P2P kind</th><th>reinforcement</th><th>pad mm</th><th>prio</th><th>value</th></tr></thead><tbody>
@foreach($branchRules as $b)<tr><td class="mono">{{ $b->header_range }}</td><td class="mono">{{ $b->branch_range }}</td><td>{{ $b->component_type }}</td><td>{{ $b->p2p_kind ?? '—' }}</td><td>{{ $b->reinforcement }}</td><td>{{ $b->pad_thickness ?? '—' }}</td><td>{{ $b->priority }}</td><td style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ json_encode($b->value, JSON_UNESCAPED_UNICODE) }}">{{ $b->value ? json_encode($b->value, JSON_UNESCAPED_UNICODE) : '—' }}</td></tr>@endforeach
</tbody></table>
@endif
@if($canManage)
<details style="margin-top:12px;border:1px solid var(--line);border-radius:8px;padding:10px;background:var(--card)"><summary style="cursor:pointer;font-weight:600">{{ __('piping_class.add_branch') }}</summary>
<form method="POST" action="/projects/{{ $project->code }}/piping/classes/{{ $klass->id }}/branch-rules?lang={{ $lang }}" style="display:grid;gap:8px;margin-top:10px">
@csrf
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:8px">
<input name="header_from" type="number" min="1" placeholder="header from" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
<input name="header_to" type="number" min="2" placeholder="header to" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
<input name="branch_from" type="number" min="1" placeholder="branch from" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
<input name="branch_to" type="number" min="2" placeholder="branch to" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:8px">
<select name="component_type" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">@foreach($branchTypes as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select>
<select name="p2p_kind" style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)"><option value="">(no P2P kind)</option>@foreach($p2pKinds as $k)<option value="{{ $k }}">{{ $k }}</option>@endforeach</select>
<select name="reinforcement" required style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">@foreach($reinforcements as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach</select>
<input name="pad_thickness" type="number" step="0.001" placeholder="pad mm (if PAD)" style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
</div>
<div style="display:grid;grid-template-columns:1fr 120px;gap:8px">
<textarea name="value_json" rows="2" placeholder='{"pad_material":{"spec":"A516","grade":"70"}}  (only on PAD)' style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg);font-family:monospace;font-size:12px"></textarea>
<input name="priority" type="number" placeholder="priority 0" style="padding:6px;border:1px solid var(--line);border-radius:6px;background:var(--bg)">
</div>
<button style="padding:6px 12px;background:#2563eb;color:#fff;border:0;border-radius:6px;width:fit-content">{{ __('piping_class.add_branch') }}</button>
</form>
</details>
@endif
</section></div></div></body></html>
