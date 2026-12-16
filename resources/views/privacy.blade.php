@php
    $key = $deletion ? 'deletion' : 'policy';
    $other = $deletion ? 'policy' : 'deletion';
    $link = ($deletion ? '/privacy-policy' : '/data-deletion').$suffix.'?lang='.$lang;
    $date = $policy->updated_at?->toDateString() ?? '2026-12-16';
@endphp
<!doctype html>
<html lang="{{ $lang }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $copy[$key] }} · {{ $policy->organization }}</title>
    <meta name="description" content="{{ $copy[$key] }}. {{ $copy['description'] }}">
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:white;color:#374363;font:17px/1.75 system-ui,sans-serif;overflow-wrap:anywhere}
        header,main{width:min(100% - 36px,760px);margin:auto}
        header,nav,strong{display:flex;align-items:center;gap:8px}
        header{justify-content:space-between;flex-wrap:wrap;padding:22px 0;border-bottom:1px solid #e3e8f3}
        strong,h1,h2{color:#0a1235;line-height:1.25;letter-spacing:-.025em}
        strong{font-size:20px}
        a{color:#304cd2;text-underline-offset:4px}
        nav a{font-size:14px;text-decoration:none;padding:4px 9px;border-radius:8px}
        [aria-current]{background:#eef1ff;font-weight:700}
        main{padding:clamp(32px,6vw,64px) 0}
        h1{font-size:clamp(30px,5vw,46px);margin:12px 0}
        h2{font-size:22px;margin:36px 0 10px}
        p{margin:0 0 12px;white-space:pre-line}
        small{display:block;color:#586682;margin-bottom:18px}
        aside{margin-top:32px;background:#f3f6ff;border-radius:16px;padding:22px}
        aside h2{margin-top:0}
        aside a{display:block;width:fit-content}
    </style>
</head>
<body>
<header>
    <strong>
<svg width="36" height="36" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 720 720">
  <rect width="720" height="720" rx="160" fill="#0a1235"/>
  <path fill="#fff" d="M136 216h61v228h121v61H136z"/>
  <path fill="#4f6bff" fill-rule="evenodd" d="M364 216h121a92 92 0 0 1 0 184h-60v105h-61zm61 61v62h60a31 31 0 0 0 0-62z"/>
</svg>
        LidPro CRM
    </strong>
    <nav>
        @foreach (['uz'=>'UZ','ru'=>'RU','en'=>'EN'] as $code=>$label)
            <a href="?lang={{ $code }}" hreflang="{{ $code }}" @if($lang === $code) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
</header>
<main>
    <b>{{ $policy->organization }}</b>
    <h1>{{ $copy[$key] }}</h1>
    <small>{{ $copy['updated'] }} · <time datetime="{{ $date }}">{{ $date }}</time></small>
    <a href="{{ $link }}">{{ $copy[$other] }} →</a>
    @foreach (preg_split('/^## /m', $texts[$key]) as $block)
        @if ($loop->first)
            @if (trim($block) !== '') <p>{{ trim($block) }}</p> @endif
        @else
            @php([$heading, $body] = array_pad(explode("\n", trim($block), 2), 2, ''))
            <h2>{{ $heading }}</h2>
            <p>{{ $body }}</p>
        @endif
    @endforeach
    @unless ($deletion)
        <h2>{{ $copy['retention'] }}</h2>
        <p>{{ $texts['retention'] }}</p>
    @endunless
    <aside>
        <h2>{{ $copy['contact'] }}</h2>
        @if ($policy->email) <a href="mailto:{{ $policy->email }}">{{ $policy->email }}</a> @endif
        @if ($policy->phone) <a href="tel:{{ preg_replace('/[^+0-9]/', '', $policy->phone) }}">{{ $policy->phone }}</a> @endif
        @if (!$policy->email && !$policy->phone) <p>{{ $copy['fallback'] }}</p> @endif
        <a href="{{ $link }}">{{ $copy[$other] }} →</a>
    </aside>
</main>
</body>
</html>
