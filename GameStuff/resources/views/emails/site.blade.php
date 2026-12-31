{{-- Tables and inline styles, because mail apps ignore most other CSS. Colors: public/css/app.css --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="supported-color-schemes" content="dark">
    <meta name="format-detection" content="telephone=no">
    <title>{{ $heading }}</title>
</head>
<body bgcolor="#120e15" style="margin:0;padding:0;background-color:#120e15">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#120e15" style="background-color:#120e15">
    <tr>
        <td align="center" style="padding:24px 12px">
            <!--[if mso]><table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#1e1823" style="max-width:560px;table-layout:fixed;background-color:#1e1823;border-top:4px solid #e0294d;font-family:'Segoe UI',Arial,sans-serif;font-size:16px;line-height:24px;color:#f8f4f6;text-align:left;word-wrap:break-word;overflow-wrap:break-word">
                <tr>
                    <td style="padding:24px 24px 0;font-size:22px;line-height:40px;font-weight:bold;color:#f8f4f6">
                        <img src="{{ $message->embed(public_path('email-logo.png')) }}" width="40" height="40" alt="Logo" style="vertical-align:middle;border:0;font-size:14px;color:#f8f4f6"> GameStuff
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 24px 24px;color:#f8f4f6">
                        <h1 style="margin:0 0 16px;font-size:24px;line-height:30px;color:#f8f4f6">{{ $heading }}</h1>
                        <p style="margin:0 0 16px">{{ isset($username) ? "Hi {$username}," : 'Hi,' }}</p>
                        @foreach ($lines as $line)
                            <p style="margin:0 0 16px">{!! nl2br(e($line)) !!}</p>
                        @endforeach
                        @if ($code)
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" bgcolor="#120e15" style="padding:20px 8px;background-color:#120e15;border:2px solid #e0294d;font-family:Consolas,'Courier New',monospace;font-size:36px;line-height:44px;font-weight:bold;letter-spacing:6px;color:#f8f4f6">{{ $code }}</td>
                                </tr>
                            </table>
                            <p style="margin:16px 0">The code expires in {{ \App\Services\OneTimeCode::LIFETIME / 60 }} minutes. Never share it.</p>
                        @endif
                        @if ($note)
                            <p style="margin:0;color:#b9acbb">{{ $note }}</p>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 24px;border-top:1px solid #3b3042;font-size:14px;line-height:22px;color:#b9acbb">
                        Questions? Write to <a href="mailto:{{ config('app.contact_email') }}" style="color:#ff93a5">{{ config('app.contact_email') }}</a><br>
                        <a href="{{ config('app.url') }}" style="color:#ff93a5">Open GameStuff</a>
                    </td>
                </tr>
            </table>
            <!--[if mso]></td></tr></table><![endif]-->
        </td>
    </tr>
</table>
</body>
</html>
