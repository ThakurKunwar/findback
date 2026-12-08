<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Lost: {{ $report->title }}</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #171916; background: #F4EFE7; }
        .bar { display: flex; justify-content: center; gap: 12px; padding: 14px; }
        .bar button, .bar a { font: 600 14px system-ui; padding: 10px 18px; border-radius: 10px; border: 1px solid #DED6C9; background: #FAF7F1; color: #171916; text-decoration: none; cursor: pointer; }
        .bar button { background: #18231B; border-color: #18231B; color: #F4EFE7; }
        .sheet { width: 182mm; min-height: 260mm; margin: 0 auto 24px; padding: 14mm; background: #FAF7F1; text-align: center; border-top: 14px solid #8E4222; }
        h1 { font-size: 92px; letter-spacing: 6px; margin: 4mm 0 2mm; color: #8E4222; line-height: 1; }
        h2 { font-size: 34px; margin: 6mm 0 2mm; }
        .photo { width: 100%; max-height: 105mm; object-fit: contain; margin: 4mm 0; }
        dl { display: grid; grid-template-columns: auto 1fr; gap: 3mm 6mm; text-align: left; max-width: 140mm; margin: 8mm auto; font-size: 20px; }
        dt { color: #4A4E47; font-weight: 600; } dd { margin: 0; font-weight: 600; }
        .desc { font-size: 19px; line-height: 1.5; max-width: 150mm; margin: 4mm auto; color: #4A4E47; }
        .cta { margin-top: 8mm; padding: 6mm; border: 3px dashed #18231B; border-radius: 6mm; }
        .cta p { margin: 0; font-size: 20px; } .cta strong { display: block; font-size: 24px; margin-top: 2mm; word-break: break-all; }
        @media print { body { background: #fff; } .bar { display: none; } .sheet { margin: 0; background: #fff; } }
    </style>
</head>
<body>
    <div class="bar"><button onclick="window.print()">Print</button><a href="{{ $report->url() }}">Back</a></div>
    <div class="sheet">
        <h1>LOST</h1>
        <h2>{{ $report->title }}</h2>
        @if ($photo = $report->media->first())<img class="photo" src="{{ $photo->url() }}" alt="">@endif
        <dl>
            <dt>Near</dt><dd>{{ $report->location->displayName() }}@if ($report->location_hint), {{ $report->location_hint }}@endif</dd>
            <dt>Date</dt><dd>{{ $report->occurred_on->format('F j, Y') }}</dd>
            @if ($report->brand)<dt>Brand</dt><dd>{{ $report->brand }}</dd>@endif
            @if ($report->color)<dt>Colour</dt><dd>{{ $report->color }}</dd>@endif
        </dl>
        <p class="desc">{{ \Illuminate\Support\Str::limit($report->description, 260) }}</p>
        <div class="cta"><p>Found it? Tell us on {{ config('app.name') }}:</p><strong>{{ $report->url() }}</strong></div>
    </div>
</body>
</html>
