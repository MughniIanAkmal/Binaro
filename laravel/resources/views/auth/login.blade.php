<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Binaro</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo-binaro.png') }}">

    @vite(['resources/css/tokens.css', 'resources/css/login.css'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">



</head>


<body style="--login-school-image: url('{{ asset('images/sekolah.jpg') }}')">


    <div class="login-container">


        <!-- =====================================================
             BAGIAN KIRI
        ====================================================== -->

        <div class="left-side">

            <div class="logo">

                <img src="{{ asset('images/logo-binaro.png') }}" alt="Logo Binaro" class="logo-icon" style="background:none; box-shadow:none; border-radius:13px;">

                <div>
                    <h1>Binaro</h1>
                    <p>{{ config('binaro.nama_sekolah') }}</p>
                </div>

            </div>


            <div class="description">

                Selamat datang di Binaro! Silakan login untuk mengakses jadwal mata pelajaran,
                materi pembelajaran, notifikasi PR, dan ujian dengan lebih terstruktur dan efisien!

            </div>


            <ul class="feature-list">
                <li>
                    <span class="feature-badge"><i class="fas fa-calendar-days"></i></span>
                    Jadwal & Absensi Terpadu
                </li>
                <li>
                    <span class="feature-badge"><i class="fas fa-book-open"></i></span>
                    Materi & Notifikasi PR
                </li>
                <li>
                    <span class="feature-badge"><i class="fas fa-file-pen"></i></span>
                    Ujian Online & Nilai
                </li>
            </ul>

        </div>



        <!-- =====================================================
             BAGIAN KANAN
        ====================================================== -->

        <div class="right-side">


            <div class="login-title">
                Selamat Datang <i class="fas fa-hand"></i>
            </div>

            <div class="login-subtitle">
                Masuk untuk melanjutkan ke portal pembelajaran
            </div>


            <!-- =================================================
                 ERROR
            ================================================== -->

            @if (session('error'))

                <div class="error-message">

                    {{ session('error') }}

                </div>

            @endif

            @if (session('success'))

                <div class="success-message">

                    {{ session('success') }}

                </div>

            @endif

            @if ($errors->any())

                <div class="error-message">

                    {{ $errors->first() }}

                </div>

            @endif



            <!-- =================================================
                 FORM LOGIN
            ================================================== -->

            <form action="{{ route('login.post') }}" method="POST">

                @csrf


                <!-- =============================================
                     IDENTITAS (peran dikenali otomatis dari format:
                     NISN 10 digit, NIP, atau username)
                ============================================== -->

                <div class="form-group">

                    <label class="form-label" for="identity"> NIP / Username</label>
                    <input type="text" name="identity" id="identity" class="input-box"
                        placeholder="NIP, atau username" autocomplete="username"
                        aria-label="NIP, atau username" value="{{ old('identity') }}" required>

                </div>


                <!-- =============================================
                     PASSWORD
                ============================================== -->

                <div class="form-group">

                    <label class="form-label" for="password">Password</label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="password" class="input-box"
                            placeholder="••••••••" autocomplete="current-password"
                            aria-label="Password" required style="padding-right: 44px;">
                        <button type="button" id="toggle-password"
                            aria-label="Tampilkan atau sembunyikan password"
                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #94a3b8; padding: 4px;">
                            <i class="fas fa-eye" id="toggle-password-icon"></i>
                        </button>
                    </div>

                </div>


                <!-- =============================================
                     LOGIN BUTTON
                ============================================== -->

                <button type="submit" class="login-button">
                    Masuk Sekarang →
                </button>


            </form>


            <div class="access-text" id="access-text">
                <i class="fas fa-lock"></i> Akses untuk Siswa, Guru, dan Admin • {{ config('binaro.nama_sekolah') }}
            </div>


        </div>

    </div>



    <!-- =========================================================
         TOGGLE LIHAT PASSWORD
    ========================================================= -->

    <script>

        document.getElementById('toggle-password').addEventListener('click', function () {

            const input = document.getElementById('password');
            const ikon = document.getElementById('toggle-password-icon');
            const tampil = input.type === 'password';

            input.type = tampil ? 'text' : 'password';
            ikon.classList.toggle('fa-eye', !tampil);
            ikon.classList.toggle('fa-eye-slash', tampil);

        });

    </script>



</body>

</html>