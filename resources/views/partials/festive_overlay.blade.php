@php
    $foUser = auth()->user();
    $foIsAdmin = $foUser !== null && strtolower((string) ($foUser->role ?? '')) === 'admin';
    $foData = \App\Support\FestiveTheme::viewData($foUser);
    $foResolved = $foData['resolved'] ?? [];
    $foSavedMode = $foResolved['saved_mode'] ?? 'auto';
    $foTimelineKey = $foResolved['timeline_key'] ?? 'none';
    $foIsServerDemo = $foIsAdmin && (bool) ($foResolved['is_demo'] ?? false);
    $foResolvedActive = $foResolved['active_key'] ?? 'none';
    $foActiveKey = (!$foIsAdmin && !empty($foResolved['is_demo']))
        ? ($foSavedMode !== 'auto' ? $foSavedMode : $foTimelineKey)
        : $foResolvedActive;
    $foThemes = $foData['themes'] ?? [];
    $foShowDemo = $foIsAdmin;
    $foAllowDatePreview = $foIsAdmin && (bool) ($foData['allow_date_preview'] ?? false);
    $foCanManage = $foIsAdmin && (bool) ($foData['can_manage'] ?? false);
    $foUpdateUrl = ($foCanManage && \Illuminate\Support\Facades\Route::has('festive-theme.update'))
        ? route('festive-theme.update')
        : null;
    $foSessionId = (request()->hasSession() && request()->session()->isStarted())
        ? (string) request()->session()->getId()
        : '';
    $foSessionKey = $foSessionId !== ''
        ? substr(hash_hmac('sha256', $foSessionId, (string) config('app.key')), 0, 16)
        : 'guest';

    $foCustomAudio = [];
    foreach (['cny', 'christmas', 'deepavali', 'ramadhan', 'raya', 'merdeka'] as $foAudioKey) {
        foreach (['mp3', 'm4a', 'ogg', 'wav', 'webm'] as $foExt) {
            $foRelPath = "audio/festive/{$foAudioKey}.{$foExt}";
            if (is_file(public_path($foRelPath))) {
                $foCustomAudio[$foAudioKey] = asset($foRelPath);
                break;
            }
        }
    }

    $foClientConfig = [
        'userId' => $foUser ? (string) $foUser->getAuthIdentifier() : 'guest',
        'sessionKey' => $foSessionKey,
        'isAdmin' => $foIsAdmin,
        'initialTheme' => $foActiveKey,
        'timelineTheme' => $foTimelineKey,
        'savedMode' => $foSavedMode,
        'source' => $foIsServerDemo ? ($foResolved['source'] ?? 'demo') : ($foSavedMode !== 'auto' ? 'override' : 'timeline'),
        'isServerDemo' => $foIsServerDemo,
        'previewDate' => $foIsAdmin ? ($foResolved['preview_date'] ?? null) : null,
        'todayIso' => $foResolved['today_iso'] ?? now()->toDateString(),
        'todayLabel' => $foResolved['today_label'] ?? now()->format('D, d M Y'),
        'timezone' => $foResolved['timezone'] ?? config('app.timezone', 'Asia/Kuala_Lumpur'),
        'nextWindow' => $foResolved['next_window'] ?? null,
        'themes' => $foThemes,
        'autoWindows' => $foData['auto_windows'] ?? [],
        'autoPriority' => $foData['auto_priority'] ?? [],
        'showDemo' => $foShowDemo,
        'allowDatePreview' => $foAllowDatePreview,
        'canManage' => $foCanManage,
        'updateUrl' => $foUpdateUrl,
        'csrfToken' => csrf_token(),
        'queryParam' => $foData['query_param'] ?? 'theme_preview',
        'dateQueryParam' => $foData['date_query_param'] ?? 'date_preview',
        'customAudio' => $foCustomAudio,
        'centerVideos' => [
            'cny' => [
                'src' => asset('videos/festive/cny-dragon.mp4'),
                'startAt' => 0.55,
                'fadeOutAt' => 9.85,
                'hideFlyby' => true,
            ],
        ],
    ];
@endphp

<style>
    .fo-root,
    .fo-root *,
    .fo-root *::before,
    .fo-root *::after {
        box-sizing: border-box;
    }

    .fo-root {
        --fo-accent: #475569;
        --fo-accent-soft: #f1f5f9;
        --fo-bg: rgba(255, 255, 255, 0.94);
        --fo-border: rgba(15, 23, 42, 0.12);
        --fo-text: #0f172a;
        --fo-muted: #64748b;
        --fo-header-h: 64px;
        --fo-corner-size: 0px;
        --fo-swag-offset: 0px;
        --fo-swag-w: 0px;
        --fo-dock-bottom: 76px;
        --fo-panel-bottom: 126px;
        position: static;
        pointer-events: none;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    }

    .fo-root[data-fo-theme="cny"]       { --fo-accent: #c81e1e; --fo-accent-soft: #fef2f2; }
    .fo-root[data-fo-theme="ramadhan"]  { --fo-accent: #1e3a8a; --fo-accent-soft: #eff6ff; }
    .fo-root[data-fo-theme="raya"]      { --fo-accent: #047857; --fo-accent-soft: #ecfdf5; }
    .fo-root[data-fo-theme="merdeka"]   { --fo-accent: #1d4ed8; --fo-accent-soft: #eff6ff; }
    .fo-root[data-fo-theme="deepavali"] { --fo-accent: #b45309; --fo-accent-soft: #fffbeb; }
    .fo-root[data-fo-theme="christmas"] { --fo-accent: #b91c1c; --fo-accent-soft: #fef2f2; }

    html.uq-festive-off [data-festive-only] {
        display: none !important;
    }

    .fo-canvas {
        position: fixed;
        top: var(--fo-header-h, 64px);
        left: 0;
        width: 100vw;
        height: calc(100vh - var(--fo-header-h, 64px));
        pointer-events: none;
        z-index: 10;
    }

    .fo-decor-top {
        position: fixed;
        top: var(--fo-header-h, 64px);
        left: 0;
        right: 0;
        height: 22px;
        pointer-events: none;
        z-index: 20;
        overflow: hidden;
    }

    .fo-garland-left,
    .fo-garland-right {
        position: absolute;
        top: 0;
        width: var(--fo-swag-w, 0px);
        height: 22px;
        overflow: hidden;
        pointer-events: none;
    }

    .fo-garland-left { left: var(--fo-swag-offset, 0px); }
    .fo-garland-right { right: var(--fo-swag-offset, 0px); }

    .fo-decor-corners {
        position: fixed;
        top: var(--fo-header-h, 64px);
        left: 0;
        right: 0;
        pointer-events: none;
        z-index: 20;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }

    .fo-corner-wrap {
        width: var(--fo-corner-size, 0px);
        height: calc(var(--fo-corner-size, 0px) + 18px);
        pointer-events: none;
        display: flex;
        align-items: flex-start;
        justify-content: flex-start;
        padding: 2px 2px 0;
        overflow: hidden;
    }

    .fo-corner-wrap-right { justify-content: flex-end; }

    .fo-corner {
        width: calc(var(--fo-corner-size, 0px) - 6px);
        height: calc(var(--fo-corner-size, 0px) - 6px);
        max-width: 100%;
        opacity: 0.94;
        filter: drop-shadow(0 4px 10px rgba(15, 23, 42, 0.14));
    }

    .fo-corner-right {
        transform: scaleX(-1);
        display: flex;
        align-items: flex-start;
    }

    .fo-sway { transform-origin: top center; animation: fo-sway 4.4s ease-in-out infinite; }
    .fo-flutter { transform-origin: left center; animation: fo-flutter 2.8s ease-in-out infinite; }
    .fo-twinkle { animation: fo-twinkle 2.1s ease-in-out infinite alternate; }
    .fo-flicker { transform-origin: center bottom; animation: fo-flicker 0.9s ease-in-out infinite alternate; }
    .fo-fw-burst { transform-origin: 0px 0px; animation: fo-fw-burst 2.2s cubic-bezier(0.16, 1, 0.3, 1) infinite; }

    @keyframes fo-sway {
        0%, 100% { transform: rotate(-2.5deg); }
        50% { transform: rotate(2.5deg); }
    }
    @keyframes fo-flutter {
        0%, 100% { transform: rotate(-2deg) skewY(0deg); }
        50% { transform: rotate(2deg) skewY(-2deg); }
    }
    @keyframes fo-twinkle {
        0% { opacity: 0.45; }
        100% { opacity: 1; }
    }
    @keyframes fo-flicker {
        0% { opacity: 0.85; transform: scaleY(0.95) scaleX(1.03); }
        100% { opacity: 1; transform: scaleY(1.08) scaleX(0.96); }
    }
    @keyframes fo-fw-burst {
        0%   { transform: scale(0.08); opacity: 0; }
        14%  { opacity: 1; }
        55%  { transform: scale(1.05); opacity: 1; }
        84%  { transform: scale(1.22); opacity: 0.16; }
        100% { transform: scale(1.28); opacity: 0; }
    }

    .fo-tower-layer {
        position: fixed;
        left: 50%;
        bottom: 0;
        transform: translateX(-50%);
        width: min(370px, 84vw);
        max-height: calc(100vh - var(--fo-header-h, 64px) - 42px);
        display: flex;
        align-items: flex-end;
        justify-content: center;
        pointer-events: none;
        z-index: 27;
        overflow: visible;
    }

    .fo-tower-layer.fo-layer-wide { width: min(440px, 92vw); }

    .fo-tower-actor {
        width: 100%;
        transform: translate3d(0, 112%, 0) scale(0.94);
        opacity: 0;
        will-change: transform, opacity;
        filter: drop-shadow(0 14px 36px rgba(15, 23, 42, 0.5));
    }

    .fo-tower-actor svg {
        display: block;
        width: 100%;
        height: auto;
        margin: 0 auto;
        max-height: calc(100vh - var(--fo-header-h, 64px) - 42px);
    }

    .fo-tower-actor.fo-is-rising { animation: fo-tower-popup 5.4s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    .fo-tower-actor.fo-is-rising-long { animation: fo-tower-popup 6.2s cubic-bezier(0.22, 1, 0.36, 1) forwards; }

    @keyframes fo-tower-popup {
        0%   { transform: translate3d(0, 112%, 0) scale(0.94); opacity: 0; }
        16%  { transform: translate3d(0, -14px, 0) scale(1.015); opacity: 1; }
        24%  { transform: translate3d(0, 0, 0) scale(1); opacity: 1; }
        78%  { transform: translate3d(0, 0, 0) scale(1); opacity: 1; }
        88%  { transform: translate3d(0, -10px, 0) scale(0.99); opacity: 1; }
        100% { transform: translate3d(0, 112%, 0) scale(0.94); opacity: 0; }
    }

    .fo-center-media {
        position: fixed;
        top: var(--fo-header-h, 64px);
        left: 0;
        right: 0;
        bottom: 0;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 28px 16px 14px;
        pointer-events: none;
        z-index: 27;
        overflow: hidden;
        mix-blend-mode: screen;
    }

    .fo-center-media.fo-is-active { display: flex; }

    .fo-center-card {
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transform: translate3d(0, 14%, 0) scale(0.96);
        transition: opacity 0.45s ease, transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        will-change: transform, opacity;
        pointer-events: none;
    }

    .fo-center-card.fo-is-visible {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
    }

    .fo-center-video-el {
        display: block;
        width: min(920px, 92vw, calc((100vh - var(--fo-header-h, 64px) - 42px) * 16 / 9));
        max-height: calc(100vh - var(--fo-header-h, 64px) - 42px);
        height: auto;
        aspect-ratio: 16 / 9;
        object-fit: contain;
        filter: brightness(0.98) contrast(1.06);
        -webkit-mask-image: radial-gradient(ellipse 50% 50% at 50% 50%, #000 84%, transparent 100%);
        mask-image: radial-gradient(ellipse 50% 50% at 50% 50%, #000 84%, transparent 100%);
        pointer-events: none;
    }

    html:not(.dark) .fo-center-media { mix-blend-mode: multiply; }
    html:not(.dark) .fo-center-video-el { filter: brightness(0.98) contrast(1.06) invert(1) hue-rotate(180deg); }

    .fo-flyby {
        position: fixed;
        top: calc(var(--fo-header-h, 64px) + 8px);
        left: 0;
        width: 100vw;
        height: 195px;
        pointer-events: none;
        z-index: 28;
        overflow: visible;
    }

    .fo-flyby-actor {
        position: absolute;
        top: 0;
        left: -380px;
        will-change: transform, opacity;
        filter: drop-shadow(0 8px 18px rgba(15, 23, 42, 0.28));
    }

    .fo-flyby-actor.fo-is-flying {
        animation: fo-fly-across 5.2s cubic-bezier(0.22, 0.61, 0.36, 1) forwards;
    }

    @keyframes fo-fly-across {
        0%   { transform: translate3d(0, 16px, 0) rotate(-2deg) scale(0.95); opacity: 0; }
        10%  { opacity: 1; }
        35%  { transform: translate3d(calc(35vw + 140px), -8px, 0) rotate(1.5deg) scale(1); }
        70%  { transform: translate3d(calc(72vw + 250px), 10px, 0) rotate(-1.5deg) scale(1.02); opacity: 1; }
        92%  { opacity: 1; }
        100% { transform: translate3d(calc(100vw + 520px), -14px, 0) rotate(2deg) scale(0.94); opacity: 0; }
    }

    .fo-greeting {
        position: fixed;
        top: calc(var(--fo-header-h, 64px) + 4px);
        left: 50%;
        transform: translateX(-50%);
        max-width: calc(100vw - 120px);
        overflow: hidden;
        text-overflow: ellipsis;
        background: var(--fo-bg);
        color: var(--fo-accent);
        border: 1px solid rgba(15, 23, 42, 0.08);
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border-radius: 999px;
        padding: 3px 12px;
        font-size: 11.5px;
        line-height: 1.3;
        font-weight: 600;
        letter-spacing: 0.01em;
        white-space: nowrap;
        pointer-events: none;
        z-index: 25;
        opacity: 0;
        transition: opacity 0.25s ease;
    }

    .fo-greeting.fo-visible { opacity: 1; }

    .fo-dock {
        position: fixed;
        right: 16px;
        bottom: var(--fo-dock-bottom, 76px);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px;
        border-radius: 999px;
        background: var(--fo-bg);
        border: 1px solid var(--fo-border);
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        pointer-events: auto;
        z-index: 35;
    }

    .fo-btn {
        appearance: none;
        border: 1px solid transparent;
        background: transparent;
        color: var(--fo-text);
        border-radius: 999px;
        padding: 6px 12px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        line-height: 1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        transition: background 0.16s ease, color 0.16s ease, border-color 0.16s ease, transform 0.12s ease;
    }

    .fo-btn:hover:not(:disabled) { background: rgba(15, 23, 42, 0.06); }
    .fo-btn:disabled { opacity: 0.55; cursor: not-allowed; }
    .fo-btn:active:not(:disabled) { transform: scale(0.97); }

    .fo-btn:focus-visible,
    .fo-theme-chip:focus-visible,
    .fo-btn-sm:focus-visible,
    .fo-input:focus-visible,
    .fo-select:focus-visible {
        outline: 2px solid var(--fo-accent);
        outline-offset: 2px;
    }

    .fo-btn-demo { background: var(--fo-accent); color: #ffffff; }
    .fo-btn-demo:hover:not(:disabled) { filter: brightness(0.92); background: var(--fo-accent); }
    .fo-btn-icon { padding: 6px 8px; color: var(--fo-muted); }

    .fo-demo-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #facc15;
        box-shadow: 0 0 0 2px rgba(250, 204, 21, 0.35);
    }

    .fo-panel {
        position: fixed;
        right: 16px;
        bottom: var(--fo-panel-bottom, 126px);
        width: min(348px, calc(100vw - 32px));
        max-height: calc(100vh - var(--fo-panel-bottom, 126px) - 18px);
        overflow-y: auto;
        background: #ffffff;
        color: var(--fo-text);
        border: 1px solid var(--fo-border);
        border-radius: 16px;
        box-shadow: 0 18px 48px rgba(15, 23, 42, 0.2);
        padding: 14px;
        pointer-events: none;
        z-index: 36;
        opacity: 0;
        transform: translateY(8px) scale(0.98);
        visibility: hidden;
        transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s ease;
    }

    .fo-panel.fo-open {
        opacity: 1;
        transform: translateY(0) scale(1);
        visibility: visible;
        pointer-events: auto;
    }

    .fo-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .fo-panel-title {
        font-size: 13px;
        font-weight: 700;
        color: var(--fo-text);
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .fo-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        padding: 2px 7px;
        border-radius: 999px;
        background: #dcfce7;
        color: #166534;
    }

    .fo-badge-demo { background: #fef3c7; color: #92400e; }

    .fo-timeline-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 9px 10px;
        font-size: 11.5px;
        line-height: 1.5;
        margin-bottom: 10px;
        color: #334155;
    }

    .fo-timeline-box strong { color: #0f172a; }

    .fo-section-label {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--fo-muted);
        margin: 10px 0 6px;
    }

    .fo-theme-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px; }

    .fo-theme-chip {
        appearance: none;
        text-align: left;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 7px 9px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        color: #1e293b;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 6px;
        transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .fo-theme-chip:hover { background: #f1f5f9; border-color: #cbd5e1; }
    .fo-theme-chip.fo-active { background: var(--fo-accent-soft); border-color: var(--fo-accent); color: var(--fo-accent); }

    .fo-row { display: flex; gap: 6px; align-items: center; }

    .fo-input,
    .fo-select {
        flex: 1;
        min-width: 0;
        font-family: inherit;
        font-size: 12px;
        padding: 6px 8px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        background: #ffffff;
    }

    .fo-btn-sm {
        appearance: none;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #0f172a;
        border-radius: 8px;
        padding: 6px 10px;
        font-family: inherit;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s ease, filter 0.15s ease;
    }

    .fo-btn-sm:hover:not(:disabled) { background: #e2e8f0; }
    .fo-btn-sm:disabled { opacity: 0.65; cursor: not-allowed; }
    .fo-btn-sm-primary { background: var(--fo-accent); border-color: var(--fo-accent); color: #ffffff; }
    .fo-btn-sm-primary:hover:not(:disabled) { filter: brightness(0.92); background: var(--fo-accent); }

    .fo-note { font-size: 11px; color: var(--fo-muted); margin-top: 6px; line-height: 1.35; }
    .fo-msg-ok { color: #166534; font-weight: 600; }
    .fo-msg-err { color: #b91c1c; font-weight: 600; }
    .fo-admin-box { margin-top: 10px; padding-top: 10px; border-top: 1px dashed #cbd5e1; }

    html.dark .fo-root {
        --fo-bg: rgba(15, 23, 42, 0.94);
        --fo-border: rgba(148, 163, 184, 0.22);
        --fo-text: #f1f5f9;
        --fo-muted: #94a3b8;
    }
    html.dark .fo-greeting { border-color: rgba(148, 163, 184, 0.22); color: #f8fafc; }
    html.dark .fo-btn:not(.fo-btn-demo):hover:not(:disabled) { background: rgba(148, 163, 184, 0.14); }
    html.dark .fo-panel { background: #0f172a; border-color: #263349; }
    html.dark .fo-badge { background: rgba(22, 101, 52, 0.35); color: #86efac; }
    html.dark .fo-badge-demo { background: rgba(146, 64, 14, 0.35); color: #fde68a; }
    html.dark .fo-timeline-box,
    html.dark .fo-theme-chip,
    html.dark .fo-btn-sm:not(.fo-btn-sm-primary) { background: #162033; border-color: #334155; color: #e2e8f0; }
    html.dark .fo-timeline-box strong { color: #f8fafc; }
    html.dark .fo-theme-chip:hover,
    html.dark .fo-btn-sm:not(.fo-btn-sm-primary):hover:not(:disabled) { background: #1e293b; }
    html.dark .fo-theme-chip.fo-active { background: rgba(255, 255, 255, 0.08); border-color: var(--fo-accent); color: #f8fafc; }
    html.dark .fo-admin-box { border-top-color: #334155; }
    html.dark .fo-input,
    html.dark .fo-select { background: #020617; border-color: #334155; color: #f1f5f9; }
    html.dark .fo-msg-ok { color: #86efac; }
    html.dark .fo-msg-err { color: #fca5a5; }

    @media (max-width: 640px) {
        .fo-greeting { font-size: 10.5px; padding: 2px 10px; max-width: calc(100vw - 24px); }
        .fo-tower-layer { width: min(290px, 88vw); }
        .fo-tower-layer.fo-layer-wide { width: min(330px, 94vw); }
        .fo-center-media { padding: 28px 8px 12px; }
        .fo-center-video-el { width: min(96vw, calc((100vh - var(--fo-header-h, 64px) - 42px) * 16 / 9)); }
    }

    @media (max-width: 480px) {
        .fo-dock { right: 10px; gap: 4px; padding: 5px; }
        .fo-btn { padding: 6px 10px; font-size: 11.5px; }
        .fo-panel { right: 10px; width: calc(100vw - 20px); }
    }

    @media (prefers-reduced-motion: reduce) {
        .fo-sway, .fo-flutter, .fo-twinkle, .fo-flicker, .fo-fw-burst,
        .fo-flyby-actor.fo-is-flying, .fo-tower-actor.fo-is-rising, .fo-tower-actor.fo-is-rising-long { animation: none !important; }
        .fo-panel, .fo-center-card { transition: none !important; }
    }

    @media print {
        .fo-root, .fo-canvas, .fo-decor-top, .fo-decor-corners, .fo-tower-layer,
        .fo-center-media, .fo-flyby, .fo-greeting, .fo-dock, .fo-panel { display: none !important; }
    }
</style>

<div id="fo-root" class="fo-root" data-fo-theme="{{ $foActiveKey }}">
    <canvas id="fo-canvas" class="fo-canvas" data-festive-only aria-hidden="true"></canvas>
    <div id="fo-decor-top" class="fo-decor-top" data-festive-only aria-hidden="true"></div>
    <div id="fo-decor-corners" class="fo-decor-corners" data-festive-only aria-hidden="true"></div>
    <div id="fo-greeting" class="fo-greeting" data-festive-only aria-live="polite"></div>
    <div id="fo-tower-layer" class="fo-tower-layer" data-festive-only aria-hidden="true"></div>
    <div id="fo-center-media" class="fo-center-media" data-festive-only aria-hidden="true"></div>
    <div id="fo-flyby" class="fo-flyby" data-festive-only aria-hidden="true"></div>

    @if($foShowDemo)
        <div id="fo-dock" class="fo-dock" role="region" aria-label="Festive demo controls">
            <button type="button" id="fo-demo-btn" class="fo-btn fo-btn-demo" title="Open Demo & Actual Timeline Panel" aria-expanded="false" aria-controls="fo-panel">
                <span id="fo-demo-dot" class="fo-demo-dot" style="display:none;"></span>
                <span id="fo-demo-label">Demo</span>
            </button>
        </div>

        <div id="fo-panel" class="fo-panel" role="dialog" aria-modal="false" aria-hidden="true" aria-label="Festive theme demo and timeline switcher">
            <div class="fo-panel-head">
                <div class="fo-panel-title">
                    <span>Festive Themes</span>
                    <span id="fo-mode-badge" class="fo-badge">Live Timeline</span>
                </div>
                <button type="button" id="fo-panel-close" class="fo-btn fo-btn-icon" aria-label="Close panel">✕</button>
            </div>

            <div id="fo-timeline-box" class="fo-timeline-box"></div>

            <div class="fo-row" style="margin-bottom:8px;">
                <button type="button" id="fo-live-btn" class="fo-btn-sm fo-btn-sm-primary" style="flex:1;">↺ Follow Actual Timeline</button>
                <button type="button" id="fo-fly-btn" class="fo-btn-sm" title="Replay themed animation">Replay Fly-By</button>
            </div>

            <div class="fo-section-label">Preview Any Theme (Demo Only)</div>
            <div id="fo-theme-grid" class="fo-theme-grid"></div>

            @if($foAllowDatePreview)
                <div class="fo-section-label">Simulate Calendar Date</div>
                <div class="fo-row">
                    <input type="date" id="fo-date-input" class="fo-input" aria-label="Simulate calendar date">
                    <button type="button" id="fo-date-apply" class="fo-btn-sm">Test Date</button>
                </div>
                <div id="fo-date-msg" class="fo-note">Demo selections apply only to your browser session and do not affect live users.</div>
            @endif

            @if($foCanManage && $foUpdateUrl)
                <div class="fo-admin-box">
                    <div class="fo-section-label" style="margin-top:0;">Admin · Live Site Theme</div>
                    <form id="fo-admin-form" method="POST" action="{{ $foUpdateUrl }}" data-no-loading>
                        @csrf
                        <div class="fo-row">
                            <select name="mode" id="fo-admin-select" class="fo-select" aria-label="Live site festive theme">
                                <option value="auto" @selected($foSavedMode === 'auto')>Auto (Actual Timeline)</option>
                                @foreach($foThemes as $key => $meta)
                                    <option value="{{ $key }}" @selected($foSavedMode === $key)>{{ $meta['icon'] ?? '' }} {{ $meta['label'] ?? $key }}</option>
                                @endforeach
                            </select>
                            <button type="submit" id="fo-admin-save" class="fo-btn-sm fo-btn-sm-primary">Save Live</button>
                        </div>
                    </form>
                    <div id="fo-admin-msg" class="fo-note" role="status" aria-live="polite"></div>
                </div>
            @endif
        </div>
    @endif
</div>
<script>
(function () {
    if (typeof window.__foCleanup === 'function') {
        try { window.__foCleanup(); } catch (e) {}
    }

    const CFG = @json($foClientConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    const STORAGE_KEY = 'fo_demo_state_v1';
    const THEME_PREF_KEY = 'uq-festive-theme';
    const MUTE_PREF_KEY = 'uq-festive-muted';
    const ANIM_PLAYED_PREFIX = 'uq-festive-played:';
    const SONG_PLAYED_PREFIX = 'uq-festive-song-played:';
    const AUDIO_POS_KEY = 'uq-festive-audio-pos';
    const YMD_RE = /^\d{4}-\d{2}-\d{2}$/;
    const INTERACTIVE_SEL = 'button, a[href], input, select, textarea, [role="button"], .fo-greeting, .fo-dock, .fo-panel';
    const DEFAULT_META = { icon: '✨', label: 'Default (Off)', short_label: 'Default', greeting: '', song_title: 'No festive track' };

    const root = document.getElementById('fo-root');
    if (!root) return;

    const canvas = document.getElementById('fo-canvas');
    const ctx = canvas ? canvas.getContext('2d') : null;
    const decorTop = document.getElementById('fo-decor-top');
    const decorCorners = document.getElementById('fo-decor-corners');
    const greetingEl = document.getElementById('fo-greeting');
    const towerLayer = document.getElementById('fo-tower-layer');
    const centerMediaLayer = document.getElementById('fo-center-media');
    const flybyLayer = document.getElementById('fo-flyby');
    const demoBtn = document.getElementById('fo-demo-btn');
    const demoDot = document.getElementById('fo-demo-dot');
    const demoLabel = document.getElementById('fo-demo-label');
    const panel = document.getElementById('fo-panel');
    const panelClose = document.getElementById('fo-panel-close');
    const timelineBox = document.getElementById('fo-timeline-box');
    const modeBadge = document.getElementById('fo-mode-badge');
    const themeGrid = document.getElementById('fo-theme-grid');
    const liveBtn = document.getElementById('fo-live-btn');
    const flyBtn = document.getElementById('fo-fly-btn');
    const dateInput = document.getElementById('fo-date-input');
    const dateApply = document.getElementById('fo-date-apply');
    const dateMsg = document.getElementById('fo-date-msg');
    const adminForm = document.getElementById('fo-admin-form');
    const adminSelect = document.getElementById('fo-admin-select');
    const adminSave = document.getElementById('fo-admin-save');
    const adminMsg = document.getElementById('fo-admin-msg');

    const audioStore = window.__foAudio || (window.__foAudio = {
        el: null,
        src: '',
        ctx: null,
        nodes: [],
        playing: false,
        theme: null,
    });

    const motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    let prefersReducedMotion = Boolean(motionQuery && motionQuery.matches);

    let currentTheme = (CFG.themes && CFG.themes[CFG.initialTheme]) ? CFG.initialTheme : 'none';
    let demoState = { mode: null, value: null };
    let decorHidden = !isFestiveThemeEnabled();
    let headerHeight = 64;
    let cornerSize = 0;
    let swagW = 0;
    let lastSwagW = -1;
    let lastCornerSize = -1;
    let exclusionRects = [];
    let animId = null;
    let flybyInitTimer = null;
    let resizeTimer = null;
    let scrollRaf = null;
    let rectRefreshTimer = null;
    let particles = [];
    let activeCenterVideo = null;
    let centerCleanupTimer = null;
    let activeAudio = audioStore.el;
    let isPlaying = Boolean(audioStore.playing);
    let gestureArmed = false;
    let lastAudioToggleInThisTab = 0;
    let lastPosSaveTs = 0;
    let pendingResumeAt = 0;

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function safeSessionGet(key) {
        try { return sessionStorage.getItem(key); } catch (e) { return null; }
    }

    function safeSessionSet(key, val) {
        try {
            if (val == null) sessionStorage.removeItem(key);
            else sessionStorage.setItem(key, val);
        } catch (e) {}
    }

    function safeLocalGet(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }

    function safeLocalSet(key, val) {
        try {
            if (val == null) localStorage.removeItem(key);
            else localStorage.setItem(key, val);
        } catch (e) {}
    }

    function isFestiveThemeEnabled() {
        if (window.uqFestivePrefs && typeof window.uqFestivePrefs.getTheme === 'function') {
            return window.uqFestivePrefs.getTheme() === 'festive';
        }
        return safeLocalGet(THEME_PREF_KEY) !== 'default';
    }

    function setFestiveThemePref(theme, notify) {
        const next = theme === 'default' ? 'default' : 'festive';
        if (window.uqFestivePrefs && typeof window.uqFestivePrefs.setTheme === 'function') {
            window.uqFestivePrefs.setTheme(next, Boolean(notify));
            return;
        }
        safeLocalSet(THEME_PREF_KEY, next);
        document.documentElement.dataset.festiveTheme = next;
        document.documentElement.classList.toggle('uq-festive-off', next === 'default');
        window.dispatchEvent(new CustomEvent('uq-festive-theme-change', { detail: { theme: next } }));
    }

    function isMutedPref() {
        if (window.uqFestivePrefs && typeof window.uqFestivePrefs.isMuted === 'function') {
            return window.uqFestivePrefs.isMuted();
        }
        return safeLocalGet(MUTE_PREF_KEY) === '1';
    }

    function getEventKey(theme) {
        const uid = CFG.userId || 'guest';
        const sess = CFG.sessionKey || 'guest';
        return `${uid}:${sess}:${theme}`;
    }

    function hasAnimPlayed(eventKey) {
        if (!eventKey) return false;
        if (window.uqFestivePrefs && typeof window.uqFestivePrefs.hasPlayed === 'function') {
            return window.uqFestivePrefs.hasPlayed(eventKey);
        }
        return safeLocalGet(ANIM_PLAYED_PREFIX + eventKey) === '1';
    }

    function markAnimPlayed(eventKey) {
        if (!eventKey) return;
        if (window.uqFestivePrefs && typeof window.uqFestivePrefs.markPlayed === 'function') {
            window.uqFestivePrefs.markPlayed(eventKey);
            return;
        }
        safeLocalSet(ANIM_PLAYED_PREFIX + eventKey, '1');
    }

    function hasSongPlayed(eventKey) {
        if (!eventKey) return false;
        return safeLocalGet(SONG_PLAYED_PREFIX + eventKey) === '1';
    }

    function markSongPlayed(eventKey) {
        if (!eventKey) return;
        safeLocalSet(SONG_PLAYED_PREFIX + eventKey, '1');
    }

    function saveAudioPosition() {
        const audio = activeAudio || audioStore.el;
        if (!audio || audio.paused || audio.ended || decorHidden || isMutedPref() || !audioStore.src) {
            return;
        }
        safeSessionSet(AUDIO_POS_KEY, JSON.stringify({
            theme: currentTheme,
            sessionKey: CFG.sessionKey || 'guest',
            time: audio.currentTime || 0,
            playing: true,
            ts: Date.now(),
        }));
    }

    function consumeAudioResume() {
        try {
            const raw = safeSessionGet(AUDIO_POS_KEY);
            if (!raw) return null;
            safeSessionSet(AUDIO_POS_KEY, null);
            const data = JSON.parse(raw);
            if (!data || !data.playing || data.theme !== currentTheme) return null;
            if (data.sessionKey !== (CFG.sessionKey || 'guest')) return null;
            if ((Date.now() - Number(data.ts || 0)) > 15000) return null;
            return { time: Math.max(0, Number(data.time) || 0) };
        } catch (e) {
            return null;
        }
    }

    function demoModeActive() {
        return Boolean(CFG.showDemo && (demoState.mode || CFG.isServerDemo));
    }

    function getMeta(key) {
        const themes = CFG.themes || {};
        return Object.assign({}, DEFAULT_META, themes[key] || themes.none || {});
    }

    function getCustomAudioUrl(theme) {
        const map = CFG.customAudio || {};
        return map[theme] || null;
    }

    function getCenterVideoConfig(theme) {
        const map = CFG.centerVideos || {};
        const cfg = map[theme];
        return (cfg && cfg.src) ? cfg : null;
    }

    function isValidDateString(ymd) {
        if (!YMD_RE.test(String(ymd || ''))) return false;
        const parts = ymd.split('-').map(Number);
        const dt = new Date(parts[0], parts[1] - 1, parts[2]);
        return dt.getFullYear() === parts[0] && dt.getMonth() === parts[1] - 1 && dt.getDate() === parts[2];
    }

    function resolveByDate(ymd) {
        if (!YMD_RE.test(ymd)) return 'none';
        const md = ymd.slice(5);
        const windowsByTheme = CFG.autoWindows || {};
        const themes = CFG.themes || {};
        const order = Array.isArray(CFG.autoPriority) ? [...CFG.autoPriority] : [];
        Object.keys(windowsByTheme).forEach(k => { if (!order.includes(k)) order.push(k); });

        for (const key of order) {
            if (!themes[key] || !Array.isArray(windowsByTheme[key])) continue;
            for (const win of windowsByTheme[key]) {
                if (!win) continue;
                const s = String(win.start || '').trim();
                const e = String(win.end || '').trim();
                if (s.length === 10 && e.length === 10) {
                    if (ymd >= s && ymd <= e) return key;
                } else if (s.length === 5 && e.length === 5) {
                    if (s <= e ? (md >= s && md <= e) : (md >= s || md <= e)) return key;
                }
            }
        }
        return 'none';
    }

    function readSessionDemo() {
        if (!CFG.showDemo) return { mode: null, value: null };
        try {
            const raw = safeSessionGet(STORAGE_KEY);
            if (!raw) return { mode: null, value: null };
            const parsed = JSON.parse(raw);
            if (parsed && parsed.mode === 'theme' && CFG.themes && CFG.themes[parsed.value]) {
                return { mode: 'theme', value: parsed.value };
            }
            if (parsed && parsed.mode === 'date' && isValidDateString(String(parsed.value || ''))) {
                return { mode: 'date', value: String(parsed.value) };
            }
        } catch (e) {}
        return { mode: null, value: null };
    }

    function saveSessionDemo(state) {
        if (!CFG.showDemo) return;
        demoState = state;
        safeSessionSet(STORAGE_KEY, state.mode ? JSON.stringify(state) : null);
    }

    function measureAskAiBottom() {
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        let maxGap = 0;
        const candidates = document.querySelectorAll('button, a, [role="button"], [class*="fixed"], [style*="fixed"]');
        for (const el of candidates) {
            if (root.contains(el)) continue;
            const cs = getComputedStyle(el);
            if (cs.position !== 'fixed' || cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) === 0) continue;
            const r = el.getBoundingClientRect();
            if (r.width === 0 || r.height === 0 || r.height > 90 || r.width > 260) continue;
            if (r.bottom >= vh - 120 && r.right >= vw - 220) {
                const gap = Math.ceil(vh - r.top);
                if (gap > maxGap) maxGap = gap;
            }
        }
        return maxGap > 0 ? Math.max(72, maxGap + 12) : 76;
    }

    function updateSafeBounds() {
        const vw = window.innerWidth;
        const header = document.querySelector('header');
        headerHeight = 0;
        if (header) {
            const hr = header.getBoundingClientRect();
            if (hr.bottom > 0) headerHeight = Math.min(180, Math.ceil(hr.bottom));
        }

        const container = document.querySelector('header .max-w-7xl, main .max-w-7xl, main > div');
        let gutter = 0;
        if (container) {
            const cr = container.getBoundingClientRect();
            const cs = getComputedStyle(container);
            const padL = parseFloat(cs.paddingLeft) || 0;
            const padR = parseFloat(cs.paddingRight) || 0;
            gutter = Math.floor(Math.min(cr.left + padL, vw - (cr.right - padR)));
        }
        cornerSize = gutter >= 48 ? Math.min(104, gutter - 8) : 0;

        const pillVisible = greetingEl && greetingEl.classList.contains('fo-visible') && greetingEl.textContent.trim() !== '';
        const pillW = pillVisible ? Math.ceil(greetingEl.getBoundingClientRect().width) : 0;
        const gapHalf = pillW > 0 ? Math.ceil(pillW / 2) + 24 : 0;
        const offset = cornerSize > 0 ? cornerSize + 6 : 0;
        const avail = Math.floor(vw / 2 - gapHalf - offset);
        swagW = avail >= 80 ? avail : 0;

        const dockBottom = measureAskAiBottom();
        const panelBottom = dockBottom + 50;

        root.style.setProperty('--fo-header-h', `${headerHeight}px`);
        root.style.setProperty('--fo-corner-size', `${cornerSize}px`);
        root.style.setProperty('--fo-swag-offset', `${offset}px`);
        root.style.setProperty('--fo-swag-w', `${swagW}px`);
        root.style.setProperty('--fo-dock-bottom', `${dockBottom}px`);
        root.style.setProperty('--fo-panel-bottom', `${panelBottom}px`);
    }

    function refreshExclusionRects() {
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const header = document.querySelector('header');
        const nextRects = [];
        const pad = 8;

        const els = document.querySelectorAll(INTERACTIVE_SEL);
        for (const el of els) {
            if (header && header.contains(el)) continue;
            if (el === greetingEl && !greetingEl.classList.contains('fo-visible')) continue;
            if (panel && !panel.classList.contains('fo-open') && (el === panel || panel.contains(el))) continue;
            const r = el.getBoundingClientRect();
            if (r.width === 0 || r.height === 0) continue;
            if (r.bottom <= headerHeight || r.top >= vh || r.right <= 0 || r.left >= vw) continue;
            nextRects.push({
                l: r.left - pad,
                r: r.right + pad,
                t: r.top - headerHeight - pad,
                b: r.bottom - headerHeight + pad,
            });
        }
        exclusionRects = nextRects;
    }

    function isBlockedByControl(x, y, radius) {
        for (let i = 0; i < exclusionRects.length; i++) {
            const b = exclusionRects[i];
            if (x + radius >= b.l && x - radius <= b.r && y + radius >= b.t && y - radius <= b.b) return true;
        }
        return false;
    }

    function starPoints(cx, cy, outerR, innerR, points) {
        const pts = [];
        for (let i = 0; i < points * 2; i++) {
            const r = i % 2 === 0 ? outerR : innerR;
            const a = (Math.PI / points) * i - Math.PI / 2;
            pts.push(`${(cx + Math.cos(a) * r).toFixed(2)},${(cy + Math.sin(a) * r).toFixed(2)}`);
        }
        return pts.join(' ');
    }

    function jalurGemilangSVG(opts) {
        opts = opts || {};
        const w = opts.width || 196;
        const h = opts.height || 98;
        const amp = opts.amp !== undefined ? opts.amp : 5.5;
        const phase = opts.phase !== undefined ? opts.phase : -0.35;
        const pole = opts.pole !== false;
        const uid = opts.uid || 'jg';
        const steps = 16;
        const stripeH = h / 14;
        const cantonW = w * 0.5;
        const cantonH = stripeH * 8;
        const waveY = (x) => Math.sin((x / w) * Math.PI * 2 + phase) * amp * (x / w);

        function stripPath(x0, x1, yTop, yBot) {
            const pts = [];
            for (let i = 0; i <= steps; i++) {
                const x = x0 + (x1 - x0) * (i / steps);
                pts.push(`${i === 0 ? 'M' : 'L'} ${x.toFixed(2)} ${(yTop + waveY(x)).toFixed(2)}`);
            }
            for (let i = steps; i >= 0; i--) {
                const x = x0 + (x1 - x0) * (i / steps);
                pts.push(`L ${x.toFixed(2)} ${(yBot + waveY(x)).toFixed(2)}`);
            }
            return pts.join(' ') + ' Z';
        }

        let stripes = '';
        for (let i = 0; i < 14; i++) {
            stripes += `<path d="${stripPath(0, w, i * stripeH, (i + 1) * stripeH)}" fill="${i % 2 === 0 ? '#cc0001' : '#ffffff'}"/>`;
        }

        const cantonPath = stripPath(0, cantonW, 0, cantonH);
        const flagOutline = stripPath(0, w, 0, h);
        const sx = cantonW / 98;
        const sy = cantonH / 56;
        const crescentOffsetY = waveY(cantonW * 0.40);
        const starOffsetY = waveY(cantonW * 0.65);
        const starPts = starPoints(64, 28, 14.5, 6.2, 14);
        const padTop = amp + 14;
        const padLeft = pole ? 16 : 4;
        const vbW = w + padLeft + 8;
        const vbH = h + padTop + amp + (pole ? 22 : 8);
        const renderW = opts.renderW || vbW;
        const renderH = Math.round(renderW * (vbH / vbW));

        const poleSvg = pole
            ? `<rect x="-5.5" y="-5" width="5.5" height="${h + 24}" rx="2.5" fill="#92400e" stroke="#78350f" stroke-width="0.6"/>
               <circle cx="-2.75" cy="-7" r="4.4" fill="#ffcc00" stroke="#b45309" stroke-width="0.9"/>`
            : '';

        return `<svg viewBox="${-padLeft} ${-padTop} ${vbW} ${vbH}" width="${renderW}" height="${renderH}" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="${uid}-shade" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#000000" stop-opacity="0.06"/>
                    <stop offset="22%" stop-color="#ffffff" stop-opacity="0.14"/>
                    <stop offset="48%" stop-color="#000000" stop-opacity="0.10"/>
                    <stop offset="76%" stop-color="#ffffff" stop-opacity="0.16"/>
                    <stop offset="100%" stop-color="#000000" stop-opacity="0.09"/>
                </linearGradient>
                <clipPath id="${uid}-clip"><path d="${flagOutline}"/></clipPath>
            </defs>
            ${poleSvg}
            <g>
                ${stripes}
                <path d="${cantonPath}" fill="#010066"/>
                <g transform="translate(0, ${crescentOffsetY.toFixed(2)}) scale(${sx.toFixed(4)}, ${sy.toFixed(4)})">
                    <path d="M 46.88 13.66 A 18 18 0 1 0 46.88 42.34 A 15.5 15.5 0 1 1 46.88 13.66 Z" fill="#ffcc00"/>
                </g>
                <g transform="translate(0, ${starOffsetY.toFixed(2)}) scale(${sx.toFixed(4)}, ${sy.toFixed(4)})">
                    <polygon points="${starPts}" fill="#ffcc00"/>
                </g>
                <rect x="0" y="${-amp - 2}" width="${w}" height="${h + amp * 2 + 4}" fill="url(#${uid}-shade)" clip-path="url(#${uid}-clip)"/>
                <path d="${flagOutline}" fill="none" stroke="rgba(15,23,42,0.22)" stroke-width="0.9"/>
            </g>
        </svg>`;
    }

    function bungaRayaSVG(size) {
        const s = size || 38;
        return `<svg width="${s}" height="${s}" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
            <g transform="translate(24,24)">
                <ellipse cx="0" cy="-11" rx="7" ry="10.5" fill="#dc2626"/>
                <ellipse cx="0" cy="-11" rx="7" ry="10.5" fill="#ef4444" transform="rotate(72)"/>
                <ellipse cx="0" cy="-11" rx="7" ry="10.5" fill="#dc2626" transform="rotate(144)"/>
                <ellipse cx="0" cy="-11" rx="7" ry="10.5" fill="#ef4444" transform="rotate(216)"/>
                <ellipse cx="0" cy="-11" rx="7" ry="10.5" fill="#dc2626" transform="rotate(288)"/>
                <circle cx="0" cy="0" r="4.8" fill="#991b1b"/>
                <line x1="0" y1="0" x2="0" y2="-11" stroke="#fef08a" stroke-width="1.6" stroke-linecap="round"/>
                <circle cx="0" cy="-11" r="2.2" fill="#facc15"/>
                <circle cx="-2.4" cy="-8" r="1.2" fill="#fef08a"/>
                <circle cx="2.4" cy="-8" r="1.2" fill="#fef08a"/>
            </g>
        </svg>`;
    }

    function buildDragonSVG() {
        const ctrl = [
            [112, 74], [148, 52], [178, 74], [160, 118], [132, 160],
            [158, 184], [194, 154], [226, 118], [252, 138], [264, 174],
            [286, 172], [306, 134], [326, 146], [338, 174], [356, 170],
            [372, 144], [380, 116],
        ];
        const pts = [ctrl[0], ...ctrl, ctrl[ctrl.length - 1]];
        const raw = [];
        for (let i = 0; i < ctrl.length - 1; i++) {
            const p0 = pts[i], p1 = pts[i + 1], p2 = pts[i + 2], p3 = pts[i + 3];
            const steps = i < ctrl.length - 2 ? 14 : 15;
            for (let j = 0; j < steps; j++) {
                const t = j / 14, t2 = t * t, t3 = t2 * t;
                const x = 0.5 * ((2 * p1[0]) + (-p0[0] + p2[0]) * t + (2 * p0[0] - 5 * p1[0] + 4 * p2[0] - p3[0]) * t2 + (-p0[0] + 3 * p1[0] - 3 * p2[0] + p3[0]) * t3);
                const y = 0.5 * ((2 * p1[1]) + (-p0[1] + p2[1]) * t + (2 * p0[1] - 5 * p1[1] + 4 * p2[1] - p3[1]) * t2 + (-p0[1] + 3 * p1[1] - 3 * p2[1] + p3[1]) * t3);
                raw.push([x, y]);
            }
        }

        const cum = [0];
        for (let i = 1; i < raw.length; i++) {
            cum.push(cum[i - 1] + Math.hypot(raw[i][0] - raw[i - 1][0], raw[i][1] - raw[i - 1][1]));
        }
        const L = cum[cum.length - 1];

        function interpAtS(s) {
            const cs = Math.max(0, Math.min(L, s));
            let lo = 0, hi = cum.length - 1;
            while (lo < hi - 1) {
                const mid = (lo + hi) >> 1;
                if (cum[mid] <= cs) lo = mid; else hi = mid;
            }
            const t = (cs - cum[lo]) / ((cum[hi] - cum[lo]) || 1e-6);
            return [raw[lo][0] + (raw[hi][0] - raw[lo][0]) * t, raw[lo][1] + (raw[hi][1] - raw[lo][1]) * t];
        }

        function frameAtS(s) {
            const [x0, y0] = interpAtS(s - 2);
            const [x1, y1] = interpAtS(s + 2);
            const dx = x1 - x0, dy = y1 - y0;
            const m = Math.hypot(dx, dy) || 1;
            const tx = dx / m, ty = dy / m;
            const [x, y] = interpAtS(s);
            return [x, y, tx, ty, -ty, tx];
        }

        function radiusAt(u) {
            if (u < 0.14) return 14.0 + 2.5 * (u / 0.14);
            if (u < 0.56) return 16.5 - 2.3 * ((u - 0.14) / 0.42);
            if (u < 0.85) return 14.2 - 5.2 * ((u - 0.56) / 0.29);
            return 9.0 - 6.0 * ((u - 0.85) / 0.15);
        }

        function polyPath(top, bot) {
            let d = `M${top[0][0].toFixed(1)} ${top[0][1].toFixed(1)}`;
            for (let i = 1; i < top.length; i++) d += `L${top[i][0].toFixed(1)} ${top[i][1].toFixed(1)}`;
            for (let i = bot.length - 1; i >= 0; i--) d += `L${bot[i][0].toFixed(1)} ${bot[i][1].toFixed(1)}`;
            return d + 'Z';
        }

        const N = 84;
        const dorsal = [], belly = [], bellyInner = [];
        let ribs = '';
        for (let i = 0; i <= N; i++) {
            const u = i / N;
            const [x, y, , , bx, by] = frameAtS(u * L);
            const r = radiusAt(u);
            dorsal.push([x - bx * r, y - by * r]);
            belly.push([x + bx * r, y + by * r]);
            bellyInner.push([x + bx * (r * 0.38), y + by * (r * 0.38)]);
            if (i >= 3 && i <= N - 3 && i % 2 === 0) {
                ribs += `M${(x + bx * r * 0.40).toFixed(1)} ${(y + by * r * 0.40).toFixed(1)}L${(x + bx * r * 0.96).toFixed(1)} ${(y + by * r * 0.96).toFixed(1)}`;
            }
        }

        const fullBodyD = polyPath(dorsal, belly);
        const flankD = polyPath(dorsal, bellyInner);
        const bellyD = polyPath(bellyInner, belly);

        let scales = '';
        let s = 6, rowIdx = 0;
        while (s < L - 14) {
            const u = s / L;
            const [x, y, tx, ty, bx, by] = frameAtS(s);
            const r = radiusAt(u);
            const ang = (Math.atan2(ty, tx) * 180 / Math.PI).toFixed(0);
            let offsets = r > 12 ? [-0.64, -0.24, 0.14] : (r > 7.5 ? [-0.50, -0.05] : [-0.25]);
            if (rowIdx % 2 === 1 && r > 12) offsets = [-0.44, -0.04];
            else if (rowIdx % 2 === 1 && r > 7.5) offsets = [-0.28];
            const sc = Math.max(0.55, r / 15).toFixed(2);
            for (const off of offsets) {
                const sx = (x + bx * (r * off)).toFixed(1);
                const sy = (y + by * (r * off)).toFixed(1);
                scales += `<path d="M-3.5 -3.1Q4.8 0 -3.5 3.1" transform="translate(${sx},${sy}) rotate(${ang}) scale(${sc})" fill="#9f1239" stroke="#fcd34d" stroke-width="1.2" stroke-linecap="round"/>`;
            }
            s += 8.0 * (0.85 + 0.25 * (1 - u));
            rowIdx++;
        }

        const finSpecs = [
            [0.055, 0.90], [0.085, 1.15], [0.115, 1.25], [0.148, 1.20], [0.180, 1.05], [0.212, 0.85],
            [0.415, 0.85], [0.445, 1.12], [0.476, 1.22], [0.507, 1.10], [0.538, 0.90],
            [0.665, 0.80], [0.695, 1.05], [0.725, 1.05], [0.755, 0.85],
            [0.840, 0.72], [0.870, 0.82],
        ];
        let fins = '';
        for (const [u, hf] of finSpecs) {
            const [x, y, tx, ty, bx, by] = frameAtS(u * L);
            const r = radiusAt(u);
            const fx = (x - bx * (r - 1.5)).toFixed(1);
            const fy = (y - by * (r - 1.5)).toFixed(1);
            const ang = (Math.atan2(ty, tx) * 180 / Math.PI).toFixed(0);
            const h = (9.5 * hf * Math.max(0.65, r / 15)).toFixed(1);
            const h2 = (h * 0.85).toFixed(1);
            const h3 = (h * 0.2).toFixed(1);
            fins += `<path d="M-4.4 1.5Q-1 -${h} 4.4 -${h2}Q3.5 -${h3} 4.8 1.5Z" transform="translate(${fx},${fy}) rotate(${ang})" fill="url(#dgn-fin)"/>`;
        }

        const [tailX, tailY, ttx, tty] = frameAtS(L);
        const tailAng = (Math.atan2(tty, ttx) * 180 / Math.PI).toFixed(1);

        return `<svg width="350" height="172" viewBox="0 0 432 212" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="dgn-body" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#e11d48"/><stop offset="55%" stop-color="#be123c"/><stop offset="100%" stop-color="#881337"/>
                </linearGradient>
                <linearGradient id="dgn-belly" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#fef08a"/><stop offset="100%" stop-color="#f59e0b"/>
                </linearGradient>
                <linearGradient id="dgn-fin" x1="0%" y1="100%" x2="0%" y2="0%">
                    <stop offset="0%" stop-color="#f59e0b"/><stop offset="100%" stop-color="#fde68a"/>
                </linearGradient>
                <linearGradient id="dgn-flame" x1="0%" y1="50%" x2="100%" y2="50%">
                    <stop offset="0%" stop-color="#f97316"/><stop offset="60%" stop-color="#fb923c"/><stop offset="100%" stop-color="#fde047"/>
                </linearGradient>
                <clipPath id="dgn-flank-clip"><path d="${flankD}"/></clipPath>
            </defs>
            <g transform="translate(432,0) scale(-1,1)">
                <circle cx="48" cy="40" r="3.5" fill="#fda4af" opacity="0.85"/>
                <circle cx="54" cy="36" r="2.8" fill="#fecdd3" opacity="0.85"/>
                <circle cx="45" cy="34" r="2.5" fill="#f43f5e" opacity="0.7"/>
                <g fill="#9f1239" stroke="#7f1d1d" stroke-width="0.9" stroke-linejoin="round">
                    <path d="M242 162Q232 174 222 180Q216 184 218 191L223 190L226 196L230 189L234 192Q232 182 246 172Z"/>
                    <path d="M180 156Q188 172 190 182Q196 190 202 192L198 185L204 184L198 178L192 160Z"/>
                </g>
                <g transform="translate(${tailX.toFixed(1)},${tailY.toFixed(1)}) rotate(${tailAng})">
                    <path d="M-2 0C6 -18 22 -24 38 -16C32 -10 38 -4 48 -4C38 2 40 12 46 18C32 14 26 22 14 16C6 12 2 6 -2 0Z" fill="#15803d" stroke="#166534" stroke-width="0.9"/>
                    <path d="M2 0C10 -12 24 -14 34 -8C28 -4 34 2 38 4C28 6 26 12 16 10C10 8 5 4 2 0Z" fill="url(#dgn-flame)"/>
                    <path d="M8 0C14 -6 22 -6 26 -2C22 2 24 6 16 6C12 5 10 2 8 0Z" fill="#fef08a" opacity="0.85"/>
                </g>
                ${fins}
                <path d="${fullBodyD}" fill="url(#dgn-body)" stroke="#7f1d1d" stroke-width="1"/>
                <path d="${bellyD}" fill="url(#dgn-belly)"/>
                <path d="${ribs}" fill="none" stroke="#d97706" stroke-width="1" opacity="0.62"/>
                <path d="${flankD}" fill="none" stroke="#fcd34d" stroke-width="1.15" opacity="0.85"/>
                <g clip-path="url(#dgn-flank-clip)">${scales}</g>
                <g fill="#be123c" stroke="#7f1d1d" stroke-width="0.9" stroke-linejoin="round">
                    <path d="M138 124Q122 132 110 122Q104 118 102 112L107 116L106 106L111 114L117 114Q122 122 136 116Z"/>
                    <path d="M102 112L97 109M106 106L104 100M107 116L99 120" stroke="#fef3c7" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M294 156Q304 166 306 180Q308 188 300 194L305 189L310 196L312 187L318 190Q314 180 306 164Z"/>
                    <path d="M300 194L295 196M310 196L311 201M318 190L322 193" stroke="#fef3c7" stroke-width="1.5" stroke-linecap="round"/>
                </g>
                <g transform="translate(84, 80)">
                    <path d="M14 -24C20 -42 32 -46 38 -36M26 -38C28 -48 22 -52 20 -50" fill="none" stroke="#d97706" stroke-width="5" stroke-linecap="round"/>
                    <path d="M14 -24C20 -42 32 -46 38 -36M26 -38C28 -48 22 -52 20 -50" fill="none" stroke="#fbbf24" stroke-width="3" stroke-linecap="round"/>
                    <path d="M8 -22C24 -36 42 -26 48 -14C38 -14 34 -4 44 2C32 4 28 14 36 22C22 18 12 26 14 34C2 28 -4 34 -6 40C-14 32 -22 38 -28 38C-28 28 -36 30 -40 28C-32 20 -36 10 -24 6Z" fill="#15803d" stroke="#166534" stroke-width="1"/>
                    <path d="M10 -20C22 -28 34 -20 38 -12C30 -10 26 -2 34 4C24 4 20 12 26 18C14 14 8 20 6 26C-2 22 -10 28 -18 26Z" fill="#22c55e" opacity="0.35"/>
                    <path d="M-2 -22C4 -42 18 -50 22 -38M10 -38C10 -48 4 -54 0 -52" fill="none" stroke="#d97706" stroke-width="5.4" stroke-linecap="round"/>
                    <path d="M-2 -22C4 -42 18 -50 22 -38M10 -38C10 -48 4 -54 0 -52" fill="none" stroke="#fde68a" stroke-width="3.2" stroke-linecap="round"/>
                    <path d="M12 -10Q24 -22 32 -12Q24 -4 14 2Z" fill="#dc2626" stroke="#991b1b" stroke-width="0.9"/>
                    <path d="M16 -8Q24 -15 28 -10Q22 -5 16 -2Z" fill="#fb923c"/>
                    <path d="M-40 -6C-34 -22 -12 -30 8 -20C20 -14 24 0 18 12C10 26 -14 34 -32 26C-44 20 -46 6 -40 -6Z" fill="#e11d48" stroke="#881337" stroke-width="1"/>
                    <path d="M-26 -10Q-22 -4 -18 -10M-20 -14Q-16 -8 -12 -14M-14 -16Q-10 -10 -6 -16" fill="none" stroke="#9f1239" stroke-width="2" stroke-linecap="round"/>
                    <path d="M-38 8Q-18 18 6 2L2 16Q-18 32 -36 22Z" fill="#7f1d1d" stroke="#fde68a" stroke-width="1.2"/>
                    <path d="M-28 20Q-14 14 -2 12Q-8 22 -22 24Z" fill="#fb7185"/>
                    <polygon points="-33,10 -28,17 -24,12" fill="#ffffff"/>
                    <polygon points="-22,12 -18,17 -15,12" fill="#ffffff"/>
                    <polygon points="-31,22 -26,16 -22,22" fill="#ffffff"/>
                    <polygon points="-14,19 -11,14 -8,18" fill="#ffffff"/>
                    <path d="M-50 -2C-52 -10 -42 -16 -34 -12C-28 -8 -28 2 -36 6C-44 10 -49 6 -50 -2Z" fill="#16a34a" stroke="#166534" stroke-width="1"/>
                    <ellipse cx="-44" cy="-4" rx="2.4" ry="3.2" transform="rotate(-18 -44 -4)" fill="#14532d"/>
                    <ellipse cx="-37" cy="-3" rx="2" ry="2.6" transform="rotate(14 -37 -3)" fill="#14532d"/>
                    <ellipse cx="-10" cy="-9" rx="10.5" ry="11.5" fill="#15803d"/>
                    <circle cx="-10" cy="-9" r="8" fill="#ffffff"/>
                    <circle cx="-12" cy="-8.5" r="5" fill="#78350f"/>
                    <circle cx="-13" cy="-8.5" r="2.6" fill="#1c1917"/>
                    <circle cx="-10" cy="-11" r="2" fill="#ffffff"/>
                    <path d="M-24 -16Q-18 -26 -8 -22Q-2 -30 4 -22" fill="#15803d"/>
                    <path d="M-21 -15Q-10 -26 4 -19Q8 -17 6 -13Q-6 -18 -18 -11Z" fill="#facc15" stroke="#ca8a04" stroke-width="0.7"/>
                    <path d="M-40 2C-56 -2 -62 -16 -52 -24C-48 -28 -42 -26 -44 -20" fill="none" stroke="#78350f" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M-40 4C-52 6 -56 14 -50 18" fill="none" stroke="#d97706" stroke-width="1.3" stroke-linecap="round"/>
                </g>
            </g>
        </svg>`;
    }

    function twinTowersSVG() {
        const tiers = [
            [230, 374, 34], [196, 230, 30], [164, 196, 25],
            [134, 164, 20], [110, 134, 15], [92, 110, 10], [78, 92, 6],
        ];

        function buildTower(cx) {
            let out = `<line x1="${cx}" y1="44" x2="${cx}" y2="80" stroke="#e2e8f0" stroke-width="3.2" stroke-linecap="round"/>`;
            out += `<circle cx="${cx}" cy="44" r="9" fill="#fde047" opacity="0.32" class="fo-twinkle"/>`;
            out += `<circle cx="${cx}" cy="44" r="3.4" fill="#fef08a" class="fo-twinkle"/>`;
            for (let t = 0; t < tiers.length; t++) {
                const [yt, yb, hw] = tiers[t];
                const x = cx - hw, w = hw * 2, h = yb - yt;
                out += `<rect x="${x}" y="${yt}" width="${w}" height="${h}" rx="1.5" fill="url(#pt-steel)" stroke="#475569" stroke-width="0.9"/>`;
                out += `<rect x="${x - 2}" y="${yt}" width="${w + 4}" height="3" rx="1" fill="#e2e8f0" stroke="#64748b" stroke-width="0.6"/>`;
                const rows = Math.max(1, Math.floor((h - 5) / 8));
                for (let r = 0; r < rows; r++) {
                    const wy = yt + 5.5 + r * 8;
                    if (wy + 3.5 < yb) {
                        out += `<rect x="${x + 2.5}" y="${wy.toFixed(1)}" width="${(w - 5).toFixed(1)}" height="3.2" rx="0.6" fill="url(#pt-glass)" opacity="0.9"/>`;
                    }
                }
                out += `<rect x="${cx - 1.5}" y="${yt}" width="3" height="${h}" fill="#f8fafc" opacity="0.35"/>`;
                if (hw >= 20) {
                    out += `<line x1="${(cx - hw * 0.55).toFixed(1)}" y1="${yt}" x2="${(cx - hw * 0.55).toFixed(1)}" y2="${yb}" stroke="#334155" stroke-width="0.8" opacity="0.45"/>`;
                    out += `<line x1="${(cx + hw * 0.55).toFixed(1)}" y1="${yt}" x2="${(cx + hw * 0.55).toFixed(1)}" y2="${yb}" stroke="#334155" stroke-width="0.8" opacity="0.45"/>`;
                }
            }
            return out;
        }

        function firework(cx, cy, r, col1, col2, delay) {
            let rays = '';
            for (let i = 0; i < 12; i++) {
                const a = (i * Math.PI) / 6;
                const x1 = (cx + Math.cos(a) * (r * 0.34)).toFixed(1);
                const y1 = (cy + Math.sin(a) * (r * 0.34)).toFixed(1);
                const x2 = (cx + Math.cos(a) * r).toFixed(1);
                const y2 = (cy + Math.sin(a) * r).toFixed(1);
                const col = i % 2 === 0 ? col1 : col2;
                rays += `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${col}" stroke-width="1.8" stroke-linecap="round"/><circle cx="${x2}" cy="${y2}" r="2" fill="${col}"/>`;
            }
            return `<g class="fo-twinkle" style="animation-delay:${delay}s">${rays}</g>`;
        }

        return `<svg viewBox="0 0 380 420" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <radialGradient id="pt-halo" cx="50%" cy="54%" r="50%">
                    <stop offset="0%" stop-color="#1d4ed8" stop-opacity="0.42"/><stop offset="55%" stop-color="#0f172a" stop-opacity="0.22"/><stop offset="100%" stop-color="#0f172a" stop-opacity="0"/>
                </radialGradient>
                <linearGradient id="pt-steel" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#64748b"/><stop offset="22%" stop-color="#cbd5e1"/><stop offset="48%" stop-color="#f8fafc"/><stop offset="78%" stop-color="#94a3b8"/><stop offset="100%" stop-color="#475569"/>
                </linearGradient>
                <linearGradient id="pt-glass" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#0284c7"/><stop offset="50%" stop-color="#bae6fd"/><stop offset="100%" stop-color="#0369a1"/>
                </linearGradient>
                <linearGradient id="pt-base" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#010066"/><stop offset="50%" stop-color="#1e3a8a"/><stop offset="100%" stop-color="#010066"/>
                </linearGradient>
            </defs>
            <ellipse cx="190" cy="240" rx="182" ry="170" fill="url(#pt-halo)"/>
            ${firework(62, 92, 32, '#facc15', '#ef4444', 0)}
            ${firework(318, 88, 34, '#38bdf8', '#facc15', 0.55)}
            ${firework(190, 56, 26, '#ffffff', '#facc15', 0.3)}
            ${buildTower(122)}
            ${buildTower(258)}
            <g>
                <line x1="156" y1="316" x2="190" y2="264" stroke="#e2e8f0" stroke-width="4.8" stroke-linecap="round"/>
                <line x1="156" y1="316" x2="190" y2="264" stroke="#64748b" stroke-width="1.4" stroke-linecap="round"/>
                <line x1="224" y1="316" x2="190" y2="264" stroke="#e2e8f0" stroke-width="4.8" stroke-linecap="round"/>
                <line x1="224" y1="316" x2="190" y2="264" stroke="#64748b" stroke-width="1.4" stroke-linecap="round"/>
                <circle cx="190" cy="264" r="4.2" fill="#facc15" stroke="#475569" stroke-width="0.9"/>
                <rect x="155" y="247" width="70" height="17" rx="2" fill="url(#pt-steel)" stroke="#334155" stroke-width="1"/>
                <rect x="158" y="250.5" width="64" height="4" rx="0.8" fill="url(#pt-glass)"/>
                <rect x="158" y="257" width="64" height="4" rx="0.8" fill="url(#pt-glass)"/>
            </g>
            <g>
                <rect x="38" y="374" width="304" height="36" rx="18" fill="url(#pt-base)" stroke="#facc15" stroke-width="2"/>
                <rect x="44" y="378" width="292" height="28" rx="14" fill="none" stroke="#ffffff" stroke-width="0.7" opacity="0.35"/>
                <polygon points="${starPoints(64, 392, 7.2, 3.1, 14)}" fill="#facc15"/>
                <polygon points="${starPoints(316, 392, 7.2, 3.1, 14)}" fill="#facc15"/>
                <text x="190" y="396.5" text-anchor="middle" fill="#ffffff" font-size="13.5" font-weight="800" letter-spacing="1.4">SELAMAT HARI MERDEKA</text>
            </g>
        </svg>`;
    }

    function christmasTreeSVG() {
        const ornaments = [
            [170, 146, 7.5, '#dc2626', '#fca5a5'], [210, 152, 7.0, '#facc15', '#fef9c3'], [190, 134, 6.0, '#38bdf8', '#e0f2fe'],
            [150, 200, 8.5, '#facc15', '#fef9c3'], [182, 188, 7.5, '#c026d3', '#f5d0fe'], [218, 198, 8.5, '#dc2626', '#fca5a5'],
            [232, 212, 6.5, '#38bdf8', '#e0f2fe'], [128, 260, 9.0, '#dc2626', '#fca5a5'], [164, 248, 8.0, '#38bdf8', '#e0f2fe'],
            [202, 258, 9.0, '#facc15', '#fef9c3'], [238, 246, 8.0, '#c026d3', '#f5d0fe'], [254, 264, 7.5, '#ef4444', '#fecaca'],
            [106, 318, 9.5, '#facc15', '#fef9c3'], [142, 304, 8.5, '#dc2626', '#fca5a5'], [180, 314, 9.5, '#38bdf8', '#e0f2fe'],
            [216, 302, 8.5, '#dc2626', '#fca5a5'], [250, 312, 9.0, '#c026d3', '#f5d0fe'], [274, 322, 8.0, '#facc15', '#fef9c3'],
        ];
        const ornSvg = ornaments.map(([cx, cy, r, col, hi]) =>
            `<rect x="${(cx - 2.2).toFixed(1)}" y="${(cy - r - 2.5).toFixed(1)}" width="4.4" height="3.2" rx="0.8" fill="#eab308"/>` +
            `<circle cx="${cx}" cy="${cy}" r="${r}" fill="${col}" stroke="rgba(15,23,42,0.28)" stroke-width="0.8"/>` +
            `<circle cx="${(cx - r * 0.32).toFixed(1)}" cy="${(cy - r * 0.32).toFixed(1)}" r="${(r * 0.28).toFixed(1)}" fill="${hi}" opacity="0.9"/>`
        ).join('');

        const lights = [
            [178, 114, '#fef08a', 0.0], [202, 120, '#38bdf8', 0.4],
            [160, 166, '#fb7185', 0.2], [186, 168, '#fef08a', 0.6], [218, 174, '#4ade80', 0.9],
            [140, 224, '#fef08a', 0.3], [174, 226, '#fb7185', 0.7], [206, 222, '#38bdf8', 1.0], [236, 228, '#fef08a', 0.5],
            [118, 282, '#38bdf8', 0.1], [154, 280, '#fef08a', 0.8], [192, 286, '#fb7185', 0.4], [228, 278, '#4ade80', 0.6], [262, 284, '#fef08a', 0.2],
            [98, 332, '#fef08a', 0.5], [134, 336, '#4ade80', 0.9], [168, 334, '#fb7185', 0.3], [204, 338, '#fef08a', 0.7], [240, 334, '#38bdf8', 0.1], [278, 336, '#fb7185', 0.4],
        ];
        const lightsSvg = lights.map(([cx, cy, col, d]) =>
            `<g class="fo-twinkle" style="animation-delay:${d.toFixed(1)}s"><circle cx="${cx}" cy="${cy}" r="6.8" fill="${col}" opacity="0.28"/><circle cx="${cx}" cy="${cy}" r="3.1" fill="${col}"/><circle cx="${cx}" cy="${cy}" r="1.4" fill="#ffffff"/></g>`
        ).join('');

        const garlands = [
            [[156, 154], [190, 174], [224, 154]],
            [[126, 214], [190, 240], [254, 210]],
            [[98, 278], [190, 308], [282, 274]],
        ];
        const garlandSvg = garlands.map(([[x0, y0], [cx, cy], [x1, y1]]) => {
            let s = `<path d="M ${x0} ${y0} Q ${cx} ${cy} ${x1} ${y1}" fill="none" stroke="#facc15" stroke-width="2.2" stroke-linecap="round" opacity="0.9"/>`;
            for (let i = 1; i < 11; i++) {
                const t = i / 11;
                const bx = (1 - t) * (1 - t) * x0 + 2 * (1 - t) * t * cx + t * t * x1;
                const by = (1 - t) * (1 - t) * y0 + 2 * (1 - t) * t * cy + t * t * y1;
                s += `<circle cx="${bx.toFixed(1)}" cy="${by.toFixed(1)}" r="2.7" fill="${i % 2 === 0 ? '#fde047' : '#ef4444'}" stroke="#78350f" stroke-width="0.4"/>`;
            }
            return s;
        }).join('');

        const flakes = [
            [72, 108, 4.0], [308, 120, 4.5], [96, 186, 3.2], [288, 200, 3.6],
            [62, 250, 3.0], [318, 256, 3.5], [126, 82, 3.0], [256, 76, 3.4],
        ];
        const flakesSvg = flakes.map(([fx, fy, fr], i) =>
            `<circle cx="${fx}" cy="${fy}" r="${fr}" fill="#e0f2fe" opacity="0.85" class="fo-twinkle" style="animation-delay:${(i * 0.25).toFixed(2)}s"/>`
        ).join('');

        return `<svg viewBox="0 0 380 424" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <radialGradient id="xt-halo" cx="50%" cy="48%" r="50%">
                    <stop offset="0%" stop-color="#facc15" stop-opacity="0.28"/><stop offset="45%" stop-color="#15803d" stop-opacity="0.22"/><stop offset="100%" stop-color="#0f172a" stop-opacity="0"/>
                </radialGradient>
                <linearGradient id="xt-pine-dark" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#064e3b"/><stop offset="50%" stop-color="#15803d"/><stop offset="100%" stop-color="#064e3b"/>
                </linearGradient>
                <linearGradient id="xt-pine-mid" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#14532d"/><stop offset="46%" stop-color="#16a34a"/><stop offset="100%" stop-color="#14532d"/>
                </linearGradient>
                <linearGradient id="xt-pine-top" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#22c55e"/><stop offset="55%" stop-color="#15803d"/><stop offset="100%" stop-color="#065f46"/>
                </linearGradient>
                <linearGradient id="xt-trunk" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#451a03"/><stop offset="45%" stop-color="#92400e"/><stop offset="100%" stop-color="#451a03"/>
                </linearGradient>
                <linearGradient id="xt-base" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#7f1d1d"/><stop offset="50%" stop-color="#b91c1c"/><stop offset="100%" stop-color="#7f1d1d"/>
                </linearGradient>
            </defs>
            <ellipse cx="190" cy="220" rx="172" ry="182" fill="url(#xt-halo)"/>
            ${flakesSvg}
            <ellipse cx="190" cy="370" rx="134" ry="16" fill="#e2e8f0" opacity="0.95"/>
            <ellipse cx="190" cy="367" rx="122" ry="12" fill="#f8fafc"/>
            <rect x="171" y="328" width="38" height="42" rx="4" fill="url(#xt-trunk)" stroke="#451a03" stroke-width="1"/>
            <path d="M190 226 L68 334 Q90 348 118 338 Q144 352 172 340 Q190 352 208 340 Q236 352 262 338 Q290 348 312 334 Z" fill="url(#xt-pine-dark)" stroke="#064e3b" stroke-width="1.2" stroke-linejoin="round"/>
            <path d="M190 176 L90 278 Q112 292 138 282 Q164 294 190 284 Q216 294 242 282 Q268 292 290 278 Z" fill="url(#xt-pine-mid)" stroke="#064e3b" stroke-width="1.1" stroke-linejoin="round"/>
            <path d="M190 128 L114 218 Q136 230 160 222 Q190 234 220 222 Q244 230 266 218 Z" fill="url(#xt-pine-dark)" stroke="#064e3b" stroke-width="1.1" stroke-linejoin="round"/>
            <path d="M190 88 L138 162 Q158 172 176 164 Q190 174 204 164 Q222 172 242 162 Z" fill="url(#xt-pine-mid)" stroke="#064e3b" stroke-width="1" stroke-linejoin="round"/>
            <path d="M190 58 L156 116 Q172 124 190 118 Q208 124 224 116 Z" fill="url(#xt-pine-top)" stroke="#065f46" stroke-width="1" stroke-linejoin="round"/>
            ${garlandSvg}
            <g transform="translate(152,258) rotate(-22)">
                <path d="M0 24 L0 6 A6 6 0 0 1 12 6" fill="none" stroke="#ffffff" stroke-width="5.2" stroke-linecap="round"/>
                <path d="M0 24 L0 6 A6 6 0 0 1 12 6" fill="none" stroke="#dc2626" stroke-width="5.2" stroke-dasharray="4 4" stroke-linecap="round"/>
            </g>
            <g transform="translate(232,204) rotate(22) scale(-1,1)">
                <path d="M0 22 L0 5 A5.5 5.5 0 0 1 11 5" fill="none" stroke="#ffffff" stroke-width="4.8" stroke-linecap="round"/>
                <path d="M0 22 L0 5 A5.5 5.5 0 0 1 11 5" fill="none" stroke="#dc2626" stroke-width="4.8" stroke-dasharray="3.5 3.5" stroke-linecap="round"/>
            </g>
            ${ornSvg}
            ${lightsSvg}
            <g>
                <rect x="108" y="340" width="38" height="32" rx="3" fill="#dc2626" stroke="#7f1d1d" stroke-width="1"/>
                <rect x="123" y="340" width="8" height="32" fill="#facc15"/><rect x="108" y="352" width="38" height="7" fill="#facc15"/>
                <path d="M127 340 C119 330 112 336 127 340 C142 336 135 330 127 340 Z" fill="#facc15" stroke="#b45309" stroke-width="0.7"/>
                <rect x="142" y="348" width="34" height="26" rx="3" fill="#059669" stroke="#064e3b" stroke-width="1"/>
                <rect x="155" y="348" width="7" height="26" fill="#fef08a"/>
                <path d="M158.5 348 C151 340 146 346 158.5 348 C171 346 166 340 158.5 348 Z" fill="#ef4444"/>
                <rect x="234" y="338" width="42" height="34" rx="3" fill="#1d4ed8" stroke="#1e3a8a" stroke-width="1"/>
                <rect x="251" y="338" width="8" height="34" fill="#facc15"/><rect x="234" y="351" width="42" height="7" fill="#facc15"/>
                <path d="M255 338 C246 327 239 334 255 338 C271 334 264 327 255 338 Z" fill="#facc15" stroke="#b45309" stroke-width="0.7"/>
                <rect x="200" y="348" width="36" height="26" rx="3" fill="#eab308" stroke="#a16207" stroke-width="1"/>
                <rect x="214" y="348" width="7.5" height="26" fill="#dc2626"/>
                <path d="M218 348 C210 340 205 345 218 348 C231 345 226 340 218 348 Z" fill="#dc2626"/>
            </g>
            <g class="fo-twinkle">
                <circle cx="190" cy="50" r="24" fill="#facc15" opacity="0.28"/><circle cx="190" cy="50" r="16" fill="#fef08a" opacity="0.45"/>
            </g>
            <polygon points="${starPoints(190, 50, 17, 7, 5)}" fill="#facc15" stroke="#b45309" stroke-width="1.2" stroke-linejoin="round"/>
            <polygon points="${starPoints(190, 50, 9, 4, 5)}" fill="#fef9c3"/>
            <g>
                <rect x="44" y="376" width="292" height="36" rx="18" fill="url(#xt-base)" stroke="#facc15" stroke-width="2"/>
                <rect x="50" y="380" width="280" height="28" rx="14" fill="none" stroke="#ffffff" stroke-width="0.7" opacity="0.35"/>
                <polygon points="${starPoints(68, 394, 7.2, 3.1, 8)}" fill="#facc15"/>
                <polygon points="${starPoints(312, 394, 7.2, 3.1, 8)}" fill="#facc15"/>
                <text x="190" y="399" text-anchor="middle" fill="#ffffff" font-size="14" font-weight="800" letter-spacing="1.6">MERRY CHRISTMAS</text>
            </g>
        </svg>`;
    }

    function rayaSceneSVG() {
        function burstFirework(cx, cy, r, col1, col2, delay, raysCount) {
            let inner = '';
            for (let i = 0; i < raysCount; i++) {
                const a = (i * 2 * Math.PI) / raysCount;
                const x1 = (Math.cos(a) * r * 0.28).toFixed(1);
                const y1 = (Math.sin(a) * r * 0.28).toFixed(1);
                const x2 = (Math.cos(a) * r).toFixed(1);
                const y2 = (Math.sin(a) * r).toFixed(1);
                const col = i % 2 === 0 ? col1 : col2;
                inner += `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${col}" stroke-width="2.4" stroke-linecap="round"/><circle cx="${x2}" cy="${y2}" r="2.6" fill="${col}"/>`;
            }
            for (let i = 0; i < raysCount; i++) {
                const a = ((i + 0.5) * 2 * Math.PI) / raysCount;
                inner += `<circle cx="${(Math.cos(a) * r * 0.58).toFixed(1)}" cy="${(Math.sin(a) * r * 0.58).toFixed(1)}" r="1.7" fill="#fef9c3"/>`;
            }
            return `<g transform="translate(${cx},${cy})"><g class="fo-fw-burst" style="animation-delay:${delay}s"><circle cx="0" cy="0" r="${(r * 0.26).toFixed(1)}" fill="${col1}" opacity="0.5"/>${inner}</g></g>`;
        }

        function lampuMinyak(cx, cy, scale, delay) {
            return `<g transform="translate(${cx},${cy}) scale(${scale.toFixed(2)})">
                <circle cx="0" cy="-34" r="22" fill="#fbbf24" opacity="0.28" class="fo-twinkle" style="animation-delay:${delay.toFixed(2)}s"/>
                <circle cx="0" cy="-34" r="13" fill="#fef08a" opacity="0.45" class="fo-twinkle" style="animation-delay:${delay.toFixed(2)}s"/>
                <g transform="translate(0,-19)">
                    <g class="fo-flicker" style="transform-origin:0px 0px; animation-delay:${delay.toFixed(2)}s">
                        <path d="M0 -28 C9 -14 10 -3 0 2 C-10 -3 -9 -14 0 -28 Z" fill="#f97316"/>
                        <path d="M0 -21 C6 -11 6.5 -2 0 1 C-6.5 -2 -6 -11 0 -21 Z" fill="#facc15"/>
                        <path d="M0 -13 C3.2 -7 3.2 -1 0 1 C-3.2 -1 -3.2 -7 0 -13 Z" fill="#fffbeb"/>
                    </g>
                </g>
                <rect x="-2.2" y="-20" width="4.4" height="7" rx="1" fill="#292524"/>
                <rect x="-5.5" y="-14" width="11" height="5" rx="1.5" fill="#d97706" stroke="#92400e" stroke-width="0.8"/>
                <path d="M-20 -9 L20 -9 Q17 6 14 18 L-14 18 Q-17 6 -20 -9 Z" fill="url(#ry-tin)" stroke="#78350f" stroke-width="1.1"/>
                <rect x="-17" y="-2" width="34" height="8.5" rx="1" fill="#047857" opacity="0.95"/>
                <line x1="-17" y1="-2" x2="17" y2="-2" stroke="#facc15" stroke-width="1.2"/>
                <line x1="-16.5" y1="6.5" x2="16.5" y2="6.5" stroke="#facc15" stroke-width="1.2"/>
                <polygon points="${starPoints(0, 2.3, 3.2, 1.4, 4)}" fill="#fef08a"/>
                <rect x="-22" y="-11" width="44" height="4.5" rx="2.2" fill="#f59e0b" stroke="#92400e" stroke-width="0.8"/>
                <rect x="-17" y="17" width="34" height="4.5" rx="1.8" fill="#d97706" stroke="#78350f" stroke-width="0.8"/>
            </g>`;
        }

        function miniKetupat(tx, ty, delay) {
            return `<g transform="translate(${tx},${ty})"><g class="fo-sway" style="transform-origin:0px 0px; animation-delay:${delay}s">
                <line x1="0" y1="0" x2="0" y2="9" stroke="#facc15" stroke-width="1.3"/>
                <polygon points="0,8 10,18 0,28 -10,18" fill="#10b981" stroke="#fef08a" stroke-width="1.2"/>
                <line x1="-5" y1="13" x2="5" y2="23" stroke="#065f46" stroke-width="1.1"/>
                <line x1="5" y1="13" x2="-5" y2="23" stroke="#065f46" stroke-width="1.1"/>
            </g></g>`;
        }

        const fws = [
            burstFirework(82, 118, 48, '#facc15', '#fb923c', 0.0, 14),
            burstFirework(298, 110, 50, '#34d399', '#facc15', 0.7, 14),
            burstFirework(190, 82, 42, '#fef08a', '#fb7185', 1.3, 12),
            burstFirework(132, 178, 30, '#a7f3d0', '#ffffff', 0.4, 10),
            burstFirework(252, 172, 32, '#fde047', '#38bdf8', 1.0, 10),
        ].join('');

        const lamps = [
            lampuMinyak(70, 314, 0.80, 0.00),
            lampuMinyak(128, 304, 0.88, 0.25),
            lampuMinyak(190, 294, 1.06, 0.10),
            lampuMinyak(252, 304, 0.88, 0.35),
            lampuMinyak(310, 314, 0.80, 0.18),
        ].join('');

        return `<svg viewBox="0 0 380 424" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <radialGradient id="ry-sky" cx="50%" cy="44%" r="50%">
                    <stop offset="0%" stop-color="#065f46" stop-opacity="0.72"/><stop offset="48%" stop-color="#022c22" stop-opacity="0.52"/><stop offset="82%" stop-color="#022c22" stop-opacity="0.16"/><stop offset="100%" stop-color="#022c22" stop-opacity="0"/>
                </radialGradient>
                <linearGradient id="ry-tin" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#92400e"/><stop offset="28%" stop-color="#f59e0b"/><stop offset="52%" stop-color="#fde68a"/><stop offset="78%" stop-color="#d97706"/><stop offset="100%" stop-color="#78350f"/>
                </linearGradient>
                <linearGradient id="ry-bamboo" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#a3e635"/><stop offset="38%" stop-color="#65a30d"/><stop offset="100%" stop-color="#365314"/>
                </linearGradient>
                <linearGradient id="ry-bamboo-v" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#365314"/><stop offset="45%" stop-color="#84cc16"/><stop offset="100%" stop-color="#3f6212"/>
                </linearGradient>
                <linearGradient id="ry-base" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#064e3b"/><stop offset="50%" stop-color="#047857"/><stop offset="100%" stop-color="#064e3b"/>
                </linearGradient>
            </defs>
            <ellipse cx="190" cy="186" rx="184" ry="152" fill="url(#ry-sky)"/>
            <circle cx="48" cy="176" r="2.2" fill="#fef08a" class="fo-twinkle"/>
            <circle cx="152" cy="54" r="2" fill="#ffffff" class="fo-twinkle" style="animation-delay:0.4s"/>
            <circle cx="228" cy="52" r="2.4" fill="#fef08a" class="fo-twinkle" style="animation-delay:0.8s"/>
            <circle cx="334" cy="172" r="2.1" fill="#ffffff" class="fo-twinkle" style="animation-delay:0.2s"/>
            <g transform="translate(190,176) rotate(-20) scale(0.76)">
                <path d="M 16.07 -17.82 A 24 24 0 1 0 16.07 17.82 A 20 20 0 1 1 16.07 -17.82 Z" fill="#facc15" opacity="0.92"/>
            </g>
            <line x1="82" y1="230" x2="82" y2="128" stroke="#facc15" stroke-width="1.4" stroke-dasharray="4 6" opacity="0.55" class="fo-twinkle"/>
            <line x1="298" y1="224" x2="298" y2="122" stroke="#34d399" stroke-width="1.4" stroke-dasharray="4 6" opacity="0.55" class="fo-twinkle" style="animation-delay:0.6s"/>
            <line x1="190" y1="210" x2="190" y2="94" stroke="#fef08a" stroke-width="1.4" stroke-dasharray="4 6" opacity="0.55" class="fo-twinkle" style="animation-delay:1.1s"/>
            ${fws}
            <g>
                <rect x="36" y="320" width="12" height="58" rx="4" fill="url(#ry-bamboo-v)" stroke="#1a2e05" stroke-width="1"/>
                <rect x="332" y="320" width="12" height="58" rx="4" fill="url(#ry-bamboo-v)" stroke="#1a2e05" stroke-width="1"/>
                <rect x="18" y="331" width="344" height="12" rx="5" fill="url(#ry-bamboo)" stroke="#1a2e05" stroke-width="1"/>
                <line x1="94" y1="331" x2="94" y2="343" stroke="#365314" stroke-width="2"/>
                <line x1="162" y1="331" x2="162" y2="343" stroke="#365314" stroke-width="2"/>
                <line x1="218" y1="331" x2="218" y2="343" stroke="#365314" stroke-width="2"/>
                <line x1="286" y1="331" x2="286" y2="343" stroke="#365314" stroke-width="2"/>
                <path d="M35 331 L49 343 M49 331 L35 343" stroke="#92400e" stroke-width="2.2" stroke-linecap="round"/>
                <path d="M331 331 L345 343 M345 331 L331 343" stroke="#92400e" stroke-width="2.2" stroke-linecap="round"/>
                <rect x="111" y="322" width="34" height="10" rx="2" fill="#65a30d" stroke="#365314" stroke-width="0.9"/>
                <rect x="235" y="322" width="34" height="10" rx="2" fill="#65a30d" stroke="#365314" stroke-width="0.9"/>
                <rect x="166" y="316" width="48" height="16" rx="2.5" fill="#4d7c0f" stroke="#365314" stroke-width="1"/>
            </g>
            ${miniKetupat(24, 342, 0.0)}
            ${miniKetupat(356, 342, 0.5)}
            ${lamps}
            <g>
                <rect x="44" y="376" width="292" height="36" rx="18" fill="url(#ry-base)" stroke="#facc15" stroke-width="2"/>
                <rect x="50" y="380" width="280" height="28" rx="14" fill="none" stroke="#ffffff" stroke-width="0.7" opacity="0.35"/>
                <polygon points="${starPoints(68, 394, 7.2, 3.1, 8)}" fill="#facc15"/>
                <polygon points="${starPoints(312, 394, 7.2, 3.1, 8)}" fill="#facc15"/>
                <text x="190" y="399" text-anchor="middle" fill="#ffffff" font-size="14" font-weight="800" letter-spacing="1.6">SELAMAT HARI RAYA</text>
            </g>
        </svg>`;
    }

    const POPUP_THEMES = {
        merdeka: twinTowersSVG,
        christmas: christmasTreeSVG,
        raya: rayaSceneSVG,
    };

    function garlandSwagSVG(colors, lights, width, seedOffset) {
        const w = Math.max(80, Math.floor(width));
        const h = 22;
        const segCount = Math.max(1, Math.round(w / 240));
        const segW = w / segCount;
        let wireD = 'M 0 3';
        let items = '';
        let idx = seedOffset || 0;

        for (let s = 0; s < segCount; s++) {
            const x0 = s * segW;
            const cx = x0 + segW / 2;
            const x1 = x0 + segW;
            wireD += ` Q ${cx.toFixed(1)} 13 ${x1.toFixed(1)} 3`;

            const bulbsPerSeg = Math.max(2, Math.floor(segW / 44));
            for (let j = 0; j < bulbsPerSeg; j++) {
                const t = (j + 0.5) / bulbsPerSeg;
                const x = x0 + segW * t;
                const y = 3 + 20 * t * (1 - t);
                const col = colors[idx % colors.length];
                const delay = ((idx % 12) * 0.22).toFixed(2);
                idx++;
                items += lights
                    ? `<circle cx="${x.toFixed(1)}" cy="${(y + 4.2).toFixed(1)}" r="6.2" fill="${col}" opacity="0.24" class="fo-twinkle" style="animation-delay:${delay}s"/><circle cx="${x.toFixed(1)}" cy="${(y + 4.2).toFixed(1)}" r="3.4" fill="${col}" class="fo-twinkle" style="animation-delay:${delay}s"/>`
                    : `<path d="M ${(x - 6).toFixed(1)} ${y.toFixed(1)} L ${(x + 6).toFixed(1)} ${y.toFixed(1)} L ${x.toFixed(1)} ${(y + 10.5).toFixed(1)} Z" fill="${col}" stroke="rgba(15,23,42,0.22)" stroke-width="0.6" opacity="0.92"/>`;
            }
        }

        return `<svg viewBox="0 0 ${w} ${h}" width="${w}" height="${h}" xmlns="http://www.w3.org/2000/svg"><path d="${wireD}" fill="none" stroke="rgba(148,163,184,0.45)" stroke-width="1.6"/>${items}</svg>`;
    }

    function cornerSVG(theme, side, size) {
        if (size <= 0) return '';
        if (theme === 'christmas') {
            return `<svg class="fo-corner" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
                <path d="M0 0 Q58 6 92 48 Q45 34 0 88 Z" fill="#14532d" opacity="0.9"/>
                <path d="M0 0 Q38 22 68 70 Q28 48 0 60 Z" fill="#166534" opacity="0.94"/>
                <circle cx="34" cy="24" r="6" fill="#dc2626"/><circle cx="46" cy="30" r="5" fill="#b91c1c"/><circle cx="28" cy="36" r="5" fill="#dc2626"/>
                <circle cx="62" cy="40" r="4" fill="#facc15" class="fo-twinkle"/>
            </svg>`;
        }
        if (theme === 'cny') {
            return `<svg class="fo-corner fo-sway" viewBox="10 0 70 130" xmlns="http://www.w3.org/2000/svg">
                <line x1="44" y1="0" x2="44" y2="28" stroke="#ca8a04" stroke-width="2.2"/>
                <rect x="33" y="25" width="22" height="6" rx="2" fill="#eab308"/>
                <ellipse cx="44" cy="54" rx="22" ry="25" fill="#dc2626"/>
                <ellipse cx="44" cy="54" rx="13" ry="25" fill="none" stroke="#f59e0b" stroke-width="1.3" opacity="0.7"/>
                <rect x="35" y="77" width="18" height="6" rx="2" fill="#eab308"/>
                <line x1="44" y1="83" x2="44" y2="108" stroke="#f59e0b" stroke-width="2.5"/>
                <path d="M40 104 L48 104 L51 122 L37 122 Z" fill="#b91c1c"/>
            </svg>`;
        }
        if (theme === 'ramadhan') {
            return `<svg class="fo-corner fo-sway" viewBox="12 0 96 130" xmlns="http://www.w3.org/2000/svg">
                <line x1="42" y1="0" x2="42" y2="26" stroke="#fbbf24" stroke-width="1.8"/>
                <path d="M32 26 L52 26 L60 44 L52 78 L32 78 L24 44 Z" fill="#1e3a8a" stroke="#fbbf24" stroke-width="2"/>
                <ellipse cx="42" cy="52" rx="9" ry="15" fill="#fef08a" opacity="0.88" class="fo-twinkle"/>
                <path d="M42 78 L42 94" stroke="#fbbf24" stroke-width="2"/>
                <g transform="translate(84,36) rotate(-22) scale(0.66)"><path d="M 16.07 -17.82 A 24 24 0 1 0 16.07 17.82 A 20 20 0 1 1 16.07 -17.82 Z" fill="#fbbf24"/></g>
            </svg>`;
        }
        if (theme === 'raya') {
            return `<svg class="fo-corner fo-sway" viewBox="10 0 76 126" xmlns="http://www.w3.org/2000/svg">
                <line x1="48" y1="0" x2="48" y2="28" stroke="#059669" stroke-width="2"/>
                <polygon points="48,26 76,56 48,86 20,56" fill="#10b981" stroke="#fef08a" stroke-width="2"/>
                <line x1="34" y1="41" x2="62" y2="71" stroke="#047857" stroke-width="2.2"/>
                <line x1="62" y1="41" x2="34" y2="71" stroke="#047857" stroke-width="2.2"/>
                <path d="M42 86 L34 114 M54 86 L62 114" stroke="#eab308" stroke-width="3" stroke-linecap="round"/>
            </svg>`;
        }
        if (theme === 'merdeka') {
            const uid = side === 'right' ? 'jg-corner-r' : 'jg-corner-l';
            const flagW = Math.max(40, size - 6);
            const flowerSize = Math.max(16, Math.round(size * 0.32));
            const flag = jalurGemilangSVG({ width: 140, height: 70, amp: 4, phase: side === 'right' ? 0.5 : -0.3, pole: true, uid, renderW: flagW });
            return `<div style="position:relative; display:flex; flex-direction:column; align-items:${side === 'right' ? 'flex-end' : 'flex-start'}; width:${flagW}px;">
                <div class="fo-flutter">${flag}</div>
                <div style="margin-top:-6px; ${side === 'right' ? 'margin-left:2px; align-self:flex-start;' : 'margin-right:2px; align-self:flex-end;'}">${bungaRayaSVG(flowerSize)}</div>
            </div>`;
        }
        if (theme === 'deepavali') {
            return `<svg class="fo-corner" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
                <g opacity="0.9">
                    <path d="M12 12 C48 4, 88 26, 98 62 C64 56, 26 42, 12 12 Z" fill="#f59e0b"/>
                    <path d="M12 12 C6 48, 28 88, 64 98 C56 64, 42 26, 12 12 Z" fill="#9333ea" opacity="0.82"/>
                    <circle cx="32" cy="32" r="14" fill="#db2777"/><circle cx="32" cy="32" r="7" fill="#fef08a" class="fo-twinkle"/>
                </g>
            </svg>`;
        }
        return '';
    }

    function flybySVG(theme) {
        if (theme === 'christmas') {
            return `<svg width="290" height="100" viewBox="0 0 290 100" xmlns="http://www.w3.org/2000/svg">
                <line x1="115" y1="54" x2="215" y2="54" stroke="#facc15" stroke-width="2" stroke-dasharray="4 3"/>
                <path d="M14 70 Q58 84 114 70" fill="none" stroke="#facc15" stroke-width="4" stroke-linecap="round"/>
                <path d="M22 46 L94 46 Q112 46 116 64 L26 68 Q12 66 22 46 Z" fill="#b91c1c" stroke="#facc15" stroke-width="2"/>
                <circle cx="42" cy="38" r="12" fill="#7f1d1d"/><circle cx="72" cy="32" r="10" fill="#fde68a"/>
                <path d="M62 28 Q72 10 82 28 Z" fill="#dc2626"/><circle cx="83" cy="24" r="3.5" fill="#fff"/><path d="M64 36 Q72 48 81 36 Z" fill="#fff"/>
                <g transform="translate(210,36)">
                    <ellipse cx="22" cy="22" rx="18" ry="10" fill="#92400e"/><path d="M35 16 L44 6 L54 10 L46 18 Z" fill="#78350f"/>
                    <path d="M40 7 L36 -2 M42 6 L47 -3" stroke="#d6d3d1" stroke-width="2" stroke-linecap="round"/><circle cx="54" cy="10" r="3" fill="#ef4444"/>
                    <path d="M12 30 L6 46 M28 30 L34 46 M18 30 L16 45 M34 26 L42 40" stroke="#78350f" stroke-width="3" stroke-linecap="round"/>
                </g>
            </svg>`;
        }
        if (theme === 'cny') return buildDragonSVG();
        if (theme === 'ramadhan') {
            return `<svg width="240" height="94" viewBox="0 0 240 94" xmlns="http://www.w3.org/2000/svg">
                <path d="M28 48 Q104 24 176 48" fill="none" stroke="#fde047" stroke-width="2.2" stroke-dasharray="5 5" opacity="0.8"/>
                <g transform="translate(178,44) rotate(-22)"><path d="M 16.07 -17.82 A 24 24 0 1 0 16.07 17.82 A 20 20 0 1 1 16.07 -17.82 Z" fill="#fbbf24" stroke="#f59e0b" stroke-width="0.6"/></g>
                <polygon class="fo-twinkle" points="${starPoints(112, 34, 11, 4.6, 5)}" fill="#fef08a"/>
                <circle cx="64" cy="44" r="4.5" fill="#93c5fd" class="fo-twinkle"/><circle cx="144" cy="54" r="3" fill="#fde047" class="fo-twinkle"/>
            </svg>`;
        }
        if (theme === 'raya') {
            return `<svg width="250" height="94" viewBox="0 0 250 94" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 48 Q120 20 228 48" fill="none" stroke="#34d399" stroke-width="2.8" stroke-dasharray="6 4" opacity="0.8"/>
                <polygon points="88,18 114,44 88,70 62,44" fill="#10b981" stroke="#fef08a" stroke-width="2"/>
                <line x1="75" y1="31" x2="101" y2="57" stroke="#047857" stroke-width="1.8"/><line x1="101" y1="31" x2="75" y2="57" stroke="#047857" stroke-width="1.8"/>
                <polygon points="152,22 175,45 152,68 129,45" fill="#059669" stroke="#fef08a" stroke-width="2"/>
                <line x1="140.5" y1="33.5" x2="163.5" y2="56.5" stroke="#065f46" stroke-width="1.6"/><line x1="163.5" y1="33.5" x2="140.5" y2="56.5" stroke="#065f46" stroke-width="1.6"/>
                <g transform="translate(206,40) rotate(-22) scale(0.62)"><path d="M 16.07 -17.82 A 24 24 0 1 0 16.07 17.82 A 20 20 0 1 1 16.07 -17.82 Z" fill="#fbbf24"/></g>
            </svg>`;
        }
        if (theme === 'merdeka') {
            return `<div style="display:flex; align-items:center; gap:8px;">
                <div style="opacity:0.92; transform:translateY(6px);">${bungaRayaSVG(32)}</div>
                ${jalurGemilangSVG({ width: 196, height: 98, amp: 5.5, phase: -0.35, pole: true, uid: 'jg-fly', renderW: 212 })}
            </div>`;
        }
        if (theme === 'deepavali') {
            return `<svg width="250" height="94" viewBox="0 0 250 94" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 48 Q120 24 235 48" fill="none" stroke="#f59e0b" stroke-width="3.6" stroke-dasharray="5 5" opacity="0.75"/>
                <path d="M106 54 C114 26, 146 26, 154 54 C146 66, 114 66, 106 54 Z" fill="#92400e" stroke="#fbbf24" stroke-width="2"/>
                <circle cx="130" cy="40" r="14" fill="#fef08a" opacity="0.2" class="fo-twinkle"/>
                <g class="fo-flicker">
                    <path d="M130 8 C138 22, 138 34, 130 38 C122 34, 122 22, 130 8 Z" fill="#f59e0b"/>
                    <path d="M130 16 C134 24, 134 32, 130 35 C126 32, 126 24, 130 16 Z" fill="#fef08a"/>
                    <ellipse cx="130" cy="29" rx="2.4" ry="4" fill="#ffffff"/>
                </g>
                <circle cx="76" cy="46" r="8" fill="#ec4899" opacity="0.85"/><circle cx="184" cy="44" r="8" fill="#a855f7" opacity="0.85"/>
            </svg>`;
        }
        return '';
    }

    function resizeCanvas() {
        if (!canvas || !ctx) return;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = window.innerWidth;
        const h = Math.max(1, window.innerHeight - headerHeight);
        canvas.width = Math.floor(w * dpr);
        canvas.height = Math.floor(h * dpr);
        canvas.style.width = `${w}px`;
        canvas.style.height = `${h}px`;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function clearCanvas() {
        if (!canvas || !ctx) return;
        ctx.clearRect(0, 0, window.innerWidth, Math.max(1, window.innerHeight - headerHeight));
    }

    function stopParticles() {
        if (animId !== null) {
            cancelAnimationFrame(animId);
            animId = null;
        }
    }

    function initParticles(theme) {
        resizeCanvas();
        if (theme === 'none') {
            particles = [];
            stopParticles();
            clearCanvas();
            return;
        }
        const h = Math.max(100, window.innerHeight - headerHeight);
        const count = theme === 'christmas' ? 36 : 26;
        const palettes = {
            christmas: ['#ffffff', '#e0f2fe', '#fef08a'],
            cny: ['#facc15', '#dc2626', '#fda4af'],
            ramadhan: ['#fde047', '#93c5fd', '#fef08a'],
            raya: ['#10b981', '#fef08a', '#34d399'],
            merdeka: ['#cc0001', '#010066', '#ffcc00', '#ffffff'],
            deepavali: ['#f59e0b', '#ec4899', '#facc15', '#c084fc'],
        };
        const pal = palettes[theme] || ['#cbd5e1'];
        particles = Array.from({ length: count }).map(() => ({
            x: Math.random() * window.innerWidth,
            y: Math.random() * h,
            r: 1.8 + Math.random() * 3.2,
            vx: -0.45 + Math.random() * 0.9,
            vy: theme === 'deepavali' ? -(0.35 + Math.random() * 0.65) : (0.35 + Math.random() * 0.95),
            a: 0.3 + Math.random() * 0.5,
            c: pal[Math.floor(Math.random() * pal.length)],
        }));
        refreshExclusionRects();
        startParticles();
    }

    function drawStaticParticles() {
        if (!ctx) return;
        clearCanvas();
        if (decorHidden || currentTheme === 'none') return;
        for (const p of particles) {
            if (isBlockedByControl(p.x, p.y, p.r)) continue;
            ctx.beginPath();
            ctx.globalAlpha = p.a;
            ctx.fillStyle = p.c;
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.globalAlpha = 1;
    }

    function startParticles() {
        stopParticles();
        if (decorHidden || currentTheme === 'none' || !particles.length || document.hidden || !ctx) {
            if (decorHidden || currentTheme === 'none') clearCanvas();
            return;
        }
        if (prefersReducedMotion) {
            drawStaticParticles();
            return;
        }

        function tick() {
            if (decorHidden || currentTheme === 'none' || !particles.length || document.hidden || prefersReducedMotion || !ctx) {
                stopParticles();
                if (decorHidden || currentTheme === 'none') clearCanvas();
                else if (prefersReducedMotion) drawStaticParticles();
                return;
            }
            const w = window.innerWidth;
            const h = Math.max(1, window.innerHeight - headerHeight);
            ctx.clearRect(0, 0, w, h);
            for (const p of particles) {
                p.x += p.vx;
                p.y += p.vy;
                if (p.y > h + 10) { p.y = -10; p.x = Math.random() * w; }
                if (p.y < -10) { p.y = h + 10; p.x = Math.random() * w; }
                if (p.x > w + 10) { p.x = -10; p.y = Math.random() * h; }
                if (p.x < -10) { p.x = w + 10; p.y = Math.random() * h; }
                if (isBlockedByControl(p.x, p.y, p.r)) continue;
                ctx.beginPath();
                ctx.globalAlpha = p.a;
                ctx.fillStyle = p.c;
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fill();
            }
            ctx.globalAlpha = 1;
            animId = requestAnimationFrame(tick);
        }

        animId = requestAnimationFrame(tick);
    }

    function paintGarlandsAndCorners(theme) {
        const garlandMap = {
            christmas: [['#ef4444', '#facc15', '#22c55e', '#3b82f6'], true],
            cny: [['#dc2626', '#facc15', '#f97316'], false],
            ramadhan: [['#fbbf24', '#60a5fa', '#fef08a'], true],
            raya: [['#10b981', '#facc15', '#34d399'], false],
            merdeka: [['#cc0001', '#ffffff', '#010066', '#ffcc00'], false],
            deepavali: [['#f59e0b', '#ec4899', '#a855f7', '#22c55e'], true],
        };

        if (decorTop) {
            if (swagW >= 80) {
                const [cols, isLights] = garlandMap[theme] || [['#facc15'], true];
                decorTop.innerHTML = `<div class="fo-garland-left">${garlandSwagSVG(cols, isLights, swagW, 0)}</div><div class="fo-garland-right">${garlandSwagSVG(cols, isLights, swagW, 3)}</div>`;
            } else {
                decorTop.innerHTML = '';
            }
        }

        if (decorCorners) {
            if (cornerSize > 0) {
                if (theme === 'merdeka') {
                    decorCorners.innerHTML = `<div class="fo-corner-wrap">${cornerSVG('merdeka', 'left', cornerSize)}</div><div class="fo-corner-wrap fo-corner-wrap-right">${cornerSVG('merdeka', 'right', cornerSize)}</div>`;
                } else {
                    const c = cornerSVG(theme, 'left', cornerSize);
                    decorCorners.innerHTML = `<div class="fo-corner-wrap">${c}</div><div class="fo-corner-wrap fo-corner-wrap-right"><div class="fo-corner-right">${c}</div></div>`;
                }
            } else {
                decorCorners.innerHTML = '';
            }
        }

        lastSwagW = swagW;
        lastCornerSize = cornerSize;
    }

    function stopCenterMedia() {
        if (centerCleanupTimer) {
            clearTimeout(centerCleanupTimer);
            centerCleanupTimer = null;
        }
        const vid = activeCenterVideo;
        activeCenterVideo = null;
        if (vid) {
            try {
                vid.onloadedmetadata = null;
                vid.onseeked = null;
                vid.onplaying = null;
                vid.ontimeupdate = null;
                vid.onended = null;
                vid.onerror = null;
                vid.pause();
                vid.removeAttribute('src');
                vid.load();
            } catch (e) {}
        }
        if (centerMediaLayer) {
            centerMediaLayer.classList.remove('fo-is-active');
            centerMediaLayer.innerHTML = '';
        }
    }

    function dismissCenterMedia() {
        if (!centerMediaLayer) return;
        const card = centerMediaLayer.querySelector('.fo-center-card');
        if (card) card.classList.remove('fo-is-visible');
        if (centerCleanupTimer) clearTimeout(centerCleanupTimer);
        centerCleanupTimer = setTimeout(stopCenterMedia, 520);
    }

    function playCenterMedia(theme, onFallback) {
        const cfg = getCenterVideoConfig(theme);
        if (!cfg || decorHidden || prefersReducedMotion || !centerMediaLayer) return false;
        stopCenterMedia();

        const startAt = Number(cfg.startAt) || 0;
        const fadeOutAt = Number(cfg.fadeOutAt) || 0;
        const card = document.createElement('div');
        card.className = 'fo-center-card';

        const video = document.createElement('video');
        video.className = 'fo-center-video-el';
        const hasHash = String(cfg.src).includes('#');
        video.src = (startAt > 0 && !hasHash) ? `${cfg.src}#t=${startAt}` : cfg.src;
        video.muted = true;
        video.setAttribute('muted', '');
        video.playsInline = true;
        video.setAttribute('playsinline', '');
        video.setAttribute('disablepictureinpicture', '');
        video.autoplay = true;
        video.preload = 'auto';

        let didSeek = false;
        let hasRevealed = false;
        let isDismissing = false;
        let fallbackDone = false;

        const seekToStart = () => {
            if (startAt > 0 && !didSeek && video.currentTime < startAt - 0.05) {
                didSeek = true;
                try { video.currentTime = startAt; } catch (e) {}
            }
        };

        const revealCard = () => {
            if (hasRevealed || isDismissing || activeCenterVideo !== video) return;
            if (startAt > 0 && video.currentTime < startAt - 0.1) return;
            hasRevealed = true;
            void card.offsetWidth;
            card.classList.add('fo-is-visible');
        };

        const beginDismiss = () => {
            if (isDismissing || activeCenterVideo !== video) return;
            isDismissing = true;
            dismissCenterMedia();
        };

        const handleFailure = () => {
            if (activeCenterVideo !== video || fallbackDone) return;
            fallbackDone = true;
            stopCenterMedia();
            if (typeof onFallback === 'function') onFallback();
        };

        video.onloadedmetadata = () => { if (activeCenterVideo === video) seekToStart(); };
        video.onseeked = () => { if (activeCenterVideo === video && !video.paused) revealCard(); };
        video.onplaying = () => {
            if (activeCenterVideo !== video) return;
            seekToStart();
            revealCard();
        };
        video.ontimeupdate = () => {
            if (activeCenterVideo !== video) return;
            if (!hasRevealed && !video.paused && video.currentTime >= Math.max(0, startAt - 0.1)) revealCard();
            if (fadeOutAt > 0 && video.currentTime >= fadeOutAt) beginDismiss();
        };
        video.onended = beginDismiss;
        video.onerror = handleFailure;

        card.appendChild(video);
        centerMediaLayer.appendChild(card);
        centerMediaLayer.classList.add('fo-is-active');
        activeCenterVideo = video;

        const playPromise = video.play();
        if (playPromise && typeof playPromise.then === 'function') {
            playPromise.then(() => {
                if (activeCenterVideo !== video) return;
                seekToStart();
                revealCard();
            }).catch(handleFailure);
        }
        return true;
    }

    function renderDecor(theme) {
        root.setAttribute('data-fo-theme', theme);
        if (!POPUP_THEMES[theme] && towerLayer) {
            towerLayer.innerHTML = '';
            towerLayer.classList.remove('fo-layer-wide');
        }
        if (!getCenterVideoConfig(theme)) stopCenterMedia();
        if (decorHidden || theme === 'none') {
            if (decorTop) decorTop.innerHTML = '';
            if (decorCorners) decorCorners.innerHTML = '';
            if (towerLayer) {
                towerLayer.innerHTML = '';
                towerLayer.classList.remove('fo-layer-wide');
            }
            if (flybyLayer) flybyLayer.innerHTML = '';
            stopCenterMedia();
            if (greetingEl) {
                greetingEl.textContent = '';
                greetingEl.classList.remove('fo-visible');
            }
            lastSwagW = -1;
            lastCornerSize = -1;
            particles = [];
            exclusionRects = [];
            stopParticles();
            clearCanvas();
            updateSafeBounds();
            return;
        }

        const meta = getMeta(theme);
        if (greetingEl) {
            if (meta.greeting) {
                greetingEl.textContent = `${meta.icon} ${meta.greeting}`;
                greetingEl.classList.add('fo-visible');
            } else {
                greetingEl.textContent = '';
                greetingEl.classList.remove('fo-visible');
            }
        }

        updateSafeBounds();
        paintGarlandsAndCorners(theme);
        initParticles(theme);
    }

    function triggerCenterPopup(theme) {
        const target = theme || currentTheme;
        const builder = POPUP_THEMES[target];
        if (decorHidden || !builder || !towerLayer || prefersReducedMotion) return;
        towerLayer.innerHTML = '';
        towerLayer.classList.toggle('fo-layer-wide', target === 'raya');
        const actor = document.createElement('div');
        actor.className = 'fo-tower-actor';
        actor.innerHTML = builder();
        towerLayer.appendChild(actor);
        void actor.offsetWidth;
        actor.classList.add(target === 'raya' ? 'fo-is-rising-long' : 'fo-is-rising');
    }

    function triggerTwinTowers() {
        triggerCenterPopup('merdeka');
    }

    function runFlyby() {
        if (decorHidden || currentTheme === 'none' || prefersReducedMotion || !flybyLayer) return;
        const html = flybySVG(currentTheme);
        if (!html) return;
        flybyLayer.innerHTML = '';
        const actor = document.createElement('div');
        actor.className = 'fo-flyby-actor';
        actor.innerHTML = html;
        flybyLayer.appendChild(actor);
        void actor.offsetWidth;
        actor.classList.add('fo-is-flying');
    }

    function triggerFlyby(opts) {
        const force = Boolean(opts && opts.force);
        if (decorHidden || currentTheme === 'none' || prefersReducedMotion) return false;

        const eventKey = getEventKey(currentTheme);
        if (!force && !demoModeActive()) {
            if (hasAnimPlayed(eventKey)) return false;
            markAnimPlayed(eventKey);
        }

        if (POPUP_THEMES[currentTheme]) {
            stopCenterMedia();
            triggerCenterPopup(currentTheme);
            runFlyby();
            return true;
        }
        if (towerLayer) {
            towerLayer.innerHTML = '';
            towerLayer.classList.remove('fo-layer-wide');
        }

        const centerCfg = getCenterVideoConfig(currentTheme);
        if (centerCfg) {
            const expectedTheme = currentTheme;
            const hideFlyby = centerCfg.hideFlyby !== false;
            const started = playCenterMedia(expectedTheme, hideFlyby ? () => {
                if (currentTheme === expectedTheme && !decorHidden && !prefersReducedMotion) runFlyby();
            } : null);
            if (started && hideFlyby) {
                if (flybyLayer) flybyLayer.innerHTML = '';
                return true;
            }
        } else {
            stopCenterMedia();
        }

        runFlyby();
        return true;
    }

    const MELODIES = {
        christmas: [[659, 0.2], [659, 0.2], [659, 0.38], [659, 0.2], [659, 0.2], [659, 0.38], [659, 0.2], [784, 0.2], [523, 0.26], [587, 0.16], [659, 0.5]],
        cny: [[523, 0.2], [523, 0.2], [587, 0.2], [659, 0.35], [784, 0.22], [659, 0.2], [587, 0.35], [523, 0.2], [440, 0.2], [523, 0.45]],
        ramadhan: [[392, 0.32], [440, 0.32], [523, 0.42], [494, 0.3], [440, 0.35], [392, 0.5]],
        raya: [[523, 0.22], [659, 0.22], [784, 0.24], [659, 0.22], [587, 0.24], [523, 0.22], [440, 0.22], [523, 0.46]],
        merdeka: [[523, 0.2], [523, 0.2], [659, 0.24], [784, 0.34], [880, 0.22], [784, 0.2], [659, 0.22], [587, 0.22], [523, 0.42]],
        deepavali: [[523, 0.18], [587, 0.18], [659, 0.2], [784, 0.24], [880, 0.26], [784, 0.2], [659, 0.28], [523, 0.42]],
    };

    function hasSongForTheme(theme) {
        return Boolean(getCustomAudioUrl(theme) || MELODIES[theme]);
    }

    function syncTopRightAudioButtons() {
        const available = hasSongForTheme(currentTheme);
        document.querySelectorAll('[data-festive-audio-toggle]').forEach((btn) => {
            btn.style.display = available ? '' : 'none';
        });
    }

    function disarmGesturePlay() {
        if (!gestureArmed) return;
        gestureArmed = false;
        document.removeEventListener('pointerdown', onFirstUserGesture, true);
        document.removeEventListener('keydown', onFirstUserGesture, true);
    }

    function armGesturePlay() {
        if (gestureArmed || decorHidden || isMutedPref() || !hasSongForTheme(currentTheme)) return;
        gestureArmed = true;
        document.addEventListener('pointerdown', onFirstUserGesture, true);
        document.addEventListener('keydown', onFirstUserGesture, true);
    }

    function onFirstUserGesture(e) {
        if (e.target && e.target.closest && e.target.closest('[data-festive-audio-toggle], [data-festive-theme-toggle]')) return;
        disarmGesturePlay();
        if (decorHidden || isMutedPref() || !hasSongForTheme(currentTheme)) return;
        const resumeAt = pendingResumeAt;
        pendingResumeAt = 0;
        const eventKey = getEventKey(currentTheme);
        if (!resumeAt && !demoModeActive() && hasSongPlayed(eventKey)) return;
        startSong({ isAuto: true, force: Boolean(resumeAt), startAt: resumeAt });
    }

    function stopSong(clearResume) {
        isPlaying = false;
        audioStore.playing = false;
        audioStore.theme = null;
        if (clearResume !== false) {
            pendingResumeAt = 0;
            safeSessionSet(AUDIO_POS_KEY, null);
        }
        const audio = activeAudio || audioStore.el;
        if (audio) {
            try {
                audio.onended = null;
                audio.onerror = null;
                audio.ontimeupdate = null;
                audio.pause();
                audio.currentTime = 0;
            } catch (e) {}
            activeAudio = null;
        }
        if (audioStore.nodes.length) {
            const ctxNow = audioStore.ctx;
            audioStore.nodes.forEach(({ osc, gain }) => {
                try {
                    osc.onended = null;
                    if (ctxNow) {
                        gain.gain.cancelScheduledValues(ctxNow.currentTime);
                        gain.gain.setTargetAtTime(0.0001, ctxNow.currentTime, 0.015);
                        osc.stop(ctxNow.currentTime + 0.035);
                    } else {
                        osc.stop();
                    }
                } catch (e) {}
            });
            audioStore.nodes = [];
        }
    }

    function playSynthSong(opts) {
        const isAuto = Boolean(opts && opts.isAuto);
        const notes = MELODIES[currentTheme];
        if (!notes || !notes.length || decorHidden || isMutedPref()) return;
        const AudioCtor = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtor) return;
        if (!audioStore.ctx) audioStore.ctx = new AudioCtor();
        const audioCtx = audioStore.ctx;
        const expectedTheme = currentTheme;
        const eventKey = getEventKey(expectedTheme);

        const runSequence = () => {
            if (decorHidden || isMutedPref() || currentTheme !== expectedTheme || !notes.length) {
                stopSong();
                return;
            }
            if (audioCtx.state !== 'running') {
                if (isAuto) armGesturePlay();
                return;
            }
            disarmGesturePlay();
            if (isAuto && !demoModeActive()) markSongPlayed(eventKey);
            let t = audioCtx.currentTime + 0.02;
            audioStore.nodes = [];
            audioStore.playing = true;
            audioStore.theme = expectedTheme;
            isPlaying = true;

            notes.forEach(([freq, dur], idx) => {
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = expectedTheme === 'ramadhan' || expectedTheme === 'deepavali' ? 'sine' : 'triangle';
                osc.frequency.setValueAtTime(freq, t);
                gain.gain.setValueAtTime(0.001, t);
                gain.gain.exponentialRampToValueAtTime(0.065, t + 0.025);
                gain.gain.exponentialRampToValueAtTime(0.001, t + dur);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(t);
                osc.stop(t + dur + 0.02);
                audioStore.nodes.push({ osc, gain });

                if (idx === notes.length - 1) {
                    osc.onended = () => {
                        if (audioStore.playing && !decorHidden && !isMutedPref() && currentTheme === expectedTheme) {
                            audioStore.nodes = [];
                            playSynthSong({ isAuto: false });
                        } else if (isPlaying) {
                            stopSong();
                        }
                    };
                }
                t += dur + 0.055;
            });
        };

        if (audioCtx.state === 'suspended') {
            audioCtx.resume().then(runSequence).catch(() => {
                if (isAuto) armGesturePlay();
            });
            return;
        }
        runSequence();
    }

    function startSong(opts) {
        const isAuto = Boolean(opts && opts.isAuto);
        const force = Boolean(opts && opts.force);
        const startAt = Math.max(0, Number(opts && opts.startAt) || 0);
        if (decorHidden || isMutedPref() || !hasSongForTheme(currentTheme)) return;

        const audioUrl = getCustomAudioUrl(currentTheme);
        if (audioUrl && !force && audioStore.el && audioStore.src === audioUrl && !audioStore.el.paused && !audioStore.el.ended) {
            activeAudio = audioStore.el;
            isPlaying = true;
            audioStore.playing = true;
            audioStore.theme = currentTheme;
            disarmGesturePlay();
            return;
        }

        const eventKey = getEventKey(currentTheme);
        if (isAuto && !force && !demoModeActive() && hasSongPlayed(eventKey)) return;

        stopSong(false);
        if (audioUrl) {
            const expectedTheme = currentTheme;
            const persistentEl = document.getElementById('fo-persistent-audio');
            const audio = persistentEl || audioStore.el || new Audio();
            audioStore.el = audio;
            if (audioStore.src !== audioUrl || !audio.src) {
                audio.src = audioUrl;
                audioStore.src = audioUrl;
            }
            audio.loop = true;
            audio.volume = 0.42;
            audio.preload = 'auto';
            activeAudio = audio;
            audioStore.playing = true;
            audioStore.theme = expectedTheme;
            isPlaying = true;

            const applyStartAt = () => {
                if (startAt <= 0 || activeAudio !== audio) return;
                try {
                    const target = Number.isFinite(audio.duration) && audio.duration > 1
                        ? Math.min(startAt, Math.max(0, audio.duration - 0.5))
                        : startAt;
                    if (target > 0) audio.currentTime = target;
                } catch (e) {}
            };

            if (startAt > 0) {
                if (audio.readyState >= 1) applyStartAt();
                else audio.addEventListener('loadedmetadata', applyStartAt, { once: true });
            }

            audio.ontimeupdate = () => {
                const now = Date.now();
                if (now - lastPosSaveTs > 900) {
                    lastPosSaveTs = now;
                    saveAudioPosition();
                }
            };
            audio.onended = () => { if (activeAudio === audio) stopSong(); };
            audio.onerror = () => {
                if (activeAudio !== audio) return;
                stopSong();
                if (!decorHidden && !isMutedPref() && currentTheme === expectedTheme && MELODIES[expectedTheme]) {
                    playSynthSong({ isAuto });
                }
            };

            const p = audio.play();
            if (p && typeof p.then === 'function') {
                p.then(() => {
                    if (activeAudio !== audio) return;
                    pendingResumeAt = 0;
                    disarmGesturePlay();
                    if (isAuto && !demoModeActive()) markSongPlayed(eventKey);
                    saveAudioPosition();
                }).catch((err) => {
                    if (activeAudio !== audio) return;
                    stopSong(false);
                    if (err && err.name === 'NotAllowedError') {
                        if (startAt > 0) pendingResumeAt = startAt;
                        if (isAuto) armGesturePlay();
                        return;
                    }
                    if (!decorHidden && !isMutedPref() && currentTheme === expectedTheme && MELODIES[expectedTheme]) {
                        playSynthSong({ isAuto });
                    }
                });
            }
            return;
        }
        playSynthSong({ isAuto });
    }

    function tryAutoPlaySong() {
        if (decorHidden || isMutedPref() || !hasSongForTheme(currentTheme)) return;
        const audioUrl = getCustomAudioUrl(currentTheme);
        if (audioUrl && audioStore.el && audioStore.src === audioUrl && !audioStore.el.paused && !audioStore.el.ended) {
            activeAudio = audioStore.el;
            isPlaying = true;
            audioStore.playing = true;
            audioStore.theme = currentTheme;
            disarmGesturePlay();
            return;
        }
        if (!audioUrl && audioStore.playing && audioStore.theme === currentTheme && audioStore.nodes.length) {
            isPlaying = true;
            disarmGesturePlay();
            return;
        }
        const resume = consumeAudioResume();
        if (resume) {
            startSong({ isAuto: true, force: true, startAt: resume.time });
            return;
        }
        const eventKey = getEventKey(currentTheme);
        if (!demoModeActive() && hasSongPlayed(eventKey)) return;
        startSong({ isAuto: true });
    }

    function setPanelOpen(open) {
        if (!CFG.showDemo || !panel) return;
        panel.classList.toggle('fo-open', open);
        panel.setAttribute('aria-hidden', open ? 'false' : 'true');
        if (demoBtn) demoBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        refreshExclusionRects();
    }

    function syncUI() {
        const isDemo = demoModeActive();
        const timelineMeta = getMeta(CFG.timelineTheme);
        const activeMeta = getMeta(currentTheme);
        syncTopRightAudioButtons();

        if (demoDot) demoDot.style.display = isDemo ? 'inline-block' : 'none';
        if (demoLabel) demoLabel.textContent = isDemo ? `Demo: ${activeMeta.short_label}` : 'Demo';

        if (flyBtn) {
            const replayLabels = { merdeka: 'Replay Towers', cny: 'Replay Dragon', christmas: 'Replay Tree', raya: 'Replay Fireworks' };
            flyBtn.textContent = replayLabels[currentTheme] || 'Replay Fly-By';
        }

        if (modeBadge) {
            modeBadge.textContent = isDemo ? 'Demo Mode' : (CFG.savedMode !== 'auto' ? 'Admin Override' : 'Live Timeline');
            modeBadge.className = isDemo ? 'fo-badge fo-badge-demo' : 'fo-badge';
        }

        if (timelineBox) {
            const lines = [
                `Today (${esc(CFG.timezone)}): <strong>${esc(CFG.todayLabel)}</strong>`,
                `Actual Timeline: <strong>${esc(timelineMeta.icon)} ${esc(timelineMeta.label)}</strong>`,
            ];
            if (demoState.mode === 'date') {
                lines.push(`Simulating date: <strong>${esc(demoState.value)}</strong> → ${esc(activeMeta.icon)} ${esc(activeMeta.label)}`);
            } else if (demoState.mode === 'theme') {
                lines.push(`Demo previewing: <strong>${esc(activeMeta.icon)} ${esc(activeMeta.label)}</strong>`);
            } else if (CFG.isServerDemo) {
                lines.push(`URL Demo active: <strong>${esc(activeMeta.icon)} ${esc(activeMeta.label)}</strong>`);
            } else if (CFG.savedMode && CFG.savedMode !== 'auto') {
                const savedMeta = getMeta(CFG.savedMode);
                lines.push(`Live Override: <strong>${esc(savedMeta.icon)} ${esc(savedMeta.label)}</strong>`);
            }
            if (CFG.nextWindow && CFG.nextWindow.short_label) {
                const days = Number(CFG.nextWindow.days_away);
                const away = isNaN(days) ? '' : (days === 1 ? 'in 1 day' : `in ${days} days`);
                lines.push(`Next scheduled: <strong>${esc(CFG.nextWindow.icon)} ${esc(CFG.nextWindow.short_label)}</strong> (${esc(CFG.nextWindow.start_label)}${away ? ', ' + esc(away) : ''})`);
            }
            timelineBox.innerHTML = lines.join('<br>');
        }

        if (themeGrid) {
            themeGrid.innerHTML = Object.keys(CFG.themes || {}).map(key => {
                const m = getMeta(key);
                const isActive = key === currentTheme;
                return `<button type="button" class="fo-theme-chip ${isActive ? 'fo-active' : ''}" data-fo-pick="${esc(key)}" aria-pressed="${isActive ? 'true' : 'false'}"><span aria-hidden="true">${esc(m.icon)}</span><span>${esc(m.short_label)}</span></button>`;
            }).join('');
            themeGrid.querySelectorAll('[data-fo-pick]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const picked = btn.getAttribute('data-fo-pick');
                    if (picked) setDemoTheme(picked);
                });
            });
        }

        if (dateInput && !dateInput.value) {
            dateInput.value = demoState.mode === 'date' ? demoState.value : (CFG.previewDate || CFG.todayIso || '');
        }
        if (adminSelect && CFG.savedMode) adminSelect.value = CFG.savedMode;

        updateSafeBounds();
        refreshExclusionRects();
    }

    function setDemoTheme(key) {
        if (!CFG.showDemo || !CFG.themes || !CFG.themes[key]) return;
        disarmGesturePlay();
        stopSong();
        saveSessionDemo({ mode: 'theme', value: key });
        currentTheme = key;
        if (key !== 'none' && !isFestiveThemeEnabled()) {
            decorHidden = false;
            setFestiveThemePref('festive', false);
        }
        if (dateMsg) {
            dateMsg.textContent = `Previewing ${getMeta(key).label} locally. Live visitors are unaffected.`;
            dateMsg.className = 'fo-note';
        }
        renderDecor(currentTheme);
        triggerFlyby({ force: true });
        syncUI();
    }

    function simulateDate(rawDate) {
        if (!CFG.showDemo) return;
        const ymd = String(rawDate || '').trim();
        if (!isValidDateString(ymd)) {
            if (dateMsg) {
                dateMsg.textContent = 'Please enter a valid date (YYYY-MM-DD).';
                dateMsg.className = 'fo-note fo-msg-err';
            }
            return;
        }
        disarmGesturePlay();
        stopSong();
        const matched = resolveByDate(ymd);
        saveSessionDemo({ mode: 'date', value: ymd });
        currentTheme = (CFG.themes && CFG.themes[matched]) ? matched : 'none';
        if (currentTheme !== 'none' && !isFestiveThemeEnabled()) {
            decorHidden = false;
            setFestiveThemePref('festive', false);
        }
        if (dateMsg) {
            dateMsg.textContent = `${ymd} resolves to ${getMeta(currentTheme).label} on the timeline.`;
            dateMsg.className = 'fo-note fo-msg-ok';
        }
        renderDecor(currentTheme);
        triggerFlyby({ force: true });
        syncUI();
    }

    function returnToLiveTimeline() {
        if (!CFG.showDemo) return;
        disarmGesturePlay();
        stopSong();
        saveSessionDemo({ mode: null, value: null });
        if (CFG.isServerDemo) {
            try {
                const url = new URL(window.location.href);
                if (CFG.queryParam) {
                    url.searchParams.delete(CFG.queryParam);
                    url.searchParams.set(CFG.queryParam, 'auto');
                }
                if (CFG.dateQueryParam) url.searchParams.delete(CFG.dateQueryParam);
                window.location.href = url.toString();
                return;
            } catch (e) {}
        }
        currentTheme = CFG.savedMode === 'auto' ? CFG.timelineTheme : CFG.savedMode;
        if (!CFG.themes || !CFG.themes[currentTheme]) currentTheme = 'none';
        if (dateMsg) {
            dateMsg.textContent = 'Demo selections apply only to your browser session and do not affect live users.';
            dateMsg.className = 'fo-note';
        }
        renderDecor(currentTheme);
        triggerFlyby({ force: true });
        syncUI();
    }

    function toggleDecor() {
        setFestiveThemePref(isFestiveThemeEnabled() ? 'default' : 'festive', true);
    }

    function onDocumentClickCapture(e) {
        if (e.target && e.target.closest && e.target.closest('[data-festive-audio-toggle]')) {
            lastAudioToggleInThisTab = Date.now();
        }
    }

    function onDocumentClick(e) {
        if (panel && panel.classList.contains('fo-open')) {
            if (!panel.contains(e.target) && (!demoBtn || !demoBtn.contains(e.target))) setPanelOpen(false);
        }
        if (rectRefreshTimer) clearTimeout(rectRefreshTimer);
        rectRefreshTimer = setTimeout(refreshExclusionRects, 220);
    }

    function onFestiveThemeChange(e) {
        const pref = (e && e.detail && e.detail.theme) ? e.detail.theme : (isFestiveThemeEnabled() ? 'festive' : 'default');
        const nextHidden = pref === 'default';
        if (nextHidden === decorHidden) {
            syncUI();
            return;
        }
        decorHidden = nextHidden;
        if (decorHidden) {
            disarmGesturePlay();
            stopSong();
        }
        renderDecor(currentTheme);
        syncUI();
        if (!decorHidden) {
            triggerFlyby({ force: false });
            tryAutoPlaySong();
        }
    }

    function onFestiveMuteChange(e) {
        const muted = (e && e.detail && typeof e.detail.muted === 'boolean') ? e.detail.muted : isMutedPref();
        if (muted) {
            disarmGesturePlay();
            stopSong();
            return;
        }
        if (!decorHidden && (Date.now() - lastAudioToggleInThisTab) < 500) startSong({ force: true });
    }

    function onKeyDown(e) {
        if (e.key === 'Escape' && panel && panel.classList.contains('fo-open')) {
            setPanelOpen(false);
            if (demoBtn) demoBtn.focus();
        }
    }

    function onResize() {
        if (resizeTimer) clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            updateSafeBounds();
            if (!decorHidden && currentTheme !== 'none' && (swagW !== lastSwagW || cornerSize !== lastCornerSize)) {
                paintGarlandsAndCorners(currentTheme);
            }
            resizeCanvas();
            refreshExclusionRects();
            if (prefersReducedMotion) drawStaticParticles();
            else startParticles();
        }, 100);
    }

    function onScroll() {
        if (scrollRaf !== null) return;
        scrollRaf = requestAnimationFrame(() => {
            scrollRaf = null;
            updateSafeBounds();
            refreshExclusionRects();
            if (prefersReducedMotion) drawStaticParticles();
        });
    }

    function onNavLayoutRefresh() {
        updateSafeBounds();
        refreshExclusionRects();
    }

    function onVisibilityChange() {
        if (document.hidden) {
            stopParticles();
            stopCenterMedia();
        } else {
            startParticles();
        }
    }

    function onPageHide() {
        saveAudioPosition();
        disarmGesturePlay();
        stopSong(false);
        stopCenterMedia();
    }

    function onMotionChange(e) {
        prefersReducedMotion = Boolean(e.matches);
        if (prefersReducedMotion) {
            if (flybyLayer) flybyLayer.innerHTML = '';
            if (towerLayer) {
                towerLayer.innerHTML = '';
                towerLayer.classList.remove('fo-layer-wide');
            }
            stopCenterMedia();
        }
        refreshExclusionRects();
        startParticles();
    }

    if (demoBtn && panel) demoBtn.addEventListener('click', () => setPanelOpen(!panel.classList.contains('fo-open')));
    if (panelClose) panelClose.addEventListener('click', () => { setPanelOpen(false); if (demoBtn) demoBtn.focus(); });
    if (liveBtn) liveBtn.addEventListener('click', returnToLiveTimeline);
    if (flyBtn) flyBtn.addEventListener('click', () => triggerFlyby({ force: true }));

    if (dateApply && dateInput) {
        dateApply.addEventListener('click', () => simulateDate(dateInput.value));
        dateInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                simulateDate(dateInput.value);
            }
        });
    }

    if (adminForm && CFG.canManage && CFG.updateUrl) {
        adminForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const mode = adminSelect ? adminSelect.value : 'auto';
            const origText = adminSave ? adminSave.textContent : 'Save Live';
            if (adminSave) { adminSave.disabled = true; adminSave.textContent = 'Saving…'; }
            if (adminMsg) { adminMsg.textContent = ''; adminMsg.className = 'fo-note'; }
            try {
                const res = await fetch(CFG.updateUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CFG.csrfToken },
                    body: JSON.stringify({ mode }),
                });
                const isJson = (res.headers.get('content-type') || '').includes('application/json');
                const data = isJson ? await res.json() : {};
                if (!res.ok) throw new Error(data.message || `Unable to save (HTTP ${res.status}).`);
                disarmGesturePlay();
                stopSong();
                CFG.savedMode = mode;
                CFG.isServerDemo = false;
                CFG.previewDate = null;
                if (data.resolved && data.resolved.timeline_key) CFG.timelineTheme = data.resolved.timeline_key;
                saveSessionDemo({ mode: null, value: null });
                try {
                    const url = new URL(window.location.href);
                    let changed = false;
                    if (CFG.queryParam && url.searchParams.has(CFG.queryParam)) { url.searchParams.delete(CFG.queryParam); changed = true; }
                    if (CFG.dateQueryParam && url.searchParams.has(CFG.dateQueryParam)) { url.searchParams.delete(CFG.dateQueryParam); changed = true; }
                    if (changed) window.history.replaceState({}, '', url.toString());
                } catch (e2) {}

                currentTheme = (data.resolved && data.resolved.active_key) ? data.resolved.active_key : (mode === 'auto' ? CFG.timelineTheme : mode);
                if (!CFG.themes || !CFG.themes[currentTheme]) currentTheme = 'none';
                if (adminMsg) { adminMsg.textContent = data.message || 'Live theme updated.'; adminMsg.className = 'fo-note fo-msg-ok'; }
                renderDecor(currentTheme);
                triggerFlyby({ force: true });
                syncUI();
            } catch (err) {
                if (adminMsg) { adminMsg.textContent = err.message || 'Save failed.'; adminMsg.className = 'fo-note fo-msg-err'; }
            } finally {
                if (adminSave) { adminSave.disabled = false; adminSave.textContent = origText; }
            }
        });
    }

    document.addEventListener('click', onDocumentClickCapture, true);
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeyDown);
    document.addEventListener('turbo:load', onNavLayoutRefresh);
    document.addEventListener('livewire:navigated', onNavLayoutRefresh);
    document.addEventListener('visibilitychange', onVisibilityChange);
    window.addEventListener('uq-festive-theme-change', onFestiveThemeChange);
    window.addEventListener('uq-festive-mute-change', onFestiveMuteChange);
    window.addEventListener('resize', onResize);
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('pagehide', onPageHide);
    if (motionQuery && motionQuery.addEventListener) motionQuery.addEventListener('change', onMotionChange);

    window.__foCleanup = function () {
        disarmGesturePlay();
        stopCenterMedia();
        stopParticles();
        if (flybyInitTimer) clearTimeout(flybyInitTimer);
        if (resizeTimer) clearTimeout(resizeTimer);
        if (rectRefreshTimer) clearTimeout(rectRefreshTimer);
        if (scrollRaf !== null) cancelAnimationFrame(scrollRaf);
        document.removeEventListener('click', onDocumentClickCapture, true);
        document.removeEventListener('click', onDocumentClick);
        document.removeEventListener('keydown', onKeyDown);
        document.removeEventListener('turbo:load', onNavLayoutRefresh);
        document.removeEventListener('livewire:navigated', onNavLayoutRefresh);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        window.removeEventListener('uq-festive-theme-change', onFestiveThemeChange);
        window.removeEventListener('uq-festive-mute-change', onFestiveMuteChange);
        window.removeEventListener('resize', onResize);
        window.removeEventListener('scroll', onScroll);
        window.removeEventListener('pagehide', onPageHide);
        if (motionQuery && motionQuery.removeEventListener) motionQuery.removeEventListener('change', onMotionChange);
    };

    if (CFG.showDemo) {
        if (!CFG.isServerDemo) {
            demoState = readSessionDemo();
            if (demoState.mode === 'theme') currentTheme = demoState.value;
            else if (demoState.mode === 'date') currentTheme = resolveByDate(demoState.value);
        }
    } else {
        safeSessionSet(STORAGE_KEY, null);
    }

    decorHidden = !isFestiveThemeEnabled();
    renderDecor(currentTheme);
    syncUI();
    rectRefreshTimer = setTimeout(refreshExclusionRects, 200);
    flybyInitTimer = setTimeout(() => {
        triggerFlyby({ force: false });
        tryAutoPlaySong();
    }, 450);

    window.FestiveOverlay = {
        triggerFlyby: (opts) => triggerFlyby(opts || { force: true }),
        triggerTwinTowers,
        triggerCenterPopup: (theme) => triggerCenterPopup(theme || currentTheme),
        triggerCenterMedia: () => playCenterMedia(currentTheme, null),
        setDemoTheme,
        simulateDate,
        followActualTimeline: returnToLiveTimeline,
        openDemo: () => setPanelOpen(true),
        closeDemo: () => setPanelOpen(false),
        toggleDecor,
        getState: () => ({
            activeTheme: currentTheme,
            timelineTheme: CFG.timelineTheme,
            savedMode: CFG.savedMode,
            isAdmin: Boolean(CFG.isAdmin),
            isServerDemo: Boolean(CFG.isServerDemo),
            demoState: Object.assign({}, demoState),
            festiveThemePref: isFestiveThemeEnabled() ? 'festive' : 'default',
            isMuted: isMutedPref(),
            decorHidden,
            isPlaying,
            safeZones: { headerHeight, cornerSize, swagW },
        }),
    };
})();
</script>