<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Visitor Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/toastr.min.css') }}">
    <style>
        * { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
        /* Everything is sized in rem: scale the whole UI with the screen so it fills small
           (1280x585 at 150% Windows zoom) and large (1920x1080) displays without gaps or cut-offs. */
        html { font-size: clamp(15px, min(1.2vw, 2.75vh), 20px); }
        body { background: #f1f4f9; }

        /* Fields */
        .field .lbl { display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-size: .72rem; font-weight: 600; color: #334155; margin-bottom: .2rem; white-space: nowrap; }
        .field .req { color: #e11d48; margin-left: 2px; }
        .field .hint { font-size: .66rem; font-weight: 500; color: #94a3b8; overflow: hidden; text-overflow: ellipsis; }
        .inp {
            width: 100%; height: 2.25rem; border: 1.5px solid #e2e8f0; border-radius: .65rem; background: #fff;
            padding: 0 .75rem; font-size: .875rem; color: #0f172a; transition: border-color .15s, box-shadow .15s;
        }
        textarea.inp { height: auto; padding: .5rem .75rem; resize: none; line-height: 1.35; }
        .inp::placeholder { color: #a8b3c4; }
        .inp:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, .13); }
        .inp.has-icon { padding-left: 2.3rem; }
        .inp-icon { position: absolute; left: .75rem; top: 50%; transform: translateY(-50%); width: 1.1rem; height: 1.1rem; color: #94a3b8; pointer-events: none; }
        .inp-status { position: absolute; right: .65rem; top: 50%; transform: translateY(-50%); display: flex; }

        .field.invalid .inp { border-color: #e11d48 !important; box-shadow: 0 0 0 3px rgba(225, 29, 72, .10) !important; }
        .field .msg { display: none; font-size: .68rem; font-weight: 500; color: #e11d48; margin-top: .2rem; line-height: 1.2; }
        .field.invalid .msg { display: block; }
        .field.valid .inp { border-color: #10b981; }

        /* Visitor type tiles */
        .type-tile input { position: absolute; opacity: 0; pointer-events: none; }
        .type-tile .tile {
            display: flex; align-items: center; justify-content: center; gap: .4rem; height: 2.25rem;
            border: 1.5px solid #e2e8f0; border-radius: .65rem; background: #fff; padding: 0 .4rem;
            font-size: .78rem; font-weight: 600; color: #475569; cursor: pointer; transition: all .15s; white-space: nowrap;
        }
        .type-tile .tile svg { width: 1.05rem; height: 1.05rem; color: #94a3b8; flex-shrink: 0; }
        .type-tile .tile:hover { border-color: #93c5fd; background: #f8fbff; }
        .type-tile input:checked + .tile { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; box-shadow: 0 0 0 3px rgba(37, 99, 235, .10); }
        .type-tile input:checked + .tile svg { color: #2563eb; }
        .type-tile input:focus-visible + .tile { box-shadow: 0 0 0 3px rgba(37, 99, 235, .3); }
        .field.invalid .type-tile .tile { border-color: #fda4af; }

        .chip { border: 1px solid #e2e8f0; background: #fff; color: #475569; font-size: .7rem; font-weight: 500; padding: .2rem .6rem; border-radius: 999px; transition: all .15s; }
        .chip:hover { border-color: #2563eb; color: #1d4ed8; background: #eff6ff; }

        .card { background: #fff; border: 1px solid #e6eaf1; border-radius: 1rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 4px 14px rgba(15, 23, 42, .03); }
        .step-dot { width: 1.6rem; height: 1.6rem; border-radius: 999px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: .75rem; background: #eff6ff; color: #2563eb; flex-shrink: 0; transition: all .2s; }
        .step-dot.done { background: #10b981; color: #fff; }

        /* Camera */
        .cam-box { position: relative; aspect-ratio: 4 / 3; border-radius: .85rem; overflow: hidden; background: #0f172a; }
        .cam-box video, .cam-box img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .cam-box video { transform: scaleX(-1); }
        /* Desktop: camera stays 4:3 (never stretches when the form grows, e.g. after adding guests);
           it may only shrink on very short screens. Extra height goes below it instead. */
        @media (min-width: 1024px) { .cam-box { flex: 0 1 auto; min-height: 7rem; } }
        .cam-guide { position: absolute; left: 50%; top: 47%; width: 44%; aspect-ratio: 3 / 4; transform: translate(-50%, -50%); border: 2px dashed rgba(255, 255, 255, .5); border-radius: 50%; pointer-events: none; }
        .flash { position: absolute; inset: 0; background: #fff; opacity: 0; pointer-events: none; }
        .flash.go { animation: flash .35s ease-out; }
        @keyframes flash { 0% { opacity: .9; } 100% { opacity: 0; } }

        /* Checklist */
        .check-item { display: flex; align-items: center; gap: .45rem; font-size: .72rem; color: #64748b; padding: .08rem 0; white-space: nowrap; }
        .check-item .tick { width: .95rem; height: .95rem; border-radius: 999px; border: 1.5px solid #cbd5e1; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: all .15s; }
        .check-item.ok { color: #0f172a; }
        .check-item.ok .tick { background: #10b981; border-color: #10b981; }
        .check-item .tick svg { width: .6rem; height: .6rem; color: #fff; opacity: 0; }
        .check-item.ok .tick svg { opacity: 1; }

        /* Guest table: keep header + ~2 rows visible when the screen is short */
        @media (min-width: 1024px) { #guestSection.has-guests { min-height: 9.5rem; } }
        #guestList tr.guest-card { cursor: pointer; transition: background .15s; }
        #guestList tr.guest-card:hover { background: #f8fbff; }
        #guestList td { padding: .45rem .75rem; vertical-align: middle; white-space: nowrap; max-width: 12rem; overflow: hidden; text-overflow: ellipsis; color: #334155; }

        /* Guest cards */
        .guest-card { animation: popIn .2s ease-out; }
        .guest-card.has-error { border-color: #fda4af; background: #fff1f2; }
        @keyframes popIn { from { opacity: 0; transform: scale(.97); } to { opacity: 1; transform: none; } }
        .avatar { border-radius: 999px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: .8rem; flex-shrink: 0; }

        /* Guest modal */
        #guestModal .panel { animation: modalIn .18s ease-out; }
        @keyframes modalIn { from { opacity: 0; transform: translateY(8px) scale(.98); } to { opacity: 1; transform: none; } }

        /* Employee search suggestions (fixed so card scrolling can't clip it) */
        #employeeList { position: fixed; z-index: 45; background: #fff; border: 1.5px solid #e2e8f0; border-radius: .75rem; box-shadow: 0 14px 36px rgba(15, 23, 42, .16); overflow-y: auto; padding: .25rem; }
        #employeeList .opt { display: flex; align-items: center; gap: .6rem; padding: .45rem .6rem; border-radius: .5rem; cursor: pointer; }
        #employeeList .opt.active { background: #eff6ff; }
        #employeeList .opt .nm { font-size: .84rem; font-weight: 600; color: #0f172a; }
        #employeeList .opt .mt { font-size: .7rem; color: #64748b; }
        #employeeList .opt.active .nm { color: #1d4ed8; }
        #employeeList .opt.selected::after { content: '✓'; margin-left: auto; color: #2563eb; font-weight: 700; font-size: .8rem; }
        #employeeList mark { background: #fef08a; color: inherit; border-radius: 2px; padding: 0 1px; }
        #employeeList .ini { width: 1.8rem; height: 1.8rem; border-radius: 999px; background: #f1f5f9; color: #475569; font-size: .65rem; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        #employeeSearch.picked { font-weight: 600; }

        .spin { animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
        ::-webkit-scrollbar-track { background: transparent; }
    </style>
</head>

{{-- Desktop (lg+): the whole page fits one screen, only the guest list scrolls. Smaller screens stack and scroll. --}}
<body class="min-h-screen lg:h-screen lg:overflow-hidden flex flex-col text-slate-800">

    {{-- Header --}}
    <header class="shrink-0 bg-white border-b border-slate-200">
        <div class="max-w-[100rem] mx-auto flex items-center justify-between gap-4 px-4 lg:px-5 py-2">
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('images/rsc.png') }}" class="h-8" alt="Logo">
                <div class="hidden sm:block h-7 w-px bg-slate-200"></div>
                <div class="hidden sm:block min-w-0">
                    <h1 class="text-base font-bold text-slate-900 leading-tight">Visitor Registration</h1>
                    <p class="text-[0.6875rem] text-slate-500 truncate">Welcome! Fill in your details to check in.</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div class="hidden md:block text-right leading-tight">
                    <div id="clockTime" class="text-base font-bold text-slate-900 tabular-nums">--:--</div>
                    <div id="clockDate" class="text-[0.6875rem] text-slate-500">&nbsp;</div>
                </div>
                <a href="{{ route('login') }}"
                    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium px-3 py-1.5 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" /></svg>
                    <span class="hidden sm:inline">Staff Login</span>
                </a>
            </div>
        </div>
    </header>

    <form id="kioskForm" novalidate autocomplete="off" class="flex-1 lg:min-h-0 flex flex-col">
        <input type="hidden" name="image" id="image" value="">
        <input type="hidden" name="is_guest" id="isGuest" value="2">

        {{-- Desktop: natural height, vertically centred; shrinks (cards scroll inside) when the screen is short --}}
        <main class="flex-1 lg:flex-initial lg:min-h-0 w-full max-w-[100rem] mx-auto p-3 pb-24 lg:pb-3 grid grid-cols-1 lg:grid-cols-[15rem_minmax(0,1fr)] xl:grid-cols-[16.5rem_minmax(0,1fr)] lg:grid-rows-[minmax(0,1fr)] gap-3">

            {{-- ============ Column 1: photo, progress, actions ============ --}}
            {{-- Absolutely filled on desktop: the row height comes from the form columns, this column matches it --}}
            <aside class="min-w-0 lg:min-h-0 order-last lg:order-none lg:relative">
                <div class="card p-3 flex flex-col gap-2 lg:absolute lg:inset-0 lg:overflow-hidden" id="photoCard">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Visitor photo<span class="text-rose-600">*</span></h2>
                        <span id="photoBadge" class="text-[0.6875rem] font-semibold rounded-full px-2 py-0.5 bg-slate-100 text-slate-500">Not taken</span>
                    </div>

                    <div class="cam-box" id="camBox">
                        <video id="camVideo" autoplay playsinline muted></video>
                        <img id="camShot" class="hidden" alt="Captured photo">
                        <div class="cam-guide" id="camGuide"></div>
                        <div class="flash" id="camFlash"></div>
                        <div id="camMessage" class="hidden absolute inset-0 flex flex-col items-center justify-center text-center p-4 text-slate-300">
                            <svg class="w-8 h-8 mb-1.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M12 18.75H4.5a2.25 2.25 0 0 1-2.25-2.25V9m12.841 9.091L16.5 19.5m-1.409-1.409c.407-.407.659-.97.659-1.591v-9a2.25 2.25 0 0 0-2.25-2.25h-9c-.621 0-1.184.252-1.591.659m12.182 12.182L2.909 5.909M1.5 4.5l1.409 1.409" /></svg>
                            <p class="text-xs font-semibold text-white" id="camMessageTitle">Camera not available</p>
                            <p class="text-[0.6875rem] mt-0.5" id="camMessageText">Allow camera access, then try again.</p>
                            <button type="button" id="camRetry" class="mt-2 rounded-md bg-white/10 hover:bg-white/20 text-white text-[0.6875rem] font-semibold px-2.5 py-1">Try again</button>
                        </div>
                    </div>

                    <button type="button" id="captureBtn"
                        class="shrink-0 w-full inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold h-9 transition disabled:opacity-40 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.174C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.174 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" /></svg>
                        <span id="captureLabel">Take photo</span>
                    </button>

                    {{-- Progress (desktop) --}}
                    <div class="hidden lg:flex flex-col shrink-0 mt-auto border-t border-slate-100 pt-2.5">
                        <div class="flex items-center justify-between mb-1.5">
                            <h3 class="text-xs font-bold text-slate-900">Ready to check in?</h3>
                            <span id="progressText" class="text-[0.6875rem] font-semibold text-slate-500">0 / 9</span>
                        </div>
                        <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden shrink-0">
                            <div id="progressBar" class="h-full rounded-full bg-gradient-to-r from-blue-500 to-emerald-500 transition-all duration-300" style="width:0%"></div>
                        </div>
                        <p id="progressNext" class="text-[0.6875rem] text-slate-500 mt-1.5 truncate">&nbsp;</p>

                        <div class="pt-2.5 grid grid-cols-3 gap-2 shrink-0">
                            <button type="button" class="resetBtn rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-sm font-semibold h-10 transition">Clear</button>
                            <button type="submit" class="submitBtn col-span-2 inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold h-10 shadow-lg shadow-blue-600/20 transition disabled:opacity-60">
                                <span class="submitLabel">Check in</span>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- ============ Columns 2-3: details + guests ============ --}}
            <div class="min-w-0 lg:min-h-0 flex flex-col gap-3">

                {{-- On short screens each card scrolls inside itself instead of being cut off --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 lg:grid-rows-[minmax(0,1fr)] gap-3 lg:min-h-0 shrink">


                    {{-- 1. About the visitor --}}
                    <section class="card px-4 py-3 lg:min-h-0 lg:overflow-y-auto">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2">
                                <span class="step-dot" id="dot1">1</span>
                                <h2 class="text-sm font-bold text-slate-900">About the visitor</h2>
                            </div>
                            <span id="welcomeBack" class="hidden items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[0.6875rem] font-semibold px-2 py-0.5 truncate max-w-[60%]">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                <span class="truncate">Welcome back, <span id="welcomeName"></span>! Details filled in.</span>
                            </span>
                        </div>

                        <div class="space-y-2">
                            <div class="field" data-field="phone">
                                <label class="lbl" for="phone"><span>Mobile number<span class="req">*</span></span><span class="hint">Returning? We'll fill in the rest</span></label>
                                <div class="relative">
                                    <svg class="inp-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" /></svg>
                                    <input type="tel" inputmode="tel" name="phone" id="phone" class="inp has-icon pr-9 font-medium tracking-wide" placeholder="01XXXXXXXXX" autofocus>
                                    <span class="inp-status" id="phoneStatus"></span>
                                </div>
                                <p class="msg"></p>
                            </div>

                            <div class="field" data-field="visitor_type">
                                <label class="lbl"><span>Visiting from<span class="req">*</span></span></label>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                    <label class="type-tile relative">
                                        <input type="radio" name="visitor_type" value="brand">
                                        <span class="tile"><svg fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" /></svg>Brand</span>
                                    </label>
                                    <label class="type-tile relative">
                                        <input type="radio" name="visitor_type" value="factory">
                                        <span class="tile"><svg fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21" /></svg>Factory</span>
                                    </label>
                                    <label class="type-tile relative">
                                        <input type="radio" name="visitor_type" value="trade-union">
                                        <span class="tile"><svg fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>Trade Union</span>
                                    </label>
                                    <label class="type-tile relative">
                                        <input type="radio" name="visitor_type" value="official">
                                        <span class="tile"><svg fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>Others</span>
                                    </label>
                                </div>
                                <p class="msg"></p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-3 gap-y-2">
                                <div class="field" data-field="name">
                                    <label class="lbl" for="name"><span>Full name<span class="req">*</span></span></label>
                                    <input type="text" name="name" id="name" class="inp" placeholder="e.g. Rahim Uddin">
                                    <p class="msg"></p>
                                </div>
                                <div class="field" data-field="organization">
                                    <label class="lbl" for="organization"><span>Organization<span class="req">*</span></span></label>
                                    <input type="text" name="organization" id="organization" class="inp" placeholder="Company name">
                                    <p class="msg"></p>
                                </div>
                                <div class="field" data-field="email">
                                    <label class="lbl" for="email"><span>Email<span class="req hidden" id="emailReq">*</span></span><span class="hint" id="emailHint">Optional</span></label>
                                    <input type="email" inputmode="email" name="email" id="email" class="inp" placeholder="name@example.com">
                                    <p class="msg"></p>
                                </div>
                                <div class="field" data-field="address">
                                    <label class="lbl" for="address"><span>Address<span class="req">*</span></span></label>
                                    <input type="text" name="address" id="address" class="inp" placeholder="Area, city">
                                    <p class="msg"></p>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 2. About the visit --}}
                    <section class="card px-4 py-3 lg:min-h-0 lg:overflow-y-auto">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="step-dot" id="dot2">2</span>
                            <h2 class="text-sm font-bold text-slate-900">About the visit</h2>
                        </div>

                        <div class="space-y-2">
                            {{-- Type-to-search: the visible box is only for searching; the chosen id goes in the hidden "employee" field --}}
                            <div class="field" data-field="employee">
                                <label class="lbl" for="employeeSearch"><span>Whom to meet<span class="req">*</span></span><span class="hint">Type a name, designation or department</span></label>
                                <div class="relative">
                                    <svg class="inp-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                                    <input type="text" id="employeeSearch" class="inp has-icon pr-9" placeholder="Start typing, e.g. Karim or HR"
                                        autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="employeeList">
                                    <button type="button" id="employeeClear" class="hidden absolute right-1.5 top-1/2 -translate-y-1/2 w-7 h-7 rounded-md items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100" title="Clear" tabindex="-1">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                    </button>
                                    <input type="hidden" name="employee" id="employee" value="">
                                </div>
                                <p class="msg"></p>
                            </div>

                            <div class="field" data-field="reason">
                                <label class="lbl" for="reason"><span>Purpose of visit<span class="req">*</span></span></label>
                                <div class="flex flex-wrap gap-1.5 mb-1.5" id="reasonChips">
                                    <button type="button" class="chip">Meeting</button>
                                    <button type="button" class="chip">Training</button>
                                    <button type="button" class="chip">Interview</button>
                                    <button type="button" class="chip">Complaint follow-up</button>
                                    <button type="button" class="chip">Documents</button>
                                    <button type="button" class="chip">Delivery</button>
                                </div>
                                <textarea name="reason" id="reason" rows="2" class="inp" placeholder="Tap a suggestion or describe the purpose"></textarea>
                                <p class="msg"></p>
                            </div>

                            <div class="field" data-field="visitor_card_id">
                                <label class="lbl" for="visitor_card_id"><span>Visitor card number<span class="req">*</span></span><span class="hint text-emerald-600 hidden" id="cardOk">Card is available</span></label>
                                <div class="relative">
                                    <svg class="inp-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" /></svg>
                                    <input type="text" name="visitor_card_id" id="visitor_card_id" class="inp has-icon pr-9" placeholder="Number printed on your card">
                                    <span class="inp-status" id="cardStatus"></span>
                                </div>
                                <p class="msg"></p>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- 3. Guests: header bar; once guests are added, a details table appears that scrolls on its own.
                     It gives up height first on short screens (high flex-shrink), the detail cards only after. --}}
                <section class="card px-4 py-2.5 flex flex-col lg:[flex-shrink:50]" id="guestSection">
                    <div class="flex flex-wrap lg:flex-nowrap items-center gap-x-3 gap-y-2 shrink-0">
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="step-dot" id="dot3">3</span>
                            <div class="leading-tight">
                                <h2 class="text-sm font-bold text-slate-900 whitespace-nowrap">People with you</h2>
                                <p class="text-[0.6875rem] text-slate-400">Optional <span id="guestBadge" class="hidden font-semibold text-blue-600"></span></p>
                            </div>
                        </div>

                        <p id="guestEmpty" class="flex-1 min-w-0 text-xs text-slate-400 truncate order-last lg:order-none basis-full lg:basis-auto">
                            Coming alone? Skip this. Otherwise add each person with you — every guest needs their own visitor card.
                        </p>
                        <p id="guestHint" class="hidden flex-1 min-w-0 text-xs text-slate-400 truncate">Tap a row to edit a guest.</p>

                        <button type="button" id="addGuest"
                            class="ml-auto shrink-0 inline-flex items-center gap-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3.5 h-9 transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                            Add guest
                        </button>
                    </div>

                    {{-- Guest details table --}}
                    <div id="guestTableWrap" class="hidden mt-2 flex-1 min-h-0 overflow-auto rounded-lg border border-slate-200">
                        <table class="w-full text-xs">
                            <thead class="sticky top-0 z-10 bg-slate-50 text-[0.625rem] uppercase tracking-wide text-slate-500">
                                <tr class="text-left">
                                    <th class="font-bold px-3 py-2 w-8">#</th>
                                    <th class="font-bold px-3 py-2">Card</th>
                                    <th class="font-bold px-3 py-2">Name</th>
                                    <th class="font-bold px-3 py-2">Mobile</th>
                                    <th class="font-bold px-3 py-2">Organization</th>
                                    <th class="font-bold px-3 py-2">Email</th>
                                    <th class="font-bold px-3 py-2">Address</th>
                                    <th class="px-3 py-2 w-20"></th>
                                </tr>
                            </thead>
                            <tbody id="guestList" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>

                    {{-- The actual guest fields the server receives --}}
                    <div id="guestInputs" class="hidden"></div>
                </section>
            </div>
        </main>

        {{-- Mobile / tablet action bar --}}
        <div class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 px-4 py-3">
            <div class="flex items-center gap-3">
                <div class="flex-1 min-w-0">
                    <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden"><div id="progressBarMobile" class="h-full bg-gradient-to-r from-blue-500 to-emerald-500 transition-all" style="width:0%"></div></div>
                    <p id="progressTextMobile" class="text-[0.6875rem] text-slate-500 mt-1">0 of 9 done</p>
                </div>
                <button type="button" class="resetBtn rounded-xl border border-slate-200 bg-white text-slate-600 text-sm font-semibold px-4 h-10">Clear</button>
                <button type="submit" class="submitBtn rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-6 h-10 disabled:opacity-60"><span class="submitLabel">Check in</span></button>
            </div>
        </div>
    </form>

    {{-- "Whom to meet" suggestions (positioned under the search box by JS) --}}
    <div id="employeeList" role="listbox" class="hidden" aria-label="Employees"></div>

    {{-- Guest modal: one guest at a time, full-size fields. Lives outside the form, so its inputs are never submitted directly. --}}
    <div id="guestModal" class="fixed inset-0 z-40 hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="gmTitle">
        <div class="panel bg-white rounded-2xl shadow-2xl w-full max-w-xl">
            <div class="flex items-center justify-between px-5 pt-5 pb-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-blue-50 flex items-center justify-center">
                        <svg class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" /></svg>
                    </div>
                    <div>
                        <h3 id="gmTitle" class="text-base font-bold text-slate-900">Add guest</h3>
                        <p class="text-xs text-slate-500">Accompanying <span id="gmVisitor" class="font-medium">the visitor</span></p>
                    </div>
                </div>
                <button type="button" class="gmClose w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-600" title="Close (Esc)">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="px-5 pb-2 grid grid-cols-1 sm:grid-cols-2 gap-x-3 gap-y-3" id="gmFields">
                <div class="field" data-gm="card">
                    <label class="lbl" for="gmCard"><span>Card number<span class="req">*</span></span><span class="hint text-emerald-600 hidden" id="gmCardOk">Available</span></label>
                    <div class="relative">
                        <input type="text" id="gmCard" class="inp pr-9" placeholder="Number on guest's card">
                        <span class="inp-status" id="gmCardStatus"></span>
                    </div>
                    <p class="msg"></p>
                </div>
                <div class="field" data-gm="name">
                    <label class="lbl" for="gmName"><span>Full name<span class="req">*</span></span></label>
                    <input type="text" id="gmName" class="inp" placeholder="Guest's full name">
                    <p class="msg"></p>
                </div>
                <div class="field" data-gm="phone">
                    <label class="lbl" for="gmPhone"><span>Mobile number<span class="req">*</span></span></label>
                    <input type="tel" inputmode="tel" id="gmPhone" class="inp" placeholder="01XXXXXXXXX">
                    <p class="msg"></p>
                </div>
                <div class="field" data-gm="email">
                    <label class="lbl" for="gmEmail"><span>Email</span><span class="hint">Optional</span></label>
                    <input type="email" inputmode="email" id="gmEmail" class="inp" placeholder="name@example.com">
                    <p class="msg"></p>
                </div>
                <div class="field" data-gm="organization">
                    <label class="lbl" for="gmOrg"><span>Organization<span class="req">*</span></span><span class="hint">Same as visitor by default</span></label>
                    <input type="text" id="gmOrg" class="inp" placeholder="Company name">
                    <p class="msg"></p>
                </div>
                <div class="field" data-gm="address">
                    <label class="lbl" for="gmAddress"><span>Address<span class="req">*</span></span><span class="hint">Same as visitor by default</span></label>
                    <input type="text" id="gmAddress" class="inp" placeholder="Area, city">
                    <p class="msg"></p>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2 px-5 py-4 mt-2 border-t border-slate-100 bg-slate-50/70 rounded-b-2xl">
                <button type="button" class="gmClose rounded-xl text-slate-600 hover:bg-slate-100 text-sm font-semibold px-4 h-10">Cancel</button>
                <div class="flex gap-2">
                    <button type="button" id="gmSaveAnother" class="flex-1 sm:flex-none rounded-xl border border-blue-200 bg-white hover:bg-blue-50 text-blue-700 text-sm font-semibold px-4 h-10">Save &amp; add another</button>
                    <button type="button" id="gmSave" class="flex-1 sm:flex-none rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-5 h-10 disabled:opacity-60">Save guest</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Success screen --}}
    <div id="successScreen" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full p-7 text-center">
            <div class="mx-auto w-16 h-16 rounded-full bg-emerald-100 flex items-center justify-center mb-4">
                <svg class="w-9 h-9 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            </div>
            <h2 class="text-2xl font-bold text-slate-900">You're checked in!</h2>
            <p class="text-slate-500 mt-1">Thank you, <span id="sName" class="font-semibold text-slate-700"></span>.</p>

            <div class="mt-5 rounded-2xl bg-slate-50 border border-slate-200 p-4 text-left text-sm space-y-2">
                <div class="flex justify-between gap-3"><span class="text-slate-500">Meeting</span><span id="sHost" class="font-semibold text-slate-800 text-right"></span></div>
                <div class="flex justify-between gap-3"><span class="text-slate-500">Visitor card</span><span id="sCard" class="font-semibold text-slate-800"></span></div>
                <div class="flex justify-between gap-3" id="sGuestsRow"><span class="text-slate-500">Guests</span><span id="sGuests" class="font-semibold text-slate-800"></span></div>
                <div class="flex justify-between gap-3"><span class="text-slate-500">Time</span><span id="sTime" class="font-semibold text-slate-800"></span></div>
            </div>
            <p class="text-xs text-slate-500 mt-4">Please keep your visitor card with you and return it at reception when you leave.</p>

            <button type="button" id="nextVisitor" class="mt-5 w-full rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 transition">
                Register next visitor <span id="sCountdown" class="opacity-70"></span>
            </button>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="{{ asset('js/toastr.min.js') }}"></script>

    <script>
    (function () {
        'use strict';

        const ROUTES = {
            store: @json(route('visitor.store')),
            byPhone: @json(route('visitor.getByPhone')),
            checkCard: @json(route('visitor.checkCardId')),
            csrf: @json(route('csrf.token')),
        };
        const PHONE_RE = /^[0-9\s\-+()]*$/;
        const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        toastr.options = { positionClass: 'toast-top-center', timeOut: 4000, closeButton: true, progressBar: true };

        const csrf = () => $('meta[name="csrf-token"]').attr('content');
        const post = (url, data) => $.ajax({ url, data, type: 'POST', headers: { 'X-CSRF-TOKEN': csrf() } });

        const ICON = {
            spin: '<svg class="w-4 h-4 text-slate-400 spin" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>',
            ok: '<svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>',
            bad: '<svg class="w-4 h-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>',
        };

        /* ---------------- Clock ---------------- */
        function tick() {
            const now = new Date();
            $('#clockTime').text(now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));
            $('#clockDate').text(now.toLocaleDateString([], { weekday: 'long', day: 'numeric', month: 'long' }));
        }
        tick(); setInterval(tick, 15000);

        /* ---------------- Field helpers ---------------- */
        function fieldOf(el) { return $(el).closest('.field'); }
        function setError($field, message) { $field.removeClass('valid').addClass('invalid').find('.msg').first().text(message); }
        function clearError($field) { $field.removeClass('invalid').find('.msg').first().text(''); }

        /* ---------------- Visitor type & email rule ---------------- */
        function visitorType() { return $('input[name="visitor_type"]:checked').val() || ''; }
        function syncEmailRule() {
            const required = visitorType() === 'brand';
            $('#emailReq').toggleClass('hidden', !required);
            $('#emailHint').text(required ? 'Required for brands' : 'Optional');
        }
        $(document).on('change', 'input[name="visitor_type"]', function () {
            clearError(fieldOf(this));
            syncEmailRule();
            refreshProgress();
        });

        /* ---------------- Whom to meet: type-to-search in the same field ---------------- */
        const EMPLOYEES = @json($employees, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)
            .map(e => Object.assign(e, { hay: (e.name + ' ' + e.meta).toLowerCase() }));
        const $empInput = $('#employeeSearch');
        const $empList = $('#employeeList');
        let empMatches = [];
        let empActive = -1;
        let empSelected = null;

        const empLabel = (e) => e.meta ? e.name + ' — ' + e.meta : e.name;

        // Every typed word must appear somewhere in name/designation/department; names starting with the text rank first
        function empFilter(q) {
            const words = q.toLowerCase().split(/\s+/).filter(Boolean);
            if (!words.length) return EMPLOYEES.slice();
            return EMPLOYEES.filter(e => words.every(w => e.hay.includes(w)))
                .sort((a, b) => (b.name.toLowerCase().startsWith(words[0]) - a.name.toLowerCase().startsWith(words[0])));
        }

        // Highlight the first typed word inside a piece of text, safely (no HTML from data)
        function highlighted(text, q) {
            const $s = $('<span></span>');
            const w = (q.trim().toLowerCase().split(/\s+/)[0] || '');
            const i = w ? text.toLowerCase().indexOf(w) : -1;
            if (i < 0) return $s.text(text);
            $s.append(document.createTextNode(text.slice(0, i)), $('<mark></mark>').text(text.slice(i, i + w.length)), document.createTextNode(text.slice(i + w.length)));
            return $s;
        }

        function empPlace() {
            const r = $empInput[0].getBoundingClientRect();
            const rem = parseFloat(getComputedStyle(document.documentElement).fontSize);
            const below = window.innerHeight - r.bottom - 8, above = r.top - 8;
            const up = below < 10 * rem && above > below;
            $empList.css({
                left: r.left, width: r.width,
                top: up ? 'auto' : r.bottom + 4,
                bottom: up ? window.innerHeight - r.top + 4 : 'auto',
                maxHeight: Math.min(18 * rem, up ? above : below),
            });
        }

        function empRender() {
            const q = empSelected ? '' : $empInput.val();
            empMatches = empFilter(q);
            $empList.empty();
            if (!empMatches.length) {
                $('<div class="px-3 py-3 text-xs text-slate-500"></div>').text('No employee matches “' + q.trim() + '”').appendTo($empList);
            }
            empMatches.slice(0, 100).forEach((e, i) => {
                const $o = $('<div class="opt" role="option"></div>').attr('data-i', i)
                    .toggleClass('active', i === empActive).toggleClass('selected', !!empSelected && empSelected.id === e.id);
                $('<span class="ini"></span>').text(initials(e.name)).appendTo($o);
                const $t = $('<div class="min-w-0"></div>').appendTo($o);
                $('<div class="nm truncate"></div>').append(highlighted(e.name, q)).appendTo($t);
                if (e.meta) $('<div class="mt truncate"></div>').append(highlighted(e.meta, q)).appendTo($t);
                $empList.append($o);
            });
        }

        function empOpen() {
            if (!EMPLOYEES.length) return;
            empRender();
            empPlace();
            $empList.removeClass('hidden');
            $empInput.attr('aria-expanded', 'true');
        }
        function empClose() { $empList.addClass('hidden'); $empInput.attr('aria-expanded', 'false'); empActive = -1; }
        const empIsOpen = () => !$empList.hasClass('hidden');

        function empSetActive(i) {
            empActive = Math.max(0, Math.min(i, Math.min(empMatches.length, 100) - 1));
            $empList.find('.opt').removeClass('active').eq(empActive).addClass('active')[0]?.scrollIntoView({ block: 'nearest' });
        }

        function empPick(e) {
            empSelected = e;
            $('#employee').val(e.id);
            $empInput.val(empLabel(e)).addClass('picked');
            $('#employeeClear').removeClass('hidden').addClass('flex');
            clearError(fieldOf($empInput));
            empClose();
            refreshProgress();
        }

        function empReset() {
            empSelected = null;
            $('#employee').val('');
            $empInput.val('').removeClass('picked');
            $('#employeeClear').addClass('hidden').removeClass('flex');
            empClose();
        }

        $empInput.on('focus click', function () {
            if (empSelected) this.select(); // typing replaces the current choice
            if (!empIsOpen()) empOpen();
        }).on('input', function () {
            if (empSelected) { empSelected = null; $('#employee').val(''); $empInput.removeClass('picked'); refreshProgress(); }
            $('#employeeClear').toggleClass('hidden', !this.value).toggleClass('flex', !!this.value);
            empActive = this.value.trim() ? 0 : -1;
            empOpen();
        }).on('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (!empIsOpen()) empOpen(); empSetActive(empActive + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); empSetActive(empActive - 1); }
            else if (e.key === 'Escape' && empIsOpen()) { e.stopPropagation(); empClose(); }
            else if (e.key === 'Enter' && empIsOpen() && !empSelected) {
                // Pick the highlighted (or only) match; the form's Enter handler then moves to the next field
                const pick = empMatches[empActive > -1 ? empActive : (empMatches.length === 1 ? 0 : -1)];
                if (pick) empPick(pick); else e.preventDefault();
            }
        }).on('blur', function () {
            setTimeout(() => {
                if (!empSelected) {
                    const q = $empInput.val().trim().toLowerCase();
                    // Typed a full name, or narrowed down to a single person: accept it
                    const exact = EMPLOYEES.find(e => e.name.toLowerCase() === q);
                    const only = q ? empFilter(q) : [];
                    if (exact) empPick(exact); else if (only.length === 1) empPick(only[0]);
                }
                empClose();
            }, 120);
        });

        $empList.on('mousedown', '.opt', function (e) {
            e.preventDefault(); // keep focus in the box
            empPick(empMatches[+$(this).data('i')]);
            $('#reason').trigger('focus');
        }).on('mousemove', '.opt', function () {
            const i = +$(this).data('i');
            if (i !== empActive) empSetActive(i);
        }).on('mousedown', function (e) { e.preventDefault(); });

        $('#employeeClear').on('click', function () { empReset(); refreshProgress(); $empInput.trigger('focus'); });
        $(window).on('resize', () => { if (empIsOpen()) empPlace(); });
        document.addEventListener('scroll', () => { if (empIsOpen()) empPlace(); }, true);

        if (!EMPLOYEES.length) {
            $empInput.prop('disabled', true).attr('placeholder', 'No employees available');
            toastr.warning('No employees are available. Please contact reception.', 'Heads up');
        }

        /* ---------------- Reason chips ---------------- */
        $('#reasonChips').on('click', '.chip', function () {
            const text = $(this).text();
            const $r = $('#reason');
            const cur = $r.val().trim();
            $r.val(cur ? cur + ', ' + text : text).trigger('input').focus();
        });

        /* ---------------- Phone lookup ---------------- */
        let lastLookup = '';
        function hideWelcome() { $('#welcomeBack').addClass('hidden').removeClass('inline-flex'); }
        $('#phone').on('blur', function () {
            const phone = $(this).val().trim();
            if (phone.length < 5 || phone === lastLookup || !PHONE_RE.test(phone)) return;
            lastLookup = phone;
            $('#phoneStatus').html(ICON.spin);

            post(ROUTES.byPhone, { phone }).done(function (res) {
                $('#phoneStatus').empty();
                if (res.status !== 'success') { hideWelcome(); return; }
                const v = res.data;
                const fill = (sel, val) => { const $i = $(sel); if (!$i.val() && val) $i.val(val).trigger('input'); };
                fill('#name', v.name);
                fill('#email', v.email);
                fill('#organization', v.organization);
                fill('#address', v.address);
                if (!visitorType() && v.visitor_type) {
                    $('input[name="visitor_type"][value="' + v.visitor_type + '"]').prop('checked', true).trigger('change');
                }
                $('#welcomeName').text(v.name || 'there');
                $('#welcomeBack').removeClass('hidden').addClass('inline-flex');
            }).fail(function () { $('#phoneStatus').empty(); });
        }).on('input', function () {
            if ($(this).val().trim() !== lastLookup) hideWelcome();
        });

        /* ---------------- Card availability ---------------- */
        // Card numbers already taken on this form (main visitor + saved guests), optionally skipping one guest
        function cardsOnForm({ skipMain = false, skipGuest = -1 } = {}) {
            const ids = guests.filter((g, i) => i !== skipGuest).map(g => g.card);
            const main = $('#visitor_card_id').val().trim();
            if (!skipMain && main) ids.push(main);
            return ids;
        }
        function cardIdsInUseOnForm() { return cardsOnForm({ skipMain: true }); }

        function checkCard(input, $status, onOk) {
            const id = $(input).val().trim();
            const $field = fieldOf(input);
            $status.empty();
            if (!id) return;

            if (cardIdsInUseOnForm(input).includes(id)) {
                $status.html(ICON.bad);
                setError($field, 'Already used on this form');
                return;
            }

            $status.html(ICON.spin);
            post(ROUTES.checkCard, { card_id: id }).done(function (res) {
                if ($(input).val().trim() !== id) return; // value changed meanwhile
                if (res.available) {
                    $status.html(ICON.ok);
                    clearError($field);
                    $field.addClass('valid');
                    if (onOk) onOk();
                } else {
                    $status.html(ICON.bad);
                    setError($field, res.message || 'This card is already in use');
                }
            }).fail(function () { $status.empty(); });
        }

        let cardTimer;
        $('#visitor_card_id').on('input', function () {
            const input = this;
            $('#cardOk').addClass('hidden');
            fieldOf(input).removeClass('valid');
            clearTimeout(cardTimer);
            cardTimer = setTimeout(() => checkCard(input, $('#cardStatus'), () => $('#cardOk').removeClass('hidden')), 450);
        });

        /* ---------------- Guests ----------------
         * Guests live in an array. The main screen shows them as summary cards; the modal adds/edits
         * one at a time; renderGuests() writes hidden guest_*[] inputs so the request is unchanged. */
        let guests = [];          // { card, name, phone, email, organization, address, error? }
        let editing = -1;         // index being edited, -1 = new guest
        let gmCardVerified = '';  // card number the server confirmed as free

        const AVATAR_COLORS = ['bg-blue-100 text-blue-700', 'bg-violet-100 text-violet-700', 'bg-amber-100 text-amber-700', 'bg-teal-100 text-teal-700', 'bg-rose-100 text-rose-700'];
        const initials = (name) => name.trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase();

        function guestCount() { return guests.length; }
        function guestsComplete() { return guests.every(g => !g.error); }

        function renderGuests() {
            const n = guests.length;
            const $list = $('#guestList').empty();
            const $inputs = $('#guestInputs').empty();

            guests.forEach((g, i) => {
                // One table row per guest with full details. Tap the row (or pencil) to edit in the modal.
                const $row = $('<tr class="guest-card" tabindex="0"></tr>')
                    .attr('data-index', i).attr('title', g.error ? g.error + ' — tap to fix' : 'Tap to edit')
                    .toggleClass('has-error', !!g.error);
                const td = (text, cls) => $('<td></td>').addClass(cls || '').text(text).attr('title', text).appendTo($row);

                $('<td class="!text-slate-400 font-semibold"></td>').text(i + 1).appendTo($row);
                $('<td></td>').append($('<span class="rounded-md bg-slate-100 text-slate-700 text-[0.6875rem] font-bold px-1.5 py-0.5"></span>').text('#' + g.card)).appendTo($row);
                const $name = $('<td class="!text-slate-900 font-semibold"></td>').text(g.name).appendTo($row);
                if (g.error) $('<div class="text-[0.6875rem] font-medium text-rose-600 whitespace-normal"></div>').text(g.error).appendTo($name);
                td(g.phone);
                td(g.organization);
                td(g.email || '—', g.email ? '' : '!text-slate-300');
                td(g.address);
                $('<td class="text-right"><div class="inline-flex gap-0.5">' +
                    '<button type="button" class="editGuest w-7 h-7 rounded-md inline-flex items-center justify-center text-slate-400 hover:text-blue-600 hover:bg-blue-50" title="Edit"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg></button>' +
                    '<button type="button" class="removeGuest w-7 h-7 rounded-md inline-flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50" title="Remove"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg></button>' +
                  '</div></td>').appendTo($row);
                $list.append($row);

                // Hidden fields in the exact shape the server already expects
                [['guest_card_no[]', g.card], ['guest_name[]', g.name], ['guest_phone[]', g.phone],
                 ['guest_email[]', g.email], ['guest_organization[]', g.organization], ['guest_address[]', g.address]]
                    .forEach(([name, val]) => $('<input type="hidden">').attr('name', name).val(val).appendTo($inputs));
            });

            $('#isGuest').val(n ? 1 : 2);
            $('#guestEmpty').toggleClass('hidden', n > 0);
            $('#guestHint').toggleClass('hidden', n === 0);
            $('#guestTableWrap').toggleClass('hidden', n === 0);
            $('#guestSection').toggleClass('has-guests', n > 0);
            $('#guestBadge').toggleClass('hidden', !n).text('· ' + n + (n === 1 ? ' guest' : ' guests'));
            $('#addGuest').contents().last()[0].textContent = n ? ' Add another' : ' Add guest';
            refreshProgress();
        }

        /* ---- Modal ---- */
        const GM = { card: '#gmCard', name: '#gmName', phone: '#gmPhone', email: '#gmEmail', organization: '#gmOrg', address: '#gmAddress' };
        const gmField = (k) => $('[data-gm="' + k + '"]');

        function openGuestModal(index = -1) {
            editing = index;
            const g = index > -1 ? guests[index] : {
                card: '', name: '', phone: '', email: '',
                // Guests usually come with the visitor: default to the same organization and address
                organization: $('#organization').val().trim(), address: $('#address').val().trim(),
            };
            Object.keys(GM).forEach(k => $(GM[k]).val(g[k] || ''));
            $('#gmFields .field').removeClass('invalid valid').find('.msg').text('');
            $('#gmCardStatus').empty(); $('#gmCardOk').addClass('hidden');
            const errField = g.error ? (g.errorField || 'card') : null;
            gmCardVerified = index > -1 && errField !== 'card' ? g.card : '';
            if (errField) setError(gmField(errField), g.error);

            $('#gmTitle').text(index > -1 ? 'Edit guest' : 'Add guest ' + (guests.length + 1));
            $('#gmVisitor').text($('#name').val().trim() || 'the visitor');
            $('#gmSaveAnother').toggle(index === -1);
            $('#gmSave').text(index > -1 ? 'Save changes' : 'Save guest');
            $('#guestModal').removeClass('hidden').addClass('flex');
            setTimeout(() => $(errField ? GM[errField] : (g.card ? '#gmName' : '#gmCard')).trigger('focus'), 50);
        }

        function closeGuestModal() {
            $('#guestModal').addClass('hidden').removeClass('flex');
            editing = -1;
            $('#addGuest').trigger('focus');
        }

        // Live availability check for the guest card
        let gmTimer;
        function gmCheckCard() {
            const id = $('#gmCard').val().trim();
            const $f = gmField('card');
            $('#gmCardOk').addClass('hidden');
            $f.removeClass('valid');
            gmCardVerified = '';
            if (!id) { $('#gmCardStatus').empty(); return $.Deferred().resolve(false); }

            if (cardsOnForm({ skipGuest: editing }).includes(id)) {
                $('#gmCardStatus').html(ICON.bad);
                setError($f, id === $('#visitor_card_id').val().trim() ? 'This is the main visitor\'s card' : 'Another guest already has this card');
                return $.Deferred().resolve(false);
            }

            $('#gmCardStatus').html(ICON.spin);
            return post(ROUTES.checkCard, { card_id: id }).then(function (res) {
                if ($('#gmCard').val().trim() !== id) return false;
                if (res.available) {
                    $('#gmCardStatus').html(ICON.ok); $('#gmCardOk').removeClass('hidden');
                    clearError($f); $f.addClass('valid');
                    gmCardVerified = id;
                    return true;
                }
                $('#gmCardStatus').html(ICON.bad);
                setError($f, res.message || 'This card is already in use');
                return false;
            }, function () { $('#gmCardStatus').empty(); return $.Deferred().resolve(true); }); // offline: let the server decide
        }
        $('#gmCard').on('input', function () { clearTimeout(gmTimer); gmTimer = setTimeout(gmCheckCard, 450); });
        $('#gmFields').on('input', 'input:not(#gmCard)', function () { clearError(fieldOf(this)); });

        function gmValidate() {
            const v = (k) => $(GM[k]).val().trim();
            const errs = [];
            if (!v('card')) errs.push(['card', 'Card number is required']);
            if (!v('name')) errs.push(['name', 'Name is required']);
            if (!v('phone')) errs.push(['phone', 'Mobile number is required']);
            else if (!PHONE_RE.test(v('phone')) || v('phone').replace(/\D/g, '').length < 7) errs.push(['phone', 'Enter a valid mobile number']);
            if (v('email') && !EMAIL_RE.test(v('email'))) errs.push(['email', 'Enter a valid email address']);
            if (!v('organization')) errs.push(['organization', 'Organization is required']);
            if (!v('address')) errs.push(['address', 'Address is required']);
            errs.forEach(([k, m]) => setError(gmField(k), m));
            if (errs.length) $(GM[errs[0][0]]).trigger('focus');
            return errs.length === 0;
        }

        function saveGuest(addAnother) {
            if (!gmValidate()) return;
            const card = $('#gmCard').val().trim();
            const proceed = () => {
                const g = {};
                Object.keys(GM).forEach(k => g[k] = $(GM[k]).val().trim());
                if (editing > -1) guests[editing] = g; else guests.push(g);
                renderGuests();
                if (addAnother) openGuestModal(-1); else closeGuestModal();
            };

            clearTimeout(gmTimer);
            if (gmCardVerified === card && !gmField('card').hasClass('invalid')) return proceed();
            $('#gmSave, #gmSaveAnother').prop('disabled', true);
            gmCheckCard().then(ok => { if (ok) proceed(); else $('#gmCard').trigger('focus'); })
                .always(() => $('#gmSave, #gmSaveAnother').prop('disabled', false));
        }

        $('#addGuest').on('click', () => openGuestModal(-1));
        $('#gmSave').on('click', () => saveGuest(false));
        $('#gmSaveAnother').on('click', () => saveGuest(true));
        $('.gmClose').on('click', closeGuestModal);
        $('#guestModal').on('mousedown', function (e) { if (e.target === this) closeGuestModal(); });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && $('#guestModal').hasClass('flex')) closeGuestModal();
        });
        // Enter: next field, or save on the last one
        $('#gmFields').on('keydown', 'input', function (e) {
            if (e.key !== 'Enter' || e.isDefaultPrevented()) return;
            e.preventDefault();
            const $all = $('#gmFields input');
            const i = $all.index(this);
            if (i < $all.length - 1) $all.eq(i + 1).trigger('focus'); else saveGuest(false);
        });

        $('#guestList').on('click', '.removeGuest', function (e) {
            e.stopPropagation();
            const i = +$(this).closest('.guest-card').data('index');
            const name = guests[i].name;
            guests.splice(i, 1);
            renderGuests();
            toastr.info(name + ' removed', null, { timeOut: 1500 });
        });
        $('#guestList').on('click', '.guest-card', function () { openGuestModal(+$(this).data('index')); });
        $('#guestList').on('keydown', '.guest-card', function (e) { if (e.key === 'Enter') openGuestModal(+$(this).data('index')); });

        /* ---------------- Camera ---------------- */
        const video = document.getElementById('camVideo');
        let stream = null;

        function showCamMessage(title, text) {
            $('#camMessageTitle').text(title);
            $('#camMessageText').text(text);
            $('#camMessage').removeClass('hidden');
            $('#camGuide').addClass('hidden');
            $('#captureBtn').prop('disabled', true);
        }

        async function startCamera() {
            $('#camMessage').addClass('hidden');
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                showCamMessage('Camera not supported', 'Open this page over HTTPS (or localhost) in a modern browser.');
                return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' }, audio: false,
                });
                video.srcObject = stream;
                $('#camGuide').removeClass('hidden');
                $('#captureBtn').prop('disabled', false);
            } catch (err) {
                const denied = err && (err.name === 'NotAllowedError' || err.name === 'SecurityError');
                showCamMessage(denied ? 'Camera access blocked' : 'Camera not available',
                    denied ? 'Allow camera access in the address bar, then try again.' : 'Check that a camera is connected, then try again.');
            }
        }

        function hasPhoto() { return $('#image').val() !== ''; }
        function setPhotoBadge(text, cls) {
            $('#photoBadge').text(text).attr('class', 'text-[0.6875rem] font-semibold rounded-full px-2 py-0.5 ' + cls);
        }

        function capture() {
            if (!video.videoWidth) return;
            const canvas = document.createElement('canvas');
            canvas.width = 640;
            canvas.height = Math.round(640 * video.videoHeight / video.videoWidth);
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            const data = canvas.toDataURL('image/jpeg', 0.85);

            $('#image').val(data);
            $('#camShot').attr('src', data).removeClass('hidden');
            $(video).addClass('hidden');
            $('#camGuide').addClass('hidden');
            const $f = $('#camFlash').removeClass('go'); void $f[0].offsetWidth; $f.addClass('go');

            $('#captureLabel').text('Retake photo');
            setPhotoBadge('Captured', 'bg-emerald-100 text-emerald-700');
            $('#camBox').removeClass('ring-2 ring-rose-400');
            refreshProgress();
        }

        function retake() {
            $('#image').val('');
            $('#camShot').addClass('hidden').attr('src', '');
            $(video).removeClass('hidden');
            $('#camGuide').removeClass('hidden');
            $('#captureLabel').text('Take photo');
            setPhotoBadge('Not taken', 'bg-slate-100 text-slate-500');
            refreshProgress();
        }

        $('#captureBtn').on('click', () => hasPhoto() ? retake() : capture());
        $('#camRetry').on('click', startCamera);
        startCamera();

        /* ---------------- Progress checklist ---------------- */
        const CHECKS = [
            { key: 'phone', label: 'Mobile', test: () => validPhone($('#phone').val()) },
            { key: 'type', label: 'Visiting from', test: () => !!visitorType() },
            { key: 'name', label: 'Name', test: () => !!$('#name').val().trim() },
            { key: 'org', label: 'Organization', test: () => !!$('#organization').val().trim() },
            { key: 'address', label: 'Address', test: () => !!$('#address').val().trim() },
            { key: 'host', label: 'Whom to meet', test: () => !!$('#employee').val() },
            { key: 'reason', label: 'Purpose', test: () => !!$('#reason').val().trim() },
            { key: 'card', label: 'Card number', test: () => !!$('#visitor_card_id').val().trim() },
            { key: 'photo', label: 'Photo', test: hasPhoto },
        ];

        $('#checklist').html(CHECKS.map(c =>
            '<div class="check-item" data-check="' + c.key + '"><span class="tick"><svg fill="none" viewBox="0 0 24 24" stroke-width="3.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg></span>' + c.label + '</div>'
        ).join(''));

        function refreshProgress() {
            let done = 0;
            const res = {};
            CHECKS.forEach(c => {
                const ok = c.test();
                res[c.key] = ok;
                if (ok) done++;
                $('[data-check="' + c.key + '"]').toggleClass('ok', ok);
            });
            const pct = Math.round(done / CHECKS.length * 100) + '%';
            $('#progressBar, #progressBarMobile').css('width', pct);
            $('#progressText').text(done + ' / ' + CHECKS.length);
            $('#progressTextMobile').text(done === CHECKS.length ? 'All set — ready to check in' : done + ' of ' + CHECKS.length + ' done');
            const next = CHECKS.find(c => !res[c.key]);
            $('#progressNext').html(next
                ? 'Next: <span class="font-semibold text-slate-700"></span>'
                : '<span class="font-semibold text-emerald-600">All set — press Check in</span>');
            if (next) $('#progressNext span').text(next.label);

            const step1 = res.phone && res.type && res.name && res.org && res.address
                && (visitorType() !== 'brand' || EMAIL_RE.test($('#email').val().trim()));
            const step2 = res.host && res.reason && res.card;
            const step3 = guestCount() > 0 && guestsComplete();
            $('#dot1').toggleClass('done', step1).html(step1 ? '&#10003;' : '1');
            $('#dot2').toggleClass('done', step2).html(step2 ? '&#10003;' : '2');
            $('#dot3').toggleClass('done', step3).html(step3 ? '&#10003;' : '3');
        }

        $('#kioskForm').on('input change', 'input, textarea', function () {
            if (this.id !== 'visitor_card_id') clearError(fieldOf(this));
            refreshProgress();
        });

        /* ---------------- Validation ---------------- */
        function validPhone(v) {
            v = (v || '').trim();
            return v.length >= 10 && PHONE_RE.test(v) && v.replace(/\D/g, '').length >= 7;
        }

        function validate() {
            const errors = [];
            const need = (sel, msg) => { const $i = $(sel); if (!$i.val() || !String($i.val()).trim()) errors.push([fieldOf($i), msg]); };

            const phone = $('#phone').val().trim();
            if (!phone) errors.push([fieldOf('#phone'), 'Please enter your mobile number']);
            else if (!validPhone(phone)) errors.push([fieldOf('#phone'), 'Enter a valid mobile number (at least 10 digits)']);

            if (!visitorType()) errors.push([$('[data-field="visitor_type"]'), 'Choose where you are visiting from']);
            need('#name', 'Please enter your full name');
            need('#organization', 'Please enter your organization');

            const email = $('#email').val().trim();
            if (visitorType() === 'brand' && !email) errors.push([fieldOf('#email'), 'Email is required for brand visitors']);
            else if (email && !EMAIL_RE.test(email)) errors.push([fieldOf('#email'), 'Enter a valid email address']);

            need('#address', 'Please enter your address');
            if (!$('#employee').val()) errors.push([fieldOf('#employee'), $empInput.val().trim() ? 'Pick a name from the list' : 'Choose who you are here to meet']);
            need('#reason', 'Tell us the purpose of your visit');
            need('#visitor_card_id', 'Enter your visitor card number');

            // Guests are validated in the modal; only re-check the main card against them
            const mainCard = $('#visitor_card_id').val().trim();
            const clash = guests.find(g => g.card === mainCard);
            if (mainCard && clash) errors.push([fieldOf('#visitor_card_id'), 'Guest ' + clash.name + ' already has this card']);
            const badGuest = guests.findIndex(g => g.error);
            if (badGuest > -1) errors.push([$('#guestList .guest-card').eq(badGuest), guests[badGuest].error]);

            // Keep server-confirmed "card in use" errors visible
            $('.field.invalid').each(function () { errors.push([$(this), $(this).find('.msg').first().text()]); });

            errors.forEach(([$f, msg]) => setError($f, msg));

            if (!hasPhoto()) {
                setPhotoBadge('Required', 'bg-rose-100 text-rose-600');
                $('#camBox').addClass('ring-2 ring-rose-400');
            }

            return { ok: errors.length === 0 && hasPhoto(), first: errors.length ? errors[0][0] : (hasPhoto() ? null : $('#camBox')) };
        }

        // Works for the page (mobile) and for the guest list's own scroll area (desktop)
        function focusEl($el) {
            if (!$el || !$el.length) return;
            $el[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
            setTimeout(() => $el.find('input, textarea').filter(':visible').first().trigger('focus'), 300);
        }

        /* ---------------- Submit ---------------- */
        let submitting = false;
        function setBusy(busy) {
            submitting = busy;
            $('.submitBtn').prop('disabled', busy);
            $('.submitLabel').text(busy ? 'Checking in…' : 'Check in');
        }

        // Map Laravel error keys (incl. guest_card_no.2) to the right field
        function showServerErrors(errors) {
            const map = { visitor_type: '[data-field="visitor_type"]', employee: '[data-field="employee"]', image: '#camBox' };
            let first = null;
            let guestErrors = false;
            Object.keys(errors).forEach(key => {
                const msg = errors[key][0];
                let $f;
                const m = key.match(/^guest_(\w+?)\.(\d+)$/);
                if (m && guests[+m[2]]) {
                    // Flag the guest card; the message shows on it and on the right field in the modal
                    const g = guests[+m[2]];
                    if (!g.error) {
                        g.error = msg;
                        g.errorField = { card_no: 'card', organization: 'organization' }[m[1]] || m[1];
                    }
                    guestErrors = true;
                    return;
                }
                if (map[key]) $f = $(map[key]);
                else $f = fieldOf('[name="' + key + '"]');

                if ($f && $f.length && $f.hasClass('field')) setError($f, msg);
                else toastr.error(msg);
                if (!first && $f && $f.length) first = $f;
            });
            if (guestErrors) {
                renderGuests();
                if (!first) first = $('#guestList .guest-card.has-error').first();
            }
            focusEl(first);
        }

        $('#kioskForm').on('submit', function (e) {
            e.preventDefault();
            if (submitting) return;

            const result = validate();
            if (!result.ok) {
                toastr.warning('A few details still need your attention.', 'Almost there');
                focusEl(result.first);
                return;
            }

            setBusy(true);
            post(ROUTES.store, $(this).serialize()).done(function (res) {
                if (res.status === 201) showSuccess();
                else toastr.error('The server did not respond as expected. Please try again.', 'Error');
            }).fail(function (xhr) {
                if (xhr.status === 419 || xhr.status === 429) return; // shared handler below
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showServerErrors(xhr.responseJSON.errors);
                    toastr.error('Please fix the highlighted fields.', 'Could not check in');
                } else {
                    toastr.error((xhr.responseJSON && xhr.responseJSON.error) || 'Connection problem. Please try again.', 'Error');
                }
            }).always(() => setBusy(false));
        });

        /* ---------------- Success + reset ---------------- */
        let countdownTimer;
        function showSuccess() {
            const guests = guestCount();
            $('#sName').text($('#name').val().trim());
            $('#sHost').text(empSelected ? empSelected.name : '');
            $('#sCard').text('#' + $('#visitor_card_id').val().trim());
            $('#sGuestsRow').toggle(guests > 0);
            $('#sGuests').text(guests);
            $('#sTime').text(new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));
            $('#successScreen').removeClass('hidden').addClass('flex');

            let left = 10;
            $('#sCountdown').text('(' + left + ')');
            clearInterval(countdownTimer);
            countdownTimer = setInterval(() => {
                left--;
                $('#sCountdown').text('(' + left + ')');
                if (left <= 0) closeSuccess();
            }, 1000);
        }

        function closeSuccess() {
            clearInterval(countdownTimer);
            $('#successScreen').addClass('hidden').removeClass('flex');
            resetForm();
        }
        $('#nextVisitor').on('click', closeSuccess);

        function resetForm() {
            $('#kioskForm')[0].reset();
            empReset();
            guests = [];
            renderGuests();
            $('.field').removeClass('invalid valid').find('.msg').text('');
            $('.inp-status').empty();
            $('#cardOk').addClass('hidden');
            hideWelcome();
            lastLookup = '';
            if (hasPhoto()) retake();
            setPhotoBadge('Not taken', 'bg-slate-100 text-slate-500');
            $('#camBox').removeClass('ring-2 ring-rose-400');
            syncEmailRule();
            refreshProgress();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            $('#phone').trigger('focus');
        }

        $('.resetBtn').on('click', function () {
            if (!confirm('Clear the whole form and start over?')) return;
            resetForm();
        });

        /* ---------------- Session keep-alive (page stays open all day) ---------------- */
        function refreshCsrfToken() {
            return $.get(ROUTES.csrf).done(res => { if (res && res.token) $('meta[name="csrf-token"]').attr('content', res.token); });
        }
        setInterval(refreshCsrfToken, 10 * 60 * 1000);
        document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') refreshCsrfToken(); });

        $(document).ajaxError(function (event, xhr) {
            if (xhr.status === 419) {
                refreshCsrfToken();
                toastr.warning('Your session was refreshed. Please press Check in again.', 'Session refreshed');
            } else if (xhr.status === 429) {
                toastr.warning('Too many attempts. Please wait a minute and try again.', 'Please wait');
            }
        });

        // Enter moves to the next field instead of submitting a half-filled form
        $('#kioskForm').on('keydown', 'input:not([type=radio])', function (e) {
            if (e.key !== 'Enter' || e.isDefaultPrevented()) return;
            e.preventDefault();
            const $all = $('#kioskForm').find('input:visible:not([type=radio]), textarea:visible');
            const next = $all.eq($all.index(this) + 1);
            if (next.length) next.trigger('focus'); else $(this).trigger('blur');
        });

        renderGuests();
        syncEmailRule();
        refreshProgress();
    })();
    </script>
</body>

</html>
