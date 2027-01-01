@php
    $design = match ($presentation) {
        'newsletter' => ['label' => 'Jarida la Uzima Milele', 'accent' => '#0083CB', 'background' => '#EDF7FC'],
        'special_event' => ['label' => 'Ujumbe Maalum', 'accent' => '#F4B122', 'background' => '#FFF8E8'],
        default => ['label' => 'Taarifa', 'accent' => '#0083CB', 'background' => '#F1F6F8'],
    };
    $headline = $renderedSubject ?? $campaign->subject;
    $message = (string) ($renderedContent ?? $campaign->content);
    $recipientName = trim((string) ($recipient?->name ?? ''));
    $firstName = filled($recipientName) ? preg_split('/\s+/u', $recipientName)[0] : null;
    $openingText = ltrim(html_entity_decode(strip_tags($message), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    // Keep authored salutations intact rather than adding a second greeting.
    $hasGreeting = preg_match('/^(?:Habari|Ndugu|Wapendwa|Salamu|Shalom|Dear|Hello|Hi)\b[^.!?]{0,100}[,:!]/iu', $openingText) === 1;
@endphp
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $headline }}</title>
    <style>
        body { margin: 0; padding: 0; }
        table { border-collapse: collapse; mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        .campaign-content { overflow-wrap: anywhere; word-wrap: break-word; }
        .campaign-content p { margin: 0 0 16px; }
        .campaign-content p:last-child { margin-bottom: 0; }
        .campaign-content h1, .campaign-content h2, .campaign-content h3 { color: #0E3D4F; line-height: 1.3; margin: 22px 0 10px; }
        .campaign-content ul, .campaign-content ol { padding-left: 24px; margin: 0 0 16px; }
        .campaign-content li { margin-bottom: 6px; }
        .campaign-content a { color: #076994; text-decoration: underline; }
        .campaign-content img { max-width: 100%; height: auto; }
        .campaign-content table { max-width: 100%; }
        @media only screen and (max-width: 480px) {
            .outer-padding { padding: 12px 8px !important; }
            .campaign-padding { padding-left: 20px !important; padding-right: 20px !important; }
            .campaign-title { font-size: 24px !important; line-height: 1.3 !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#F1F4F6;font-family:Arial,Helvetica,sans-serif;color:#263842;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F1F4F6" style="background:#F1F4F6;">
        <tr>
            <td class="outer-padding" align="center" style="padding:24px 12px;">
                <!--[if mso]><table role="presentation" width="620" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFFFFF" style="width:100%;max-width:620px;background:#FFFFFF;border:1px solid #E1E7EB;border-radius:12px;">
                    <tr>
                        <td class="campaign-padding" align="center" style="padding:16px 32px;background:#FFFFFF;border-bottom:1px solid #E1E7EB;border-radius:12px 12px 0 0;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center">
                                <tr>
                                    <td valign="middle" style="padding-right:12px;">
                                        <img src="{{ asset('logo.png') }}" alt="Uzima Milele" width="104" style="display:block;width:104px;max-width:100%;height:auto;border:0;">
                                    </td>
                                    <td valign="middle" align="left" style="font-size:19px;line-height:1.3;font-weight:700;color:#0E3D4F;">Uzima Milele</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="{{ $design['accent'] }}" style="height:4px;background:{{ $design['accent'] }};font-size:0;line-height:4px;">&nbsp;</td>
                    </tr>
                    @if (!empty($isTestEmail))
                        <tr>
                            <td class="campaign-padding" align="center" bgcolor="#FFF4D9" style="padding:10px 32px;background:#FFF4D9;color:#805400;font-size:12px;line-height:1.5;font-weight:700;">
                                TEST EMAIL — haitahesabiwa kwenye takwimu za kampeni.
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="campaign-padding" bgcolor="{{ $design['background'] }}" style="padding:26px 32px;background:{{ $design['background'] }};">
                            <p style="margin:0 0 8px;font-size:12px;line-height:1.5;font-weight:700;color:#076994;">{{ $design['label'] }}</p>
                            <h1 class="campaign-title" style="margin:0;font-family:Arial,Helvetica,sans-serif;color:#0E3D4F;font-size:28px;line-height:1.3;font-weight:700;word-wrap:break-word;">{{ $headline }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td class="campaign-padding" style="padding:28px 32px 32px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.65;color:#263842;">
                            @if ($firstName && !$hasGreeting)
                                <p style="margin:0 0 16px;font-weight:700;color:#0E3D4F;">Habari {{ $firstName }},</p>
                            @endif
                            <div class="campaign-content" style="font-size:16px;line-height:1.65;color:#263842;word-wrap:break-word;">
                                {!! $message !!}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="campaign-padding" align="center" bgcolor="#F5F7FA" style="padding:24px 32px;background:#F5F7FA;border-top:1px solid #E1E7EB;border-radius:0 0 12px 12px;font-family:Arial,Helvetica,sans-serif;color:#52636D;font-size:13px;line-height:1.6;">
                            <p style="margin:0 0 4px;color:#0E3D4F;font-weight:700;font-size:16px;">Uzima Milele</p>
                            <p style="margin:0 0 14px;">Mafundisho ya Biblia, afya na maisha ya kiroho kwa Kiswahili</p>
                            <p style="margin:0 0 12px;">
                                <a href="{{ url('/') }}" style="color:#076994;text-decoration:underline;">Tovuti</a>
                                &nbsp;&middot;&nbsp;
                                <a href="{{ route('privacy-policy') }}" style="color:#076994;text-decoration:underline;">Sera ya Faragha</a>
                            </p>
                            <p style="margin:0;">Umeipokea barua pepe hii kwa sababu umejiandikisha kupokea taarifa kutoka Uzima Milele.</p>
                            @if (isset($subscriber) && filled($subscriber?->unsubscribe_token))
                                <p style="margin:12px 0 0;">
                                    <a href="{{ route('email-subscribers.unsubscribe', $subscriber->unsubscribe_token) }}" style="color:#076994;text-decoration:underline;">Jiondoe / Unsubscribe</a>
                                    &nbsp;&middot;&nbsp;
                                    <a href="{{ route('email-subscribers.preferences', $subscriber->unsubscribe_token) }}" style="color:#076994;text-decoration:underline;">Badili mapendeleo / Manage preferences</a>
                                </p>
                            @endif
                            <p style="margin:14px 0 0;font-size:12px;">&copy; {{ now()->year }} Uzima Milele</p>
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>

    @if (empty($isPreview) && empty($isTestEmail) && isset($recipient) && filled($recipient?->tracking_token))
        <img src="{{ route('email-campaigns.open', $recipient->tracking_token) }}" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0;margin:0;padding:0;">
    @endif
</body>
</html>
