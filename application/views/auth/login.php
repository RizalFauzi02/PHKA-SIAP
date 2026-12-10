<div class="content d-flex justify-content-center align-items-center">
    <!-- Login form -->
    <form class="login-form" action="<?= base_url('auth/ProsesLogin'); ?>" method="POST">
        <div class="card mb-0">
            <?= $this->session->flashdata('pesan') ?>
            <div class="card-body">
                <div class="text-center mb-3">
                    <!-- <i class="icon-reading icon-2x text-slate-300 border-slate-300 border-3 rounded-round p-3 mb-3 mt-1"></i> -->
                    <img src="<?php echo base_url('assets/app-assets/img/logo.png'); ?>" alt="Logo" class="logo-login">
                    <h1 class="mb-0">SIAP</h1>
                    <span class="d-block text-muted"><b>S</b>istem <b>I</b>nformasi p<b>A</b>sien <b>P</b>ulang</span>
                </div>

                <div class="form-group form-group-feedback form-group-feedback-left">
                    <input type="text" name="username" class="form-control" placeholder="Username" autocomplete>
                    <div class="form-control-feedback">
                        <i class="icon-user text-muted"></i>
                    </div>
                </div>

                <div class="form-group form-group-feedback form-group-feedback-left auth-password-field">
                    <input type="password" name="password" class="form-control" id="inputPW" placeholder="Password">
                    <div class="form-control-feedback">
                        <i class="icon-lock2 text-muted"></i>
                    </div>
                    <button type="button" class="auth-password-toggle" id="togglePassword" aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password">
                        <i class="icon-eye text-muted auth-password-toggle-icon" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="form-group auth-captcha-card">
                    <div class="auth-captcha-title">Masukkan 4 angka pada gambar</div>
                    <div class="auth-captcha-preview">
                        <img id="authCaptchaImage" class="auth-captcha-image" src="<?= base_url('auth/captcha'); ?>" alt="CAPTCHA empat angka">
                        <button type="button" id="refreshAuthCaptcha" class="auth-captcha-refresh" aria-label="Muat ulang CAPTCHA" title="Muat ulang CAPTCHA">
                            <span aria-hidden="true">&#8635;</span>
                        </button>
                    </div>
                    <input type="text" name="captcha" id="authCaptchaInput" class="form-control" placeholder="Masukkan 4 angka" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="off" required>
                    <small id="authCaptchaTimer" class="auth-captcha-help">Berlaku 3:00 menit. Satu percobaan.</small>
                </div>

                <div class="form-group">
                    <!-- <button type="submit" class="btn btn-primary btn-block">Sign in <i class="icon-circle-right2 ml-2"></i></button> -->
                    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
                </div>

                <!-- <div class="form-group text-center text-muted content-divider">
                    <span class="px-2">or sign in with</span>
                </div>

                <div class="form-group text-center">
                    <button type="button" class="btn btn-outline bg-indigo border-indigo text-indigo btn-icon rounded-round border-2"><i class="icon-facebook"></i></button>
                    <button type="button" class="btn btn-outline bg-pink-300 border-pink-300 text-pink-300 btn-icon rounded-round border-2 ml-2"><i class="icon-dribbble3"></i></button>
                    <button type="button" class="btn btn-outline bg-slate-600 border-slate-600 text-slate-600 btn-icon rounded-round border-2 ml-2"><i class="icon-github"></i></button>
                    <button type="button" class="btn btn-outline bg-info border-info text-info btn-icon rounded-round border-2 ml-2"><i class="icon-twitter"></i></button>
                </div> -->

                <div class="form-group text-center text-muted content-divider">
                    <!-- <span class="px-2">Develop by: <a href="#">UnderSky</a></span> -->
                    <span class="px-2">PRIMAYA HOSPITAL KARAWANG</a></span>
                </div>

                <!-- <div class="form-group">
                    <a href="auth/opsi" class="btn btn-light btn-block">Daftar</a>
                </div> -->

                <!-- <span class="form-text text-center text-muted">&copy; <?= date('Y'); ?>. <a href="<?= base_url('/') ?>">Pijetin</a> by <a href="<?= base_url('/') ?>">Kelompok 2 | RPL</a></span> -->

                <!-- <span>TO DO : MENAMBAHKAN JIKA PEMIJAT SUDAH DI PESAN, MAKA DI DASHBOARD PELANGGAN AKAN HILANG! </span> -->
            </div>
        </div>
    </form>
    <!-- /login form -->
    <style>
        .auth-password-field {
            position: relative;
        }

        .auth-password-field .form-control {
            padding-right: 42px;
        }

        .auth-password-toggle {
            position: absolute;
            top: 0;
            right: 0;
            width: 42px;
            height: 100%;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
            z-index: 2;
        }

        .auth-password-toggle:focus {
            outline: none;
            box-shadow: none;
        }

        .auth-captcha-card {
            padding: 14px;
            border: 1px solid #d9e2e8;
            border-radius: 7px;
            background: #f8fafb;
        }

        .auth-captcha-title {
            margin-bottom: 10px;
            color: #17324d;
            font-weight: 600;
        }

        .auth-captcha-preview {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .auth-captcha-image {
            display: block;
            width: 100%;
            height: 82px;
            flex: 1;
            min-width: 0;
            border: 1px solid #d9e2e8;
            border-radius: 6px;
            background: #fff;
        }

        .auth-captcha-refresh {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            border: 1px solid #cbd8e0;
            border-radius: 6px;
            background: #fff;
            color: #006b95;
            font-size: 25px;
            line-height: 1;
            cursor: pointer;
        }

        .auth-captcha-refresh:focus {
            outline: none;
            box-shadow: none;
        }

        .auth-captcha-help {
            display: block;
            margin-top: 8px;
            color: #35556f;
        }
    </style>
    <script>
        (function() {
            var passwordInput = document.getElementById('inputPW');
            var toggleButton = document.getElementById('togglePassword');
            var toggleIcon = toggleButton ? toggleButton.querySelector('.auth-password-toggle-icon') : null;

            if (!passwordInput || !toggleButton || !toggleIcon) return;

            toggleButton.addEventListener('click', function() {
                var isVisible = passwordInput.type === 'text';
                passwordInput.type = isVisible ? 'password' : 'text';
                toggleIcon.classList.toggle('icon-eye', isVisible);
                toggleIcon.classList.toggle('icon-eye-blocked', !isVisible);
                toggleButton.setAttribute('aria-pressed', isVisible ? 'false' : 'true');
                toggleButton.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
                toggleButton.setAttribute('title', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
            });
        })();

        (function() {
            var captchaImage = document.getElementById('authCaptchaImage');
            var refreshButton = document.getElementById('refreshAuthCaptcha');
            var captchaInput = document.getElementById('authCaptchaInput');
            var timerLabel = document.getElementById('authCaptchaTimer');
            var timer;
            var remainingSeconds = 180;

            if (!captchaImage || !refreshButton || !captchaInput || !timerLabel) return;

            function updateTimer() {
                var minutes = Math.floor(remainingSeconds / 60);
                var seconds = remainingSeconds % 60;
                timerLabel.textContent = 'Berlaku ' + minutes + ':' + (seconds < 10 ? '0' : '') + seconds + ' menit. Satu percobaan.';
            }

            function startTimer() {
                window.clearInterval(timer);
                remainingSeconds = 180;
                updateTimer();
                timer = window.setInterval(function() {
                    remainingSeconds -= 1;
                    if (remainingSeconds <= 0) {
                        remainingSeconds = 0;
                        window.clearInterval(timer);
                        timerLabel.textContent = 'CAPTCHA kedaluwarsa. Silakan muat ulang CAPTCHA.';
                        return;
                    }
                    updateTimer();
                }, 1000);
            }

            refreshButton.addEventListener('click', function() {
                captchaImage.src = '<?= base_url('auth/captcha'); ?>?t=' + Date.now();
                captchaInput.value = '';
                captchaInput.focus();
                startTimer();
            });

            captchaInput.addEventListener('input', function() {
                captchaInput.value = captchaInput.value.replace(/[^0-9]/g, '').slice(0, 4);
            });

            startTimer();
        })();
    </script>
</div>
