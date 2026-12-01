<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} | MuniAlert</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7f5;color:#1d332b;-webkit-text-size-adjust:100%">
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all">{{ $intro }} Expires {{ $expiry }}.</div>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f4f7f5" style="width:100%;background-color:#f4f7f5">
    <tr>
      <td align="center" style="padding:28px 12px">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="width:100%;max-width:520px;border:1px solid #d9e5de;border-top:4px solid #17604a;border-radius:12px;font-family:Arial,sans-serif;text-align:left">
          <tr>
            <td style="padding:22px 24px 16px">
              <p style="margin:0;font-size:19px;line-height:25px;font-weight:bold;color:#17604a">MuniAlert</p>
            </td>
          </tr>
          <tr>
            <td style="padding:0 24px 22px;color:#1d332b">
              <h1 style="margin:0 0 10px;font-size:27px;line-height:34px;color:#152c22">{{ $title }}</h1>
              <p style="margin:0 0 20px;font-size:16px;line-height:24px">{{ $intro }}</p>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td align="center" bgcolor="#17604a" style="background-color:#17604a;border-radius:8px">
                    <a href="{{ $url }}" style="display:block;padding:13px 16px;border:1px solid #17604a;border-radius:8px;color:#ffffff;font-size:16px;line-height:22px;font-weight:bold;text-decoration:none">{{ $action }}</a>
                  </td>
                </tr>
              </table>
              <p style="margin:14px 0 0;font-size:14px;line-height:21px;color:#345248"><strong>Expires {{ $expiry }}</strong><br>This link works once.</p>
              @if ($authenticatorNote)
                <p style="margin:10px 0 0;font-size:14px;line-height:21px;color:#345248">{{ $authenticatorNote }}</p>
              @endif
            </td>
          </tr>
          <tr>
            <td style="padding:16px 24px 20px;border-top:1px solid #e3ece7;color:#345248;font-size:14px;line-height:21px">
              <p style="margin:0 0 8px">{{ $replacement }}</p>
              <p style="margin:0">If you didn’t request this, you can ignore this email.</p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
