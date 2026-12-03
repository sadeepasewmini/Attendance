@php
    $badgeText = $badgeText ?? 'Awaiting review';
    $badgeBg = $badgeBg ?? '#fdf0c8';
    $badgeBorder = $badgeBorder ?? '#f1dc9a';
    $badgeColor = $badgeColor ?? '#8a6410';
    $badgeFontSize = $badgeFontSize ?? '12px';
    $badgeFontWeight = $badgeFontWeight ?? '600';
    $badgeTextTransform = $badgeTextTransform ?? 'none';
@endphp
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="margin-bottom: 24px;" aria-label="INSCRIPT Workforce">
    <tr>
        <td align="left" valign="middle">
            <span style="font-size: 16px; font-weight: 800; color: #0f2a3d; letter-spacing: -0.2px;">INSCRIPT</span><span style="font-size: 15px; font-weight: 400; color: #6b7c8a; letter-spacing: 0.2px;"> Workforce</span>
            <!-- Hidden text for accessibility and exact matching -->
            <span style="display: none; max-height: 0px; overflow: hidden; mso-hide: all;">INSCRIPT Workforce</span>
        </td>
        <td align="right" valign="middle">
            <span style="display: inline-block; background-color: {{ $badgeBg }}; color: {{ $badgeColor }}; border: 1px solid {{ $badgeBorder }}; font-size: {{ $badgeFontSize }}; font-weight: {{ $badgeFontWeight }}; padding: 4px 14px; border-radius: 9999px; text-transform: {{ $badgeTextTransform }}; letter-spacing: 0.2px; line-height: 1.3;">
                {{ $badgeText }}
            </span>
        </td>
    </tr>
</table>
