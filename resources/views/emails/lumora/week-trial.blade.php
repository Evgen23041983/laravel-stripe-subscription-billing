@extends('emails.lumora.layout')

@section('subject', 'Your premium journey continues')

@section('content')
    <h1 style="color:#FFFFFF; font-size:20px; font-weight:700; margin:16px 0 20px 0;">Your premium journey continues &#10024;</h1>

    <p style="margin:0 0 16px 0;">Hi there{{ $userName ? ', '.$userName : '' }} &#128075;</p>

    <p style="margin:0 0 16px 0;">
        We hope you&rsquo;ve been enjoying your premium access to Lumora! Your 7-day trial ($5/week) is coming to an end in 2 days.
    </p>

    <p style="margin:0 0 20px 0;">
        To keep full access to your personalized insights, your account will automatically upgrade to our monthly plan ($20/month) on {{ $renewalDate }}. No action is needed to stay aligned with your stars.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px 0;">
        <tr>
            <td width="4" style="background-color:#88F9D3; border-radius:2px;">&nbsp;</td>
            <td style="padding:4px 0 4px 16px;">
                <strong style="color:#88F9D3; display:block; margin-bottom:8px;">Your Monthly Premium membership includes:</strong>
                <ul style="margin:0; padding-left:18px;">
                    <li style="margin-bottom:6px;"><strong>Deep Compatibility Charts:</strong> Look into your relationship dynamics, communication, and chemistry.</li>
                    <li style="margin-bottom:6px;"><strong>Advanced Numerology Reports:</strong> Decode your personal numbers and what they reveal about your traits.</li>
                    <li style="margin-bottom:6px;"><strong>Interactive Divination Tools:</strong> Unlock unrestricted access to digital Tarot, Lenormand, and Rune spreads.</li>
                    <li><strong>And many more inside &#128171;</strong></li>
                </ul>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 24px 0;">We are thrilled to continue being a part of your daily self-discovery journey.</p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto 24px auto;">
        <tr>
            <td style="border-radius:8px; background-color:#88F9D3;">
                <a href="https://lumora.example/" style="display:inline-block; padding:14px 32px; color:#0B0B0B; font-weight:700; font-size:14px;">GO TO MY DASHBOARD</a>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 20px 0; opacity:0.7; font-size:12px;">
        <strong>Subscription details:</strong> You will be automatically billed $20/month until you cancel. You can easily manage or cancel your subscription at any time directly through our portal here or by reaching out to support.
    </p>

    <p style="margin:0 0 20px 0;">
        If you have any questions about your plan or need assistance with your account, our team is always here for you at
        <a href="mailto:support@lumora.example" style="color:#88F9D3;">support@lumora.example</a>.
    </p>

    <p style="margin:0 0 4px 0;">Best wishes,</p>
    <p style="margin:0;">The Lumora Team</p>
@endsection
