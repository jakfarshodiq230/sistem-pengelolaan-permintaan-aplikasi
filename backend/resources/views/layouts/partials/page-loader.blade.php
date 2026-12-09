<style>
    .sipp-page-loader {
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: rgba(246, 249, 252, 0.94);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.9rem;
        opacity: 1;
        visibility: visible;
        transition: opacity 0.28s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.28s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sipp-page-loader.is-hidden {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }

    .sipp-loader-stage {
        position: relative;
        width: 96px;
        height: 96px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sipp-loader-ring {
        position: absolute;
        inset: 0;
        border-radius: 22px;
        border: 1.5px solid rgba(0, 82, 204, 0.28);
        animation: sippLoaderRipple 1.6s cubic-bezier(0.22, 1, 0.36, 1) infinite;
    }

    .sipp-loader-card {
        width: 84px;
        height: 84px;
        border-radius: 18px;
        background: #ffffff;
        border: 1px solid #dbeafe;
        box-shadow: 0 10px 25px -8px rgba(0, 82, 204, 0.14);
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: sippLoaderFloat 1.6s ease-in-out infinite;
    }

    .sipp-loader-card img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .sipp-loader-track {
        width: 108px;
        height: 3px;
        border-radius: 999px;
        background: #dbeafe;
        overflow: hidden;
        position: relative;
    }

    .sipp-loader-bar {
        position: absolute;
        top: 0;
        bottom: 0;
        width: 44%;
        border-radius: 999px;
        background: linear-gradient(90deg, #0052cc, #0ea5e9);
        animation: sippLoaderSlide 1.15s cubic-bezier(0.4, 0, 0.2, 1) infinite;
    }

    .sipp-loader-caption {
        font-size: 0.76rem;
        font-weight: 500;
        color: #475569;
        letter-spacing: 0.01em;
    }

    @keyframes sippLoaderFloat {
        0%, 100% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.04);
        }
    }

    @keyframes sippLoaderRipple {
        0% {
            transform: scale(0.92);
            opacity: 0.85;
        }
        100% {
            transform: scale(1.16);
            opacity: 0;
        }
    }

    @keyframes sippLoaderSlide {
        0% {
            left: -45%;
        }
        100% {
            left: 105%;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .sipp-loader-ring,
        .sipp-loader-card,
        .sipp-loader-bar {
            animation: none;
        }
        .sipp-loader-bar {
            left: 28%;
        }
    }
</style>

<div id="sippPageLoader" class="sipp-page-loader" role="status" aria-live="polite" aria-label="Memuat halaman">
    <div class="sipp-loader-stage">
        <span class="sipp-loader-ring" aria-hidden="true"></span>
        <div class="sipp-loader-card">
            <img src="{{ asset('icon-diskominfo.jpeg') }}" alt="Logo Diskominfo Lampung Utara">
        </div>
    </div>
    <div class="sipp-loader-track" aria-hidden="true">
        <span class="sipp-loader-bar"></span>
    </div>
    <span class="sipp-loader-caption">Memuat halaman...</span>
</div>

<script>
    (function () {
        var loader = document.getElementById('sippPageLoader');
        if (!loader) return;

        var startAt = Date.now();
        var minVisibleMs = 420;
        var hideTimer = null;

        function hideLoader(immediate) {
            if (hideTimer) {
                clearTimeout(hideTimer);
                hideTimer = null;
            }
            if (immediate) {
                loader.classList.add('is-hidden');
                return;
            }
            var elapsed = Date.now() - startAt;
            var remaining = Math.max(0, minVisibleMs - elapsed);
            hideTimer = setTimeout(function () {
                loader.classList.add('is-hidden');
            }, remaining);
        }

        if (document.readyState === 'complete') {
            hideLoader(false);
        } else {
            window.addEventListener('load', function () {
                hideLoader(false);
            }, { once: true });
            document.addEventListener('DOMContentLoaded', function () {
                setTimeout(function () {
                    hideLoader(false);
                }, 260);
            }, { once: true });
        }

        // Pengaman maksimum agar aset CDN lambat tidak pernah menahan layar
        setTimeout(function () {
            hideLoader(true);
        }, 1600);

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                hideLoader(true);
            }
        });

        var skipNextUnload = false;
        document.addEventListener('click', function (e) {
            var link = e.target && e.target.closest ? e.target.closest('a') : null;
            if (!link) return;
            var href = link.getAttribute('href') || '';
            if (link.hasAttribute('download') || link.target === '_blank' || href.indexOf('/download') !== -1) {
                skipNextUnload = true;
                setTimeout(function () { skipNextUnload = false; }, 1500);
            }
        }, true);

        window.addEventListener('beforeunload', function () {
            if (skipNextUnload) {
                skipNextUnload = false;
                return;
            }
            startAt = Date.now();
            loader.classList.remove('is-hidden');
            setTimeout(function () {
                hideLoader(true);
            }, 2200);
        });
    })();
</script>
