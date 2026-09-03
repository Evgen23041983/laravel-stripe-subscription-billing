@extends('emails.lumora.layout')

@section('subject', 'Your subscription is scheduled for cancellation')

@section('content')
    <h1 style="color:#FFFFFF; font-size:20px; font-weight:700; margin:16px 0 20px 0;">Your subscription is scheduled for cancellation</h1>

    <p style="margin:0 0 16px 0;">Hello{{ $userName ? ', '.$userName : '' }}</p>

    <p style="margin:0 0 20px 0;">
        We&rsquo;re writing to confirm that <strong>your Lumora subscription has been cancelled</strong>. We&rsquo;re sorry to see you go, but we appreciate the time you spent with us.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px 0;">
        <tr>
            <td width="4" style="background-color:#88F9D3; border-radius:2px;">&nbsp;</td>
            <td style="padding:4px 0 4px 16px;">
                <strong style="color:#88F9D3;">Important:</strong>
                You will still have access to your account and all features until {{ $accessUntil ?? 'the end of your current billing period' }}. After this date, your subscription will not renew.
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px 0;">
        <tr>
            <td width="4" style="background-color:#8454E4; border-radius:2px;">&nbsp;</td>
            <td style="padding:4px 0 4px 16px;">
                <strong style="color:#8454E4;">Need assistance?</strong>
                If you&rsquo;d like to reactivate the access, our support team is always here to help at
                <a href="mailto:support@lumora.example" style="color:#88F9D3;">support@lumora.example</a>.
            </td>
        </tr>
    </table>

    <p style="margin:0 0 4px 0;">Wishing you all the best,</p>
    <p style="margin:0 0 24px 0;">The Lumora Team</p>

    <p style="margin:0; text-align:center;">
        <a href="https://lumora.example/" style="color:#88F9D3; font-weight:700; font-size:14px; text-decoration:underline;">Re-activate my access</a>
    </p>
@endsection
