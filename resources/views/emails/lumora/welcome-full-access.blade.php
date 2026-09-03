@extends('emails.lumora.layout')

@section('subject', 'Your Lumora account is ready!')

@section('content')
    <h1 style="color:#FFFFFF; font-size:20px; font-weight:700; margin:16px 0 20px 0;">Your Lumora account is ready! &#128640;</h1>

    <p style="margin:0 0 4px 0;">Hello{{ $userName ? ', '.$userName : '' }}</p>
    <p style="margin:0 0 20px 0;">Welcome to Lumora! Your account is now active and your personalized reading is waiting for you inside.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px 0;">
        <tr>
            <td width="4" style="background-color:#8454E4; border-radius:2px;">&nbsp;</td>
            <td style="padding:4px 0 4px 16px;">
                <strong style="color:#8454E4; display:block; margin-bottom:8px;">What&rsquo;s included in your subscription:</strong>
                <ul style="margin:0; padding-left:18px;">
                    <li style="margin-bottom:4px;">Compatibility reports</li>
                    <li style="margin-bottom:4px;">Numerology reports</li>
                    <li style="margin-bottom:4px;">Personalized daily, weekly, and monthly horoscopes</li>
                    <li style="margin-bottom:4px;">Divination readings (Tarot, Lenormand, Runes)</li>
                    <li>Live Chatroom with astrology guidance</li>
                </ul>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px 0;">
        <tr>
            <td width="4" style="background-color:#88F9D3; border-radius:2px;">&nbsp;</td>
            <td style="padding:4px 0 4px 16px;">
                <strong style="color:#88F9D3; display:block; margin-bottom:8px;">Your subscription details:</strong>
                <ul style="margin:0; padding-left:18px;">
                    <li style="margin-bottom:4px;">Plan: {{ $planName }}</li>
                    <li style="margin-bottom:4px;">Next billing date: {{ $nextBillingDate }}</li>
                    <li style="margin-bottom:4px;">Amount: ${{ number_format($amount, 2) }}/month</li>
                    <li>Cancel anytime: Account Settings or email <a href="mailto:support@lumora.example" style="color:#88F9D3;">support@lumora.example</a></li>
                </ul>
            </td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto 24px auto;">
        <tr>
            <td style="border-radius:8px; background-color:#88F9D3;">
                <a href="{{ $loginUrl }}" style="display:inline-block; padding:14px 32px; color:#0B0B0B; font-weight:700; font-size:14px;">Log In to My Account</a>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 20px 0;">
        If you have any questions, contact us at <a href="mailto:support@lumora.example" style="color:#88F9D3;">support@lumora.example</a>.
    </p>

    <p style="margin:0 0 4px 0;">We&rsquo;re glad you&rsquo;re here,</p>
    <p style="margin:0;">The Lumora Team</p>
@endsection
