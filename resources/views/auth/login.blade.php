<!DOCTYPE html>
<html>

<head>
    @include('back-partials.head')
</head>

<body class="hold-transition login-page">
    <div class="login-box">
        <div class="login-logo">
            <a href="javacsript:void(0)"><b>Election </b>Voting</a>
        </div>
        <!-- /.login-logo -->
        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg text-success">Sign in to start your session</p>
                <form action="{{ route('login') }}" method="post">
                    @csrf
                    <div class="input-group mb-3">
                        <input type="email" name="email" class="form-control @if ($errors->first('email')) is-invalid @endif" placeholder="{{$errors->first('email') ? $errors->first('email') : 'Email'}}">
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-envelope"></span>
                            </div>
                        </div>
                    </div>

                    <div class="input-group mb-3">
                        <input type="password" name="password" class="form-control @if ($errors->first('password')) is-invalid @endif" placeholder="{{$errors->first('password') ? $errors->first('password') : 'Password'}}">
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-lock"></span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        @if (config('services.hcaptcha.sitekey'))
                            <div class="h-captcha" data-sitekey="{{ config('services.hcaptcha.sitekey') }}"></div>
                            <noscript>
                                <p class="text-danger" role="alert">Please enable JavaScript to complete human verification.</p>
                            </noscript>
                        @else
                            <p class="text-danger" role="alert">{{ __('auth.hcaptcha_unavailable') }}</p>
                        @endif
                        @error('h-captcha-response')
                            <p class="text-danger mb-0" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-8">
                            {{-- <div class="icheck-primary">
              <input type="checkbox" id="remember">
              <label for="remember">
                Remember Me
              </label>
            </div> --}}
                        </div>
                        <!-- /.col -->
                        <div class="col-4">
                            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
                        </div>
                        <!-- /.col -->
                    </div>
                </form>



                {{-- <p class="mb-1">
        <a href="forgot-password.html">I forgot my password</a>
      </p> --}}
                <p class="mb-0">
                    {{-- <a href="register.html" class="text-center">Register a new membership</a> --}}
                </p>
            </div>
            <!-- /.login-card-body -->
        </div>
    </div>
    <!-- /.login-box -->

    @include('back-partials.javascript')

    @if (config('services.hcaptcha.sitekey'))
        <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
    @endif

</body>

</html>
