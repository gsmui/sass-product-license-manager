<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #050505; color: #ffffff; padding: 40px; }
        .card { background-color: #111111; border: 1px solid #FF003C; border-radius: 20px; padding: 30px; }
        .key { background-color: #000000; color: #FF003C; font-family: monospace; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="card">
        <h1 style="color: #FF003C; text-transform: uppercase;">GSMSERVER Enterprise</h1>
        <p>Your license key and API secret have been generated successfully.</p>
        <p><strong>License Key:</strong> <span class="key">{{ $licenseKey }}</span></p>
        <p><strong>API Secret:</strong> <span class="key">{{ $apiSecret }}</span></p>
        <p>Please log in to your dashboard to configure your domain lock.</p>
    </div>
</body>
</html>
