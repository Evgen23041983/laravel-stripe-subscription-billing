@extends('emails.lumora.layout')

@section('subject', 'Explore your personalized cosmic dashboard')

@section('content')
    <h1 style="color:#FFFFFF; font-size:20px; font-weight:700; margin:16px 0 20px 0;">Explore your personalized cosmic dashboard &#10024;</h1>

    <p style="margin:0 0 16px 0;">Hi there{{ $userName ? ', '.$userName : '' }} &#128075;</p>

    <p style="margin:0 0 16px 0;">Thanks for joining Lumora! Your account is ready, and your personal dashboard has been successfully set up.</p>

    <p style="margin:0 0 20px 0;">You can now log in to access your free daily tools, track your metrics, and explore your custom astrology layout.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px 0;">
        <tr>
            <td width="4" style="background-color:#8454E4; border-radius:2px;">&nbsp;</td>
            <td style="padding:4px 0 4px 16px;">
                <strong style="color:#8454E4; display:block; margin-bottom:8px;">Inside your dashboard, you can immediately view:</strong>
                <ul style="margin:0; padding-left:18px;">
                    <li style="margin-bottom:6px;"><strong>Your Daily Horoscope:</strong> Stay aligned with today&rsquo;s and tomorrow&rsquo;s cosmic outlook.</li>
                    <li style="margin-bottom:6px;"><strong>Focus &amp; Mood Tracking:</strong> Monitor your current energy percentages for Career, Love, Health, and Family.</li>
                    <li><strong>Daily Insights &amp; Astrology News:</strong> Read tailored advice to clear distractions and explore our latest educational blog updates.</li>
                </ul>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 20px 0;">It takes less than a minute to jump right in and check your charts. Click below to view your dashboard:</p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto 16px auto;">
        <tr>
            <td style="border-radius:8px; background-color:#88F9D3;">
                <a href="https://lumora.example/?status_payment=incomplete" style="display:inline-block; padding:14px 32px; color:#0B0B0B; font-weight:700; font-size:14px;">Access my dashboard</a>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 20px 0; text-align:center; opacity:0.7; font-size:12px;">
        Secure access. Premium features and full extended readings require a Lumora subscription. Cancel anytime.
    </p>

    <p style="margin:0 0 20px 0;">
        Don&rsquo;t miss out on what the stars have in store for you today. If you have any questions, feel free to reply directly to this email or contact us at
        <a href="mailto:support@lumora.example" style="color:#88F9D3;">support@lumora.example</a>.
    </p>

    <p style="margin:0 0 4px 0;">We&rsquo;re glad you&rsquo;re here,</p>
    <p style="margin:0;">The Lumora Team</p>
@endsection
