<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 22mm 17mm 20mm 17mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10.5px;
            line-height: 1.52;
            color: #222222;
        }
        .header {
            border-bottom: 3px solid #c62828;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand {
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #c62828;
            font-weight: bold;
        }
        .doc-title {
            font-size: 18.5px;
            font-weight: bold;
            color: #111111;
            margin: 4px 0 6px 0;
        }
        .doc-meta {
            font-size: 9.5px;
            color: #444444;
        }
        .badge-pill {
            display: inline-block;
            background-color: #1a237e;
            color: #ffffff;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
        }
        .intro-box {
            background-color: #f8f9fa;
            border-left: 4px solid #c62828;
            padding: 10px 12px;
            margin-bottom: 12px;
        }
        .prereq-box {
            background-color: #eef4ff;
            border: 1px solid #c7dafc;
            border-left: 4px solid #1a237e;
            padding: 9px 12px;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }
        .prereq-title {
            font-size: 10px;
            font-weight: bold;
            color: #1a237e;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .toc-box {
            background-color: #ffffff;
            border: 1px solid #dcdcdc;
            padding: 10px 14px;
            margin-bottom: 16px;
            page-break-inside: avoid;
        }
        .toc-title {
            font-size: 10.5px;
            font-weight: bold;
            color: #1a237e;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .toc-list {
            margin: 0;
            padding-left: 18px;
        }
        .toc-list li {
            margin-bottom: 2px;
            font-size: 10px;
        }
        .section {
            margin-bottom: 18px;
        }
        .section-title {
            font-size: 12.5px;
            font-weight: bold;
            color: #1a237e;
            border-bottom: 1.5px solid #d0d7de;
            padding-bottom: 4px;
            margin-bottom: 8px;
            page-break-after: avoid;
        }
        .subsection-label {
            font-size: 9.5px;
            font-weight: bold;
            color: #444444;
            text-transform: uppercase;
            margin: 8px 0 4px 0;
            page-break-after: avoid;
        }
        ol, ul {
            margin: 4px 0 8px 18px;
            padding: 0;
        }
        li {
            margin-bottom: 4px;
        }
        .flow-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 3px 6px;
            margin: 8px 0;
            page-break-inside: avoid;
        }
        .flow-step {
            background-color: #f0f4ff;
            border: 1px solid #90caf9;
            border-radius: 4px;
            padding: 7px 6px;
            text-align: center;
            vertical-align: middle;
            font-size: 9.5px;
        }
        .flow-step-num {
            display: inline-block;
            background-color: #1a237e;
            color: #ffffff;
            font-weight: bold;
            font-size: 8.5px;
            padding: 1px 5px;
            border-radius: 10px;
            margin-bottom: 3px;
        }
        .flow-step-title {
            font-weight: bold;
            color: #111111;
            display: block;
            margin-bottom: 2px;
        }
        .flow-step-desc {
            color: #444444;
            font-size: 8.5px;
        }
        .flow-arrow {
            width: 16px;
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            font-size: 13px;
            color: #c62828;
        }
        .ref-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 10px 0;
            font-size: 9.5px;
        }
        .ref-table th {
            background-color: #1a237e;
            color: #ffffff;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #1a237e;
        }
        .ref-table td {
            padding: 6px 8px;
            border: 1px solid #d5dbe3;
            vertical-align: top;
        }
        .ref-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .ref-table tr {
            page-break-inside: avoid;
        }
        .details-box {
            background-color: #f4f6f9;
            border: 1px solid #dde3ea;
            padding: 8px 12px;
            margin: 8px 0;
            page-break-inside: avoid;
        }
        .example-box {
            background-color: #edf7ed;
            border: 1px solid #c3e6cb;
            border-left: 4px solid #2e7d32;
            padding: 8px 12px;
            margin: 8px 0;
            font-size: 10px;
            page-break-inside: avoid;
        }
        .example-title {
            font-weight: bold;
            color: #1b5e20;
            margin-bottom: 3px;
        }
        .tip-box {
            background-color: #fff8e1;
            border-left: 4px solid #f9a825;
            padding: 8px 10px;
            margin-top: 8px;
            font-size: 10px;
            page-break-inside: avoid;
        }
        .warning-box {
            background-color: #ffebee;
            border-left: 4px solid #c62828;
            padding: 8px 10px;
            margin-top: 8px;
            font-size: 10px;
            page-break-inside: avoid;
        }
        .faq-item {
            background-color: #fafafa;
            border: 1px solid #e2e6ea;
            padding: 7px 10px;
            margin-bottom: 6px;
            page-break-inside: avoid;
        }
        .faq-q {
            font-weight: bold;
            color: #c62828;
            margin-bottom: 2px;
        }
        .footer {
            position: fixed;
            bottom: -12mm;
            left: 0;
            right: 0;
            font-size: 8.5px;
            color: #777777;
            border-top: 1px solid #e0e0e0;
            padding-top: 4px;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .page-num::after {
            content: "Página " counter(page);
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">Cauchos Alfa &mdash; Manual Práctico de Usuario Final</div>
        <div class="doc-title">{{ $title }}</div>
        <div class="doc-meta">
            <span class="badge-pill">{{ $category }}</span>
            @if (! empty($audience))
                &nbsp;&nbsp;<strong>¿Para quién es este manual?</strong> {{ $audience }}
            @endif
            &nbsp;|&nbsp; <strong>Acceso:</strong> Solo usuarios con sesión iniciada
        </div>
    </div>

    <div class="intro-box">
        <strong>¿Qué vas a aprender aquí?</strong> {{ $description }}
    </div>

    @if (! empty($prerequisites))
        <div class="prereq-box">
            <div class="prereq-title">Antes de empezar, ten a la mano:</div>
            <ul style="margin: 0; padding-left: 16px;">
                @foreach ($prerequisites as $prereq)
                    <li>{{ $prereq }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="toc-box">
        <div class="toc-title">Contenido de esta guía</div>
        <ol class="toc-list">
            @foreach ($sections as $section)
                <li>{{ $section['heading'] }}</li>
            @endforeach
        </ol>
    </div>

    @foreach ($sections as $index => $section)
        <div class="section">
            <div class="section-title">{{ $index + 1 }}. {{ $section['heading'] }}</div>

            @if (! empty($section['summary']))
                <p style="margin: 0 0 6px 0;">{{ $section['summary'] }}</p>
            @endif

            @if (! empty($section['flow_steps']))
                <div class="subsection-label">Esquema visual del proceso</div>
                @foreach (array_chunk($section['flow_steps'], 4, true) as $chunk)
                    <table class="flow-table">
                        <tr>
                            @foreach ($chunk as $stepIndex => $flow)
                                <td class="flow-step">
                                    <span class="flow-step-num">Paso {{ $stepIndex + 1 }}</span>
                                    <span class="flow-step-title">{{ $flow['title'] }}</span>
                                    @if (! empty($flow['desc']))
                                        <span class="flow-step-desc">{{ $flow['desc'] }}</span>
                                    @endif
                                </td>
                                @if (! $loop->last)
                                    <td class="flow-arrow">&rarr;</td>
                                @endif
                            @endforeach
                        </tr>
                    </table>
                @endforeach
            @endif

            @if (! empty($section['steps']))
                <div class="subsection-label">Paso a paso</div>
                <ol>
                    @foreach ($section['steps'] as $step)
                        <li>{{ $step }}</li>
                    @endforeach
                </ol>
            @endif

            @if (! empty($section['table']))
                <div class="subsection-label">Guía rápida de referencia</div>
                <table class="ref-table">
                    <thead>
                        <tr>
                            @foreach ($section['table']['headers'] as $header)
                                <th>{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($section['table']['rows'] as $row)
                            <tr>
                                @foreach ($row as $cellIndex => $cell)
                                    <td>
                                        @if ($cellIndex === 0)
                                            <strong>{{ $cell }}</strong>
                                        @else
                                            {{ $cell }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if (! empty($section['details']))
                <div class="details-box">
                    <div class="subsection-label" style="margin-top: 0;">Explicación de campos y opciones</div>
                    <ul style="margin-bottom: 0;">
                        @foreach ($section['details'] as $label => $text)
                            <li><strong>{{ $label }}:</strong> {{ $text }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! empty($section['example']))
                <div class="example-box">
                    <div class="example-title">Ejemplo práctico</div>
                    <div>{{ $section['example'] }}</div>
                </div>
            @endif

            @if (! empty($section['faqs']))
                <div class="subsection-label">¿Qué hago si...? (Solución a dudas frecuentes)</div>
                @foreach ($section['faqs'] as $faq)
                    <div class="faq-item">
                        <div class="faq-q">{{ $faq['q'] }}</div>
                        <div>{{ $faq['a'] }}</div>
                    </div>
                @endforeach
            @endif

            @if (! empty($section['tip']))
                <div class="tip-box">
                    <strong>Consejo útil:</strong> {{ $section['tip'] }}
                </div>
            @endif

            @if (! empty($section['warning']))
                <div class="warning-box">
                    <strong>Atención:</strong> {{ $section['warning'] }}
                </div>
            @endif
        </div>
    @endforeach

    <div class="footer">
        <table class="footer-table">
            <tr>
                <td style="text-align: left;">Cauchos Alfa &mdash; Guía de Uso Interno</td>
                <td style="text-align: right;"><span class="page-num"></span></td>
            </tr>
        </table>
    </div>
</body>
</html>
