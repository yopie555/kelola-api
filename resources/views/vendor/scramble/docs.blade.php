<!doctype html>
<html lang="id" data-theme="{{ $config->renderer()->get('theme', 'light') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="color-scheme" content="{{ $config->renderer()->get('theme', 'light') }}">
    <title>{{ $config->get('ui.title') ?? config('app.name') . ' - Dokumentasi API' }}</title>

    <script src="https://unpkg.com/@stoplight/elements@8.4.2/web-components.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/@stoplight/elements@8.4.2/styles.min.css">

    @include('scramble::dev-tools', ['renderer' => 'elements'])

    <script>
        const originalFetch = window.fetch;

        window.fetch = (url, options) => {
            const CSRF_TOKEN_COOKIE_KEY = "XSRF-TOKEN";
            const CSRF_TOKEN_HEADER_KEY = "X-XSRF-TOKEN";
            const getCookieValue = (key) => {
                const cookie = document.cookie.split(';').find((cookie) => cookie.trim().startsWith(key));
                return cookie?.split("=")[1];
            };

            const updateFetchHeaders = (
                headers,
                headerKey,
                headerValue,
            ) => {
                if (headers instanceof Headers) {
                    headers.set(headerKey, headerValue);
                } else if (Array.isArray(headers)) {
                    headers.push([headerKey, headerValue]);
                } else if (headers) {
                    headers[headerKey] = headerValue;
                }
            };
            const csrfToken = getCookieValue(CSRF_TOKEN_COOKIE_KEY);
            if (csrfToken) {
                const { headers = new Headers() } = options || {};
                updateFetchHeaders(headers, CSRF_TOKEN_HEADER_KEY, decodeURIComponent(csrfToken));
                return originalFetch(url, {
                    ...options,
                    headers,
                });
            }

            return originalFetch(url, options);
        };
    </script>

    <style>
        html, body { margin: 0; height: 100%; }
        body {
            display: flex;
            flex-direction: column;
            background-color: #f8f7f4;
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
        }
        .kelola-docs-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 20px;
            background-color: #0f5132;
            color: #ffffff;
            font-size: 13px;
            border-bottom: 1px solid #0c4228;
        }
        .kelola-docs-bar a {
            color: #e4efe9;
            text-decoration: none;
            font-weight: 500;
        }
        .kelola-docs-bar a:hover {
            color: #ffffff;
            text-decoration: underline;
        }
        .kelola-docs-links {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
        }
        .kelola-docs-shell {
            flex: 1 1 auto;
            min-height: 0;
        }
        [data-theme="dark"] .token.property { color: rgb(128, 203, 196) !important; }
        [data-theme="dark"] .token.operator { color: rgb(255, 123, 114) !important; }
        [data-theme="dark"] .token.number { color: rgb(247, 140, 108) !important; }
        [data-theme="dark"] .token.string { color: rgb(165, 214, 255) !important; }
        [data-theme="dark"] .token.boolean { color: rgb(121, 192, 255) !important; }
        [data-theme="dark"] .token.punctuation { color: #dbdbdb !important; }
    </style>
</head>
<body style="height: 100vh; overflow-y: hidden">
<header class="kelola-docs-bar">
    <div>
        <strong>Kelola API v1 (SE0118)</strong>
        <span style="opacity: 0.85; margin-left: 8px;">Tip Try-It: tempel <code>data.token</code> utuh hasil <code>login</code>/<code>register</code> (bukan <code>123</code>).</span>
    </div>
    <nav aria-label="Navigasi Dokumentasi API" class="kelola-docs-links">
        <a href="{{ route('home') }}">Beranda API</a>
        <a href="{{ route('downloads.postman-collection') }}">Postman Collection</a>
        <a href="{{ route('downloads.postman-environment') }}">Postman Environment</a>
        <a href="{{ route('downloads.openapi') }}">OpenAPI JSON</a>
        <a href="{{ route('login') }}">Panel Admin</a>
    </nav>
</header>
<div class="kelola-docs-shell">
    <elements-api
        id="docs"
        @foreach($config->renderer()->all(except: ['theme']) as $key => $value)
            @continue(! $value)
            {{ $key }}="{{ $value === true ? 'true' : ($value === false ? 'false' : $value) }}"
        @endforeach
    />
</div>
<script>
    (async () => {
        const docs = document.getElementById('docs');
        docs.apiDescriptionDocument = @json($spec);

        // Replace Stoplight Elements' default "123" bearer placeholder with a clearer Indonesian hint
        const sanitizeTokenPlaceholder = () => {
            document.querySelectorAll('input[placeholder="123"], input[value="123"]').forEach((input) => {
                if (input.placeholder === '123') {
                    input.placeholder = '1|tempel_token_sanctum_disini';
                }
            });
        };

        const observer = new MutationObserver(sanitizeTokenPlaceholder);
        observer.observe(document.body, { childList: true, subtree: true });
        sanitizeTokenPlaceholder();
    })();
</script>

@if($config->renderer()->get('theme', 'light') === 'system')
    <script>
        var mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

        function updateTheme(e) {
            if (e.matches) {
                window.document.documentElement.setAttribute('data-theme', 'dark');
                window.document.getElementsByName('color-scheme')[0].setAttribute('content', 'dark');
            } else {
                window.document.documentElement.setAttribute('data-theme', 'light');
                window.document.getElementsByName('color-scheme')[0].setAttribute('content', 'light');
            }
        }

        mediaQuery.addEventListener('change', updateTheme);
        updateTheme(mediaQuery);
    </script>
@endif
</body>
</html>
