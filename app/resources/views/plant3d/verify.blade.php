<!doctype html><html lang="{{ $lang }}" dir="{{ $dir }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('plant3d.verify_title') }}</title>@include('partials.shell')</head><body><div class="app">@include('partials.sidebar')<div class="wrap">@include('partials.topbar')<section style="max-width:1100px;padding:20px;overflow-wrap:anywhere">
@php $fa = ($lang ?? 'en') === 'fa'; @endphp
<h1>{{ __('plant3d.verify_title') }}</h1>
<p>{{ __('plant3d.verify_intro', ['catalog' => $catalogId]) }}</p>
<p style="color:var(--muted);font-size:13px">{{ __('plant3d.verify_note') }}</p>

<div style="margin:16px 0;display:flex;gap:10px;flex-wrap:wrap">
    <a href="{{ route('plant3d.download.json', ['projectCode' => $projectCode, 'lang' => $lang]) }}" style="padding:8px 14px;background:#2563eb;color:#fff;border-radius:6px;text-decoration:none;font-size:13px">{{ __('plant3d.download_json') }}</a>
    <a href="{{ route('plant3d.download.csv', ['projectCode' => $projectCode, 'lang' => $lang]) }}" style="padding:8px 14px;background:#334155;color:#fff;border-radius:6px;text-decoration:none;font-size:13px">{{ __('plant3d.download_csv') }}</a>
</div>
<p style="font-size:11px;color:var(--muted)">{{ $jsonPath }} · {{ $csvPath }} — v1.6.0 628 dims, 11 tables, SHA f254b756…052ab4</p>

@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif

<h2>{{ __('plant3d.upload_title') }}</h2>
<p style="font-size:12px;color:var(--muted)">{{ __('plant3d.upload_hint') }}</p>

<form method="POST" action="{{ route('plant3d.verify.post', ['projectCode' => $projectCode, 'lang' => $lang]) }}" enctype="multipart/form-data" style="margin-top:12px">
    @csrf
    <input type="file" name="catalog_file" accept=".json,.csv,.txt,.ctpl,.pcat,.pspx" required />
    <button type="submit" style="margin-inline-start:10px;padding:8px 14px;background:#059669;color:#fff;border-radius:6px;border:0">{{ __('plant3d.verify_button') }}</button>
</form>

@isset($result)
    <div style="margin-top:18px;border:1px solid {{ $result['status'] === 'MATCH' ? '#86efac' : ($result['status'] === 'MISMATCH' ? '#fca5a5' : '#fde68a') }};background:{{ $result['status'] === 'MATCH' ? '#f0fdf4' : ($result['status'] === 'MISMATCH' ? '#fef2f2' : '#fffbeb') }};border-radius:8px;padding:12px">
        <div style="font-weight:600;font-size:13px">{{ $result['status'] }} — {{ $result['reason'] }}</div>
        <pre style="font-size:11px;white-space:pre-wrap;word-break:break-word;background:#fff;border:1px solid var(--line);border-radius:6px;padding:10px;max-height:320px;overflow:auto;margin-top:8px">{{ json_encode($result['details'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        <p style="font-size:11px;color:var(--muted);margin-top:8px">{{ __('plant3d.verify_result_note') }}</p>
    </div>
@endisset

<div style="margin-top:18px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:10px">
    <p style="font-size:11px;color:#1e40af">{{ __('plant3d.foot_note') }}</p>
</div>

<p style="margin-top:16px"><a href="/projects/{{ $projectCode }}/piping?lang={{ $lang }}">{{ $fa ? 'بازگشت به پایپینگ' : 'Back to Piping' }}</a> · <a href="/projects/{{ $projectCode }}?lang={{ $lang }}">{{ $fa ? 'پروژه' : 'Project' }}</a></p>
</section></div></div></body></html>
