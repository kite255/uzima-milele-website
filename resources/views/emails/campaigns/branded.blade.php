@php
    $design = match ($presentation) {
        'newsletter' => ['label' => 'Jarida la Uzima Milele', 'background' => '#EEF7FB'],
        'special_event' => ['label' => 'Ujumbe Maalumu', 'background' => '#FFF8E8'],
        'announcement' => ['label' => 'Taarifa', 'background' => '#F7F9FA'],
        default => ['label' => 'Ujumbe Maalumu', 'background' => '#F7F9FA'],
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
    <meta name="color-scheme" content="light">
    <title>{{ $headline }} | Uzima Milele</title>
    <!--[if !mso]><!-->
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;500;600;700;900&amp;display=swap" rel="stylesheet">
    <!--<![endif]-->
    <!--[if mso]>
    <style>
        body, table, td, div, p, h1, h2, h3, a { font-family: Arial, Helvetica, sans-serif !important; }
    </style>
    <![endif]-->
    <style>
        body { margin: 0; padding: 0; }
        table { border-collapse: collapse; mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        .campaign-content { overflow-wrap: anywhere; word-wrap: break-word; }
        .campaign-content p { margin: 0 0 16px; }
        .campaign-content p:last-child { margin-bottom: 0; }
        .campaign-content h1, .campaign-content h2, .campaign-content h3 { color: #0E3D4F; line-height: 1.3; margin: 22px 0 10px; }
        .campaign-content ul, .campaign-content ol { padding-left: 24px; margin: 0 0 16px; }
        .campaign-content li { margin-bottom: 6px; }
        .campaign-content a { color: #0083CB; text-decoration: underline; }
        .campaign-content strong { color: #0E3D4F; font-weight: 700; }
        .campaign-content img { max-width: 100%; height: auto; }
        .campaign-content table { max-width: 100%; }
        @media only screen and (max-width: 480px) {
            .outer-padding { padding: 12px 8px !important; }
            .campaign-padding { padding-left: 20px !important; padding-right: 20px !important; }
            .campaign-title { font-size: 24px !important; line-height: 1.3 !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#f3f5f6;font-family:Lato,Arial,Helvetica,sans-serif;color:#263842;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f3f5f6" style="background:#f3f5f6;">
        <tr>
            <td class="outer-padding" align="center" style="padding:24px 12px;">
                <!--[if mso]><table role="presentation" width="620" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFFFFF" style="width:100%;max-width:620px;background:#FFFFFF;border:1px solid #E6E7E9;border-radius:10px;">
                    <tr>
                        <td class="campaign-padding" style="padding:12px 32px;background:#FFFFFF;border-radius:10px 10px 0 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="left" valign="middle" style="padding-right:12px;">
                                        <a href="{{ url('/') }}" style="display:inline-block;text-decoration:none;">
                                            <img src="{{ asset('logo.png') }}" alt="Uzima Milele" width="115" style="display:block;width:115px;max-width:100%;height:auto;border:0;">
                                        </a>
                                    </td>
                                    <td align="right" valign="middle">
                                        <table role="presentation" align="right" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td bgcolor="#F4B122" style="width:4px;background:#F4B122;border-radius:4px 0 0 4px;font-size:0;line-height:0;">&nbsp;</td>
                                                <td bgcolor="#EEF7FB" style="padding:8px 12px;background:#EEF7FB;border:1px solid #D7EAF4;border-left:0;border-radius:0 6px 6px 0;color:#0E3D4F;font-family:Lato,Arial,Helvetica,sans-serif;font-weight:700;font-size:11px;line-height:1.4;text-align:left;">{{ $design['label'] }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="#0083CB" style="height:4px;background:#0083CB;font-size:0;line-height:4px;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td bgcolor="#F4B122" style="height:1px;background:#F4B122;font-size:0;line-height:1px;">&nbsp;</td>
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
                            <h1 class="campaign-title" style="margin:0;font-family:Lato,Arial,Helvetica,sans-serif;color:#0E3D4F;font-size:28px;line-height:1.3;font-weight:700;word-wrap:break-word;">{{ $headline }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td class="campaign-padding" style="padding:28px 32px 32px;font-family:Lato,Arial,Helvetica,sans-serif;font-size:16px;line-height:1.65;color:#263842;">
                            @if ($firstName && !$hasGreeting)
                                <p style="margin:0 0 16px;font-weight:700;color:#0E3D4F;">Habari {{ $firstName }},</p>
                            @endif
                            <div class="campaign-content" style="font-size:16px;line-height:1.65;color:#263842;word-wrap:break-word;">
                                {!! $message !!}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="campaign-padding campaign-footer" align="center" bgcolor="#f7f9fa" style="padding:20px 32px;background:#f7f9fa;border-top:1px solid #E6E7E9;border-radius:0 0 10px 10px;font-family:Lato,Arial,Helvetica,sans-serif;color:#52636D;font-size:12px;line-height:1.6;">
                            <table role="presentation" align="center" width="36" cellpadding="0" cellspacing="0" border="0" style="width:36px;">
                                <tr>
                                    <td bgcolor="#F4B122" style="height:2px;background:#F4B122;font-size:0;line-height:2px;">&nbsp;</td>
                                </tr>
                            </table>
                            <p style="margin:8px 0 6px;color:#0E3D4F;font-weight:700;font-size:14px;">&copy; {{ now()->year }} Uzima Milele</p>
                            <p style="margin:0 0 10px;">
                                <a href="{{ url('/') }}" style="color:#076994;text-decoration:underline;">Tovuti</a>
                                &nbsp;&middot;&nbsp;
                                <a href="{{ route('privacy-policy') }}" style="color:#076994;text-decoration:underline;">Sera ya Faragha</a>
                            </p>
                            <p style="max-width:430px;margin:0 auto;">Umeipokea barua pepe hii kwa sababu umejiandikisha kupokea taarifa kutoka Uzima Milele.</p>
                            @if (isset($subscriber) && filled($subscriber?->unsubscribe_token))
                                <p style="margin:8px 0 0;">
                                    <a href="{{ route('email-subscribers.unsubscribe', $subscriber->unsubscribe_token) }}" style="color:#076994;text-decoration:underline;">Jiondoe / Unsubscribe</a>
                                    &nbsp;&middot;&nbsp;
                                    <a href="{{ route('email-subscribers.preferences', $subscriber->unsubscribe_token) }}" style="color:#076994;text-decoration:underline;">Badili mapendeleo / Manage preferences</a>
                                </p>
                            @endif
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
