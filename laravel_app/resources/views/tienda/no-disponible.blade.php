<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tienda temporalmente inhabilitada | {{ $branch_name ?? 'Sucursal' }}</title>
    @php($pwaServiceWorkerScope = rtrim(url('tienda'), '/') . '/')
    @include('partials.pwa-meta')
    @php
        $hasViteManifest = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
    @endphp
    @if ($hasViteManifest)
        @vite(['resources/css/app.css'])
    @else
        @php
            $cssFallbackFiles = glob(public_path('build/assets/app-*.css')) ?: [];
            usort($cssFallbackFiles, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
            $cssFallback = $cssFallbackFiles[0] ?? null;
        @endphp
        @if (!empty($cssFallback))
            <link rel="stylesheet" href="{{ asset('build/assets/' . basename((string) $cssFallback)) }}">
        @endif
    @endif
    <style>
        :root {
            --store-offline-bg: #f4eee3;
            --store-offline-ink: #173042;
            --store-offline-soft: #fff9f0;
            --store-offline-accent: #cb6c43;
            --store-offline-accent-dark: #9f4e31;
            --store-offline-muted: #5f7284;
            --store-offline-card: rgba(255, 249, 240, 0.92);
            --store-offline-line: rgba(23, 48, 66, 0.12);
        }

        body.store-offline-body {
            min-height: 100vh;
            margin: 0;
            background:
                radial-gradient(circle at top left, rgba(255, 214, 163, 0.7), transparent 28%),
                radial-gradient(circle at bottom right, rgba(214, 119, 77, 0.18), transparent 26%),
                linear-gradient(180deg, #fbf4e8 0%, var(--store-offline-bg) 100%);
            color: var(--store-offline-ink);
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        .store-offline-shell {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 2rem 1rem;
        }

        .store-offline-card {
            width: min(100%, 1040px);
            display: grid;
            grid-template-columns: minmax(280px, 360px) minmax(0, 1fr);
            gap: 1.5rem;
            padding: 1.5rem;
            border-radius: 32px;
            background: var(--store-offline-card);
            border: 1px solid var(--store-offline-line);
            box-shadow: 0 24px 60px -30px rgba(23, 48, 66, 0.32);
            backdrop-filter: blur(10px);
        }

        .store-offline-visual,
        .store-offline-copy {
            border-radius: 26px;
        }

        .store-offline-visual {
            position: relative;
            overflow: hidden;
            display: grid;
            place-items: center;
            min-height: 420px;
            padding: 1.25rem;
            background:
                radial-gradient(circle at 25% 15%, rgba(255, 255, 255, 0.8), transparent 28%),
                linear-gradient(180deg, #ffe4c6 0%, #f8d3ac 42%, #efb689 100%);
        }

        .store-offline-visual::after {
            content: "";
            position: absolute;
            inset: auto 1rem 1rem;
            height: 16px;
            border-radius: 999px;
            background: rgba(23, 48, 66, 0.12);
            filter: blur(12px);
        }

        .store-offline-mascot-frame {
            position: relative;
            z-index: 1;
            width: min(100%, 280px);
            aspect-ratio: 1;
            border-radius: 28px;
            display: grid;
            place-items: center;
            background: rgba(255, 255, 255, 0.38);
            border: 1px solid rgba(255, 255, 255, 0.4);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.55);
        }

        .store-offline-mascot {
            max-width: 100%;
            max-height: 300px;
            object-fit: contain;
            display: block;
        }

        .store-offline-mascot-fallback {
            width: 180px;
            height: 180px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            background: rgba(255, 249, 240, 0.92);
            color: var(--store-offline-accent-dark);
            font-size: 3rem;
            font-weight: 800;
            letter-spacing: 0.08em;
        }

        .store-offline-copy {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 1rem;
            padding: 0.5rem;
        }

        .store-offline-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            width: fit-content;
            padding: 0.55rem 0.9rem;
            border-radius: 999px;
            background: rgba(203, 108, 67, 0.12);
            color: var(--store-offline-accent-dark);
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .store-offline-badge-dot {
            width: 0.7rem;
            height: 0.7rem;
            border-radius: 999px;
            background: var(--store-offline-accent);
            box-shadow: 0 0 0 6px rgba(203, 108, 67, 0.15);
        }

        .store-offline-title {
            margin: 0;
            font-size: clamp(2rem, 4vw, 3.4rem);
            line-height: 1.02;
            letter-spacing: -0.04em;
            max-width: 14ch;
        }

        .store-offline-lead,
        .store-offline-support {
            margin: 0;
            max-width: 58ch;
            font-size: 1rem;
            line-height: 1.75;
            color: var(--store-offline-muted);
        }

        .store-offline-meta {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.85rem;
        }

        .store-offline-pill {
            padding: 0.95rem 1rem;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.65);
            border: 1px solid rgba(23, 48, 66, 0.08);
        }

        .store-offline-pill-label {
            display: block;
            margin-bottom: 0.35rem;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--store-offline-muted);
        }

        .store-offline-pill strong {
            display: block;
            font-size: 1rem;
            line-height: 1.4;
        }

        .store-offline-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 0.4rem;
        }

        .store-offline-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            min-height: 48px;
            padding: 0.8rem 1.15rem;
            border-radius: 16px;
            border: 1px solid transparent;
            text-decoration: none;
            font-weight: 700;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }

        .store-offline-button:hover {
            transform: translateY(-1px);
        }

        .store-offline-button-primary {
            background: var(--store-offline-accent);
            color: #fff8f1;
            box-shadow: 0 14px 26px -18px rgba(159, 78, 49, 0.9);
        }

        .store-offline-button-primary:hover {
            background: var(--store-offline-accent-dark);
            color: #fff8f1;
        }

        .store-offline-button-secondary {
            background: rgba(255, 255, 255, 0.72);
            border-color: rgba(23, 48, 66, 0.12);
            color: var(--store-offline-ink);
        }

        .store-offline-button-secondary:hover {
            background: #ffffff;
            color: var(--store-offline-ink);
        }

        .store-offline-footnote {
            margin: 0.25rem 0 0;
            font-size: 0.92rem;
            color: var(--store-offline-muted);
        }

        @media (max-width: 920px) {
            .store-offline-card {
                grid-template-columns: minmax(0, 1fr);
            }

            .store-offline-visual {
                min-height: 320px;
            }

            .store-offline-title {
                max-width: none;
            }
        }

        @media (max-width: 640px) {
            .store-offline-shell {
                padding: 1rem;
            }

            .store-offline-card {
                padding: 1rem;
                gap: 1rem;
                border-radius: 26px;
            }

            .store-offline-copy {
                padding: 0.2rem;
            }

            .store-offline-meta {
                grid-template-columns: minmax(0, 1fr);
            }

            .store-offline-actions {
                flex-direction: column;
            }

            .store-offline-button {
                width: 100%;
            }
        }
    </style>
</head>
<body class="store-offline-body">
    <main class="store-offline-shell">
        <section class="store-offline-card" aria-labelledby="store_offline_title">
            <div class="store-offline-visual">
                <div class="store-offline-mascot-frame">
                    @if (!empty($mascot_image))
                        <img
                            src="{{ $mascot_image }}"
                            alt="Mascota de la tienda"
                            class="store-offline-mascot"
                        >
                    @else
                        <div class="store-offline-mascot-fallback">BIS</div>
                    @endif
                </div>
            </div>

            <div class="store-offline-copy">
                <span class="store-offline-badge">
                    <span class="store-offline-badge-dot" aria-hidden="true"></span>
                    {{ $badge ?? 'Temporalmente inhabilitada' }}
                </span>

                <div>
                    <p class="store-offline-footnote mb-2">Hola, gracias por visitarnos.</p>
                    <h1 id="store_offline_title" class="store-offline-title">{{ $title ?? 'La tienda online no esta disponible ahora mismo' }}</h1>
                </div>

                <p class="store-offline-lead">{{ $message ?? 'Estamos realizando ajustes para volver muy pronto.' }}</p>
                <p class="store-offline-support">{{ $support_message ?? 'Gracias por tu paciencia y comprension.' }}</p>

                <div class="store-offline-meta">
                    <article class="store-offline-pill">
                        <span class="store-offline-pill-label">Sucursal</span>
                        <strong>{{ $branch_name ?? 'Sucursal BIS' }}</strong>
                    </article>
                    <article class="store-offline-pill">
                        <span class="store-offline-pill-label">Direccion</span>
                        <strong>{{ $branch_address !== '' ? $branch_address : 'Muy pronto volveremos a abrir este canal para ti.' }}</strong>
                    </article>
                </div>

                <div class="store-offline-actions">
                    <a href="{{ request()->fullUrl() }}" class="store-offline-button store-offline-button-primary">
                        Intentar nuevamente
                    </a>
                    @if (!empty($whatsapp_url))
                        <a href="{{ $whatsapp_url }}" class="store-offline-button store-offline-button-secondary" target="_blank" rel="noopener">
                            Escribir por WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </section>
    </main>
</body>
</html>
