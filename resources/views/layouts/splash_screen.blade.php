    <!-- Splash Screen Curtain Loader -->
    <div class="splash_screen" id="appSplashScreen">
        <div class="container_content">
            <div class="content_screen left"></div>
            <div class="content_screen right"></div>
            <div class="splash_center_box">
                <div class="splash_icon_badge mb-3 d-flex align-items-center justify-content-center text-white" style="width: 70px; height: 70px; background: #4f46e5; border-radius: 16px; margin: 0 auto; box-shadow: 0 10px 25px rgba(79,70,229,0.3);">
                    <i class="fa-solid fa-folder-tree fs-1"></i>
                </div>
                <h4 class="fw-extrabold text-white text-center mb-1 tracking-tight">
                    SDN OCR STORAGE
                </h4>
                <p class="text-white-50 fs-8 mb-3 text-center">Repositori Dokumen OCR &amp; Business Unit Storage</p>
                <div class="splash_loading_bar">
                    <div class="splash_loading_progress"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        function forceDismissSplash() {
            var el = document.getElementById('appSplashScreen');
            if (el) {
                el.classList.add('loaded');
                el.style.opacity = '0';
                el.style.visibility = 'hidden';
                el.style.display = 'none';
                el.style.pointerEvents = 'none';
            }
            if (window.SplashScreen) window.SplashScreen.isDismissed = true;
        }
        setTimeout(forceDismissSplash, 450);
    })();
    </script>
