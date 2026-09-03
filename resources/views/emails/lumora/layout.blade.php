<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('subject', 'Lumora')</title>
<style>
    body, table, td { font-family: 'Roboto', Arial, sans-serif; }
    a { text-decoration: none; }
    @media only screen and (max-width: 620px) {
        .lumora-card { width: 100% !important; }
        .lumora-content { padding-left: 20px !important; padding-right: 20px !important; }
    }
</style>
</head>
<body style="margin:0; padding:0; background-color:#0B0B0B;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0B0B0B; background-image:radial-gradient(ellipse 800px 500px at 0% 60%, rgba(132,84,228,0.20) 0%, rgba(11,11,11,0) 100%), radial-gradient(ellipse 400px 400px at 90% 0%, rgba(132,84,228,0.20) 0%, rgba(11,11,11,0) 100%); padding:32px 0;">
    <tr>
        <td align="center">
            <table role="presentation" class="lumora-card" width="600" cellpadding="0" cellspacing="0" style="width:600px; max-width:600px; background-color:#141414; border:1px solid #88F9D3; border-radius:8px; overflow:hidden;">
                <tr>
                    <td class="lumora-content" style="padding:32px 40px 16px 40px; text-align:center;">
                        <img src="{{ $message->embed(resource_path('images/lumora/logo.png')) }}" alt="Lumora" width="260" height="58" style="display:inline-block; border:0; max-width:260px;">
                        <div style="border-bottom:1px solid #333333; margin-top:20px;"></div>
                    </td>
                </tr>
                <tr>
                    <td class="lumora-content" style="padding:8px 40px 32px 40px; color:#FFFFFF; font-size:14px; line-height:22px;">
                        @yield('content')
                    </td>
                </tr>
            </table>
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:600px; max-width:600px;">
                <tr>
                    <td style="padding:20px 24px; text-align:center; color:#FFFFFF; opacity:0.6; font-size:10px; line-height:14px;">
                        Lumora {{ date('Y') }}<br>
                        Lumora is an astrology and entertainment platform. All content is provided for entertainment purposes only and should not be considered professional advice. You received this email because you signed up on our website.<br>
                        This is a one-time email. You&rsquo;re not subscribed to receive marketing emails.<br>
                        Propulse FZCO, IFZA Business Park, DDP, 001 - 26165, Dubai Silicon Oasis, Dubai, United Arab Emirates
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
