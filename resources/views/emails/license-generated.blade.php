<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Inter', sans-serif; background: #050505; color: #ffffff; padding: 40px; }
        .card { background: #0f0f0f; border: 1px solid #333; border-radius: 20px; padding: 40px; max-width: 600px; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 40px; }
        .logo { font-weight: 900; font-size: 24px; color: #FF003C; letter-spacing: -1px; }
        .label { font-size: 10px; text-transform: uppercase; font-weight: 900; color: #666; letter-spacing: 2px; margin-bottom: 8px; }
        .value { font-family: monospace; font-size: 18px; color: #fff; background: #000; padding: 12px; border-radius: 8px; border: 1px solid #222; margin-bottom: 24px; }
        .footer { text-align: center; font-size: 10px; color: #444; margin-top: 40px; text-transform: uppercase; letter-spacing: 1px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <div class="logo">GSM<span style="color: #fff">SERVER</span></div>
            <p style="color: #888; font-size: 14px; margin-top: 8px;">ENT_SEC_PROTOCOL_V2.6</p>
        </div>

        <div class="label">License Key</div>
        <div class="value">{{ $licenseKey }}</div>

        <div class="label">API Secret</div>
        <div class="value">{{ $apiSecret }}</div>

        <div style="text-align: center; margin-top: 32px;">
            <a href="{{ config('app.url') }}/dashboard" style="background: #FF003C; color: #fff; padding: 16px 32px; border-radius: 12px; text-decoration: none; font-weight: 900; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;">Deploy Origin Protection</a>
        </div>

        <div class="footer">
            Automated Generation • System Integrity Verified
        </div>
    </div>
</body>
</html>
